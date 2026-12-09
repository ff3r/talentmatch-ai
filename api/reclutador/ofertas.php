<?php

require_once __DIR__ . '/../helpers/reclutador.php';

atenderReclutador(['GET'], function (PDO $pdo, array $sesion, string $metodo, array $input) {
    $args = [$sesion['perfil']['id_empresa'], $sesion['perfil']['id_reclutador']];
    $filtro = '';
    if (isset($input['id'])) {
        $id = postulanteId($input['id']);
        ofertaAsignada($pdo, $sesion, $id);
        $filtro = ' AND o.id_oferta_laboral = ?';
        $args[] = $id;
    }
    $rows = postulanteQuery($pdo, 'SELECT o.id_oferta_laboral, o.codigo_oferta, o.titulo_puesto, o.descripcion, o.estado,
            o.id_area, i.nombre AS area, o.modalidad, o.ubicacion, o.fecha_publicacion, o.fecha_vencimiento, e.razon_social,
            (SELECT COUNT(*) FROM postulacion AS p WHERE p.id_oferta_laboral = o.id_oferta_laboral) AS postulaciones,
            (SELECT COUNT(*) FROM coincidencia AS c INNER JOIN evaluacion_ia AS v ON v.id_evaluacion_ia = c.id_evaluacion_vigente
                WHERE c.id_oferta_laboral = o.id_oferta_laboral AND c.requiere_recalculo = 0 AND v.modelo_ia_utilizado = ?) AS evaluados
        FROM oferta_laboral AS o
        INNER JOIN oferta_reclutador AS a ON a.id_oferta_laboral = o.id_oferta_laboral AND a.id_empresa = o.id_empresa
        INNER JOIN empresa AS e ON e.id_empresa = o.id_empresa
        LEFT JOIN catalogo_item AS i ON i.id_catalogo_item = o.id_area
        WHERE a.id_empresa = ? AND a.id_reclutador = ?' . $filtro . ' ORDER BY o.fecha_creacion DESC, o.id_oferta_laboral DESC',
        [MOTOR_MATCHING, ...$args])->fetchAll();
    foreach ($rows as &$row) {
        $row['requisitos'] = postulanteQuery($pdo, 'SELECT i.nombre, i.categoria, r.nivel_requerido, r.obligatorio
            FROM requisito_oferta AS r INNER JOIN catalogo_item AS i ON i.id_catalogo_item = r.id_catalogo_item
            WHERE r.id_oferta_laboral = ? ORDER BY i.nombre', [$row['id_oferta_laboral']])->fetchAll();
    }
    return isset($id) ? $rows[0] : $rows;
});
