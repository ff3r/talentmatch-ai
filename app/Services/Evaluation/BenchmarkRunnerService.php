<?php

namespace App\Services\Evaluation;

use App\Models\DatasetCaso;
use App\Models\Experimento;
use App\Models\ExperimentoEjecucion;
use App\Models\ExperimentoMetrica;
use App\Models\IaTraza;
use App\Services\AI\MatchingContextBuilder;
use App\Services\AI\MatchingOrchestratorService;
use App\Services\AI\Strategies\HybridLlmStrategy;
use App\Services\AI\Strategies\SemanticEmbeddingsStrategy;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class BenchmarkRunnerService
{
    public function __construct(
        private readonly MatchingOrchestratorService $orchestrator,
        private readonly MatchingContextBuilder $contextBuilder,
        private readonly RankingMetricsService $metricsService
    ) {}

    public function run(
        Experimento $experimento,
        array $enfoques = MatchingOrchestratorService::ENFOQUES,
        int $delayMs = 4500,
        bool $resume = false,
        bool $useCache = true,
        ?string $exportDir = null,
        ?int $onlyOfferId = null,
        ?callable $onProgress = null
    ): array {
        $enfoques = array_values(array_unique(array_filter(array_map('trim', $enfoques))));
        foreach ($enfoques as $enfoque) {
            if (!in_array($enfoque, MatchingOrchestratorService::ENFOQUES, true)) {
                throw new InvalidArgumentException("Enfoque no soportado en benchmark: {$enfoque}");
            }
        }

        if ($enfoques === []) {
            throw new InvalidArgumentException('Debe especificar al menos un enfoque de evaluación.');
        }

        $casosQuery = DatasetCaso::query()
            ->with(['oferta.area', 'oferta.nivelFormacion', 'oferta.requisitos.catalogoItem', 'postulante.usuario', 'curriculum'])
            ->where('id_experimento', $experimento->id_experimento)
            ->orderBy('id_oferta_laboral')
            ->orderBy('codigo_caso');

        if ($onlyOfferId !== null && $onlyOfferId > 0) {
            $casosQuery->where('id_oferta_laboral', $onlyOfferId);
        }

        $casos = $casosQuery->get();
        if ($casos->isEmpty()) {
            throw new RuntimeException("El experimento {$experimento->codigo} no tiene casos sembrados en dataset_caso.");
        }

        $parametros = $this->contextBuilder->loadParameters();
        $umbralMatching = (float) $parametros['umbral_matching'];
        $umbralRelevancia = (int) $experimento->umbral_relevancia;

        $experimento->update([
            'estado' => 'ejecutando',
            'fecha_inicio' => $experimento->fecha_inicio ?? now('UTC'),
        ]);

        $ejecutadas = 0;
        $omitidasResume = 0;
        $fallbacks = 0;

        try {
            foreach ($enfoques as $enfoque) {
                $totalCasosEnfoque = $casos->count();
                foreach ($casos as $idx => $caso) {
                    if ($resume) {
                        $prev = ExperimentoEjecucion::query()
                            ->where('id_experimento', $experimento->id_experimento)
                            ->where('id_dataset_caso', $caso->id_dataset_caso)
                            ->where('enfoque', $enfoque)
                            ->where('estado', 'ok')
                            ->first();

                        if ($prev) {
                            $omitidasResume++;
                            if ($onProgress !== null) {
                                $onProgress([
                                    'enfoque' => $enfoque,
                                    'codigo_caso' => $caso->codigo_caso,
                                    'skipped' => true,
                                    'puntaje' => (float) $prev->puntaje_obtenido,
                                    'estado' => $prev->estado,
                                    'latencia_ms' => (int) $prev->latencia_ms,
                                ]);
                            }
                            continue;
                        }
                    }

                    $overrides = ['use_cache' => $useCache];
                    $result = $this->orchestrator->evaluateOnly(
                        $caso->oferta,
                        $caso->postulante,
                        $caso->curriculum,
                        $enfoque,
                        $overrides
                    );

                    $trazaData = $result->traza;
                    DB::transaction(function () use ($experimento, $caso, $enfoque, $result, $trazaData) {
                        $traza = IaTraza::query()->create([
                            'id_evaluacion_ia' => null,
                            'enfoque' => $trazaData['enfoque'] ?? $enfoque,
                            'proveedor' => $trazaData['proveedor'] ?? 'local',
                            'modelo' => $trazaData['modelo'] ?? $result->modelo,
                            'hash_entrada' => $trazaData['hash_entrada'] ?? hash('sha256', $enfoque . '|' . $caso->id_dataset_caso),
                            'prompt_resumen' => $trazaData['prompt_resumen'] ?? null,
                            'respuesta_cruda_json' => $trazaData['respuesta_cruda_json'] ?? null,
                            'latencia_ms' => (int) ($trazaData['latencia_ms'] ?? 0),
                            'tokens_entrada' => (int) ($trazaData['tokens_entrada'] ?? 0),
                            'tokens_salida' => (int) ($trazaData['tokens_salida'] ?? 0),
                            'costo_estimado_usd' => (float) ($trazaData['costo_estimado_usd'] ?? 0),
                            'cache_hit' => (bool) ($trazaData['cache_hit'] ?? false),
                            'estado' => $trazaData['estado'] ?? 'ok',
                            'error_detalle' => $trazaData['error_detalle'] ?? null,
                        ]);

                        ExperimentoEjecucion::query()->updateOrCreate(
                            [
                                'id_experimento' => $experimento->id_experimento,
                                'id_dataset_caso' => $caso->id_dataset_caso,
                                'enfoque' => $enfoque,
                            ],
                            [
                                'modelo' => $result->modelo,
                                'puntaje_obtenido' => $result->puntajeMatching,
                                'clasificacion' => $result->clasificacion,
                                'obligatorios_faltantes_json' => $result->obligatoriosFaltantes,
                                'justificacion' => $result->justificacionSemantica,
                                'id_ia_traza' => $traza->id_ia_traza,
                                'latencia_ms' => (int) ($trazaData['latencia_ms'] ?? 0),
                                'tokens_entrada' => (int) ($trazaData['tokens_entrada'] ?? 0),
                                'tokens_salida' => (int) ($trazaData['tokens_salida'] ?? 0),
                                'costo_estimado_usd' => (float) ($trazaData['costo_estimado_usd'] ?? 0),
                                'estado' => $trazaData['estado'] ?? 'ok',
                            ]
                        );
                    });

                    $ejecutadas++;
                    if (($trazaData['estado'] ?? 'ok') === 'fallback') {
                        $fallbacks++;
                    }

                    if ($onProgress !== null) {
                        $onProgress([
                            'enfoque' => $enfoque,
                            'codigo_caso' => $caso->codigo_caso,
                            'skipped' => false,
                            'puntaje' => $result->puntajeMatching,
                            'estado' => $trazaData['estado'] ?? 'ok',
                            'latencia_ms' => (int) ($trazaData['latencia_ms'] ?? 0),
                            'modelo' => $result->modelo,
                        ]);
                    }

                    // pausa respetuosa con free tier solo cuando hay mas llamadas externas pendientes
                    $esUltimo = ($idx + 1) >= $totalCasosEnfoque;
                    if (!$esUltimo && $delayMs > 0) {
                        if ($enfoque === HybridLlmStrategy::ENFOQUE) {
                            usleep($delayMs * 1000);
                        } elseif ($enfoque === SemanticEmbeddingsStrategy::ENFOQUE && !($trazaData['cache_hit'] ?? false)) {
                            usleep(min($delayMs, 350) * 1000);
                        }
                    }
                }
            }

            $metricasCalculadas = $this->recalculateMetrics($experimento, $umbralRelevancia, $umbralMatching);

            $experimento->update([
                'estado' => 'completado',
                'fecha_fin' => now('UTC'),
            ]);

            $archivos = [];
            if ($exportDir !== null && trim($exportDir) !== '') {
                $archivos = $this->exportFiles($experimento, $exportDir);
            }

            return [
                'experimento' => $experimento->fresh(),
                'ejecutadas' => $ejecutadas,
                'omitidas_resume' => $omitidasResume,
                'fallbacks' => $fallbacks,
                'metricas' => $metricasCalculadas,
                'archivos_exportados' => $archivos,
            ];
        } catch (Throwable $e) {
            $experimento->update(['estado' => 'fallido']);
            throw $e;
        }
    }

    public function recalculateMetrics(
        Experimento $experimento,
        ?int $umbralRelevancia = null,
        ?float $umbralMatching = null
    ): array {
        $umbralRel = $umbralRelevancia ?? (int) $experimento->umbral_relevancia;
        $umbralMatch = $umbralMatching ?? (float) $this->contextBuilder->loadParameters()['umbral_matching'];

        $ejecuciones = DB::table('experimento_ejecucion as e')
            ->join('dataset_caso as c', 'c.id_dataset_caso', '=', 'e.id_dataset_caso')
            ->where('e.id_experimento', $experimento->id_experimento)
            ->select([
                'e.enfoque',
                'c.id_dataset_caso',
                'c.id_oferta_laboral',
                'c.relevancia_esperada',
                'e.puntaje_obtenido',
                'e.latencia_ms',
                'e.tokens_entrada',
                'e.tokens_salida',
                'e.costo_estimado_usd',
                'e.estado',
            ])
            ->get();

        $agrupadas = [];
        foreach ($ejecuciones as $row) {
            $agrupadas[$row->enfoque][(int) $row->id_oferta_laboral][] = (array) $row;
        }

        $resumen = [];

        DB::transaction(function () use ($experimento, $agrupadas, $umbralRel, $umbralMatch, &$resumen) {
            ExperimentoMetrica::query()
                ->where('id_experimento', $experimento->id_experimento)
                ->delete();

            foreach ($agrupadas as $enfoque => $porOferta) {
                $calculado = $this->metricsService->evaluateGlobal($porOferta, $umbralRel, $umbralMatch);

                foreach ($calculado['por_oferta'] as $idOferta => $metrica) {
                    ExperimentoMetrica::query()->create([
                        'id_experimento' => $experimento->id_experimento,
                        'enfoque' => $enfoque,
                        'id_oferta_laboral' => (int) $idOferta,
                        ...$metrica,
                    ]);
                }

                ExperimentoMetrica::query()->create([
                    'id_experimento' => $experimento->id_experimento,
                    'enfoque' => $enfoque,
                    'id_oferta_laboral' => null,
                    ...$calculado['global'],
                ]);

                $resumen[$enfoque] = $calculado;
            }
        });

        return $resumen;
    }

    public function buildExportPayloads(Experimento $experimento): array
    {
        $ofertas = DB::table('oferta_laboral')
            ->pluck('titulo_puesto', 'id_oferta_laboral')
            ->all();

        $metricasRows = DB::table('experimento_metrica')
            ->where('id_experimento', $experimento->id_experimento)
            ->orderByRaw('CASE WHEN id_oferta_laboral IS NULL THEN 0 ELSE 1 END')
            ->orderBy('id_oferta_laboral')
            ->orderByRaw("FIELD(enfoque, 'baseline_keywords', 'semantic_embeddings', 'hybrid_llm')")
            ->get();

        $resumenCsv = [[
            'ambito', 'id_oferta_laboral', 'oferta', 'enfoque', 'total_casos', 'total_relevantes',
            'precision_at_3', 'precision_at_5', 'recall_at_5', 'ndcg_at_5', 'mrr',
            'accuracy_binaria', 'f1_score', 'latencia_media_ms', 'latencia_p95_ms',
            'tokens_totales', 'costo_total_usd', 'tasa_fallback',
        ]];
        $metricasJson = [];

        foreach ($metricasRows as $m) {
            $esGlobal = $m->id_oferta_laboral === null;
            $tituloOferta = $esGlobal ? 'GLOBAL (Todas las ofertas)' : ($ofertas[(int) $m->id_oferta_laboral] ?? ('Oferta #' . $m->id_oferta_laboral));
            $fila = [
                'ambito' => $esGlobal ? 'global' : 'oferta',
                'id_oferta_laboral' => $m->id_oferta_laboral !== null ? (int) $m->id_oferta_laboral : null,
                'oferta' => $tituloOferta,
                'enfoque' => $m->enfoque,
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
            $metricasJson[] = $fila;
            $resumenCsv[] = array_values($fila);
        }

        $detalleRows = DB::table('experimento_ejecucion as e')
            ->join('dataset_caso as c', 'c.id_dataset_caso', '=', 'e.id_dataset_caso')
            ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'c.id_oferta_laboral')
            ->join('postulante as p', 'p.id_postulante', '=', 'c.id_postulante')
            ->join('usuario as u', 'u.id_usuario', '=', 'p.id_usuario')
            ->leftJoin('ia_traza as t', 't.id_ia_traza', '=', 'e.id_ia_traza')
            ->where('e.id_experimento', $experimento->id_experimento)
            ->orderBy('c.id_oferta_laboral')
            ->orderBy('c.codigo_caso')
            ->orderByRaw("FIELD(e.enfoque, 'baseline_keywords', 'semantic_embeddings', 'hybrid_llm')")
            ->select([
                'c.codigo_caso', 'c.id_oferta_laboral', 'o.titulo_puesto', 'u.nombre_completo',
                'c.etiqueta_escenario', 'c.relevancia_esperada', 'e.enfoque', 'e.modelo',
                'e.puntaje_obtenido', 'e.clasificacion', 'e.obligatorios_faltantes_json',
                'e.latencia_ms', 'e.tokens_entrada', 'e.tokens_salida', 'e.costo_estimado_usd',
                'e.estado', 't.cache_hit', 'e.id_ia_traza', 'e.justificacion',
            ])
            ->get();

        $detalleCsv = [[
            'codigo_caso', 'id_oferta_laboral', 'oferta', 'candidato', 'escenario',
            'relevancia_esperada', 'enfoque', 'modelo', 'puntaje_obtenido', 'clasificacion',
            'obligatorios_faltantes', 'latencia_ms', 'tokens_entrada', 'tokens_salida',
            'costo_estimado_usd', 'estado', 'cache_hit', 'id_ia_traza',
        ]];
        $detalleJson = [];

        foreach ($detalleRows as $d) {
            $faltantes = json_decode((string) $d->obligatorios_faltantes_json, true);
            $faltantesTxt = is_array($faltantes) ? implode(' | ', $faltantes) : '';
            $detalleCsv[] = [
                $d->codigo_caso, (int) $d->id_oferta_laboral, $d->titulo_puesto, $d->nombre_completo,
                $d->etiqueta_escenario, (int) $d->relevancia_esperada, $d->enfoque, $d->modelo,
                (float) $d->puntaje_obtenido, $d->clasificacion, $faltantesTxt,
                (int) $d->latencia_ms, (int) $d->tokens_entrada, (int) $d->tokens_salida,
                (float) $d->costo_estimado_usd, $d->estado, $d->cache_hit ? 1 : 0,
                $d->id_ia_traza !== null ? (int) $d->id_ia_traza : null,
            ];
            $detalleJson[] = [
                'codigo_caso' => $d->codigo_caso,
                'id_oferta_laboral' => (int) $d->id_oferta_laboral,
                'oferta' => $d->titulo_puesto,
                'candidato' => $d->nombre_completo,
                'escenario' => $d->etiqueta_escenario,
                'relevancia_esperada' => (int) $d->relevancia_esperada,
                'enfoque' => $d->enfoque,
                'modelo' => $d->modelo,
                'puntaje_obtenido' => (float) $d->puntaje_obtenido,
                'clasificacion' => $d->clasificacion,
                'obligatorios_faltantes' => is_array($faltantes) ? $faltantes : [],
                'latencia_ms' => (int) $d->latencia_ms,
                'tokens_entrada' => (int) $d->tokens_entrada,
                'tokens_salida' => (int) $d->tokens_salida,
                'costo_estimado_usd' => (float) $d->costo_estimado_usd,
                'estado' => $d->estado,
                'cache_hit' => (bool) $d->cache_hit,
                'id_ia_traza' => $d->id_ia_traza !== null ? (int) $d->id_ia_traza : null,
                'justificacion' => $d->justificacion,
            ];
        }

        $rubricaRows = DB::table('dataset_caso as c')
            ->join('oferta_laboral as o', 'o.id_oferta_laboral', '=', 'c.id_oferta_laboral')
            ->join('postulante as p', 'p.id_postulante', '=', 'c.id_postulante')
            ->join('usuario as u', 'u.id_usuario', '=', 'p.id_usuario')
            ->leftJoin('curriculum as cv', 'cv.id_curriculum', '=', 'c.id_curriculum')
            ->where('c.id_experimento', $experimento->id_experimento)
            ->orderBy('c.id_oferta_laboral')
            ->orderBy('c.codigo_caso')
            ->select([
                'c.codigo_caso', 'c.id_oferta_laboral', 'o.titulo_puesto', 'u.nombre_completo',
                'c.etiqueta_escenario', 'c.relevancia_esperada', 'cv.nombre_archivo',
                'cv.estado_extraccion', 'c.justificacion_experta',
            ])
            ->get();

        $rubricaCsv = [[
            'codigo_caso', 'id_oferta_laboral', 'oferta', 'candidato', 'escenario',
            'relevancia_esperada', 'archivo_pdf', 'estado_extraccion', 'justificacion_experta',
        ]];
        $rubricaJson = [];

        foreach ($rubricaRows as $r) {
            $rubricaCsv[] = [
                $r->codigo_caso, (int) $r->id_oferta_laboral, $r->titulo_puesto, $r->nombre_completo,
                $r->etiqueta_escenario, (int) $r->relevancia_esperada, $r->nombre_archivo,
                $r->estado_extraccion, $r->justificacion_experta,
            ];
            $rubricaJson[] = (array) $r;
        }

        return [
            'resumen_csv' => $this->toCsvString($resumenCsv),
            'detalle_csv' => $this->toCsvString($detalleCsv),
            'rubrica_csv' => $this->toCsvString($rubricaCsv),
            'reporte_json' => [
                'experimento' => [
                    'id_experimento' => (int) $experimento->id_experimento,
                    'codigo' => $experimento->codigo,
                    'nombre' => $experimento->nombre,
                    'descripcion' => $experimento->descripcion,
                    'origen_datos' => $experimento->origen_datos,
                    'criterios_etiquetado' => $experimento->criterios_etiquetado,
                    'umbral_relevancia' => (int) $experimento->umbral_relevancia,
                    'estado' => $experimento->estado,
                    'fecha_inicio' => $experimento->fecha_inicio?->format('Y-m-d H:i:s'),
                    'fecha_fin' => $experimento->fecha_fin?->format('Y-m-d H:i:s'),
                ],
                'generado_en' => now('UTC')->toIso8601String(),
                'metricas' => $metricasJson,
                'rubrica_dataset' => $rubricaJson,
                'ejecuciones' => $detalleJson,
            ],
        ];
    }

    public function exportFiles(Experimento $experimento, string $exportDir): array
    {
        $resolvedDir = $this->resolveExportDir($exportDir);
        if (!is_dir($resolvedDir) && !mkdir($resolvedDir, 0755, true) && !is_dir($resolvedDir)) {
            throw new RuntimeException("No se pudo crear el directorio de exportación: {$resolvedDir}");
        }

        $payloads = $this->buildExportPayloads($experimento);
        $files = [
            'resumen_metricas.csv' => $payloads['resumen_csv'],
            'ejecuciones_detalle.csv' => $payloads['detalle_csv'],
            'rubrica_dataset.csv' => $payloads['rubrica_csv'],
            'reporte_evaluacion.json' => json_encode($payloads['reporte_json'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        ];

        $written = [];
        foreach ($files as $name => $content) {
            $path = $resolvedDir . DIRECTORY_SEPARATOR . $name;
            file_put_contents($path, $content);
            $written[$name] = $path;
        }

        return $written;
    }

    private function resolveExportDir(string $exportDir): string
    {
        $clean = trim($exportDir);
        if (preg_match('/^(?:[a-zA-Z]:[\\\\\\/]|\\/)/', $clean)) {
            return $clean;
        }

        return base_path($clean);
    }

    private function toCsvString(array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        // agrega bom utf-8 para lectura correcta de tildes en excel
        fwrite($stream, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($stream, $row);
        }
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }
}
