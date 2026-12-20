<?php

namespace App\Services\AI;

use App\Models\EmbeddingCache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiClient
{
    private const BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models';

    // tarifas oficiales de referencia en usd por millon de tokens para calculo de costos
    private const FLASH_INPUT_USD_PER_M = 0.30;
    private const FLASH_OUTPUT_USD_PER_M = 2.50;
    private const EMBEDDING_INPUT_USD_PER_M = 0.15;

    public function getLlmModel(): string
    {
        return (string) config('services.gemini.llm_model', 'gemini-3.5-flash-lite');
    }

    public function getEmbeddingModel(): string
    {
        return (string) config('services.gemini.embedding_model', 'gemini-embedding-001');
    }

    public function getFreeTierDelayMs(): int
    {
        return max(0, (int) config('services.gemini.free_tier_delay_ms', 4500));
    }

    public function hasApiKey(): bool
    {
        return trim((string) config('services.gemini.api_key', '')) !== '';
    }

    public function embedText(string $text, bool $useCache = true): array
    {
        $inicio = microtime(true);
        $model = $this->getEmbeddingModel();
        $normalized = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if ($normalized === '') {
            throw new RuntimeException('No existe contenido de texto para generar embedding.');
        }

        $hash = hash('sha256', $model . '|' . $normalized);

        if ($useCache) {
            $cached = EmbeddingCache::query()->find($hash);
            if ($cached) {
                $vector = json_decode($cached->vector_json, true);
                if (is_array($vector) && $vector !== []) {
                    return [
                        'vector' => array_map('floatval', $vector),
                        'dimensiones' => (int) $cached->dimensiones,
                        'modelo' => $cached->modelo,
                        'hash_texto' => $hash,
                        'latencia_ms' => (int) round((microtime(true) - $inicio) * 1000),
                        'tokens_entrada' => 0,
                        'tokens_salida' => 0,
                        'costo_estimado_usd' => 0.0,
                        'cache_hit' => true,
                        'raw_json' => null,
                    ];
                }
            }
        }

        $apiKey = $this->requireApiKey();
        $timeout = $this->getTimeoutSeconds();
        $url = self::BASE_URL . "/{$model}:embedContent";

        $response = $this->sendWithRetry($url, $apiKey, $timeout, [
            'model' => "models/{$model}",
            'content' => [
                'parts' => [
                    ['text' => $normalized],
                ],
            ],
        ]);

        $rawBody = $response->body();
        $payload = $response->json();
        $values = $payload['embedding']['values'] ?? null;

        if (!is_array($values) || $values === []) {
            throw new RuntimeException('La respuesta de Gemini Embedding no incluyó un vector válido.');
        }

        $vector = array_map('floatval', $values);
        $dimensiones = count($vector);
        $latenciaMs = (int) round((microtime(true) - $inicio) * 1000);
        $tokensEntrada = (int) ($payload['usageMetadata']['promptTokenCount'] ?? max(1, (int) ceil(mb_strlen($normalized) / 4)));
        $costoUsd = round(($tokensEntrada / 1_000_000) * self::EMBEDDING_INPUT_USD_PER_M, 6);

        EmbeddingCache::query()->updateOrCreate(
            ['hash_texto' => $hash],
            [
                'modelo' => $model,
                'dimensiones' => $dimensiones,
                'vector_json' => json_encode($vector),
            ]
        );

        return [
            'vector' => $vector,
            'dimensiones' => $dimensiones,
            'modelo' => $model,
            'hash_texto' => $hash,
            'latencia_ms' => $latenciaMs,
            'tokens_entrada' => $tokensEntrada,
            'tokens_salida' => 0,
            'costo_estimado_usd' => $costoUsd,
            'cache_hit' => false,
            'raw_json' => mb_substr($rawBody, 0, 2000),
        ];
    }

    public function generateStructuredEvaluation(string $systemPrompt, string $userPrompt): array
    {
        $inicio = microtime(true);
        $apiKey = $this->requireApiKey();
        $model = $this->getLlmModel();
        $timeout = $this->getTimeoutSeconds();
        $url = self::BASE_URL . "/{$model}:generateContent";

        $response = $this->sendWithRetry($url, $apiKey, $timeout, [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemPrompt],
                ],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $userPrompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.1,
                'responseMimeType' => 'application/json',
            ],
        ]);

        $latenciaMs = (int) round((microtime(true) - $inicio) * 1000);
        $rawBody = $response->body();
        $payload = $response->json();

        $text = $payload['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            throw new RuntimeException('Gemini no devolvió contenido textual evaluable.');
        }

        $cleanJson = $this->stripCodeFences($text);
        $decoded = json_decode($cleanJson, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('La salida JSON de Gemini está malformada.');
        }

        $usage = $payload['usageMetadata'] ?? [];
        $tokensEntrada = (int) ($usage['promptTokenCount'] ?? 0);
        $tokensSalida = (int) ($usage['candidatesTokenCount'] ?? 0);
        $costoUsd = round(
            ($tokensEntrada / 1_000_000) * self::FLASH_INPUT_USD_PER_M
            + ($tokensSalida / 1_000_000) * self::FLASH_OUTPUT_USD_PER_M,
            6
        );

        return [
            'parsed' => $decoded,
            'raw_json' => $rawBody,
            'modelo' => $model,
            'latencia_ms' => $latenciaMs,
            'tokens_entrada' => $tokensEntrada,
            'tokens_salida' => $tokensSalida,
            'costo_estimado_usd' => $costoUsd,
        ];
    }

    private function sendWithRetry(string $url, string $apiKey, int $timeout, array $body)
    {
        $maxAttempts = 3;
        $baseBackoffMs = app()->runningUnitTests() ? 10 : 1000;

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->retry(
                $maxAttempts,
                static fn (int $attempt) => $baseBackoffMs * (2 ** ($attempt - 1)),
                static function ($exception) {
                    if ($exception instanceof ConnectionException) {
                        return true;
                    }
                    if ($exception instanceof RequestException) {
                        $status = $exception->response?->status();
                        return in_array($status, [429, 503], true);
                    }
                    return false;
                },
                throw: false
            )
            ->post($url, $body);

        if ($response->failed()) {
            $status = $response->status();
            $snippet = mb_substr(trim($response->body()), 0, 300);
            throw new RuntimeException("Error HTTP {$status} al invocar Gemini: {$snippet}");
        }

        return $response;
    }

    private function requireApiKey(): string
    {
        $apiKey = trim((string) config('services.gemini.api_key', ''));
        if ($apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY no configurada en el entorno.');
        }

        return $apiKey;
    }

    private function getTimeoutSeconds(): int
    {
        return max(5, min(60, (int) config('services.gemini.timeout', 25)));
    }

    private function stripCodeFences(string $text): string
    {
        $trimmed = trim($text);
        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*/i', '', $trimmed) ?? $trimmed;
            $trimmed = preg_replace('/\s*```$/', '', $trimmed) ?? $trimmed;
        }

        return trim($trimmed);
    }
}
