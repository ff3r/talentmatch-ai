<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/auth.php';

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'db.php') {
    requireRole(['administrador']);

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        header('Allow: GET, OPTIONS');
        jsonError('Método no permitido. Utilice GET.', 405);
    }

    $appEnv = 'production';
    try {
        $appEnv = Database::setting('APP_ENV', 'production');
        $pdo = Database::getConnection();
        $status = $pdo->query("
            SELECT
                COUNT(TABLE_NAME) AS tables_count,
                @@character_set_connection AS charset
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_TYPE = 'BASE TABLE'
        ")->fetch();

        jsonSuccess([
            'charset' => $status['charset'],
            'tables_count' => (int) $status['tables_count'],
        ], 'Conexión a la base de datos establecida.');
    } catch (Throwable $e) {
        error_log('Diagnóstico de base de datos: ' . $e->getMessage());
        $message = 'No se pudo consultar la base de datos.';
        if ($appEnv === 'local') {
            $message .= ' Verifica la conexión y la instalación de schema_v2.sql.';
        }
        jsonError($message, 500);
    }
}
