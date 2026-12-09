<?php
// endpoint de verificacion y gestion b2b de empresas para el administrador

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/audit.php';

require_once __DIR__ . '/../helpers/auth-input.php';

$session = requireRole(['administrador']);
requireCsrf();

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();

    if ($method === 'GET') {
        $estado = authText($_GET, 'estado', 30, false);
        $q = authText($_GET, 'q', 150, false);

        $where = [];
        $params = [];

        if ($estado === 'suspendida') {
            $where[] = 'e.suspendida = 1';
        } elseif (in_array($estado, ['pendiente', 'verificada'], true)) {
            $where[] = "e.estado_verificacion = :estado";
            $params[':estado'] = $estado;
        }

        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = "(e.razon_social LIKE :q1 OR e.ruc LIKE :q2 OR u.email LIKE :q3)";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sqlWhere = count($where) > 0 ? ('WHERE ' . implode(' AND ', $where)) : '';

        $stmt = $pdo->prepare("
            SELECT
                e.id_empresa,
                e.id_usuario,
                e.ruc,
                e.razon_social,
                e.sector_industrial,
                e.ubicacion_sede,
                e.sitio_web,
                e.estado_verificacion, e.suspendida, e.observacion_verificacion, e.fecha_verificacion,
                e.id_usuario_verificador, verificador.nombre_completo AS verificador,
                e.created_at,
                u.email,
                u.telefono,
                u.estado AS estado_usuario,
                (SELECT COUNT(*) FROM reclutador r WHERE r.id_empresa = e.id_empresa) AS total_reclutadores,
                (SELECT COUNT(*) FROM oferta_laboral o WHERE o.id_empresa = e.id_empresa) AS total_ofertas
            FROM empresa e
            INNER JOIN usuario u ON e.id_usuario = u.id_usuario
            LEFT JOIN usuario AS verificador ON verificador.id_usuario = e.id_usuario_verificador
            $sqlWhere
            ORDER BY FIELD(e.estado_verificacion, 'pendiente', 'verificada'), e.id_empresa DESC
        ");
        $stmt->execute($params);
        $empresas = $stmt->fetchAll();

        // cargar reclutadores asociados para inspeccion
        $recStmt = $pdo->prepare("
            SELECT u.nombre_completo, u.email, r.cargo_empresa, u.estado
            FROM reclutador r
            INNER JOIN usuario u ON r.id_usuario = u.id_usuario
            WHERE r.id_empresa = :id_empresa
            ORDER BY r.id_reclutador ASC
        ");
        foreach ($empresas as &$emp) {
            $recStmt->execute([':id_empresa' => $emp['id_empresa']]);
            $emp['reclutadores'] = $recStmt->fetchAll();
        }

        jsonSuccess($empresas, 'Empresas obtenidas correctamente');
    }

    if ($method === 'PATCH') {
        $input = getJsonInput();
        $idEmpresa = (int)($input['id_empresa'] ?? 0);
        $verificacion = $input['estado_verificacion'] ?? null;
        $suspendida = $input['suspendida'] ?? null;
        $motivo = authText($input, 'motivo', 1000, false);
        $actor = $session['usuario'];

        if ($idEmpresa <= 0 || ($verificacion === null) === ($suspendida === null)
            || ($verificacion !== null && !in_array($verificacion, ['pendiente', 'verificada'], true))
            || ($suspendida !== null && !in_array($suspendida, [0, 1, true, false], true))) {
            jsonError('Indica una operación válida de verificación o suspensión.', 400);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT id_usuario, razon_social, estado_verificacion, suspendida
            FROM empresa WHERE id_empresa = ? FOR UPDATE');
        $stmt->execute([$idEmpresa]);
        $empresa = $stmt->fetch();
        if (!$empresa) {
            jsonError('Empresa no encontrada.', 404);
        }

        if ($verificacion !== null) {
            $observacion = array_key_exists('observacion_verificacion', $input)
                ? authText($input, 'observacion_verificacion', 1000, false) : $motivo;
            $stmt = $pdo->prepare('UPDATE empresa SET estado_verificacion = ?, observacion_verificacion = ?,
                fecha_verificacion = UTC_TIMESTAMP(), id_usuario_verificador = ? WHERE id_empresa = ?');
            $stmt->execute([$verificacion, $observacion === '' ? null : $observacion, $actor['id_usuario'], $idEmpresa]);
            $accion = 'Revisión de RUC';
            $detalle = 'Verificación: ' . $empresa['estado_verificacion'] . ' → ' . $verificacion . '. ' . $observacion;
        } else {
            $stmt = $pdo->prepare('UPDATE empresa SET suspendida = ? WHERE id_empresa = ?');
            $stmt->execute([(int) $suspendida, $idEmpresa]);
            $stmt = $pdo->prepare('UPDATE usuario SET estado = ? WHERE id_usuario = ?');
            $stmt->execute([$suspendida ? 'inactivo' : 'activo', $empresa['id_usuario']]);
            $accion = $suspendida ? 'Suspensión de Empresa' : 'Reactivación de Empresa';
            $detalle = $motivo ?: $accion;
        }
        registrarAuditoria($pdo, 'empresa', $accion, $actor['nombre_completo'] ?? $actor['email'],
            $empresa['razon_social'], $detalle, 'OK', $actor['id_usuario']);

        $pdo->commit();
        jsonSuccess(['id_empresa' => $idEmpresa, 'estado_verificacion' => $verificacion ?? $empresa['estado_verificacion'],
            'suspendida' => (int) ($suspendida ?? $empresa['suspendida'])], 'Empresa actualizada.');
    }

    jsonError('Método HTTP no soportado', 405);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Administración: ' . $e->getMessage());
    jsonError('Error al gestionar empresas', 500);
}
