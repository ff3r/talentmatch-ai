<?php

namespace App\Services\AI\Strategies;

use App\Contracts\MatchingStrategyInterface;
use App\Models\Curriculum;
use App\Models\OfertaLaboral;
use App\Models\Postulante;
use App\Services\AI\DTO\MatchingResult;
use App\Services\AI\GeminiClient;
use App\Services\AI\MatchingContextBuilder;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class HybridLlmStrategy implements MatchingStrategyInterface
{
    public const ENFOQUE = 'hybrid_llm';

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
        $base = $this->contextBuilder->analyzeDeterministic($oferta, $postulante, $params);
        $ofertaDoc = $this->contextBuilder->buildOfertaDocument($oferta);
        $candidatoDoc = $this->contextBuilder->buildCandidatoDocument($postulante, $curriculum);
        $faltantes = $base['obligatorios_faltantes'];

        $systemPrompt = $this->buildSystemPrompt();
        $userPrompt = $this->buildUserPrompt($ofertaDoc, $candidatoDoc, $faltantes, $params);
        $hashEntrada = hash('sha256', self::ENFOQUE . '|' . $systemPrompt . '|' . $userPrompt);

        try {
            $response = $this->geminiClient->generateStructuredEvaluation($systemPrompt, $userPrompt);
            $parsed = $this->validateLlmPayload($response['parsed']);

            $puntajeLlm = round((float) $parsed['puntaje_matching'], 2);
            $umbral = (float) $params['umbral_matching'];
            $clasificacion = $this->contextBuilder->classify($puntajeLlm, $umbral, $faltantes);

            $detalles = $this->mergeDetalles($base['detalles'], $parsed['dimensiones'], $faltantes);
            $fortalezas = array_values(array_map('strval', $parsed['fortalezas']));
            $brechas = array_values(array_map('strval', $parsed['brechas']));
            foreach ($faltantes as $req) {
                $alerta = "Requisito obligatorio faltante: {$req}";
                if (!in_array($alerta, $brechas, true)) {
                    array_unshift($brechas, $alerta);
                }
            }

            $justificacion = trim((string) $parsed['justificacion_semantica']);
            if ($faltantes !== []) {
                $justificacion = 'Obligatorios faltantes: ' . implode(', ', $faltantes) . ".\n" . $justificacion;
            }
            $justificacion .= "\nResultado orientativo de apoyo a la decisión humana.";

            return new MatchingResult(
                enfoque: self::ENFOQUE,
                puntajeMatching: $puntajeLlm,
                clasificacion: $clasificacion,
                obligatoriosFaltantes: $faltantes,
                detalles: $detalles,
                justificacionSemantica: $justificacion,
                modelo: $response['modelo'],
                traza: [
                    'enfoque' => self::ENFOQUE,
                    'proveedor' => 'google_gemini',
                    'modelo' => $response['modelo'],
                    'hash_entrada' => $hashEntrada,
                    'prompt_resumen' => mb_substr($userPrompt, 0, 4000),
                    'respuesta_cruda_json' => $response['raw_json'],
                    'latencia_ms' => $response['latencia_ms'],
                    'tokens_entrada' => $response['tokens_entrada'],
                    'tokens_salida' => $response['tokens_salida'],
                    'costo_estimado_usd' => $response['costo_estimado_usd'],
                    'cache_hit' => false,
                    'estado' => 'ok',
                    'error_detalle' => null,
                ],
                fortalezas: $fortalezas,
                brechas: $brechas,
            );
        } catch (Throwable $e) {
            return $this->fallback($oferta, $postulante, $curriculum, $params, $hashEntrada, $userPrompt, $inicio, $e->getMessage());
        }
    }

    private function buildSystemPrompt(): string
    {
        return implode("\n", [
            'Eres un evaluador técnico objetivo de selección de talento en TalentMatch AI.',
            'Tu rol es apoyar la decisión humana sin contratar ni descartar automáticamente.',
            'Evalúa la afinidad entre la oferta laboral y el candidato usando su perfil estructurado y el texto extraído de su CV PDF.',
            'Valora experiencia real equivalente y sinónimos técnicos, penaliza la repetición artificial de palabras clave sin sustento práctico y nunca ocultes requisitos obligatorios faltantes.',
            'Responde únicamente con un objeto JSON válido que cumpla exactamente esta estructura:',
            '{',
            '  "puntaje_matching": number (0 a 100),',
            '  "dimensiones": [',
            '    {"criterio": "Experiencia", "puntaje": number (0 a 100), "evidencia_cv": "cita o evidencia breve", "observacion": "explicacion concisa"},',
            '    {"criterio": "Tecnologías", "puntaje": number (0 a 100), "evidencia_cv": "...", "observacion": "..."},',
            '    {"criterio": "Formación", "puntaje": number (0 a 100), "evidencia_cv": "...", "observacion": "..."},',
            '    {"criterio": "Competencias", "puntaje": number (0 a 100), "evidencia_cv": "...", "observacion": "..."},',
            '    {"criterio": "Idiomas", "puntaje": number (0 a 100), "evidencia_cv": "...", "observacion": "..."}',
            '  ],',
            '  "fortalezas": ["..."],',
            '  "brechas": ["..."],',
            '  "justificacion_semantica": "resumen claro en espanol citando evidencias concretas del CV"',
            '}',
        ]);
    }

    private function buildUserPrompt(string $ofertaDoc, string $candidatoDoc, array $faltantes, array $params): string
    {
        $pesos = sprintf(
            'Experiencia=%s%%, Tecnologías=%s%%, Formación=%s%%, Competencias=%s%%, Idiomas=%s%%, Umbral=%s%%',
            $params['peso_experiencia'],
            $params['peso_tecnologias'],
            $params['peso_formacion'],
            $params['peso_competencias'],
            $params['peso_idiomas'],
            $params['umbral_matching']
        );

        $alertaObligatorios = $faltantes !== []
            ? 'Requisitos obligatorios detectados como faltantes en verificación determinística: ' . implode(', ', $faltantes)
            : 'Verificación determinística: sin requisitos obligatorios faltantes en el catálogo estructurado.';

        return implode("\n\n", [
            "PESOS CONFIGURADOS:\n{$pesos}",
            "VERIFICACIÓN PREVIA DETERMINÍSTICA:\n{$alertaObligatorios}",
            "OFERTA LABORAL:\n{$ofertaDoc}",
            "PERFIL Y CV DEL CANDIDATO:\n{$candidatoDoc}",
        ]);
    }

    private function validateLlmPayload(array $payload): array
    {
        $validator = Validator::make($payload, [
            'puntaje_matching' => ['required', 'numeric', 'min:0', 'max:100'],
            'dimensiones' => ['required', 'array', 'min:1', 'max:10'],
            'dimensiones.*.criterio' => ['required', 'string', 'max:100'],
            'dimensiones.*.puntaje' => ['required', 'numeric', 'min:0', 'max:100'],
            'dimensiones.*.evidencia_cv' => ['nullable', 'string', 'max:1000'],
            'dimensiones.*.observacion' => ['required', 'string', 'max:1000'],
            'fortalezas' => ['required', 'array'],
            'fortalezas.*' => ['string', 'max:500'],
            'brechas' => ['required', 'array'],
            'brechas.*' => ['string', 'max:500'],
            'justificacion_semantica' => ['required', 'string', 'min:10', 'max:4000'],
        ]);

        if ($validator->fails()) {
            throw new RuntimeException('Esquema JSON de Gemini inválido: ' . $validator->errors()->first());
        }

        return $validator->validated();
    }

    private function mergeDetalles(array $detallesBase, array $dimensionesLlm, array $faltantes): array
    {
        $llmPorCriterio = [];
        foreach ($dimensionesLlm as $dim) {
            $clave = $this->contextBuilder->normalizeText($dim['criterio']);
            $llmPorCriterio[$clave] = $dim;
        }

        $resultado = [];
        foreach ($detallesBase as $base) {
            $clave = $this->contextBuilder->normalizeText($base['criterio']);
            $llm = $llmPorCriterio[$clave] ?? null;

            if ($llm !== null) {
                $partesObs = [];
                if (!empty($llm['evidencia_cv'])) {
                    $partesObs[] = 'Evidencia CV: ' . trim((string) $llm['evidencia_cv']);
                }
                $partesObs[] = trim((string) $llm['observacion']);
                if ($base['criterio'] === 'Tecnologías' && $faltantes !== []) {
                    $partesObs[] = 'Obligatorios faltantes: ' . json_encode($faltantes, JSON_UNESCAPED_UNICODE);
                }

                $resultado[] = [
                    'criterio' => $base['criterio'],
                    'valor_oferta' => $base['valor_oferta'],
                    'valor_postulante' => $base['valor_postulante'],
                    'puntaje' => round((float) $llm['puntaje'], 2),
                    'observacion' => implode("\n", $partesObs),
                ];
            } else {
                $resultado[] = $base;
            }
        }

        return $resultado;
    }

    private function fallback(
        OfertaLaboral $oferta,
        Postulante $postulante,
        ?Curriculum $curriculum,
        array $params,
        string $hashEntrada,
        string $userPrompt,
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
            justificacionSemantica: "Fallback automático a línea base por indisponibilidad o respuesta inválida del LLM.\n" . $baseResult->justificacionSemantica,
            modelo: $baseResult->modelo . ' (fallback)',
            traza: [
                'enfoque' => self::ENFOQUE,
                'proveedor' => 'google_gemini',
                'modelo' => $this->geminiClient->getLlmModel(),
                'hash_entrada' => $hashEntrada,
                'prompt_resumen' => mb_substr($userPrompt, 0, 4000),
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
