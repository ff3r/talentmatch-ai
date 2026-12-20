<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EjecutarExperimentoRequest;
use App\Models\Experimento;
use App\Services\AI\GeminiClient;
use App\Services\AI\MatchingOrchestratorService;
use App\Services\AuditService;
use App\Services\Evaluation\BenchmarkRunnerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * @group Evaluacion Comparativa IA
 */
class ExperimentoController extends Controller
{
    public function __construct(
        private readonly BenchmarkRunnerService $runner,
        private readonly GeminiClient $geminiClient,
        private readonly AuditService $audit
    ) {}

    public function index(): JsonResponse
    {
        $experimentos = Experimento::query()
            ->orderByDesc('id_experimento')
            ->get();

        $ids = $experimentos->pluck('id_experimento')->all();
        $casosPorExp = $ids
            ? DB::table('dataset_caso')->whereIn('id_experimento', $ids)->selectRaw('id_experimento, COUNT(*) AS total')->groupBy('id_experimento')->pluck('total', 'id_experimento')->all()
            : [];
        $ejecPorExp = $ids
            ? DB::table('experimento_ejecucion')->whereIn('id_experimento', $ids)->selectRaw('id_experimento, COUNT(*) AS total')->groupBy('id_experimento')->pluck('total', 'id_experimento')->all()
            : [];
        $globales = $ids
            ? DB::table('experimento_metrica')
                ->whereIn('id_experimento', $ids)
                ->whereNull('id_oferta_laboral')
                ->orderByRaw("FIELD(enfoque, 'baseline_keywords', 'semantic_embeddings', 'hybrid_llm')")
                ->get()
                ->groupBy('id_experimento')
            : collect();

        $items = $experimentos->map(static function (Experimento $exp) use ($casosPorExp, $ejecPorExp, $globales) {
            return [
                'id_experimento' => (int) $exp->id_experimento,
                'codigo' => $exp->codigo,
                'nombre' => $exp->nombre,
                'descripcion' => $exp->descripcion,
                'origen_datos' => $exp->origen_datos,
                'umbral_relevancia' => (int) $exp->umbral_relevancia,
                'k_valores' => $exp->k_valores,
                'estado' => $exp->estado,
                'fecha_inicio' => $exp->fecha_inicio?->format('Y-m-d H:i:s'),
                'fecha_fin' => $exp->fecha_fin?->format('Y-m-d H:i:s'),
                'total_casos' => (int) ($casosPorExp[$exp->id_experimento] ?? 0),
                'total_ejecuciones' => (int) ($ejecPorExp[$exp->id_experimento] ?? 0),
                'metricas_globales' => ($globales[$exp->id_experimento] ?? collect())->map(fn ($m) => (array) $m)->values()->all(),
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'message' => 'Experimentos obtenidos correctamente',
            'data' => $items,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $experimento = Experimento::query()->find($id);
        if (!$experimento) {
            return $this->notFoundResponse();
        }

        $ofertas = DB::table('dataset_caso as c')
            ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'c.id_oferta_laboral')
            ->where('c.id_experimento', $experimento->id_experimento)
            ->groupBy('o.id_oferta_laboral', 'o.codigo_oferta', 'o.titulo_puesto')
            ->orderBy('o.id_oferta_laboral')
            ->select([
                'o.id_oferta_laboral',
                'o.codigo_oferta',
                'o.titulo_puesto',
                DB::raw('COUNT(*) AS total_casos'),
            ])
            ->get()
            ->map(fn ($row) => [
                'id_oferta_laboral' => (int) $row->id_oferta_laboral,
                'codigo_oferta' => $row->codigo_oferta,
                'titulo_puesto' => $row->titulo_puesto,
                'total_casos' => (int) $row->total_casos,
            ])
            ->all();

        $metricasRows = DB::table('experimento_metrica')
            ->where('id_experimento', $experimento->id_experimento)
            ->orderByRaw("FIELD(enfoque, 'baseline_keywords', 'semantic_embeddings', 'hybrid_llm')")
            ->get();

        $metricasGlobales = [];
        $metricasPorOferta = [];
        foreach ($metricasRows as $m) {
            $item = [
                'id_metrica' => (int) $m->id_metrica,
                'enfoque' => $m->enfoque,
                'id_oferta_laboral' => $m->id_oferta_laboral !== null ? (int) $m->id_oferta_laboral : null,
                'total_casos' => (int) $m->total_casos,
                'total_relevantes' => (int) $m->total_relevantes,
                'precision_at_3' => (float) $m->precision_at_3,
                'precision_at_5' => (float) $m->precision_at_5,
                'recall_at_5' => (float) $m->recall_at_5,
                'ndcg_at_5' => (float) $m->ndcg_at_5,
                'mrr' => (float) $m->mrr,
                'accuracy_binaria' => (float) $m->accuracy_binaria,
                'f1_score' => (float) $m->f1_score,
                'latencia_media_ms' => (float) $m->latencia_media_ms,
                'latencia_p95_ms' => (float) $m->latencia_p95_ms,
                'tokens_totales' => (int) $m->tokens_totales,
                'costo_total_usd' => (float) $m->costo_total_usd,
                'tasa_fallback' => (float) $m->tasa_fallback,
            ];
            if ($item['id_oferta_laboral'] === null) {
                $metricasGlobales[] = $item;
            } else {
                $metricasPorOferta[$item['id_oferta_laboral']][] = $item;
            }
        }

        $ejecucionesPorCaso = DB::table('experimento_ejecucion as e')
            ->leftJoin('ia_traza as t', 't.id_ia_traza', '=', 'e.id_ia_traza')
            ->where('e.id_experimento', $experimento->id_experimento)
            ->select([
                'e.id_ejecucion', 'e.id_dataset_caso', 'e.enfoque', 'e.modelo',
                'e.puntaje_obtenido', 'e.clasificacion', 'e.obligatorios_faltantes_json',
                'e.justificacion', 'e.id_ia_traza', 'e.latencia_ms', 'e.tokens_entrada',
                'e.tokens_salida', 'e.costo_estimado_usd', 'e.estado', 'e.created_at',
                't.proveedor', 't.cache_hit', 't.error_detalle',
            ])
            ->get()
            ->groupBy('id_dataset_caso');

        $casos = DB::table('dataset_caso as c')
            ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'c.id_oferta_laboral')
            ->join('postulante as p', 'p.id_postulante', '=', 'c.id_postulante')
            ->join('usuario as u', 'u.id_usuario', '=', 'p.id_usuario')
            ->leftJoin('curriculum as cv', 'cv.id_curriculum', '=', 'c.id_curriculum')
            ->where('c.id_experimento', $experimento->id_experimento)
            ->orderBy('c.id_oferta_laboral')
            ->orderBy('c.codigo_caso')
            ->select([
                'c.id_dataset_caso', 'c.codigo_caso', 'c.id_oferta_laboral', 'o.titulo_puesto',
                'c.id_postulante', 'u.nombre_completo', 'p.titular_profesional',
                'c.relevancia_esperada', 'c.etiqueta_escenario', 'c.justificacion_experta',
                'cv.nombre_archivo', 'cv.estado_extraccion',
            ])
            ->get()
            ->map(function ($c) use ($ejecucionesPorCaso) {
                $runs = [];
                foreach ($ejecucionesPorCaso[$c->id_dataset_caso] ?? [] as $e) {
                    $faltantes = json_decode((string) $e->obligatorios_faltantes_json, true);
                    $runs[$e->enfoque] = [
                        'id_ejecucion' => (int) $e->id_ejecucion,
                        'enfoque' => $e->enfoque,
                        'modelo' => $e->modelo,
                        'proveedor' => $e->proveedor,
                        'puntaje_obtenido' => (float) $e->puntaje_obtenido,
                        'clasificacion' => $e->clasificacion,
                        'obligatorios_faltantes' => is_array($faltantes) ? $faltantes : [],
                        'justificacion' => $e->justificacion,
                        'id_ia_traza' => $e->id_ia_traza !== null ? (int) $e->id_ia_traza : null,
                        'latencia_ms' => (int) $e->latencia_ms,
                        'tokens_entrada' => (int) $e->tokens_entrada,
                        'tokens_salida' => (int) $e->tokens_salida,
                        'costo_estimado_usd' => (float) $e->costo_estimado_usd,
                        'cache_hit' => (bool) $e->cache_hit,
                        'estado' => $e->estado,
                        'error_detalle' => $e->error_detalle,
                        'created_at' => $e->created_at,
                    ];
                }

                return [
                    'id_dataset_caso' => (int) $c->id_dataset_caso,
                    'codigo_caso' => $c->codigo_caso,
                    'id_oferta_laboral' => (int) $c->id_oferta_laboral,
                    'oferta' => $c->titulo_puesto,
                    'id_postulante' => (int) $c->id_postulante,
                    'candidato' => $c->nombre_completo,
                    'titular_profesional' => $c->titular_profesional,
                    'relevancia_esperada' => (int) $c->relevancia_esperada,
                    'etiqueta_escenario' => $c->etiqueta_escenario,
                    'justificacion_experta' => $c->justificacion_experta,
                    'archivo_pdf' => $c->nombre_archivo,
                    'estado_extraccion' => $c->estado_extraccion,
                    'ejecuciones' => $runs,
                ];
            })
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Detalle del experimento obtenido',
            'data' => [
                'experimento' => [
                    'id_experimento' => (int) $experimento->id_experimento,
                    'codigo' => $experimento->codigo,
                    'nombre' => $experimento->nombre,
                    'descripcion' => $experimento->descripcion,
                    'origen_datos' => $experimento->origen_datos,
                    'criterios_etiquetado' => $experimento->criterios_etiquetado,
                    'umbral_relevancia' => (int) $experimento->umbral_relevancia,
                    'k_valores' => $experimento->k_valores,
                    'estado' => $experimento->estado,
                    'fecha_inicio' => $experimento->fecha_inicio?->format('Y-m-d H:i:s'),
                    'fecha_fin' => $experimento->fecha_fin?->format('Y-m-d H:i:s'),
                ],
                'ofertas' => $ofertas,
                'metricas_globales' => $metricasGlobales,
                'metricas_por_oferta' => $metricasPorOferta,
                'casos' => $casos,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function ejecutar(EjecutarExperimentoRequest $request, int $id): JsonResponse
    {
        $experimento = Experimento::query()->find($id);
        if (!$experimento) {
            return $this->notFoundResponse();
        }

        // permite tiempo suficiente para corridas en vivo con pausas del free tier
        @set_time_limit(240);

        $validated = $request->validated();
        $enfoques = $validated['enfoques'] ?? MatchingOrchestratorService::ENFOQUES;
        $onlyOfferId = isset($validated['id_oferta_laboral']) ? (int) $validated['id_oferta_laboral'] : null;
        $delayMs = array_key_exists('delay_ms', $validated) && $validated['delay_ms'] !== null
            ? (int) $validated['delay_ms']
            : ($onlyOfferId !== null ? 2500 : $this->geminiClient->getFreeTierDelayMs());
        $resume = (bool) ($validated['resume'] ?? false);
        $useCache = !(bool) ($validated['no_cache'] ?? false);

        $resultado = $this->runner->run(
            experimento: $experimento,
            enfoques: $enfoques,
            delayMs: $delayMs,
            resume: $resume,
            useCache: $useCache,
            exportDir: 'storage/app/exports/evaluacion_ia',
            onlyOfferId: $onlyOfferId
        );

        $actor = $request->user();
        $this->audit->registrar(
            'parametro',
            'Evaluación IA ejecutada',
            $actor->nombre_completo ?: $actor->email,
            $experimento->codigo,
            sprintf(
                'Corrida de evaluación (%s) | oferta=%s | ejecutadas=%d | fallbacks=%d',
                implode(',', $enfoques),
                $onlyOfferId ? (string) $onlyOfferId : 'todas',
                $resultado['ejecutadas'],
                $resultado['fallbacks']
            ),
            'OK',
            (int) $actor->id_usuario
        );

        return response()->json([
            'success' => true,
            'message' => 'Evaluación ejecutada y métricas actualizadas',
            'data' => [
                'id_experimento' => (int) $experimento->id_experimento,
                'codigo' => $experimento->codigo,
                'ejecutadas' => $resultado['ejecutadas'],
                'omitidas_resume' => $resultado['omitidas_resume'],
                'fallbacks' => $resultado['fallbacks'],
                'metricas' => $resultado['metricas'],
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function exportar(Request $request, int $id): Response|JsonResponse
    {
        $experimento = Experimento::query()->find($id);
        if (!$experimento) {
            return $this->notFoundResponse();
        }

        $formato = strtolower(trim((string) $request->query('formato', 'json')));
        $payloads = $this->runner->buildExportPayloads($experimento);
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '_', $experimento->codigo) ?: 'experimento');

        return match ($formato) {
            'resumen_csv', 'csv' => response($payloads['resumen_csv'], 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$slug}_resumen_metricas.csv\"",
            ]),
            'detalle_csv' => response($payloads['detalle_csv'], 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$slug}_ejecuciones_detalle.csv\"",
            ]),
            'rubrica_csv' => response($payloads['rubrica_csv'], 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$slug}_rubrica_dataset.csv\"",
            ]),
            'json' => response(
                (string) json_encode($payloads['reporte_json'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                200,
                [
                    'Content-Type' => 'application/json; charset=UTF-8',
                    'Content-Disposition' => "attachment; filename=\"{$slug}_reporte_evaluacion.json\"",
                ]
            ),
            default => response()->json([
                'success' => false,
                'message' => 'Formato de exportación no soportado. Usa json, resumen_csv, detalle_csv o rubrica_csv.',
                'errors' => null,
                'timestamp' => now()->toIso8601String(),
            ], 422),
        };
    }

    private function notFoundResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Experimento no encontrado.',
            'errors' => null,
            'timestamp' => now()->toIso8601String(),
        ], 404);
    }
}
