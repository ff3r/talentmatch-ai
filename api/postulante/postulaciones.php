<?php

require_once __DIR__ . '/../helpers/ofertas-postulante.php';
require_once __DIR__ . '/../helpers/postulaciones.php';
require_once __DIR__ . '/../services/matching.php';

$session = requireRole(['postulante']);
$id = $session['perfil']['id_postulante'];
$user = $session['usuario']['id_usuario'];
requireCsrf();
$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = Database::getConnection();
    if ($method === 'GET') {
        $app = isset($_GET['id']) ? postulanteId($_GET['id']) : null;
        $rows = listarPostulaciones($pdo, $id, $app);
        if ($app === null) {
            jsonSuccess($rows);
        }
        $row = $rows[0] ?? null;
        if (!$row) {
            jsonError('Postulación no encontrada.', 404);
        }
        $row['historial'] = postulanteQuery($pdo, "
            SELECT estado_anterior, estado_nuevo, nota, fecha_evento
            FROM historial_postulacion WHERE id_postulacion = ? AND visible_postulante = 1
            ORDER BY fecha_evento, id_historial
        ", [$app])->fetchAll();
        $row['entrevistas'] = postulanteQuery($pdo, "
            SELECT id_entrevista, fecha_hora, enlace, mensaje, estado
            FROM entrevista WHERE id_postulacion = ? ORDER BY fecha_hora
        ", [$app])->fetchAll();
        $row['mensajes'] = postulanteQuery($pdo, "
            SELECT id_mensaje, asunto, contenido, fecha_envio
            FROM mensaje_seleccion WHERE id_postulacion = ? AND id_destinatario = ? AND estado = 'enviado'
            ORDER BY fecha_envio DESC, id_mensaje DESC
        ", [$app, $user])->fetchAll();
        jsonSuccess($row);
    }
    if (!in_array($method, ['POST', 'PATCH'], true)) {
        jsonError('Método no permitido.', 405);
    }
    $input = getJsonInput();
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();
    bloquearPostulante($pdo, $id);
    if ($method === 'POST') {
        $oferta = postulanteId($input['id_oferta_laboral'] ?? null);
        $exists = postulanteQuery($pdo, 'SELECT id_postulacion FROM postulacion WHERE id_oferta_laboral = ? AND id_postulante = ?', [$oferta, $id])->fetchColumn();
        if ($exists) {
            jsonError('Ya registraste una postulación a esta oferta.', 409);
        }
        $available = postulanteQuery($pdo, '
            SELECT o.id_oferta_laboral FROM oferta_laboral AS o
            INNER JOIN empresa AS e ON e.id_empresa = o.id_empresa
            WHERE o.id_oferta_laboral = ? AND ' . OFERTA_DISPONIBLE . ' FOR UPDATE', [$oferta])->fetchColumn();
        if (!$available) {
            jsonError('La oferta no está disponible para postular.', 400);
        }
        $cv = postulanteQuery($pdo, 'SELECT id_curriculum, ruta_archivo FROM curriculum WHERE id_postulante = ? AND es_actual = 1', [$id])->fetch();
        if (!$cv || cvFile($cv['ruta_archivo']) === null) {
            jsonError('Carga un CV en PDF desde tu perfil antes de postular.', 422);
        }
        if (isset($input['id_curriculum_esperado']) && postulanteId($input['id_curriculum_esperado']) !== $cv['id_curriculum']) {
            jsonError('Tu CV vigente cambió. Vuelve a abrir el formulario para revisar el archivo.', 409);
        }
        $monto = postulanteMonto($input, 'pretension_salarial');
        $moneda = postulanteMoneda($input, 'moneda_pretension', $monto);
        $disponibilidad = authText($input, 'disponibilidad', 100, false);
        $mensaje = authText($input, 'mensaje', 10000, false);
        $codigo = 'POST-' . strtoupper(bin2hex(random_bytes(8)));
        postulanteQuery($pdo, "
            INSERT INTO postulacion (id_oferta_laboral, id_postulante, id_curriculum, codigo_postulacion,
                pretension_salarial, moneda_pretension, disponibilidad, mensaje)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ", [$oferta, $id, $cv['id_curriculum'], $codigo, $monto, $moneda, $disponibilidad ?: null, $mensaje ?: null]);
        $app = (int) $pdo->lastInsertId();
        $evaluacion = evaluarCoincidencia($pdo, $oferta, $id, contextoMatching($pdo, $oferta));
        $anterior = null;
        $estado = 'enviada';
    } else {
        $app = postulanteId($_GET['id'] ?? $input['id_postulacion'] ?? null);
        $anterior = postulanteQuery($pdo, '
            SELECT estado FROM postulacion WHERE id_postulacion = ? AND id_postulante = ? FOR UPDATE
        ', [$app, $id])->fetchColumn();
        if (!$anterior) {
            jsonError('Postulación no encontrada.', 404);
        }
        if (in_array($anterior, ['contratado', 'descartado', 'retirada'], true)) {
            jsonError('La postulación ya está cerrada.', 409);
        }
        $estado = 'retirada';
        postulanteQuery($pdo, "UPDATE postulacion SET estado = 'retirada' WHERE id_postulacion = ?", [$app]);
    }
    postulanteQuery($pdo, "
        INSERT INTO historial_postulacion (id_postulacion, id_usuario_actor, estado_anterior, estado_nuevo, visible_postulante)
        VALUES (?, ?, ?, ?, 1)
    ", [$app, $user, $anterior, $estado]);
    $pdo->commit();
    $resultado = ['id_postulacion' => $app, 'estado' => $estado];
    if (isset($evaluacion)) {
        $resultado['evaluacion'] = $evaluacion;
    }
    jsonSuccess($resultado, $method === 'POST' ? 'Postulación enviada.' : 'Postulación retirada.', $method === 'POST' ? 201 : 200);
} catch (Throwable $error) {
    postulanteError($error, $pdo ?? null);
}
