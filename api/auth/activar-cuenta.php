<?php

require_once __DIR__ . '/../helpers/auth-input.php';

$input = authInput();
$email = authEmail($input);
$token = authText($input, 'token', 255);
$consulta = ($input['consultar'] ?? false) === true;
if (!$consulta) {
    $dni = authDni($input);
    $password = newPassword($input);
}

try {
    $pdo = Database::getConnection();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        SELECT u.id_usuario, u.nombre_completo, u.nombres, u.apellidos, e.razon_social
        FROM usuario AS u
        INNER JOIN reclutador AS r ON r.id_usuario = u.id_usuario
        INNER JOIN empresa AS e ON e.id_empresa = r.id_empresa
        WHERE u.email = :email AND u.id_rol = 2 AND u.estado = 'pendiente'
            AND BINARY u.token_activacion = :token AND u.token_expira_at > UTC_TIMESTAMP()
            AND e.suspendida = 0
        FOR UPDATE
    ");
    $stmt->execute(['email' => $email, 'token' => $token]);
    $user = $stmt->fetch();
    if (!$user) {
        $pdo->rollBack();
        jsonError('La invitación es inválida, ha vencido o ya fue utilizada.', 400);
    }
    // las invitaciones antiguas solo guardaban el nombre completo
    $partes = preg_split('/\s+/u', trim($user['nombre_completo'] ?? ''));
    $apellidos = $user['apellidos'] ?? (count($partes) > 1 ? array_pop($partes) : '');
    $nombres = $user['nombres'] ?? implode(' ', $partes);
    if ($consulta) {
        $pdo->commit();
        jsonSuccess(['nombres' => $nombres, 'apellidos' => $apellidos, 'empresa' => $user['razon_social']]);
    }
    if (isset($input['nombres']) || isset($input['apellidos'])) {
        $nombres = authText($input, 'nombres', 100);
        $apellidos = authText($input, 'apellidos', 100);
    }
    $nombre = trim($nombres . ' ' . $apellidos);
    if (mb_strlen($nombre) > 150 || mb_strlen($nombres) > 100 || mb_strlen($apellidos) > 100) {
        jsonError('Revisa la longitud de tus nombres y apellidos.', 422);
    }
    $id = (int) $user['id_usuario'];
    $stmt = $pdo->prepare('UPDATE reclutador SET numero_documento = :dni WHERE id_usuario = :id');
    $stmt->execute(['dni' => $dni, 'id' => $id]);
    $stmt = $pdo->prepare("
        UPDATE usuario
        SET estado = 'activo', nombres = :nombres, apellidos = :apellidos, nombre_completo = :nombre,
            password_hash = :hash, token_activacion = NULL, token_expira_at = NULL
        WHERE id_usuario = :id
    ");
    $stmt->execute(['hash' => password_hash($password, PASSWORD_BCRYPT), 'id' => $id,
        'nombres' => $nombres, 'apellidos' => $apellidos, 'nombre' => $nombre]);
    registrarAuditoria($pdo, 'seguridad', 'activacion_reclutador', $user['nombre_completo'] ?? $email,
        $email, 'Activación por invitación.', 'OK', $id);
    $pdo->commit();
    jsonSuccess(null, 'Cuenta activada. Ya puedes iniciar sesión.');
} catch (Throwable $error) {
    authFailure($error, $pdo ?? null);
}
