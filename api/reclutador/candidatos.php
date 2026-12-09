<?php

require_once __DIR__ . '/../helpers/reclutador.php';

atenderReclutador(['GET'], function (PDO $pdo, array $sesion, string $metodo, array $input) {
    $oferta = postulanteId($input['id_oferta_laboral'] ?? null);
    ofertaAsignada($pdo, $sesion, $oferta);
    $id = isset($input['id']) ? postulanteId($input['id']) : null;
    $rows = candidatosOferta($pdo, $oferta, ($input['ambito'] ?? '') === 'postulados', $id);
    foreach ($rows as &$row) {
        $perfil = $row['id_postulante'];
        $row += getProfileMetrics($pdo, $perfil);
        if ($id !== null) {
            $row += seccionesPerfil($pdo, $perfil);
            $row += postulanteQuery($pdo, 'SELECT salario_minimo, moneda_salario, puesto_deseado FROM postulante WHERE id_postulante = ?', [$perfil])->fetch();
            $row += detallesEvaluacion($pdo, $row);
        } else {
            $row['postulante_competencia'] = postulanteQuery($pdo, 'SELECT i.nombre, pc.nivel FROM postulante_competencia AS pc
                INNER JOIN catalogo_item AS i ON i.id_catalogo_item = pc.id_catalogo_item WHERE pc.id_postulante = ?
                ORDER BY i.nombre', [$perfil])->fetchAll();
        }
    }
    if ($id !== null && !$rows) {
        jsonError('Perfil no disponible.', 404);
    }
    return $id !== null ? $rows[0] : $rows;
});
