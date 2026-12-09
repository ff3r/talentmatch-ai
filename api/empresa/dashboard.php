<?php

require_once __DIR__ . '/../helpers/empresa.php';

$id = requireRole(['empresa'])['perfil']['id_empresa'];
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Método no permitido.', 405);
}
try {
    $pdo = Database::getConnection();
    $estados = empresaQuery($pdo, '
        SELECT estado, COUNT(*) AS total
        FROM oferta_laboral WHERE id_empresa = ? GROUP BY estado
    ', [$id])->fetchAll(PDO::FETCH_KEY_PAIR);
    $postulaciones = empresaQuery($pdo, "
        SELECT COUNT(*) AS total, COUNT(CASE WHEN p.estado = 'en_revision' THEN 1 END) AS en_revision,
            COUNT(CASE WHEN p.estado = 'contratado' THEN 1 END) AS contratados
        FROM postulacion AS p
        INNER JOIN oferta_laboral AS o ON o.id_oferta_laboral = p.id_oferta_laboral
        WHERE o.id_empresa = ?
    ", [$id])->fetch();
    $recientes = empresaQuery($pdo, "
        SELECT o.id_oferta_laboral, o.titulo_puesto, o.estado, o.fecha_creacion, o.modalidad, o.ubicacion,
            c.nombre AS area, (SELECT COUNT(*) FROM postulacion AS p WHERE p.id_oferta_laboral = o.id_oferta_laboral) AS postulaciones
        FROM oferta_laboral AS o
        LEFT JOIN catalogo_item AS c ON c.id_catalogo_item = o.id_area
        WHERE o.id_empresa = ? AND o.estado = 'activa'
        ORDER BY o.fecha_creacion DESC, o.id_oferta_laboral DESC LIMIT 6
    ", [$id])->fetchAll();
    $reclutadores = empresaQuery($pdo, "
        SELECT COUNT(*) FROM reclutador AS r
        INNER JOIN usuario AS u ON u.id_usuario = r.id_usuario
        WHERE r.id_empresa = ? AND u.estado = 'activo'
    ", [$id])->fetchColumn();
    $actividad = empresaQuery($pdo, "
        SELECT o.titulo_puesto, p.estado, p.fecha_postulacion AS fecha, u.nombre_completo
        FROM postulacion AS p
        INNER JOIN oferta_laboral AS o ON o.id_oferta_laboral = p.id_oferta_laboral
        INNER JOIN postulante AS c ON c.id_postulante = p.id_postulante
        INNER JOIN usuario AS u ON u.id_usuario = c.id_usuario
        WHERE o.id_empresa = ?
        ORDER BY p.fecha_postulacion DESC, p.id_postulacion DESC LIMIT 5
    ", [$id])->fetchAll();
    $ultimas = empresaQuery($pdo, '
        SELECT id_oferta_laboral, titulo_puesto, estado, fecha_creacion
        FROM oferta_laboral WHERE id_empresa = ?
        ORDER BY fecha_creacion DESC, id_oferta_laboral DESC LIMIT 6
    ', [$id])->fetchAll();
    jsonSuccess(compact('estados', 'postulaciones', 'recientes', 'reclutadores', 'actividad', 'ultimas'));
} catch (Throwable $error) {
    empresaError($error, $pdo ?? null);
}
