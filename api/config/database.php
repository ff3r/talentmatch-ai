<?php

class Database
{
    private static ?PDO $instance = null;
    private static ?array $env = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $host = self::setting('DB_HOST', '127.0.0.1');
            $port = self::setting('DB_PORT', '3306');
            $database = self::setting('DB_NAME', 'talentmatch_db');
            $user = self::setting('DB_USER', 'root');
            $password = self::setting('DB_PASS', '');

            $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
            self::$instance = new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
            ]);
        }

        return self::$instance;
    }

    public static function closeConnection(): void
    {
        self::$instance = null;
    }

    public static function setting(string $key, string $default): string
    {
        $value = getenv($key);
        if ($value !== false) {
            return $value;
        }

        self::$env ??= self::readEnvFile();

        return self::$env[$key] ?? $default;
    }

    private static function readEnvFile(): array
    {
        $path = dirname(__DIR__, 2) . '/.env';
        if (!is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            throw new RuntimeException('No se pudo leer el archivo de entorno.');
        }

        $values = [];
        foreach ($lines as $line) {
            if (!preg_match('/^\s*([A-Z][A-Z0-9_]*)\s*=(.*)$/', $line, $parts)) {
                continue;
            }

            $value = trim($parts[2]);
            if (strlen($value) >= 2 && in_array($value[0], ["'", '"'], true) && $value[0] === substr($value, -1)) {
                $value = substr($value, 1, -1);
            }

            $values[$parts[1]] = $value;
        }

        return $values;
    }
}
