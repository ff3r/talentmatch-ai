<?php

require_once __DIR__ . '/postulante.php';
require_once __DIR__ . '/cv.php';

function listarPostulaciones(PDO $pdo, int $postulante, ?int $id = null, ?int $limit = null): array
{
    $sql = "
        SELECT p.id_postulacion, p.id_oferta_laboral, p.codigo_postulacion, p.fecha_postulacion, p.estado,
            p.id_curriculum, p.pretension_salarial, p.moneda_pretension, p.disponibilidad, p.mensaje,
            cv.nombre_archivo AS nombre_cv, cv.ruta_archivo, o.titulo_puesto, e.razon_social AS empresa,
            ev.puntaje_matching
        FROM postulacion AS p
        INNER JOIN oferta_laboral AS o ON o.id_oferta_laboral = p.id_oferta_laboral
        INNER JOIN empresa AS e ON e.id_empresa = o.id_empresa
        LEFT JOIN curriculum AS cv ON cv.id_curriculum = p.id_curriculum
        LEFT JOIN coincidencia AS c ON c.id_oferta_laboral = o.id_oferta_laboral AND c.id_postulante = p.id_postulante
            AND c.requiere_recalculo = 0
        LEFT JOIN evaluacion_ia AS ev ON ev.id_evaluacion_ia = c.id_evaluacion_vigente
        WHERE p.id_postulante = ?
    ";
    $params = [$postulante];
    if ($id !== null) {
        $sql .= ' AND p.id_postulacion = ?';
        $params[] = $id;
    }
    $sql .= ' ORDER BY p.fecha_postulacion DESC, p.id_postulacion DESC';
    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, $limit);
    }
    $rows = postulanteQuery($pdo, $sql, $params)->fetchAll();
    foreach ($rows as &$row) {
        $row['cv_disponible'] = $row['ruta_archivo'] !== null && cvFile($row['ruta_archivo']) !== null;
        unset($row['ruta_archivo']);
    }
    return $rows;
}
