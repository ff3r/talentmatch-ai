<?php

require_once __DIR__ . '/cv.php';

function getProfileMetrics(PDO $pdo, int $idPostulante): ?array
{
    $stmt = $pdo->prepare("
        SELECT
            u.nombre_completo,
            u.nombres,
            u.apellidos,
            p.titular_profesional,
            p.ciudad,
            p.pais,
            p.puesto_deseado,
            p.modalidad_preferida,
            p.disponibilidad,
            EXISTS (
                SELECT f.id_formacion
                FROM formacion AS f
                WHERE f.id_postulante = p.id_postulante
            ) AS tiene_formacion,
            (
                SELECT COUNT(pc.id_catalogo_item)
                FROM postulante_competencia AS pc
                INNER JOIN catalogo_item AS c ON c.id_catalogo_item = pc.id_catalogo_item
                WHERE pc.id_postulante = p.id_postulante
                    AND c.categoria IN ('habilidad', 'tecnologia', 'idioma')
            ) AS competencias,
            (
                SELECT cv.ruta_archivo
                FROM curriculum AS cv
                WHERE cv.id_postulante = p.id_postulante AND cv.es_actual = 1
            ) AS ruta_cv,
            (
                EXISTS (
                    SELECT cp.id_certificacion
                    FROM certificacion_postulante AS cp
                    WHERE cp.id_postulante = p.id_postulante
                )
                OR EXISTS (
                    SELECT cu.id_curso
                    FROM curso_postulante AS cu
                    WHERE cu.id_postulante = p.id_postulante
                )
                OR EXISTS (
                    SELECT pr.id_proyecto
                    FROM proyecto_postulante AS pr
                    WHERE pr.id_postulante = p.id_postulante
                )
            ) AS tiene_extras
        FROM postulante AS p
        INNER JOIN usuario AS u ON u.id_usuario = p.id_usuario
        WHERE p.id_postulante = :id_postulante
    ");
    $stmt->execute(['id_postulante' => $idPostulante]);
    $perfil = $stmt->fetch();
    if (!$perfil) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT fecha_inicio, fecha_fin
        FROM experiencia
        WHERE id_postulante = :id_postulante
    ");
    $stmt->execute(['id_postulante' => $idPostulante]);
    $experiencias = $stmt->fetchAll();
    $hoy = new DateTimeImmutable('today', new DateTimeZone('UTC'));
    $meses = calculateExperienceMonths($experiencias, $hoy);

    $tieneTexto = static fn ($valor): bool => trim((string) $valor) !== '';
    $tieneNombre = $tieneTexto($perfil['nombre_completo'])
        || ($tieneTexto($perfil['nombres']) && $tieneTexto($perfil['apellidos']));
    $datosBasicos = $tieneNombre && $tieneTexto($perfil['titular_profesional'])
        && $tieneTexto($perfil['ciudad']) && $tieneTexto($perfil['pais']);
    $expectativas = $tieneTexto($perfil['puesto_deseado']) && $tieneTexto($perfil['modalidad_preferida'])
        && $tieneTexto($perfil['disponibilidad']);

    $criterios = [
        'datos' => $datosBasicos,
        'expectativas' => $expectativas,
        'formacion' => (bool) $perfil['tiene_formacion'],
        'experiencia' => $experiencias !== [],
        'competencias' => $perfil['competencias'] >= 3,
        'cv' => $perfil['ruta_cv'] !== null && cvFile($perfil['ruta_cv']) !== null,
        'extras' => (bool) $perfil['tiene_extras'],
    ];
    $completitud = 25 * (int) $criterios['datos']
        + 15 * (int) $criterios['expectativas']
        + 10 * (int) $criterios['formacion']
        + 10 * (int) $criterios['experiencia']
        + 15 * (int) $criterios['competencias']
        + 20 * (int) $criterios['cv']
        + 5 * (int) $criterios['extras'];

    return [
        'anos_experiencia' => round($meses / 12, 1),
        'meses_experiencia' => $meses,
        'porcentaje_completitud' => $completitud,
        'criterios_completitud' => $criterios,
    ];
}

function calculateExperienceMonths(array $experiencias, DateTimeImmutable $hoy): int
{
    $fechaActual = $hoy->format('Y-m-d');
    $intervalos = [];
    foreach ($experiencias as $experiencia) {
        $inicio = $experiencia['fecha_inicio'];
        $fin = min($experiencia['fecha_fin'] ?? $fechaActual, $fechaActual);
        if ($inicio === null || $inicio === '0000-00-00' || $inicio > $fin) {
            continue;
        }

        // el ultimo dia trabajado se incluye en la duracion del periodo.
        $finExclusivo = (new DateTimeImmutable($fin, $hoy->getTimezone()))->modify('+1 day')->format('Y-m-d');
        $intervalos[] = [$inicio, $finExclusivo];
    }
    sort($intervalos);

    $unidos = [];
    foreach ($intervalos as [$inicio, $fin]) {
        $ultimo = count($unidos) - 1;
        if ($ultimo >= 0 && $inicio <= $unidos[$ultimo][1]) {
            $unidos[$ultimo][1] = max($unidos[$ultimo][1], $fin);
        } else {
            $unidos[] = [$inicio, $fin];
        }
    }

    $meses = 0;
    $diasRestantes = 0;
    foreach ($unidos as [$inicio, $fin]) {
        $desde = new DateTimeImmutable($inicio, $hoy->getTimezone());
        $hasta = new DateTimeImmutable($fin, $hoy->getTimezone());
        $duracion = $desde->diff($hasta);
        $meses += $duracion->y * 12 + $duracion->m;
        $diasRestantes += $duracion->d;
    }

    // los dias sobrantes se acumulan usando la duracion media de un mes gregoriano.
    return $meses + (int) floor($diasRestantes / (365.2425 / 12));
}
