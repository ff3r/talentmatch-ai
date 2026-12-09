<?php

require_once __DIR__ . '/../helpers/ofertas-postulante.php';

$id = requireRole(['postulante'])['perfil']['id_postulante'];
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Método no permitido.', 405);
}

try {
    $pdo = Database::getConnection();
    if (!isset($_GET['id'])) {
        jsonSuccess(ofertasPostulante($pdo, $id, $_GET));
    }
    $oferta = postulanteId($_GET['id']);
    $item = ofertasPostulante($pdo, $id, [], $oferta)[0] ?? null;
    if (!$item) {
        jsonError('La oferta no está disponible.', 404);
    }
    $item['requisitos'] = postulanteQuery($pdo, "
        SELECT c.nombre, c.categoria, r.nivel_requerido, r.obligatorio
        FROM requisito_oferta AS r
        INNER JOIN catalogo_item AS c ON c.id_catalogo_item = r.id_catalogo_item
        WHERE r.id_oferta_laboral = ? ORDER BY r.obligatorio DESC, c.nombre
    ", [$oferta])->fetchAll();
    jsonSuccess($item);
} catch (Throwable $error) {
    postulanteError($error);
}
