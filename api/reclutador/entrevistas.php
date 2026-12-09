<?php

require_once __DIR__ . '/../helpers/reclutador.php';

atenderReclutador(['GET', 'POST', 'PATCH'], function (PDO $pdo, array $sesion, string $metodo, array $input) {
    $app = postulacionAsignada($pdo, $sesion, $input, $metodo !== 'GET');
    $id = $app['id_postulacion'];
    if ($metodo === 'GET') {
        return postulanteQuery($pdo, 'SELECT id_entrevista, fecha_hora, enlace, mensaje, estado FROM entrevista
            WHERE id_postulacion = ? ORDER BY fecha_hora, id_entrevista', [$id])->fetchAll();
    }
    if ($metodo === 'PATCH') {
        $entrevista = postulanteId($input['id_entrevista'] ?? null);
        $estado = $input['estado'] ?? '';
        if (!in_array($estado, ['programada', 'realizada', 'cancelada'], true)) {
            jsonError('Estado de entrevista no válido.', 422);
        }
        $actual = postulanteQuery($pdo, 'SELECT estado FROM entrevista WHERE id_entrevista = ? AND id_postulacion = ? FOR UPDATE',
            [$entrevista, $id])->fetchColumn();
        if (!$actual) {
            jsonError('Entrevista no encontrada.', 404);
        }
        if ($estado === 'programada' && in_array($app['estado'], ETAPAS_CERRADAS, true)) {
            jsonError('La postulación ya está cerrada.', 409);
        }
        postulanteQuery($pdo, 'UPDATE entrevista SET estado = ? WHERE id_entrevista = ? AND id_postulacion = ?',
            [$estado, $entrevista, $id]);
    } else {
        if (in_array($app['estado'], ETAPAS_CERRADAS, true)) {
            jsonError('La postulación ya está cerrada.', 409);
        }
        $valor = authText($input, 'fecha_hora', 19);
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $valor, new DateTimeZone('UTC'));
        if (!$fecha || $fecha->format('Y-m-d H:i:s') !== $valor || $fecha->getTimestamp() <= time()) {
            jsonError('Selecciona una fecha y hora futuras.', 422);
        }
        $enlace = postulanteUrl($input, 'enlace', 500);
        $mensaje = authText($input, 'mensaje', 10000, false);
        postulanteQuery($pdo, 'INSERT INTO entrevista (id_postulacion, id_reclutador, fecha_hora, enlace, mensaje)
            VALUES (?, ?, ?, ?, ?)', [$id, $sesion['perfil']['id_reclutador'], $valor, $enlace, $mensaje]);
        $entrevista = (int) $pdo->lastInsertId();
        $estado = 'programada';
    }
    if ($estado === 'programada' && $app['estado'] !== 'entrevista') {
        cambiarEtapa($pdo, $app, $sesion['usuario']['id_usuario'], 'entrevista', 'Se programó una entrevista.', true);
    }
    return ['id_entrevista'=>$entrevista, 'estado'=>$estado];
});
