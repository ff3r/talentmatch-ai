<?php
// endpoint de soporte puntual de cuentas de negocio por correo o dni
// no lista administradores ni permite cambios de rol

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
        $q = authText($_GET, 'q', 150, false);
        $soloSuspendidas = isset($_GET['solo_suspendidas']) && $_GET['solo_suspendidas'] === '1';

        if ($q === '' && !$soloSuspendidas) {
            jsonSuccess([], 'Ingrese un correo electrónico o documento para buscar una cuenta');
        }

        $where = ["LOWER(r.nombre) <> 'administrador'"];
        $params = [];

        if ($soloSuspendidas) {
            $where[] = "u.estado = 'inactivo'";
        }

        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = "(u.email LIKE :q1 OR u.nombre_completo LIKE :q2 OR p.numero_documento LIKE :q3 OR rec.numero_documento LIKE :q4 OR e.ruc LIKE :q5)";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        $sqlWhere = 'WHERE ' . implode(' AND ', $where);

        $stmt = $pdo->prepare("
            SELECT
                u.id_usuario,
                u.email,
                u.nombre_completo,
                u.telefono,
                u.estado,
                u.created_at,
                r.nombre AS rol_nombre,
                COALESCE(p.numero_documento, rec.numero_documento, e.ruc, '') AS documento,
                COALESCE(p.titular_profesional, rec.cargo_empresa, e.razon_social, '') AS detalle_perfil
            FROM usuario u
            INNER JOIN rol r ON u.id_rol = r.id_rol
            LEFT JOIN postulante p ON p.id_usuario = u.id_usuario
            LEFT JOIN reclutador rec ON rec.id_usuario = u.id_usuario
            LEFT JOIN empresa e ON e.id_usuario = u.id_usuario
            $sqlWhere
            ORDER BY u.id_usuario DESC
            LIMIT 25
        ");
        $stmt->execute($params);
        $cuentas = $stmt->fetchAll();

        jsonSuccess($cuentas, 'Búsqueda de cuentas completada');
    }

    if ($method === 'PATCH') {
        $input = getJsonInput();
        $idUsuario = (int)($input['id_usuario'] ?? 0);
        $nuevoEstado = authText($input, 'estado', 20);
        $motivo = authText($input, 'motivo', 1000, false);
        $actorNombre = $session['usuario']['nombre_completo'] ?? $session['usuario']['email'];

        if ($idUsuario <= 0 || !in_array($nuevoEstado, ['activo', 'inactivo'], true)) {
            jsonError('Parámetros inválidos para actualizar la cuenta', 400);
        }

        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT id_empresa FROM empresa WHERE id_usuario = ? FOR UPDATE');
        $lock->execute([$idUsuario]);

        $stmt = $pdo->prepare("
            SELECT u.id_usuario, u.email, u.nombre_completo, u.estado, r.nombre AS rol_nombre
            FROM usuario u
            INNER JOIN rol r ON u.id_rol = r.id_rol
            WHERE u.id_usuario = :id
            LIMIT 1 FOR UPDATE
        ");
        $stmt->execute([':id' => $idUsuario]);
        $user = $stmt->fetch();

        if (!$user) {
            jsonError('Cuenta no encontrada', 404);
        }

        if (strtolower($user['rol_nombre']) === 'administrador') {
            jsonError('Las cuentas administrativas no se pueden modificar desde soporte', 403);
        }

        if ($nuevoEstado === 'activo' && strtolower($user['rol_nombre']) === 'reclutador') {
            $documento = $pdo->prepare('SELECT numero_documento FROM reclutador WHERE id_usuario = :id');
            $documento->execute(['id' => $idUsuario]);
            if (!$documento->fetchColumn()) {
                jsonError('El reclutador debe activar su cuenta con la invitación.', 409);
            }
        }

        $upd = $pdo->prepare("UPDATE usuario SET estado = :estado WHERE id_usuario = :id");
        $upd->execute([':estado' => $nuevoEstado, ':id' => $idUsuario]);

        // sincronizar el acceso de la empresa con el de su cuenta
        if (strtolower($user['rol_nombre']) === 'empresa') {
            $estadoEmp = (int) ($nuevoEstado === 'inactivo');
            $updEmp = $pdo->prepare("UPDATE empresa SET suspendida = :est WHERE id_usuario = :id");
            $updEmp->execute([':est' => $estadoEmp, ':id' => $idUsuario]);
        }

        $accion = $nuevoEstado === 'inactivo' ? 'Suspensión de Cuenta' : 'Reactivación de Cuenta';
        $detalle = $motivo !== ''
            ? $motivo
            : "Cuenta {$user['email']} actualizada a estado {$nuevoEstado} desde soporte";

        registrarAuditoria($pdo, 'cuenta', $accion, $actorNombre, $user['email'], $detalle, 'OK', $session['usuario']['id_usuario']);

        $pdo->commit();

        jsonSuccess([
            'id_usuario' => $idUsuario,
            'estado'     => $nuevoEstado
        ], 'Estado de cuenta actualizado correctamente');
    }

    jsonError('Método HTTP no soportado', 405);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Administración: ' . $e->getMessage());
    jsonError('Error al gestionar cuentas', 500);
}
