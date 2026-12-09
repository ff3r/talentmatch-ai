<?php

require_once __DIR__ . '/../helpers/reclutador.php';

atenderReclutador(['GET', 'PATCH'], function (PDO $pdo, array $sesion, string $metodo, array $input) {
    if ($metodo === 'GET' && !isset($input['id']) && !isset($input['id_postulacion'])) {
        $oferta = postulanteId($input['id_oferta_laboral'] ?? null);
        ofertaAsignada($pdo, $sesion, $oferta);
        return candidatosOferta($pdo, $oferta, true);
    }
    $app = postulacionAsignada($pdo, $sesion, $input, $metodo === 'PATCH');
    if ($metodo === 'GET') {
        $app['historial'] = postulanteQuery($pdo, 'SELECT h.estado_anterior, h.estado_nuevo, h.nota, h.visible_postulante,
                h.fecha_evento, u.nombre_completo AS actor
            FROM historial_postulacion AS h LEFT JOIN usuario AS u ON u.id_usuario = h.id_usuario_actor
            WHERE h.id_postulacion = ? ORDER BY h.fecha_evento, h.id_historial', [$app['id_postulacion']])->fetchAll();
        return $app;
    }
    $estado = $input['estado'] ?? '';
    if (!in_array($estado, ETAPAS_SELECCION, true)) {
        jsonError('Etapa no válida.', 422);
    }
    $visible = $input['visible_postulante'] ?? false;
    if (!in_array($visible, [false, true, 0, 1], true)) {
        jsonError('Visibilidad no válida.', 422);
    }
    cambiarEtapa($pdo, $app, $sesion['usuario']['id_usuario'], $estado, authText($input, 'nota', 5000, false), (bool) $visible);
    return ['id_postulacion'=>$app['id_postulacion'], 'estado'=>$estado];
});
