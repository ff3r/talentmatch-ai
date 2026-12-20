<?php

namespace App\Services;

use App\Models\HistorialPostulacion;
use App\Models\IaTraza;
use App\Models\Postulacion;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ReclutadorSelectionService
{
    public const ETAPAS_SELECCION = [
        'enviada',
        'en_revision',
        'preseleccionado',
        'entrevista',
        'contratado',
        'descartado',
    ];

    public const ETAPAS_CERRADAS = ['retirada', 'contratado', 'descartado'];

    public function __construct(
        private readonly CvStorageService $cvStorage
    ) {}

    public function cambiarEtapa(
        Postulacion $postulacion,
        int $actorId,
        string $nuevoEstado,
        string $nota,
        bool $visiblePostulante
    ): void {
        if (in_array($postulacion->estado, self::ETAPAS_CERRADAS, true) || $nuevoEstado === $postulacion->estado) {
            throw new RuntimeException('La postulación está cerrada o ya se encuentra en esa etapa.', 409);
        }

        $estadoAnterior = $postulacion->estado;
        $postulacion->update(['estado' => $nuevoEstado]);

        HistorialPostulacion::query()->create([
            'id_postulacion' => $postulacion->id_postulacion,
            'id_usuario_actor' => $actorId,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $nuevoEstado,
            'nota' => $nota !== '' ? $nota : null,
            'visible_postulante' => $visiblePostulante,
            'fecha_evento' => now('UTC')->format('Y-m-d H:i:s'),
        ]);
    }

    public function candidatosOferta(int $idOferta, bool $soloPostulados, ?int $idPostulante = null): array
    {
        $where = $soloPostulados
            ? 'a.id_postulacion IS NOT NULL'
            : "(u.estado = 'activo' OR a.id_postulacion IS NOT NULL)";

        $sql = "
            SELECT p.id_postulante, u.nombre_completo, p.titular_profesional, p.ciudad, p.pais, p.disponibilidad,
                p.resumen_biografico, a.id_postulacion, a.estado,
                COALESCE(a.id_curriculum, cv_act.id_curriculum) AS id_curriculum,
                COALESCE(cv.nombre_archivo, cv_act.nombre_archivo) AS nombre_archivo,
                COALESCE(cv.ruta_archivo, cv_act.ruta_archivo) AS ruta_archivo,
                COALESCE(cv.estado_extraccion, cv_act.estado_extraccion) AS cv_estado_extraccion,
                c.requiere_recalculo, e.id_evaluacion_ia, e.puntaje_matching, e.clasificacion,
                e.justificacion_semantica, e.modelo_ia_utilizado, e.fecha_evaluacion
            FROM postulante AS p
            INNER JOIN usuario AS u ON u.id_usuario = p.id_usuario
            LEFT JOIN postulacion AS a ON a.id_postulante = p.id_postulante AND a.id_oferta_laboral = ?
            LEFT JOIN curriculum AS cv ON cv.id_curriculum = a.id_curriculum
            LEFT JOIN curriculum AS cv_act ON cv_act.id_postulante = p.id_postulante AND cv_act.es_actual = 1
            LEFT JOIN coincidencia AS c ON c.id_postulante = p.id_postulante AND c.id_oferta_laboral = ?
            LEFT JOIN evaluacion_ia AS e ON e.id_evaluacion_ia = c.id_evaluacion_vigente AND c.requiere_recalculo = 0
            WHERE {$where}
        ";

        $bindings = [$idOferta, $idOferta];
        if ($idPostulante !== null) {
            $sql .= ' AND p.id_postulante = ?';
            $bindings[] = $idPostulante;
        }
        $sql .= ' ORDER BY e.puntaje_matching DESC, u.nombre_completo, p.id_postulante';

        return array_map(function ($row) {
            $item = (array) $row;
            $tienePostulacion = $item['id_postulacion'] !== null;
            $disponible = $tienePostulacion
                && $item['ruta_archivo'] !== null
                && $this->cvStorage->resolvePath($item['ruta_archivo']) !== null;
            $item['url_cv'] = $disponible ? url('/api/v1/cv/' . $item['id_curriculum'] . '/descargar') : null;
            unset($item['ruta_archivo']);
            return $item;
        }, DB::select($sql, $bindings));
    }

    public function detallesYTraza(?int $idEvaluacionIa): array
    {
        if ($idEvaluacionIa === null) {
            return [
                'detalle' => [],
                'obligatorios_faltantes' => [],
                'traza' => null,
            ];
        }

        $detalles = DB::table('evaluacion_detalle')
            ->where('id_evaluacion_ia', $idEvaluacionIa)
            ->select(['criterio', 'valor_oferta', 'valor_postulante', 'puntaje', 'observacion'])
            ->orderBy('id_evaluacion_detalle')
            ->get()
            ->map(static fn ($d) => (array) $d)
            ->all();

        $faltantes = [];
        $prefijo = 'Obligatorios faltantes: ';
        foreach ($detalles as $d) {
            foreach (explode("\n", (string) ($d['observacion'] ?? '')) as $linea) {
                if (str_starts_with($linea, $prefijo)) {
                    $decoded = json_decode(substr($linea, strlen($prefijo)), true);
                    if (is_array($decoded)) {
                        array_push($faltantes, ...$decoded);
                    }
                }
            }
        }

        $trazaRow = IaTraza::query()
            ->where('id_evaluacion_ia', $idEvaluacionIa)
            ->latest('id_ia_traza')
            ->first();

        $traza = $trazaRow ? [
            'id_ia_traza' => (int) $trazaRow->id_ia_traza,
            'enfoque' => $trazaRow->enfoque,
            'proveedor' => $trazaRow->proveedor,
            'modelo' => $trazaRow->modelo,
            'latencia_ms' => (int) $trazaRow->latencia_ms,
            'tokens_entrada' => $trazaRow->tokens_entrada === null ? null : (int) $trazaRow->tokens_entrada,
            'tokens_salida' => $trazaRow->tokens_salida === null ? null : (int) $trazaRow->tokens_salida,
            'costo_estimado_usd' => (float) $trazaRow->costo_estimado_usd,
            'cache_hit' => (bool) $trazaRow->cache_hit,
            'estado' => $trazaRow->estado,
            'error_detalle' => $trazaRow->error_detalle,
            'created_at' => $trazaRow->created_at?->format('Y-m-d H:i:s'),
        ] : null;

        return [
            'detalle' => $detalles,
            'obligatorios_faltantes' => array_values(array_unique($faltantes)),
            'traza' => $traza,
        ];
    }

    public function historialEvaluaciones(int $idOferta, int $idPostulante): array
    {
        $rows = DB::table('evaluacion_ia as e')
            ->join('coincidencia as c', 'c.id_coincidencia', '=', 'e.id_coincidencia')
            ->where('c.id_oferta_laboral', $idOferta)
            ->where('c.id_postulante', $idPostulante)
            ->select([
                'e.id_evaluacion_ia',
                'e.puntaje_matching',
                'e.clasificacion',
                'e.justificacion_semantica',
                'e.modelo_ia_utilizado',
                'e.fecha_evaluacion',
            ])
            ->orderByDesc('e.id_evaluacion_ia')
            ->get();

        return $rows->map(function ($row) {
            $item = (array) $row;
            return $item + $this->detallesYTraza((int) $item['id_evaluacion_ia']);
        })->all();
    }

    public function seccionesPerfilPostulante(int $idPostulante): array
    {
        $perfil = [
            'formacion' => DB::table('formacion')
                ->where('id_postulante', $idPostulante)
                ->select(['id_formacion', 'institucion', 'grado_obtenido', 'descripcion', 'anio_inicio', 'anio_egreso', 'id_nivel_formacion'])
                ->orderByDesc('id_formacion')
                ->get()->map(static fn ($r) => (array) $r)->all(),
            'experiencia' => DB::table('experiencia')
                ->where('id_postulante', $idPostulante)
                ->select(['id_experiencia', 'empresa', 'cargo', 'modalidad_ubicacion', 'funciones_desempenadas', 'fecha_inicio', 'fecha_fin', 'periodo_original'])
                ->orderByDesc('id_experiencia')
                ->get()->map(static fn ($r) => (array) $r)->all(),
            'certificacion_postulante' => DB::table('certificacion_postulante')
                ->where('id_postulante', $idPostulante)
                ->select(['id_certificacion', 'nombre', 'emisor', 'anio', 'id_catalogo_item'])
                ->orderByDesc('id_certificacion')
                ->get()->map(static fn ($r) => (array) $r)->all(),
            'curso_postulante' => DB::table('curso_postulante')
                ->where('id_postulante', $idPostulante)
                ->select(['id_curso', 'nombre', 'institucion', 'descripcion', 'fecha_inicio', 'fecha_fin'])
                ->orderByDesc('id_curso')
                ->get()->map(static fn ($r) => (array) $r)->all(),
            'proyecto_postulante' => DB::table('proyecto_postulante')
                ->where('id_postulante', $idPostulante)
                ->select(['id_proyecto', 'nombre', 'descripcion', 'fecha_inicio', 'fecha_fin', 'enlace'])
                ->orderByDesc('id_proyecto')
                ->get()->map(static fn ($r) => (array) $r)->all(),
            'postulante_competencia' => DB::table('postulante_competencia as pc')
                ->join('catalogo_item as c', 'c.id_catalogo_item', '=', 'pc.id_catalogo_item')
                ->where('pc.id_postulante', $idPostulante)
                ->select(['pc.id_catalogo_item', 'pc.nivel', 'c.nombre', 'c.categoria'])
                ->orderBy('c.nombre')
                ->get()->map(static fn ($r) => (array) $r)->all(),
        ];

        return $perfil;
    }
}
