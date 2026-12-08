<?php

require_once __DIR__ . '/../helpers/auth-input.php';

setApiHeaders();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Método no permitido.', 405);
}
$user = requireAuth()['usuario'];
requireCsrf();
try {
    registrarAuditoria(Database::getConnection(), 'seguridad', 'logout', $user['nombre_completo'] ?? $user['email'],
        $user['email'], 'Cierre de sesión.', 'OK', $user['id_usuario']);
} catch (Throwable $error) {
    error_log('Auditoría de cierre de sesión: ' . $error->getMessage());
}
destroyAppSession();
jsonSuccess(null, 'Sesión cerrada.');
