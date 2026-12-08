<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';

requireRole(['empresa', 'reclutador', 'postulante', 'administrador']);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET, OPTIONS');
    jsonError('Método no permitido. Utilice GET.', 405);
}

$categoria = $_GET['categoria'] ?? '';
$categorias = ['area', 'habilidad', 'tecnologia', 'idioma', 'formacion', 'certificacion'];
if ($categoria !== '' && !in_array($categoria, $categorias, true)) {
    jsonError('Categoría de catálogo inválida.', 400);
}

try {
    $sql = "
        SELECT
            id_catalogo_item,
            categoria,
            codigo,
            nombre,
            descripcion
        FROM catalogo_item
        WHERE estado = 'activo'
    ";
    $parametros = [];
    if ($categoria !== '') {
        $sql .= ' AND categoria = :categoria';
        $parametros['categoria'] = $categoria;
    }
    $sql .= ' ORDER BY categoria, nombre, id_catalogo_item';

    $stmt = Database::getConnection()->prepare($sql);
    $stmt->execute($parametros);
    jsonSuccess($stmt->fetchAll());
} catch (Throwable $e) {
    error_log('Consulta de catálogos activos: ' . $e->getMessage());
    jsonError('No se pudo consultar el catálogo.', 500);
}
