<?php

require_once __DIR__ . '/postulante.php';

const SECCIONES_PERFIL = [
    'formacion' => ['id_formacion', ['institucion' => 150, 'grado_obtenido' => 150, 'descripcion' => 10000],
        ['institucion', 'grado_obtenido'], ['anio_inicio', 'anio_egreso'], [], 'id_nivel_formacion', ['formacion']],
    'experiencia' => ['id_experiencia', ['empresa' => 150, 'cargo' => 150, 'modalidad_ubicacion' => 150, 'funciones_desempenadas' => 10000],
        ['empresa', 'cargo'], [], ['fecha_inicio', 'fecha_fin'], null, []],
    'postulante_competencia' => ['id_catalogo_item', ['nivel' => 50],
        [], [], [], 'id_catalogo_item', ['habilidad', 'tecnologia', 'idioma']],
    'certificacion_postulante' => ['id_certificacion', ['nombre' => 150, 'emisor' => 150],
        ['nombre'], ['anio'], [], 'id_catalogo_item', ['certificacion']],
    'curso_postulante' => ['id_curso', ['nombre' => 150, 'institucion' => 150, 'descripcion' => 10000],
        ['nombre'], [], ['fecha_inicio', 'fecha_fin'], null, []],
    'proyecto_postulante' => ['id_proyecto', ['nombre' => 150, 'descripcion' => 10000],
        ['nombre'], [], ['fecha_inicio', 'fecha_fin'], null, []],
];

function seccionesPerfil(PDO $pdo, int $id): array
{
    $perfil = [];
    foreach (SECCIONES_PERFIL as $table => [$pk, $textos, , $anios, $fechas, $fk]) {
        if ($table === 'postulante_competencia') {
            continue;
        }
        $fields = array_unique(array_filter([$pk, ...array_keys($textos), ...$anios, ...$fechas, $fk,
            $table === 'experiencia' ? 'periodo_original' : null, $table === 'proyecto_postulante' ? 'enlace' : null]));
        $perfil[$table] = postulanteQuery($pdo, 'SELECT ' . implode(', ', $fields)
            . " FROM {$table} WHERE id_postulante = ? ORDER BY {$pk} DESC", [$id])->fetchAll();
    }
    $perfil['postulante_competencia'] = postulanteQuery($pdo, '
        SELECT pc.id_catalogo_item, pc.nivel, c.nombre, c.categoria
        FROM postulante_competencia AS pc
        INNER JOIN catalogo_item AS c ON c.id_catalogo_item = pc.id_catalogo_item
        WHERE pc.id_postulante = ? ORDER BY c.nombre
    ', [$id])->fetchAll();
    return $perfil;
}
