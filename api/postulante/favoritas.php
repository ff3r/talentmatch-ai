<?php

require_once __DIR__ . '/../helpers/ofertas-postulante.php';

$id = requireRole(['postulante'])['perfil']['id_postulante'];
requireCsrf();
$method = $_SERVER['REQUEST_METHOD'];
try {
    $pdo = Database::getConnection();
    if ($method === 'GET') {
        jsonSuccess(ofertasPostulante($pdo, $id, $_GET, null, true));
    }
    if (!in_array($method, ['POST', 'DELETE'], true)) {
        jsonError('Método no permitido.', 405);
    }
    $input = getJsonInput();
    $oferta = postulanteId($input['id_oferta_laboral'] ?? null);
    if ($method === 'DELETE') {
        postulanteQuery($pdo, 'DELETE FROM oferta_guardada WHERE id_oferta_laboral = ? AND id_postulante = ?', [$oferta, $id]);
        jsonSuccess(['guardada' => false]);
    }
    if (!ofertasPostulante($pdo, $id, [], $oferta)) {
        jsonError('La oferta no está disponible.', 404);
    }
    postulanteQuery($pdo, "
        INSERT INTO oferta_guardada (id_oferta_laboral, id_postulante)
        VALUES (?, ?) ON DUPLICATE KEY UPDATE fecha_guardado = fecha_guardado
    ", [$oferta, $id]);
    jsonSuccess(['guardada' => true]);
} catch (Throwable $error) {
    postulanteError($error);
}
