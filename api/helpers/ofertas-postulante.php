<?php

require_once __DIR__ . '/postulante.php';

const OFERTA_DISPONIBLE = "o.estado = 'activa' AND e.suspendida = 0
    AND (o.fecha_vencimiento IS NULL OR o.fecha_vencimiento > UTC_TIMESTAMP())";

function ofertasPostulante(PDO $pdo, int $postulante, array $filters = [], ?int $id = null, bool $saved = false, ?int $limit = null): array
{
    $available = OFERTA_DISPONIBLE;
    $where = [$saved ? 'g.id_oferta_laboral IS NOT NULL' : $available];
    $args = [$postulante, $postulante, $postulante];
    if ($id !== null) {
        $where[] = 'o.id_oferta_laboral = ?';
        $args[] = $id;
    }
    if (($filters['area'] ?? '') !== '') {
        $where[] = 'o.id_area = ?';
        $args[] = postulanteId($filters['area']);
    }
    $modalidad = authText($filters, 'modalidad', 20, false);
    if ($modalidad !== '') {
        if (!in_array($modalidad, ['Presencial', 'Remoto', 'Hibrido'], true)) {
            jsonError('Modalidad inválida.', 422);
        }
        $where[] = 'o.modalidad = ?';
        $args[] = $modalidad;
    }
    $word = authText($filters, 'q', 150, false);
    if ($word !== '') {
        $where[] = "(LOCATE(?, o.titulo_puesto) > 0 OR LOCATE(?, e.razon_social) > 0 OR LOCATE(?, o.descripcion) > 0 OR EXISTS (
            SELECT r.id_requisito_oferta FROM requisito_oferta AS r
            INNER JOIN catalogo_item AS t ON t.id_catalogo_item = r.id_catalogo_item
            WHERE r.id_oferta_laboral = o.id_oferta_laboral AND LOCATE(?, t.nombre) > 0
        ))";
        array_push($args, $word, $word, $word, $word);
    }
    if (($filters['match'] ?? '') !== '') {
        $min = postulanteId($filters['match']);
        if ($min > 100) {
            jsonError('Filtro de coincidencia inválido.', 422);
        }
        $where[] = 'ev.puntaje_matching >= ?';
        $args[] = $min;
    }
    $order = match ($filters['orden'] ?? '') {
        'match' => 'ev.puntaje_matching DESC, o.fecha_publicacion DESC',
        'salario' => 'CASE WHEN o.salario_visible = 1 THEN COALESCE(o.salario_maximo, o.salario_minimo) END DESC, o.fecha_publicacion DESC',
        default => 'COALESCE(o.fecha_publicacion, o.fecha_creacion) DESC',
    };
    $sql = "
        SELECT o.id_oferta_laboral, o.titulo_puesto, o.codigo_oferta, o.descripcion, o.funciones, o.modalidad,
            o.ubicacion, a.nombre AS area, f.nombre AS formacion, o.anos_experiencia_minima, o.anos_experiencia_maxima,
            CASE WHEN o.salario_visible = 1 THEN o.salario_minimo END AS salario_minimo,
            CASE WHEN o.salario_visible = 1 THEN o.salario_maximo END AS salario_maximo,
            CASE WHEN o.salario_visible = 1 THEN o.moneda_salario END AS moneda_salario,
            o.beneficios, o.fecha_publicacion, o.fecha_vencimiento,
            e.razon_social AS empresa, e.sector_industrial, e.ubicacion_sede, e.sitio_web,
            (SELECT COUNT(*) FROM postulacion AS pp WHERE pp.id_oferta_laboral = o.id_oferta_laboral) AS total_postulantes,
            (e.estado_verificacion = 'verificada') AS verificada, ($available) AS disponible,
            (g.id_oferta_laboral IS NOT NULL) AS guardada, p.id_postulacion,
            (p.id_postulacion IS NOT NULL) AS postulada, ev.puntaje_matching, ev.clasificacion,
            ev.justificacion_semantica AS explicacion
        FROM oferta_laboral AS o
        INNER JOIN empresa AS e ON e.id_empresa = o.id_empresa
        LEFT JOIN catalogo_item AS a ON a.id_catalogo_item = o.id_area
        LEFT JOIN catalogo_item AS f ON f.id_catalogo_item = o.id_nivel_formacion
        LEFT JOIN oferta_guardada AS g ON g.id_oferta_laboral = o.id_oferta_laboral AND g.id_postulante = ?
        LEFT JOIN postulacion AS p ON p.id_oferta_laboral = o.id_oferta_laboral AND p.id_postulante = ?
        LEFT JOIN coincidencia AS c ON c.id_oferta_laboral = o.id_oferta_laboral AND c.id_postulante = ? AND c.requiere_recalculo = 0
        LEFT JOIN evaluacion_ia AS ev ON ev.id_evaluacion_ia = c.id_evaluacion_vigente
        WHERE " . implode(' AND ', $where) . " ORDER BY $order, o.id_oferta_laboral DESC";
    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, $limit);
    }
    return postulanteQuery($pdo, $sql, $args)->fetchAll();
}
