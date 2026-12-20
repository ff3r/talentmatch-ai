<?php

namespace App\Services\AI\Strategies;

use App\Contracts\MatchingStrategyInterface;
use App\Models\Curriculum;
use App\Models\OfertaLaboral;
use App\Models\Postulante;
use App\Services\AI\DTO\MatchingResult;
use App\Services\AI\GeminiClient;
use App\Services\AI\MatchingContextBuilder;
use Throwable;

class SemanticEmbeddingsStrategy implements MatchingStrategyInterface
{
    public const ENFOQUE = 'semantic_embeddings';

    public function __construct(
        private readonly GeminiClient $geminiClient,
        private readonly MatchingContextBuilder $contextBuilder,
        private readonly BaselineKeywordsStrategy $fallbackStrategy
    ) {}

    public function getEnfoque(): string
    {
        return self::ENFOQUE;
    }

    public function evaluate(
        OfertaLaboral $oferta,
        Postulante $postulante,
        ?Curriculum $curriculum,
        array $parametros
    ): MatchingResult {
        $inicio = microtime(true);
        $params = $this->contextBuilder->loadParameters($parametros);
        $useCache = (bool) ($parametros['use_cache'] ?? true);

        $base = $this->contextBuilder->analyzeDeterministic($oferta, $postulante, $params);
        $ofertaDoc = $this->contextBuilder->buildOfertaDocument($oferta);
        $candidatoDoc = $this->contextBuilder->buildCandidatoDocument($postulante, $curriculum);
        $hashEntrada = hash('sha256', self::ENFOQUE . '|' . $ofertaDoc . '|' . $candidatoDoc);

        try {
            $embOferta = $this->geminiClient->embedText($ofertaDoc, $useCache);
            $embCandidato = $this->geminiClient->embedText($candidatoDoc, $useCache);

            $coseno = $this->cosineSimilarity($embOferta['vector'], $embCandidato['vector']);
            // calibra rango tipico de similitud coseno de embeddings a escala 0..100
            $puntajeSemantico = round(max(0.0, min(100.0, (($coseno - 0.25) / 0.65) * 100.0)), 2);

            $sumaPesos = (float) $base['suma_pesos'];
            $puntajeEstructurado = (float) $base['puntaje_estructurado'];
            $puntajeFinal = $sumaPesos > 0
                ? round(($puntajeSemantico * 0.70) + ($puntajeEstructurado * 0.30), 2)
                : $puntajeSemantico;

            $faltantes = $base['obligatorios_faltantes'];
            $umbral = (float) $params['umbral_matching'];
            $clasificacion = $this->contextBuilder->classify($puntajeFinal, $umbral, $faltantes);

            $detalles = $base['detalles'];
            $cosenoFmt = number_format($coseno, 4);
            $notaSemantica = "Similitud semántica coseno ({$embOferta['modelo']}): {$cosenoFmt} -> {$puntajeSemantico}/100.";
            foreach ($detalles as &$detalle) {
                if ($detalle['criterio'] === 'Tecnologías') {
                    $detalle['observacion'] = trim($detalle['observacion'] . "\n" . $notaSemantica);
                }
            }
            unset($detalle);

            $fortalezas = ["Similitud vectorial entre oferta y perfil/CV de {$cosenoFmt} ({$puntajeSemantico}/100)."];
            $brechas = array_map(static fn ($f) => "Requisito obligatorio faltante: {$f}", $faltantes);

            $lineas = [];
            if ($faltantes !== []) {
                $lineas[] = 'Obligatorios faltantes: ' . implode(', ', $faltantes) . '.';
            }
            $lineas[] = "Evaluación semántica por embeddings ({$embOferta['modelo']}). {$notaSemantica}";
            $lineas[] = "Puntaje compuesto (70% embeddings + 30% criterios estructurados): {$puntajeFinal}/100. Umbral vigente: {$umbral}%.";
            $lineas[] = 'Resultado orientativo de apoyo a la decisión humana.';

            $latenciaMs = (int) round((microtime(true) - $inicio) * 1000);
            $tokensEntrada = (int) $embOferta['tokens_entrada'] + (int) $embCandidato['tokens_entrada'];
            $costoUsd = round((float) $embOferta['costo_estimado_usd'] + (float) $embCandidato['costo_estimado_usd'], 6);
            $cacheHit = $embOferta['cache_hit'] && $embCandidato['cache_hit'];

            return new MatchingResult(
                enfoque: self::ENFOQUE,
                puntajeMatching: $puntajeFinal,
                clasificacion: $clasificacion,
                obligatoriosFaltantes: $faltantes,
                detalles: $detalles,
                justificacionSemantica: implode("\n", $lineas),
                modelo: $embOferta['modelo'],
                traza: [
                    'enfoque' => self::ENFOQUE,
                    'proveedor' => 'google_gemini',
                    'modelo' => $embOferta['modelo'],
                    'hash_entrada' => $hashEntrada,
                    'prompt_resumen' => mb_substr("Oferta({$embOferta['dimensiones']}d) vs Candidato({$embCandidato['dimensiones']}d) | cache_oferta=" . ($embOferta['cache_hit'] ? '1' : '0') . ' cache_cand=' . ($embCandidato['cache_hit'] ? '1' : '0'), 0, 1000),
                    'respuesta_cruda_json' => json_encode([
                        'cosine_similarity' => round($coseno, 6),
                        'puntaje_semantico' => $puntajeSemantico,
                        'puntaje_estructurado' => $puntajeEstructurado,
                        'puntaje_final' => $puntajeFinal,
                        'dimensiones' => $embOferta['dimensiones'],
                        'cache_oferta' => $embOferta['cache_hit'],
                        'cache_candidato' => $embCandidato['cache_hit'],
                    ], JSON_UNESCAPED_UNICODE),
                    'latencia_ms' => $latenciaMs,
                    'tokens_entrada' => $tokensEntrada,
                    'tokens_salida' => 0,
                    'costo_estimado_usd' => $costoUsd,
                    'cache_hit' => $cacheHit,
                    'estado' => 'ok',
                    'error_detalle' => null,
                ],
                fortalezas: $fortalezas,
                brechas: $brechas,
            );
        } catch (Throwable $e) {
            return $this->fallback($oferta, $postulante, $curriculum, $params, $hashEntrada, $inicio, $e->getMessage());
        }
    }

    public function cosineSimilarity(array $vecA, array $vecB): float
    {
        $len = min(count($vecA), count($vecB));
        if ($len === 0) {
            return 0.0;
        }

        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < $len; $i++) {
            $a = (float) $vecA[$i];
            $b = (float) $vecB[$i];
            $dot += $a * $b;
            $normA += $a * $a;
            $normB += $b * $b;
        }

        $denom = sqrt($normA) * sqrt($normB);
        if ($denom <= 0.0) {
            return 0.0;
        }

        return max(-1.0, min(1.0, $dot / $denom));
    }

    private function fallback(
        OfertaLaboral $oferta,
        Postulante $postulante,
        ?Curriculum $curriculum,
        array $params,
        string $hashEntrada,
        float $inicio,
        string $errorDetalle
    ): MatchingResult {
        $baseResult = $this->fallbackStrategy->evaluate($oferta, $postulante, $curriculum, $params);
        $latenciaMs = (int) round((microtime(true) - $inicio) * 1000);

        return new MatchingResult(
            enfoque: self::ENFOQUE,
            puntajeMatching: $baseResult->puntajeMatching,
            clasificacion: $baseResult->clasificacion,
            obligatoriosFaltantes: $baseResult->obligatoriosFaltantes,
            detalles: $baseResult->detalles,
            justificacionSemantica: "Fallback automático a línea base por indisponibilidad de embeddings.\n" . $baseResult->justificacionSemantica,
            modelo: $baseResult->modelo . ' (fallback)',
            traza: [
                'enfoque' => self::ENFOQUE,
                'proveedor' => 'google_gemini',
                'modelo' => $this->geminiClient->getEmbeddingModel(),
                'hash_entrada' => $hashEntrada,
                'prompt_resumen' => $baseResult->traza['prompt_resumen'] ?? null,
                'respuesta_cruda_json' => $baseResult->traza['respuesta_cruda_json'] ?? null,
                'latencia_ms' => $latenciaMs,
                'tokens_entrada' => 0,
                'tokens_salida' => 0,
                'costo_estimado_usd' => 0.0,
                'cache_hit' => false,
                'estado' => 'fallback',
                'error_detalle' => mb_substr($errorDetalle, 0, 1000),
            ],
            fortalezas: $baseResult->fortalezas,
            brechas: $baseResult->brechas,
        );
    }
}
