<?php

require_once __DIR__ . '/../helpers/auth-input.php';

$input = authInput();
$email = authEmail($input);
$password = $input['password'] ?? null;
if (!is_string($password) || $password === '') {
    jsonError('Ingresa tu contraseña.', 422);
}

try {
    $pdo = Database::getConnection();
    // serializa los intentos por correo e ip durante la comprobacion y la auditoria
    $lock = $pdo->prepare('SELECT GET_LOCK(:clave, 5)');
    foreach (['email' => $email, 'ip' => obtenerIpCliente()] as $key => $value) {
        $lock->execute(['clave' => 'tm_login_' . sha1($key . ':' . $value)]);
        if ((int) $lock->fetchColumn() !== 1) {
            jsonError('Intenta iniciar sesión nuevamente.', 503);
        }
        $lock->closeCursor();
    }

    $max = $pdo->query("SELECT valor FROM parametro_sistema WHERE clave = 'max_intentos_login'")->fetchColumn();
    $count = $pdo->prepare("
        SELECT COUNT(*)
        FROM auditoria_evento
        WHERE categoria = 'seguridad' AND accion = 'login_fallido'
            AND created_at > UTC_TIMESTAMP() - INTERVAL 15 MINUTE
            AND (entidad_objetivo = :email OR ip_origen = :ip)
    ");
    $count->execute(['email' => $email, 'ip' => obtenerIpCliente()]);
    if ((int) $count->fetchColumn() >= max(1, (int) ($max ?: 5))) {
        registrarAuditoria($pdo, 'seguridad', 'login_limitado', $email, $email, 'Límite de intentos.', 'DENEGADO');
        jsonError('Demasiados intentos. Vuelve a intentarlo en 15 minutos.', 429);
    }

    $stmt = $pdo->prepare('SELECT id_usuario, password_hash FROM usuario WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $account = $stmt->fetch();
    $hash = $account['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    if (!password_verify($password, $hash) || !$account || strlen($password) > 72 || str_contains($password, "\0")) {
        registrarAuditoria($pdo, 'seguridad', 'login_fallido', $email, $email, 'Credenciales inválidas.', 'DENEGADO');
        jsonError('Correo o contraseña incorrectos.', 401);
    }

    $id = (int) $account['id_usuario'];
    $user = accountAccess($pdo, $id);
    if (!accountEnabled($user)) {
        registrarAuditoria($pdo, 'seguridad', 'login_fallido', $email, $email, 'Cuenta no habilitada.', 'DENEGADO', $id);
        jsonError('La cuenta no está habilitada.', 403);
    }
    startAppSession();
    if (!session_regenerate_id(true)) {
        jsonError('No se pudo iniciar la sesión.', 500);
    }
    registrarAuditoria($pdo, 'seguridad', 'login_exitoso', $user['nombre_completo'] ?? $email, $email, 'Inicio de sesión.', 'OK', $id);
    $session = accountSessionData($user);
    $_SESSION = $session + ['ultima_actividad' => time()];
    jsonSuccess($session + ['csrf_token' => getCsrfToken()], 'Sesión iniciada.');
} catch (Throwable $error) {
    authFailure($error);
}
