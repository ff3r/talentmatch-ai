<?php

require_once __DIR__ . '/../helpers/empresa.php';

$session = requireRole(['empresa']);
requireCsrf();
$idEmpresa = $session['perfil']['id_empresa'];

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();

    if ($method === 'GET') {
        $id = isset($_GET['id']) ? empresaInt($_GET['id']) : null;
        $stmt = $pdo->prepare("
            SELECT
                r.id_reclutador,
                r.id_empresa,
                r.numero_documento,
                r.cargo_empresa,
                r.area_departamento,
                u.id_usuario,
                u.email, u.nombres, u.apellidos,
                u.nombre_completo,
                u.estado,
                u.created_at,
                (SELECT COUNT(*)
                    FROM oferta_reclutador AS asignacion
                    INNER JOIN oferta_laboral AS o ON o.id_oferta_laboral = asignacion.id_oferta_laboral
                    WHERE asignacion.id_reclutador = r.id_reclutador AND o.estado = 'activa') AS ofertas_activas,
                (SELECT COUNT(*) FROM oferta_reclutador AS a INNER JOIN postulacion AS p
                    ON p.id_oferta_laboral = a.id_oferta_laboral WHERE a.id_reclutador = r.id_reclutador
                    AND p.estado IN ('enviada', 'en_revision', 'preseleccionado', 'entrevista')) AS en_proceso
            FROM reclutador r
            INNER JOIN usuario u ON r.id_usuario = u.id_usuario
            WHERE r.id_empresa = :id_empresa
            " . ($id === null ? '' : ' AND r.id_reclutador = :id') . "
            ORDER BY u.id_usuario DESC
        ");
        $stmt->execute(['id_empresa' => $idEmpresa] + ($id === null ? [] : ['id' => $id]));
        $reclutadores = $stmt->fetchAll();

        if ($id !== null) {
            $rec = $reclutadores[0] ?? null;
            if (!$rec) {
                jsonError('Reclutador no encontrado.', 404);
            }
            $rec['ofertas'] = empresaQuery($pdo, "
                SELECT o.id_oferta_laboral, o.titulo_puesto, o.estado, o.modalidad, o.ubicacion,
                    (SELECT COUNT(*) FROM postulacion AS p WHERE p.id_oferta_laboral = o.id_oferta_laboral) AS postulaciones
                FROM oferta_reclutador AS a
                INNER JOIN oferta_laboral AS o ON o.id_oferta_laboral = a.id_oferta_laboral
                WHERE a.id_reclutador = ? AND a.id_empresa = ?
                ORDER BY o.fecha_creacion DESC
            ", [$id, $idEmpresa])->fetchAll();
            $rec['entrevistas'] = empresaQuery($pdo, "
                SELECT COUNT(*) FROM entrevista AS i
                INNER JOIN postulacion AS p ON p.id_postulacion = i.id_postulacion
                INNER JOIN oferta_laboral AS o ON o.id_oferta_laboral = p.id_oferta_laboral
                WHERE i.id_reclutador = ? AND o.id_empresa = ? AND i.estado = 'programada'
            ", [$id, $idEmpresa])->fetchColumn();
            jsonSuccess($rec);
        }
        jsonSuccess($reclutadores, 'Equipo de reclutadores obtenido con éxito');
    }

    if ($method === 'POST') {
        $input = getJsonInput();
        $nombres = authText($input, 'nombres', 100);
        $apellidos = authText($input, 'apellidos', 100);
        $nombre = $nombres . ' ' . $apellidos;
        if (mb_strlen($nombre) > 150) {
            jsonError('El nombre completo debe tener como máximo 150 caracteres.', 422);
        }
        $email = authEmail($input);
        $cargo = authText($input + ['cargo' => 'Reclutador'], 'cargo', 100);
        $token = bin2hex(random_bytes(16));

        $tempHash = password_hash(bin2hex(random_bytes(8)), PASSWORD_BCRYPT);

        $pdo->beginTransaction();

        $insUser = $pdo->prepare("
            INSERT INTO usuario (id_rol, email, password_hash, nombre_completo, nombres, apellidos, estado, token_activacion, token_expira_at)
            VALUES (2, :email, :hash, :nombre, :nombres, :apellidos, 'pendiente', :token, UTC_TIMESTAMP() + INTERVAL 48 HOUR)
        ");
        $insUser->execute([
            ':email'  => $email,
            ':hash'   => $tempHash,
            ':nombre' => $nombre,
            ':nombres' => $nombres,
            ':apellidos' => $apellidos,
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

    if ($method === 'PUT') {
        $input = getJsonInput();
        $id = empresaInt($_GET['id'] ?? null);
        $cargo = authText($input, 'cargo_empresa', 100);
        $area = authText($input, 'area_departamento', 100, false);
        $rec = empresaQuery($pdo, '
            SELECT id_reclutador FROM reclutador WHERE id_reclutador = ? AND id_empresa = ?
        ', [$id, $idEmpresa])->fetchColumn();
        if (!$rec) {
            jsonError('Reclutador no encontrado.', 404);
        }
        empresaQuery($pdo, '
            UPDATE reclutador SET cargo_empresa = ?, area_departamento = ?
            WHERE id_reclutador = ? AND id_empresa = ?
        ', [$cargo, $area ?: null, $id, $idEmpresa]);
        jsonSuccess(null, 'Perfil de reclutador actualizado.');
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
