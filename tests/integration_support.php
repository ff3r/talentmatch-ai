<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function milliseconds(int $start): string
{
    return number_format((hrtime(true) - $start) / 1e6, 1, '.', '');
}

function testDatabase(): PDO
{
    $host = Database::setting('DB_HOST', '127.0.0.1');
    $port = Database::setting('DB_PORT', '3306');
    check(in_array($host, ['127.0.0.1', 'localhost'], true), 'La suite requiere una instancia de BD local.');
    return new PDO("mysql:host=$host;port=$port;charset=utf8mb4",
        Database::setting('DB_USER', 'root'), Database::setting('DB_PASS', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
        ]);
}

function importFixtures(PDO $pdo, string $root, string $database): void
{
    $schema = file_get_contents("$root/database/schema_v2.sql");
    $schema = preg_replace('/^(?:DROP|CREATE) DATABASE[^;]*;\s*/mi', '', $schema, -1, $removed);
    check($removed === 2, 'No se reconoció el encabezado del esquema v2.');
    $seed = file_get_contents("$root/database/datos_semilla_v2.sql");
    // los scripts fijos de semilla incluyen varias sentencias; las peticiones usan pdo nativo.
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
    foreach ([$schema, $seed] as $script) {
        $script = preg_replace('/^USE talentmatch_db;/mi', "USE $database;", $script, -1, $uses);
        check($uses === 1, 'No se encontró la selección de base en los datos de prueba.');
        $stmt = $pdo->query($script);
        while ($stmt->nextRowset()) {
        }
        $stmt->closeCursor();
    }
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
}

function copyDirectory(string $source, string $destination): void
{
    mkdir($destination, 0700, true);
    foreach (new FilesystemIterator($source) as $item) {
        $target = $destination . '/' . $item->getFilename();
        if ($item->isDir()) {
            copyDirectory($item->getPathname(), $target);
        } else {
            check(copy($item->getPathname(), $target), 'No se pudo copiar un archivo de la API.');
        }
    }
}

function removeTemporary(string $directory): void
{
    foreach (array_diff(scandir($directory), ['.', '..']) as $name) {
        $path = $directory . DIRECTORY_SEPARATOR . $name;
        if (!is_link($path) && is_dir($path)) {
            removeTemporary($path);
        } else {
            check(unlink($path), 'No se pudo eliminar un archivo temporal.');
        }
    }
    for ($attempt = 0; $attempt < 20; $attempt++) {
        if (@rmdir($directory)) {
            return;
        }
        usleep(50000);
    }
    throw new RuntimeException('No se pudo eliminar el directorio temporal: ' . basename($directory) . '.');
}

function startApache(string $root, string $temporary, string $database): array
{
    $xampp = str_replace('\\', '/', getenv('TM_XAMPP_ROOT') ?: 'C:/xampp');
    $temporary = str_replace('\\', '/', $temporary);
    $httpd = "$xampp/apache/bin/httpd.exe";
    check(is_file($httpd), 'Configura TM_XAMPP_ROOT con la ruta de XAMPP para Windows.');
    $site = "$temporary/site";
    copyDirectory("$root/api", "$site/api");
    mkdir("$site/storage/cv", 0700, true);
    copy("$root/storage/cv/.htaccess", "$site/storage/cv/.htaccess");
    file_put_contents("$site/health.php", '<?php echo PHP_VERSION;');

    $socket = stream_socket_server('tcp://127.0.0.1:0');
    check($socket !== false, 'No se pudo reservar un puerto local.');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $configuration = <<<CONF
ServerRoot "$xampp/apache"
ServerName $address
Listen $address
PidFile "$temporary/httpd.pid"
ErrorLog "$temporary/error.log"
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule mime_module modules/mod_mime.so
TypesConfig conf/mime.types
LoadFile "$xampp/php/php8ts.dll"
LoadFile "$xampp/php/libpq.dll"
LoadFile "$xampp/php/libsqlite3.dll"
LoadModule php_module "$xampp/php/php8apache2_4.dll"
PHPIniDir "$xampp/php"
DocumentRoot "$site"
<Directory "$site">
    AllowOverride All
    Require all granted
</Directory>
<FilesMatch "[.]php$">
    SetHandler application/x-httpd-php
    php_value session.save_path "$temporary"
    php_value date.timezone Europe/Madrid
</FilesMatch>
CONF;
    file_put_contents("$temporary/httpd.conf", $configuration . PHP_EOL);
    $environment = array_merge(getenv(), ['DB_NAME' => $database]);
    foreach (['DB_HOST' => '127.0.0.1', 'DB_PORT' => '3306', 'DB_USER' => 'root', 'DB_PASS' => ''] as $key => $default) {
        $environment[$key] = Database::setting($key, $default);
    }
    $server = proc_open([$httpd, '-X', '-f', "$temporary/httpd.conf"], [
        0 => ['pipe', 'r'], 1 => ['file', 'NUL', 'w'], 2 => ['file', 'NUL', 'w'],
    ], $pipes, null, $environment, ['bypass_shell' => true]);
    check(is_resource($server), 'Apache no inició.');
    fclose($pipes[0]);
    $base = "http://$address/";
    for ($retry = 0; $retry < 60; $retry++) {
        $handle = curl_init($base . 'health.php');
        curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT_MS => 500, CURLOPT_NOPROXY => '*']);
        $version = curl_exec($handle);
        curl_close($handle);
        if (is_string($version) && preg_match('/^8\\.\\d+\\.\\d+/', $version)) {
            echo "PHP Apache $version\n";
            return [$server, $base];
        }
        if (!proc_get_status($server)['running']) {
            break;
        }
        usleep(100000);
    }
    proc_terminate($server);
    proc_close($server);
    throw new RuntimeException('Apache no respondió en el puerto temporal. Verifica la instalación de XAMPP.');
}

final class TestClient
{
    private CurlHandle $curl;
    private string $csrf = '';

    public function __construct(private string $base)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_COOKIEFILE => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_NOPROXY => '*',
        ]);
    }

    public function request(string $path, int $expected, string $method = 'GET', ?array $data = null,
        ?string $csrf = null, bool $raw = false): mixed
    {
        $headers = ['Accept: application/json'];
        $body = null;
        if ($data !== null) {
            if (isset($data['cv']) && $data['cv'] instanceof CURLFile) {
                $body = $data;
            } else {
                $headers[] = 'Content-Type: application/json';
                $body = json_encode($data, JSON_THROW_ON_ERROR);
            }
        }
        $token = $csrf ?? $this->csrf;
        if ($token !== '') {
            $headers[] = 'X-CSRF-Token: ' . $token;
        }
        curl_setopt_array($this->curl, [CURLOPT_URL => $this->base . $path, CURLOPT_POSTFIELDS => $body,
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers]);
        $response = curl_exec($this->curl);
        check($response !== false, curl_error($this->curl));
        $status = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        check($status === $expected, "$method $path devolvió $status en lugar de $expected.");
        if ($raw) {
            return $response;
        }
        $json = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        check($json['success'] === ($expected < 400), 'La respuesta JSON no coincide con el estado HTTP.');
        return $json['data'] ?? null;
    }

    public function login(string $email, string $password): array
    {
        $data = $this->request('api/auth/login.php', 200, 'POST', compact('email', 'password'));
        $this->csrf = $data['csrf_token'];
        check(strlen($this->csrf) > 0, 'La sesión carece de token CSRF.');
        return $data;
    }
}

function writePdf(string $file, string $label): void
{
    $stream = "BT /F1 16 Tf 45 100 Td ($label) Tj ET\n";
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 200] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . 'endstream',
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = "0000000000 65535 f \n";
    foreach ($objects as $index => $object) {
        $offsets .= sprintf("%010d 00000 n \n", strlen($pdf));
        $pdf .= ($index + 1) . " 0 obj\n$object\nendobj\n";
    }
    $xref = strlen($pdf);
    file_put_contents($file, $pdf . "xref\n0 6\n" . $offsets . "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n");
}
