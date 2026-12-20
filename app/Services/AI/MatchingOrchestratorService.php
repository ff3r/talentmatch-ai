<?php

namespace App\Services\AI;

use App\Contracts\MatchingStrategyInterface;
use App\Models\Coincidencia;
use App\Models\Curriculum;
use App\Models\EvaluacionDetalle;
use App\Models\EvaluacionIa;
use App\Models\IaTraza;
use App\Models\OfertaLaboral;
use App\Models\Postulante;
use App\Services\AI\DTO\MatchingResult;
use App\Services\AI\Strategies\BaselineKeywordsStrategy;
use App\Services\AI\Strategies\HybridLlmStrategy;
use App\Services\AI\Strategies\SemanticEmbeddingsStrategy;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MatchingOrchestratorService
{
    public const ENFOQUES = [
        BaselineKeywordsStrategy::ENFOQUE,
        SemanticEmbeddingsStrategy::ENFOQUE,
        HybridLlmStrategy::ENFOQUE,
    ];

    public function __construct(
        private readonly MatchingContextBuilder $contextBuilder,
        private readonly BaselineKeywordsStrategy $baselineStrategy,
        private readonly SemanticEmbeddingsStrategy $embeddingsStrategy,
        private readonly HybridLlmStrategy $hybridStrategy
    ) {}

    public function resolveStrategy(?string $enfoque = null, array $parametros = []): MatchingStrategyInterface
    {
        $seleccionado = $enfoque !== null && trim($enfoque) !== '' ? trim($enfoque) : null;

        if ($seleccionado === null) {
            $analisisActivo = (string) ($parametros['analisis_semantico'] ?? '1') === '1';
            $default = (string) ($parametros['estrategia_matching_default'] ?? HybridLlmStrategy::ENFOQUE);
            $seleccionado = $analisisActivo ? $default : BaselineKeywordsStrategy::ENFOQUE;
        }

        return match ($seleccionado) {
            BaselineKeywordsStrategy::ENFOQUE => $this->baselineStrategy,
            SemanticEmbeddingsStrategy::ENFOQUE => $this->embeddingsStrategy,
            HybridLlmStrategy::ENFOQUE => $this->hybridStrategy,
            default => throw new InvalidArgumentException("Estrategia de matching no soportada: {$seleccionado}"),
        };
    }

    public function evaluateOnly(
        OfertaLaboral $oferta,
        Postulante $postulante,
        ?Curriculum $curriculum = null,
        ?string $enfoque = null,
        array $parametrosOverrides = []
    ): MatchingResult {
        $parametros = $this->contextBuilder->loadParameters($parametrosOverrides);
        $strategy = $this->resolveStrategy($enfoque, $parametros);
        $cv = $curriculum ?? $postulante->curriculumActual()->first();

        return $strategy->evaluate($oferta, $postulante, $cv, $parametros);
    }

    public function evaluateAndPersist(
        OfertaLaboral $oferta,
        Postulante $postulante,
        ?Curriculum $curriculum = null,
        ?string $enfoque = null,
        array $parametrosOverrides = []
    ): array {
        // ejecuta llamadas externas de ia fuera de la transaccion para no retener bloqueos en bd
        $result = $this->evaluateOnly($oferta, $postulante, $curriculum, $enfoque, $parametrosOverrides);

        return DB::transaction(function () use ($oferta, $postulante, $result) {
            DB::statement(
                'INSERT INTO coincidencia (id_oferta_laboral, id_postulante, requiere_recalculo) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE id_coincidencia = LAST_INSERT_ID(id_coincidencia)',
                [$oferta->id_oferta_laboral, $postulante->id_postulante]
            );
            $coincidenciaId = (int) DB::getPdo()->lastInsertId();

            $evaluacion = EvaluacionIa::query()->create([
                'id_coincidencia' => $coincidenciaId,
                'puntaje_matching' => $result->puntajeMatching,
                'clasificacion' => $result->clasificacion,
                'justificacion_semantica' => $result->justificacionSemantica,
                'modelo_ia_utilizado' => $result->modelo,
                'fecha_evaluacion' => now('UTC')->format('Y-m-d H:i:s'),
            ]);

            foreach ($result->detalles as $detalle) {
                EvaluacionDetalle::query()->create([
                    'id_evaluacion_ia' => $evaluacion->id_evaluacion_ia,
                    'criterio' => $detalle['criterio'],
                    'valor_oferta' => $detalle['valor_oferta'],
                    'valor_postulante' => $detalle['valor_postulante'],
                    'puntaje' => $detalle['puntaje'],
                    'observacion' => $detalle['observacion'],
                ]);
            }

            $trazaData = $result->traza;
            $traza = IaTraza::query()->create([
                'id_evaluacion_ia' => $evaluacion->id_evaluacion_ia,
                'enfoque' => $trazaData['enfoque'] ?? $result->enfoque,
                'proveedor' => $trazaData['proveedor'] ?? 'local',
                'modelo' => $trazaData['modelo'] ?? $result->modelo,
                'hash_entrada' => $trazaData['hash_entrada'] ?? hash('sha256', $result->enfoque . '|' . $oferta->id_oferta_laboral . '|' . $postulante->id_postulante),
                'prompt_resumen' => $trazaData['prompt_resumen'] ?? null,
                'respuesta_cruda_json' => $trazaData['respuesta_cruda_json'] ?? null,
                'latencia_ms' => (int) ($trazaData['latencia_ms'] ?? 0),
                'tokens_entrada' => $trazaData['tokens_entrada'] ?? null,
                'tokens_salida' => $trazaData['tokens_salida'] ?? null,
                'costo_estimado_usd' => (float) ($trazaData['costo_estimado_usd'] ?? 0),
                'cache_hit' => (bool) ($trazaData['cache_hit'] ?? false),
                'estado' => $trazaData['estado'] ?? 'ok',
                'error_detalle' => $trazaData['error_detalle'] ?? null,
            ]);

            Coincidencia::query()
                ->where('id_coincidencia', $coincidenciaId)
                ->update([
                    'id_evaluacion_vigente' => $evaluacion->id_evaluacion_ia,
                    'requiere_recalculo' => 0,
                ]);

            return [
                'id_coincidencia' => $coincidenciaId,
                'id_evaluacion_ia' => (int) $evaluacion->id_evaluacion_ia,
                'id_ia_traza' => (int) $traza->id_ia_traza,
                'id_postulante' => (int) $postulante->id_postulante,
                ...$result->toArray(),
            ];
        });
    }
}
