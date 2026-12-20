<?php

namespace App\Services;

use App\Models\Postulante;
use DateTimeImmutable;
use DateTimeZone;

class ProfileMetricsService
{
    public function getProfileMetrics(int $idPostulante): ?array
    {
        $postulante = Postulante::query()
            ->with([
                'usuario',
                'experiencias:id_experiencia,id_postulante,fecha_inicio,fecha_fin',
                'curriculumActual:id_curriculum,id_postulante,ruta_archivo,es_actual',
            ])
            ->withExists(['formaciones', 'certificaciones', 'cursos', 'proyectos'])
            ->withCount([
                'competencias as competencias_clave_count' => function ($query) {
                    $query->whereIn('catalogo_item.categoria', ['habilidad', 'tecnologia', 'idioma']);
                },
            ])
            ->find($idPostulante);

        if (!$postulante || !$postulante->usuario) {
            return null;
        }

        $experiencias = $postulante->experiencias
            ->map(fn ($exp) => [
                'fecha_inicio' => $exp->fecha_inicio?->format('Y-m-d'),
                'fecha_fin' => $exp->fecha_fin?->format('Y-m-d'),
            ])
            ->all();

        $hoy = new DateTimeImmutable('today', new DateTimeZone('UTC'));
        $meses = $this->calculateExperienceMonths($experiencias, $hoy);

        $tieneTexto = static fn ($valor): bool => trim((string) $valor) !== '';
        $usuario = $postulante->usuario;

        $tieneNombre = $tieneTexto($usuario->nombre_completo)
            || ($tieneTexto($usuario->nombres) && $tieneTexto($usuario->apellidos));
        $datosBasicos = $tieneNombre
            && $tieneTexto($postulante->titular_profesional)
            && $tieneTexto($postulante->ciudad)
            && $tieneTexto($postulante->pais);
        $expectativas = $tieneTexto($postulante->puesto_deseado)
            && $tieneTexto($postulante->modalidad_preferida)
            && $tieneTexto($postulante->disponibilidad);

        $rutaCv = $postulante->curriculumActual?->ruta_archivo;
        $criterios = [
            'datos' => $datosBasicos,
            'expectativas' => $expectativas,
            'formacion' => (bool) $postulante->formaciones_exists,
            'experiencia' => $experiencias !== [],
            'competencias' => (int) $postulante->competencias_clave_count >= 3,
            'cv' => $rutaCv !== null && $this->resolveExistingCvPath($rutaCv) !== null,
            'extras' => (bool) (
                $postulante->certificaciones_exists
                || $postulante->cursos_exists
                || $postulante->proyectos_exists
            ),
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

    public function calculateExperienceMonths(array $experiencias, DateTimeImmutable $hoy): int
    {
        $fechaActual = $hoy->format('Y-m-d');
        $intervalos = [];

        foreach ($experiencias as $experiencia) {
            $inicio = $experiencia['fecha_inicio'] ?? null;
            $fin = min($experiencia['fecha_fin'] ?? $fechaActual, $fechaActual);
            if ($inicio === null || $inicio === '0000-00-00' || $inicio > $fin) {
                continue;
            }

            // el ultimo dia trabajado se incluye en la duracion del periodo
            $finExclusivo = (new DateTimeImmutable($fin, $hoy->getTimezone()))
                ->modify('+1 day')
                ->format('Y-m-d');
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

        // los dias sobrantes se acumulan usando la duracion media de un mes gregoriano
        return $meses + (int) floor($diasRestantes / (365.2425 / 12));
    }

    public function resolveExistingCvPath(string $storedPath): ?string
    {
        if (!preg_match('~\A(?:(?:storage/app/private/cv|storage/cv|privado/cv)/)?([a-z0-9_.-]{1,128}\.pdf)\z~i', $storedPath, $match)) {
            return null;
        }

        $filename = $match[1];
        $directories = [
            storage_path('app/private/cv'),
            storage_path('cv'),
        ];

        foreach ($directories as $dir) {
            $realDir = realpath($dir);
            if (!$realDir) {
                continue;
            }
            $candidate = $realDir . DIRECTORY_SEPARATOR . $filename;
            $resolved = realpath($candidate);
            if ($resolved && dirname($resolved) === $realDir && !is_link($candidate) && is_file($resolved) && is_readable($resolved)) {
                return $resolved;
            }
        }

        return null;
    }
}
