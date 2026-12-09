<?php

require_once __DIR__ . '/../helpers/reclutador.php';

atenderReclutador(['GET', 'POST'], function (PDO $pdo, array $sesion, string $metodo, array $input) {
    $oferta = postulanteId($input['id_oferta_laboral'] ?? null);
    ofertaAsignada($pdo, $sesion, $oferta);
    $id = isset($input['id_postulante']) ? postulanteId($input['id_postulante']) : null;
    $soloPostulados = ($input['ambito'] ?? '') === 'postulados';
    $rows = candidatosOferta($pdo, $oferta, $soloPostulados, $id);
    if ($id !== null && !$rows) {
        jsonError('Candidato no disponible para esta oferta.', 404);
    }
    if ($metodo === 'POST') {
        $ids = array_column($rows, 'id_postulante');
        sort($ids, SORT_NUMERIC);
        foreach ($ids as $candidato) {
            bloquearPostulante($pdo, $candidato);
        }
        ofertaAsignada($pdo, $sesion, $oferta, true);
        $contexto = contextoMatching($pdo, $oferta);
        $resultados = [];
        foreach ($ids as $candidato) {
            $resultados[] = evaluarCoincidencia($pdo, $oferta, $candidato, $contexto);
        }
        return $resultados;
    }
    foreach ($rows as &$row) {
        $row += detallesEvaluacion($pdo, $row);
        if ($id === null) {
            continue;
        }
        $historial = postulanteQuery($pdo, 'SELECT e.id_evaluacion_ia, e.puntaje_matching, e.clasificacion,
                e.justificacion_semantica, e.modelo_ia_utilizado, e.fecha_evaluacion
            FROM evaluacion_ia AS e INNER JOIN coincidencia AS c ON c.id_coincidencia = e.id_coincidencia
            WHERE c.id_oferta_laboral = ? AND c.id_postulante = ? ORDER BY e.id_evaluacion_ia DESC',
            [$oferta, $id])->fetchAll();
        foreach ($historial as &$version) {
            $version += detallesEvaluacion($pdo, $version);
        }
        $row['historial'] = $historial;
    }
    return $rows;
});
