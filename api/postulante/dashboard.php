<?php

require_once __DIR__ . '/../helpers/ofertas-postulante.php';
require_once __DIR__ . '/../helpers/postulaciones.php';

$session = requireRole(['postulante']);
$id = $session['perfil']['id_postulante'];
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Método no permitido.', 405);
}

try {
    $pdo = Database::getConnection();
    $counts = postulanteQuery($pdo, "
        SELECT
            (SELECT COUNT(*) FROM postulacion WHERE id_postulante = ? AND estado IN ('enviada','en_revision','preseleccionado','entrevista')) AS activas,
            (SELECT COUNT(*) FROM postulacion WHERE id_postulante = ? AND estado = 'en_revision') AS en_revision,
            (SELECT COUNT(*) FROM entrevista AS i INNER JOIN postulacion AS p ON p.id_postulacion = i.id_postulacion
                WHERE p.id_postulante = ? AND p.estado NOT IN ('retirada','descartado') AND i.estado = 'programada'
                AND i.fecha_hora >= UTC_TIMESTAMP()) AS entrevistas,
            (SELECT COUNT(*) FROM oferta_guardada WHERE id_postulante = ?) AS favoritas
    ", [$id, $id, $id, $id])->fetch();
    $counts['nombre_completo'] = $session['usuario']['nombre_completo'];
    $counts['ofertas'] = ofertasPostulante($pdo, $id, ['orden' => 'match'], null, false, 3);
    $counts['postulaciones'] = listarPostulaciones($pdo, $id, null, 5);
    jsonSuccess($counts + getProfileMetrics($pdo, $id));
} catch (Throwable $error) {
    postulanteError($error);
}
