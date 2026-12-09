<?php

require_once __DIR__ . '/../helpers/empresa.php';

$session = requireRole(['empresa']);
requireCsrf();
$id = $session['perfil']['id_empresa'];
$user = $session['usuario']['id_usuario'];

try {
    $pdo = Database::getConnection();
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        jsonSuccess(empresaQuery($pdo, "
            SELECT e.razon_social, e.ruc, e.sector_industrial, e.ubicacion_sede, e.sitio_web,
                e.estado_verificacion, u.email, u.telefono
            FROM empresa AS e
            INNER JOIN usuario AS u ON u.id_usuario = e.id_usuario
            WHERE e.id_empresa = ?
        ", [$id])->fetch());
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'PUT') {
        jsonError('Método no permitido.', 405);
    }
    $input = getJsonInput();
    if (array_key_exists('password_actual', $input)) {
        $password = newPassword($input);
        $actual = $input['password_actual'];
        $pdo->beginTransaction();
        $hash = empresaQuery($pdo, 'SELECT password_hash FROM usuario WHERE id_usuario = ? FOR UPDATE', [$user])->fetchColumn();
        if (!is_string($actual) || strlen($actual) > 72 || str_contains($actual, "\0") || !password_verify($actual, $hash)) {
            $pdo->rollBack();
            jsonError('La contraseña actual es incorrecta.', 422);
        }
        empresaQuery($pdo, 'UPDATE usuario SET password_hash = ? WHERE id_usuario = ?', [password_hash($password, PASSWORD_BCRYPT), $user]);
        registrarAuditoria($pdo, 'seguridad', 'cambio_password', $session['usuario']['email'], null, 'Cambio de contraseña.', 'OK', $user);
        $pdo->commit();
        jsonSuccess(null, 'Contraseña actualizada.');
    }

    $razon = authText($input, 'razon_social', 150);
    $sede = authText($input, 'ubicacion_sede', 150);
    $sector = authText($input, 'sector_industrial', 100, false);
    $web = authText($input, 'sitio_web', 255, false);
    $telefono = authText($input, 'telefono', 30, false);
    if ($web && (!filter_var($web, FILTER_VALIDATE_URL) || !in_array(strtolower(parse_url($web, PHP_URL_SCHEME)), ['http', 'https'], true))) {
        jsonError('Ingresa un sitio web con HTTP o HTTPS.', 422);
    }

    $pdo->beginTransaction();
    empresaQuery($pdo, "
        UPDATE empresa SET razon_social = ?, ubicacion_sede = ?, sector_industrial = ?, sitio_web = ?
        WHERE id_empresa = ?
    ", [$razon, $sede, $sector ?: null, $web ?: null, $id]);
    empresaQuery($pdo, 'UPDATE usuario SET nombre_completo = ?, telefono = ? WHERE id_usuario = ?', [$razon, $telefono ?: null, $user]);
    $pdo->commit();
    jsonSuccess(null, 'Perfil actualizado.');
} catch (Throwable $error) {
    empresaError($error, $pdo ?? null);
}
