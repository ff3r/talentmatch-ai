<?php

namespace App\Services\AI\Strategies;

use App\Contracts\MatchingStrategyInterface;
use App\Models\Curriculum;
use App\Models\OfertaLaboral;
use App\Models\Postulante;
use App\Services\AI\DTO\MatchingResult;
use App\Services\AI\MatchingContextBuilder;

class BaselineKeywordsStrategy implements MatchingStrategyInterface
{
    public const ENFOQUE = 'baseline_keywords';
    public const MODELO = 'baseline-keywords-v3';

    private const STOPWORDS = [
        'para', 'como', 'con', 'los', 'las', 'del', 'por', 'una', 'uno', 'unos', 'unas', 'que', 'mas',
        'pero', 'sus', 'sobre', 'entre', 'desde', 'hasta', 'donde', 'cuando', 'este', 'esta', 'estos',
        'estas', 'ese', 'esa', 'eso', 'todo', 'toda', 'todos', 'todas', 'sin', 'nos', 'ser', 'estar',
        'tener', 'hacer', 'puede', 'pueden', 'debe', 'deben', 'anos', 'ano', 'nivel', 'area', 'puesto',
        'equipo', 'empresa', 'experiencia', 'minima', 'maximo', 'obligatorio', 'deseable', 'trabajo',
        'perfil', 'oferta', 'buscamos', 'profesional', 'profesionales', 'soluciones', 'the', 'and',
        'for', 'with', 'from', 'that', 'this', 'have', 'will', 'your', 'our', 'are', 'you',
    ];

    public function __construct(
        private readonly MatchingContextBuilder $contextBuilder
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
        $cvTexto = trim((string) ($curriculum?->texto_extraido ?? ''));
        $candidatoTexto = $cvTexto !== ''
            ? $cvTexto
            : $this->contextBuilder->buildCandidatoDocument($postulante, $curriculum);

        $lexical = $this->computeLexicalCoverage($ofertaDoc, $candidatoTexto);
        $puntajeEstructurado = (float) $base['puntaje_estructurado'];
        $sumaPesos = (float) $base['suma_pesos'];

        // combina reglas ponderadas v2 con cobertura lexica del cv cuando existe texto extraido
        if ($sumaPesos > 0 && $cvTexto !== '' && $lexical['total_keywords'] > 0) {
            $puntajeFinal = round(($puntajeEstructurado * 0.75) + ($lexical['score'] * 0.25), 2);
        } elseif ($sumaPesos > 0) {
            $puntajeFinal = round($puntajeEstructurado, 2);
        } else {
            $puntajeFinal = round($lexical['score'], 2);
        }

        $faltantes = $base['obligatorios_faltantes'];
        $umbral = (float) $params['umbral_matching'];
        $clasificacion = $this->contextBuilder->classify($puntajeFinal, $umbral, $faltantes);

        $detalles = $base['detalles'];
        $notaLexica = $cvTexto !== ''
            ? "Cobertura léxica CV PDF: {$lexical['matched_count']}/{$lexical['total_keywords']} palabras clave ({$lexical['score']}%)."
            : 'Sin texto extraído del PDF; evaluación basada en perfil estructurado.';

        foreach ($detalles as &$detalle) {
            if ($detalle['criterio'] === 'Tecnologías') {
                $detalle['observacion'] = trim($detalle['observacion'] . "\n" . $notaLexica);
            }
        }
        unset($detalle);

        $fortalezas = [];
        $brechas = [];
        if ($lexical['matched_keywords'] !== []) {
            $fortalezas[] = 'Coincidencias léxicas detectadas: ' . implode(', ', array_slice($lexical['matched_keywords'], 0, 8)) . '.';
        }
        foreach ($faltantes as $req) {
            $brechas[] = 'Requisito obligatorio faltante: ' . $req;
        }
        if ($lexical['missing_keywords'] !== []) {
            $brechas[] = 'Términos de la oferta ausentes en texto del candidato: ' . implode(', ', array_slice($lexical['missing_keywords'], 0, 6)) . '.';
        }

        $lineas = [];
        if ($faltantes !== []) {
            $lineas[] = 'Obligatorios faltantes: ' . implode(', ', $faltantes) . '.';
        }
        $lineas[] = "Evaluación línea base (reglas ponderadas + palabras clave). Umbral vigente: {$umbral}%.";
        $lineas[] = $notaLexica;
        if ($base['explicacion_lineas'] !== []) {
            array_push($lineas, ...$base['explicacion_lineas']);
        }
        $lineas[] = 'Resultado orientativo de apoyo a la decisión humana.';

        $latenciaMs = (int) round((microtime(true) - $inicio) * 1000);
        $hashEntrada = hash('sha256', self::ENFOQUE . '|' . $ofertaDoc . '|' . $candidatoTexto);

        $rawSummary = [
            'puntaje_estructurado' => $puntajeEstructurado,
            'puntaje_lexico' => $lexical['score'],
            'puntaje_final' => $puntajeFinal,
            'keywords_encontradas' => array_slice($lexical['matched_keywords'], 0, 15),
            'keywords_faltantes' => array_slice($lexical['missing_keywords'], 0, 15),
            'obligatorios_faltantes' => $faltantes,
        ];

        return new MatchingResult(
            enfoque: self::ENFOQUE,
            puntajeMatching: $puntajeFinal,
            clasificacion: $clasificacion,
            obligatoriosFaltantes: $faltantes,
            detalles: $detalles,
            justificacionSemantica: implode("\n", $lineas),
            modelo: self::MODELO,
            traza: [
                'enfoque' => self::ENFOQUE,
                'proveedor' => 'local',
                'modelo' => self::MODELO,
                'hash_entrada' => $hashEntrada,
                'prompt_resumen' => mb_substr("Oferta: {$oferta->titulo_puesto} | Keywords: {$lexical['total_keywords']} | CV texto: " . ($cvTexto !== '' ? 'si' : 'no'), 0, 1000),
                'respuesta_cruda_json' => json_encode($rawSummary, JSON_UNESCAPED_UNICODE),
                'latencia_ms' => $latenciaMs,
                'tokens_entrada' => 0,
                'tokens_salida' => 0,
                'costo_estimado_usd' => 0.0,
                'cache_hit' => false,
                'estado' => 'ok',
                'error_detalle' => null,
            ],
            fortalezas: $fortalezas,
            brechas: $brechas,
        );
    }

    private function computeLexicalCoverage(string $ofertaText, string $candidatoText): array
    {
        $ofertaFreq = $this->tokenizeFrequencies($ofertaText);
        $candidatoFreq = $this->tokenizeFrequencies($candidatoText);

        if ($ofertaFreq === []) {
            return [
                'score' => 0.0,
                'total_keywords' => 0,
                'matched_count' => 0,
                'matched_keywords' => [],
                'missing_keywords' => [],
            ];
        }

        // pondera mas las palabras repetidas en la oferta con amortiguacion logaritmica
        $pesoTotal = 0.0;
        $pesoCubierto = 0.0;
        $matched = [];
        $missing = [];

        foreach ($ofertaFreq as $token => $count) {
            $peso = 1.0 + log($count);
            $pesoTotal += $peso;
            if (isset($candidatoFreq[$token])) {
                $pesoCubierto += $peso;
                $matched[] = $token;
            } else {
                $missing[] = $token;
            }
        }

        return [
            'score' => $pesoTotal > 0 ? round(min(100.0, ($pesoCubierto / $pesoTotal) * 100.0), 2) : 0.0,
            'total_keywords' => count($ofertaFreq),
            'matched_count' => count($matched),
            'matched_keywords' => $matched,
            'missing_keywords' => $missing,
        ];
    }

    private function tokenizeFrequencies(string $text): array
    {
        $normalized = $this->contextBuilder->normalizeText($text);
        $tokens = preg_split('/[^a-z0-9+#.-]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $stopwords = array_flip(self::STOPWORDS);
        $freqs = [];

        foreach ($tokens as $token) {
            $token = trim($token, '.-');
            if (mb_strlen($token) < 2 || ctype_digit($token) || isset($stopwords[$token])) {
                continue;
            }
            $freqs[$token] = ($freqs[$token] ?? 0) + 1;
        }

        return $freqs;
    }
}
