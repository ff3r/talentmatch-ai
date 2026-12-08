<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/response.php';

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = strtolower($_SERVER['HTTPS'] ?? '');
    session_name('talentmatch_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https !== '' && $https !== 'off' && $https !== '0',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start([
        'use_cookies' => 1,
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'gc_maxlifetime' => 480 * 60,
    ])) {
        jsonError('No se pudo iniciar la sesión.', 500);
    }
}

function destroyAppSession(): void
{
    startAppSession();
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);
    $_SESSION = [];
    session_destroy();
}

function accountAccess(PDO $pdo, int $idUsuario): ?array
{
    $stmt = $pdo->prepare("
        SELECT
            u.id_usuario,
            u.email,
            u.nombre_completo,
            u.estado,
            LOWER(r.nombre) AS rol,
            e.id_empresa,
            e.suspendida,
            rec.id_reclutador,
            rec.numero_documento AS documento_reclutador,
            p.id_postulante,
            ps.valor AS session_timeout_min
        FROM usuario AS u
        INNER JOIN rol AS r ON r.id_rol = u.id_rol
        LEFT JOIN reclutador AS rec ON rec.id_usuario = u.id_usuario
            AND r.nombre = 'Reclutador'
        LEFT JOIN empresa AS e ON (r.nombre = 'Empresa' AND e.id_usuario = u.id_usuario)
            OR (r.nombre = 'Reclutador' AND e.id_empresa = rec.id_empresa)
        LEFT JOIN postulante AS p ON p.id_usuario = u.id_usuario
            AND r.nombre = 'Postulante'
        LEFT JOIN parametro_sistema AS ps ON ps.clave = 'session_timeout_min'
        WHERE u.id_usuario = :id_usuario
    ");
    $stmt->execute(['id_usuario' => $idUsuario]);
    return $stmt->fetch() ?: null;
}

function accountEnabled(?array $user): bool
{
    if (!$user || $user['estado'] !== 'activo' || (int) $user['suspendida'] !== 0) {
        return false;
    }
    return match ($user['rol']) {
        'empresa' => $user['id_empresa'] !== null,
        'reclutador' => $user['id_empresa'] !== null && $user['id_reclutador'] !== null
            && $user['documento_reclutador'] !== null,
        'postulante' => $user['id_postulante'] !== null,
        'administrador' => true,
        default => false,
    };
}

function accountSessionData(array $user): array
{
    $usuario = [
        'id_usuario' => (int) $user['id_usuario'],
        'email' => $user['email'],
        'nombre_completo' => $user['nombre_completo'],
        'rol' => $user['rol'],
    ];
    $perfil = [
        'id_empresa' => $user['id_empresa'] === null ? null : (int) $user['id_empresa'],
        'id_reclutador' => $user['id_reclutador'] === null ? null : (int) $user['id_reclutador'],
        'id_postulante' => $user['id_postulante'] === null ? null : (int) $user['id_postulante'],
    ];

    return ['usuario' => $usuario, 'perfil' => $perfil];
}

function requireAuth(): array
{
    setApiHeaders();
    startAppSession();

    $idUsuario = $_SESSION['usuario']['id_usuario'] ?? null;
    $ultimaActividad = $_SESSION['ultima_actividad'] ?? null;
    if (!is_int($idUsuario) || $idUsuario < 1 || !is_int($ultimaActividad)) {
        jsonError('Necesitas iniciar sesión.', 401);
    }

    try {
        $user = accountAccess(Database::getConnection(), $idUsuario);
    } catch (Throwable $e) {
        error_log('Validación de sesión: ' . $e->getMessage());
        jsonError('No se pudo validar la sesión.', 500);
    }

    $timeout = filter_var($user['session_timeout_min'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 480],
    ]);
    $now = time();
    if ($now - $ultimaActividad >= ($timeout === false ? 60 : $timeout) * 60) {
        destroyAppSession();
        jsonError('La sesión venció por inactividad.', 401);
    }

    if (!accountEnabled($user)) {
        destroyAppSession();
        jsonError('La cuenta no está habilitada.', 403);
    }

    $session = accountSessionData($user);
    $_SESSION = array_merge($_SESSION, $session, ['ultima_actividad' => $now]);
    return $session;
}

function requireRole(array $roles): array
{
    $session = requireAuth();
    if (!in_array($session['usuario']['rol'], $roles, true)) {
        jsonError('Tu cuenta no tiene permiso para esta operación.', 403);
    }

    return $session;
}
