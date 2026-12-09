<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/integration_support.php';

$root = dirname(__DIR__);
require_once $root . '/api/config/database.php';

$database = 'tm_integracion_' . bin2hex(random_bytes(8));
$temporary = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $database;
$rows = [];
$pdo = $apache = null;
$created = $directoryCreated = false;

try {
    $directoryCreated = mkdir($temporary, 0700);
    check($directoryCreated, 'No se pudo crear el directorio temporal.');
    $pdo = testDatabase();
    $pdo->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $created = true;
    importFixtures($pdo, $root, $database);
    [$apache, $base] = startApache($root, $temporary, $database);
    echo 'PHP CLI ' . PHP_VERSION . ' | MariaDB/MySQL ' . $pdo->query('SELECT VERSION()')->fetchColumn() . PHP_EOL;
    echo "HTTP Apache local | Base temporal creada desde schema_v2 y datos_semilla_v2\n";
    $tables = ['usuario', 'empresa', 'reclutador', 'postulante', 'oferta_laboral', 'catalogo_item', 'postulacion',
        'coincidencia', 'evaluacion_ia', 'evaluacion_detalle', 'curriculum', 'entrevista', 'mensaje_seleccion', 'parametro_historial'];
    $counts = [];
    foreach ($tables as $table) {
        $counts[] = "$table=" . $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }
    echo 'Semilla: ' . implode(', ', $counts) . PHP_EOL;

    $case = static function (string $id, string $input, string $expected, callable $test) use (&$rows) {
        $start = hrtime(true);
        try {
            $result = $test();
            $rows[] = [$id, $input, $expected, 'PASADO · ' . (is_string($result) ? $result : $expected), milliseconds($start)];
            return $result;
        } catch (Throwable $error) {
            $rows[] = [$id, $input, $expected, 'FALLADO · ' . $error->getMessage(), milliseconds($start)];
            throw $error;
        }
    };
    require __DIR__ . '/integration_flows.php';
} catch (Throwable $error) {
    if (!$rows || !str_starts_with(end($rows)[3], 'FALLADO')) {
        $rows[] = ['ENTORNO', 'Inicialización o preparación', 'Entorno disponible', 'FALLADO · ' . $error->getMessage(), milliseconds($cleanupStart)];
    }
} finally {
    unset($public, $empresa, $candidato, $reclutador, $admin, $ajena, $sinAsignar);
    $cleanupStart = hrtime(true);
    try {
        if (is_resource($apache)) {
            proc_terminate($apache);
            proc_close($apache);
        }
        if ($created) {
            $pdo->exec("DROP DATABASE `$database`");
        }
        if ($directoryCreated) {
            removeTemporary($temporary);
        }
        $rows[] = ['LIMPIEZA', 'Base y archivos temporales', 'Eliminados', 'PASADO · Eliminados', milliseconds($cleanupStart)];
    } catch (Throwable $error) {
        $rows[] = ['LIMPIEZA', 'Base y archivos temporales', 'Eliminados', 'FALLADO · ' . $error->getMessage(), milliseconds($cleanupStart)];
    }
}

echo "\nCaso de Prueba | Entrada | Resultado Esperado | Resultado Obtenido | ms\n";
foreach ($rows as $row) {
    echo implode(' | ', array_map(static fn ($field) => str_replace(["\r", "\n", '|'], ' ', $field), $row)) . PHP_EOL;
}
$failed = count(array_filter($rows, static fn ($row) => str_starts_with($row[3], 'FALLADO')));
echo 'PASADOS: ' . (count($rows) - $failed) . " | FALLADOS: $failed\n";
exit($failed ? 1 : 0);
