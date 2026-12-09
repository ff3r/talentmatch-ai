<?php
// endpoint de resumen del panel administrador: kpis, distribucion y auditoria

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

require_once __DIR__ . '/../helpers/auth-input.php';

requireRole(['administrador']);
requireCsrf();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Método no permitido. Utilice GET', 405);
}

try {
    $pdo = Database::getConnection();

    // kpis de empresas por estado de verificacion
    $empStats = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN estado_verificacion = 'verificada' THEN 1 ELSE 0 END) AS verificadas,
            SUM(CASE WHEN estado_verificacion = 'pendiente' THEN 1 ELSE 0 END) AS pendientes,
            SUM(CASE WHEN e.suspendida = 1 THEN 1 ELSE 0 END) AS suspendidas
        FROM empresa AS e
    ")->fetch();

    // kpis de cuentas excluyendo administradores
    $usrStats = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN u.estado = 'activo' THEN 1 ELSE 0 END) AS activos,
            SUM(CASE WHEN u.estado = 'inactivo' THEN 1 ELSE 0 END) AS suspendidos,
            SUM(CASE WHEN u.estado = 'pendiente' THEN 1 ELSE 0 END) AS pendientes
        FROM usuario u
        INNER JOIN rol r ON u.id_rol = r.id_rol
        WHERE LOWER(r.nombre) <> 'administrador'
    ")->fetch();

    // distribucion de roles de negocio
    $rolesRows = $pdo->query("
        SELECT LOWER(r.nombre) AS rol, COUNT(*) AS cantidad
        FROM usuario u
        INNER JOIN rol r ON u.id_rol = r.id_rol
        WHERE LOWER(r.nombre) <> 'administrador'
        GROUP BY r.nombre
    ")->fetchAll();

    $distribucion = [
        'postulante' => 0,
        'empresa'    => 0,
        'reclutador' => 0
    ];
    foreach ($rolesRows as $row) {
        if (isset($distribucion[$row['rol']])) {
            $distribucion[$row['rol']] = (int)$row['cantidad'];
        }
    }

    // ofertas y postulaciones
    $ofStats = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN estado = 'activa' THEN 1 ELSE 0 END) AS activas,
            SUM(CASE WHEN estado = 'cerrada' THEN 1 ELSE 0 END) AS cerradas
        FROM oferta_laboral
    ")->fetch();

    $postTotal = (int)$pdo->query("SELECT COUNT(*) FROM postulacion")->fetchColumn();
    $matchAvg = $pdo->query("SELECT ROUND(AVG(puntaje_matching), 1) FROM coincidencia AS c INNER JOIN evaluacion_ia AS v ON v.id_evaluacion_ia = c.id_evaluacion_vigente")->fetchColumn();

    // terminos de catalogo pendientes de curacion
    $catPendientes = (int)$pdo->query("SELECT COUNT(*) FROM catalogo_item WHERE estado = 'pendiente_revision'")->fetchColumn();

    // intentos fallidos en auditoria de seguridad
    $loginFallidos = (int)$pdo->query("SELECT COUNT(*) FROM auditoria_evento WHERE categoria = 'seguridad' AND resultado = 'DENEGADO'")->fetchColumn();

    // eventos recientes de auditoria
    $categoria = authText($_GET, 'categoria', 30, false);
    if ($categoria !== '' && $categoria !== 'all') {
        $evStmt = $pdo->prepare("
            SELECT id_evento, categoria, accion, actor_nombre, entidad_objetivo, detalle, ip_origen, resultado, created_at
            FROM auditoria_evento
            WHERE categoria = :cat
            ORDER BY id_evento DESC
            LIMIT 30
        ");
        $evStmt->execute([':cat' => $categoria]);
    } else {
        $evStmt = $pdo->query("
            SELECT id_evento, categoria, accion, actor_nombre, entidad_objetivo, detalle, ip_origen, resultado, created_at
            FROM auditoria_evento
            ORDER BY id_evento DESC
            LIMIT 30
        ");
    }
    $eventos = $evStmt->fetchAll();

    jsonSuccess([
        'kpis' => [
            'empresas_total'       => (int)($empStats['total'] ?? 0),
            'empresas_verificadas' => (int)($empStats['verificadas'] ?? 0),
            'empresas_pendientes'  => (int)($empStats['pendientes'] ?? 0),
            'empresas_suspendidas' => (int)($empStats['suspendidas'] ?? 0),
            'usuarios_total'       => (int)($usrStats['total'] ?? 0),
            'usuarios_activos'     => (int)($usrStats['activos'] ?? 0),
            'usuarios_suspendidos' => (int)($usrStats['suspendidos'] ?? 0),
            'ofertas_total'        => (int)($ofStats['total'] ?? 0),
            'ofertas_activas'      => (int)($ofStats['activas'] ?? 0),
            'ofertas_cerradas'     => (int)($ofStats['cerradas'] ?? 0),
            'postulaciones_total'  => $postTotal,
            'match_promedio'       => $matchAvg !== null ? (float)$matchAvg : 0.0,
            'catalogos_pendientes' => $catPendientes,
            'login_fallidos'       => $loginFallidos
        ],
        'distribucion' => $distribucion,
        'eventos'      => $eventos
    ], 'Resumen administrativo obtenido');

} catch (Throwable $e) {
    error_log('Administración: ' . $e->getMessage());
    jsonError('Error al consultar métricas administrativas', 500);
}
