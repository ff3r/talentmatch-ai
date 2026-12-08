<?php
// endpoint de verificacion y gestion b2b de empresas para el administrador

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/audit.php';

require_once __DIR__ . '/../helpers/csrf.php';

$session = requireRole(['administrador']);
requireCsrf();

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();

    if ($method === 'GET') {
        $estado = trim($_GET['estado'] ?? '');
        $q = trim($_GET['q'] ?? '');

        $where = [];
        $params = [];

        if ($estado !== '' && in_array($estado, ['pendiente', 'verificada', 'suspendida'], true)) {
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
                e.estado_verificacion,
                e.created_at,
                u.email,
                u.telefono,
                u.estado AS estado_usuario,
                (SELECT COUNT(*) FROM reclutador r WHERE r.id_empresa = e.id_empresa) AS total_reclutadores,
                (SELECT COUNT(*) FROM oferta_laboral o WHERE o.id_empresa = e.id_empresa) AS total_ofertas
            FROM empresa e
            INNER JOIN usuario u ON e.id_usuario = u.id_usuario
            $sqlWhere
            ORDER BY FIELD(e.estado_verificacion, 'pendiente', 'verificada', 'suspendida'), e.id_empresa DESC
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
        $nuevoEstado = trim($input['estado_verificacion'] ?? '');
        $motivo = trim($input['motivo'] ?? '');
        $actorNombre = $session['usuario']['nombre_completo'] ?? $session['usuario']['email'];

        if ($idEmpresa <= 0 || !in_array($nuevoEstado, ['verificada', 'suspendida', 'pendiente'], true)) {
            jsonError('Parámetros inválidos para actualizar la empresa', 400);
        }

        $empStmt = $pdo->prepare("
            SELECT e.id_empresa, e.id_usuario, e.razon_social, e.ruc, e.estado_verificacion
            FROM empresa e
            WHERE e.id_empresa = :id
            LIMIT 1
        ");
        $empStmt->execute([':id' => $idEmpresa]);
        $emp = $empStmt->fetch();

        if (!$emp) {
            jsonError('Empresa no encontrada', 404);
        }

        $estadoUsuario = $nuevoEstado === 'suspendida' ? 'inactivo' : 'activo';

        $pdo->beginTransaction();

        $updEmp = $pdo->prepare("UPDATE empresa SET estado_verificacion = :est WHERE id_empresa = :id");
        $updEmp->execute([':est' => $nuevoEstado, ':id' => $idEmpresa]);

        $updUsr = $pdo->prepare("UPDATE usuario SET estado = :est WHERE id_usuario = :id");
        $updUsr->execute([':est' => $estadoUsuario, ':id' => $emp['id_usuario']]);

        $accion = $nuevoEstado === 'verificada'
            ? 'Verificación RUC'
            : ($nuevoEstado === 'suspendida' ? 'Suspensión de Empresa' : 'Revisión de Empresa');

        $detalle = $motivo !== ''
            ? $motivo
            : "Estado de verificación actualizado de {$emp['estado_verificacion']} a {$nuevoEstado} para RUC {$emp['ruc']}";

        registrarAuditoria($pdo, 'empresa', $accion, $actorNombre, $emp['razon_social'], $detalle, 'OK', $session['usuario']['id_usuario']);

        $pdo->commit();

        jsonSuccess([
            'id_empresa'          => $idEmpresa,
            'estado_verificacion' => $nuevoEstado,
            'estado_usuario'      => $estadoUsuario
        ], 'Estado de empresa actualizado correctamente');
    }

    jsonError('Método HTTP no soportado', 405);

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonError('Error al gestionar empresas', 500, ['internal' => $e->getMessage()]);
}
