<?php

require_once __DIR__ . '/../helpers/reclutador.php';

atenderReclutador(['GET'], function (PDO $pdo, array $sesion) {
    $args = [$sesion['perfil']['id_empresa'], $sesion['perfil']['id_reclutador']];
    $scope = ' FROM oferta_laboral AS o INNER JOIN oferta_reclutador AS a
        ON a.id_oferta_laboral = o.id_oferta_laboral AND a.id_empresa = o.id_empresa ';
    $where = ' WHERE a.id_empresa = ? AND a.id_reclutador = ? ';
    $apps = ' INNER JOIN postulacion AS p ON p.id_oferta_laboral = o.id_oferta_laboral ';
    return [
        'ofertas_activas' => postulanteQuery($pdo, 'SELECT COUNT(*)' . $scope . $where . " AND o.estado = 'activa'", $args)->fetchColumn(),
        'postulaciones_por_etapa' => postulanteQuery($pdo, 'SELECT p.estado, COUNT(*) AS cantidad' . $scope . $apps . $where
            . ' GROUP BY p.estado', $args)->fetchAll(PDO::FETCH_KEY_PAIR),
        'entrevistas_proximas' => postulanteQuery($pdo, 'SELECT COUNT(*)' . $scope . $apps
            . ' INNER JOIN entrevista AS i ON i.id_postulacion = p.id_postulacion' . $where
            . " AND i.estado = 'programada' AND i.fecha_hora >= UTC_TIMESTAMP()", $args)->fetchColumn(),
        'evaluaciones_pendientes' => postulanteQuery($pdo, 'SELECT COUNT(*)' . $scope
            . ' INNER JOIN coincidencia AS c ON c.id_oferta_laboral = o.id_oferta_laboral
                LEFT JOIN evaluacion_ia AS v ON v.id_evaluacion_ia = c.id_evaluacion_vigente' . $where
            . ' AND (c.requiere_recalculo = 1 OR v.modelo_ia_utilizado IS NULL OR v.modelo_ia_utilizado <> ?)',
            [...$args, MOTOR_MATCHING])->fetchColumn(),
    ];
});
