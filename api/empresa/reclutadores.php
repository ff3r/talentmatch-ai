<?php

require_once __DIR__ . '/../helpers/auth-input.php';

$session = requireRole(['empresa']);
requireCsrf();
$idEmpresa = $session['perfil']['id_empresa'];

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();

    if ($method === 'GET') {
        $stmt = $pdo->prepare("
            SELECT
                r.id_reclutador,
                r.id_empresa,
                r.numero_documento,
                r.cargo_empresa,
                r.area_departamento,
                u.id_usuario,
                u.email,
                u.nombre_completo,
                u.estado,
                u.created_at,
                (SELECT COUNT(*)
                    FROM oferta_reclutador AS asignacion
                    INNER JOIN oferta_laboral AS o ON o.id_oferta_laboral = asignacion.id_oferta_laboral
                    WHERE asignacion.id_reclutador = r.id_reclutador AND o.estado = 'activa') AS ofertas_activas
            FROM reclutador r
            INNER JOIN usuario u ON r.id_usuario = u.id_usuario
            WHERE r.id_empresa = :id_empresa
            ORDER BY u.id_usuario DESC
        ");
        $stmt->execute([':id_empresa' => $idEmpresa]);
        $reclutadores = $stmt->fetchAll();

        jsonSuccess($reclutadores, 'Equipo de reclutadores obtenido con éxito');
    }

    if ($method === 'POST') {
        $input = getJsonInput();
        $nombre = authText($input, 'nombre', 150);
        $email = authEmail($input);
        $cargo = authText($input + ['cargo' => 'Reclutador'], 'cargo', 100);
        $token = bin2hex(random_bytes(16));

        $tempHash = password_hash(bin2hex(random_bytes(8)), PASSWORD_BCRYPT);

        $pdo->beginTransaction();

        $insUser = $pdo->prepare("
            INSERT INTO usuario (id_rol, email, password_hash, nombre_completo, estado, token_activacion, token_expira_at)
            VALUES (2, :email, :hash, :nombre, 'pendiente', :token, UTC_TIMESTAMP() + INTERVAL 48 HOUR)
        ");
        $insUser->execute([
            ':email'  => $email,
            ':hash'   => $tempHash,
            ':nombre' => $nombre,
            ':token'  => $token
        ]);
        $idUsuario = (int)$pdo->lastInsertId();

        $insRec = $pdo->prepare("
            INSERT INTO reclutador (id_usuario, id_empresa, numero_documento, cargo_empresa, area_departamento)
            VALUES (:id_usuario, :id_empresa, NULL, :cargo, 'Recursos Humanos y Atracción de Talento')
        ");
        $insRec->execute([
            ':id_usuario' => $idUsuario,
            ':id_empresa' => $idEmpresa,
            ':cargo'      => $cargo
        ]);
        $idReclutador = (int)$pdo->lastInsertId();

        $empresa = $pdo->prepare('SELECT razon_social FROM empresa WHERE id_empresa = :id');
        $empresa->execute(['id' => $idEmpresa]);
        $razon = $empresa->fetchColumn();
        $pdo->commit();

        jsonSuccess([
            'id_usuario'       => $idUsuario,
            'id_reclutador'    => $idReclutador,
            'nombre'           => $nombre,
            'email'            => $email,
            'estado'           => 'pendiente',
            'empresa'          => $razon,
            'link_activacion'  => "auth/activar-cuenta.html?token={$token}&email=" . urlencode($email) . "&empresa=" . urlencode($razon)
        ], 'Invitación de reclutador registrada exitosamente en la base de datos', 201);
    }

    if ($method === 'PATCH') {
        $input = getJsonInput();
        $idUsuario = isset($input['id_usuario']) ? (int)$input['id_usuario'] : 0;
        $nuevoEstado = trim($input['estado'] ?? '');

        if (!$idUsuario || !in_array($nuevoEstado, ['activo', 'inactivo'])) {
            jsonError('ID de usuario y nuevo estado válido (activo/inactivo) son requeridos', 400);
        }

        $stmt = $pdo->prepare("
            UPDATE usuario AS u
            INNER JOIN reclutador AS r ON r.id_usuario = u.id_usuario
            SET u.estado = :estado, u.token_activacion = NULL, u.token_expira_at = NULL
            WHERE u.id_usuario = :id AND r.id_empresa = :empresa
                AND (:destino = 'inactivo' OR r.numero_documento IS NOT NULL)
        ");
        $stmt->execute([
            ':estado' => $nuevoEstado,
            ':id'     => $idUsuario,
            ':empresa' => $idEmpresa,
            ':destino' => $nuevoEstado
        ]);

        if ($stmt->rowCount() === 0) {
            jsonError('El reclutador no está disponible para este cambio.', 409);
        }
        jsonSuccess([
            'id_usuario' => $idUsuario,
            'nuevo_estado' => $nuevoEstado
        ], "Estado del reclutador actualizado a '{$nuevoEstado}'");
    }

    jsonError('Método HTTP no soportado', 405);

} catch (Throwable $error) {
    authFailure($error, $pdo ?? null);
}
