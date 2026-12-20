<?php

namespace App\Services\Evaluation;

class RankingMetricsService
{
    public function evaluateOffer(
        array $rows,
        int $umbralRelevancia = 2,
        float $umbralMatching = 60.0
    ): array {
        $total = count($rows);
        if ($total === 0) {
            return $this->emptyMetrics();
        }

        // ordena candidatos de mayor a menor puntaje con desempate estable por id_dataset_caso
        usort($rows, static function (array $a, array $b): int {
            $cmp = ((float) $b['puntaje_obtenido']) <=> ((float) $a['puntaje_obtenido']);
            if ($cmp !== 0) {
                return $cmp;
            }

            return ((int) ($a['id_dataset_caso'] ?? 0)) <=> ((int) ($b['id_dataset_caso'] ?? 0));
        });

        $relevantesTotal = 0;
        foreach ($rows as $row) {
            if ((int) $row['relevancia_esperada'] >= $umbralRelevancia) {
                $relevantesTotal++;
            }
        }

        $precisionAt3 = $this->precisionAtK($rows, 3, $umbralRelevancia);
        $precisionAt5 = $this->precisionAtK($rows, 5, $umbralRelevancia);
        $recallAt5 = $this->recallAtK($rows, 5, $umbralRelevancia, $relevantesTotal);
        $ndcgAt5 = $this->ndcgAtK($rows, 5);
        $mrr = $this->meanReciprocalRank($rows, $umbralRelevancia);

        $binary = $this->binaryMetrics($rows, $umbralRelevancia, $umbralMatching);
        $operational = $this->operationalMetrics($rows);

        return [
            'total_casos' => $total,
            'total_relevantes' => $relevantesTotal,
            'precision_at_3' => round($precisionAt3, 4),
            'precision_at_5' => round($precisionAt5, 4),
            'recall_at_5' => round($recallAt5, 4),
            'ndcg_at_5' => round($ndcgAt5, 4),
            'mrr' => round($mrr, 4),
            'accuracy_binaria' => round($binary['accuracy'], 4),
            'f1_score' => round($binary['f1'], 4),
            'latencia_media_ms' => round($operational['latencia_media_ms'], 2),
            'latencia_p95_ms' => round($operational['latencia_p95_ms'], 2),
            'tokens_totales' => $operational['tokens_totales'],
            'costo_total_usd' => round($operational['costo_total_usd'], 6),
            'tasa_fallback' => round($operational['tasa_fallback'], 4),
        ];
    }

    public function evaluateGlobal(
        array $rowsByOffer,
        int $umbralRelevancia = 2,
        float $umbralMatching = 60.0
    ): array {
        $perOfferMetrics = [];
        $allRows = [];

        foreach ($rowsByOffer as $offerId => $rows) {
            if ($rows === []) {
                continue;
            }
            $perOfferMetrics[$offerId] = $this->evaluateOffer($rows, $umbralRelevancia, $umbralMatching);
            array_push($allRows, ...$rows);
        }

        if ($allRows === []) {
            return [
                'por_oferta' => [],
                'global' => $this->emptyMetrics(),
            ];
        }

        $numOffers = count($perOfferMetrics);
        $macroAvg = static function (string $key) use ($perOfferMetrics, $numOffers): float {
            $sum = 0.0;
            foreach ($perOfferMetrics as $m) {
                $sum += (float) $m[$key];
            }

            return $numOffers > 0 ? round($sum / $numOffers, 4) : 0.0;
        };

        $relevantesTotal = 0;
        foreach ($allRows as $row) {
            if ((int) $row['relevancia_esperada'] >= $umbralRelevancia) {
                $relevantesTotal++;
            }
        }

        $binary = $this->binaryMetrics($allRows, $umbralRelevancia, $umbralMatching);
        $operational = $this->operationalMetrics($allRows);

        return [
            'por_oferta' => $perOfferMetrics,
            'global' => [
                'total_casos' => count($allRows),
                'total_relevantes' => $relevantesTotal,
                'precision_at_3' => $macroAvg('precision_at_3'),
                'precision_at_5' => $macroAvg('precision_at_5'),
                'recall_at_5' => $macroAvg('recall_at_5'),
                'ndcg_at_5' => $macroAvg('ndcg_at_5'),
                'mrr' => $macroAvg('mrr'),
                'accuracy_binaria' => round($binary['accuracy'], 4),
                'f1_score' => round($binary['f1'], 4),
                'latencia_media_ms' => round($operational['latencia_media_ms'], 2),
                'latencia_p95_ms' => round($operational['latencia_p95_ms'], 2),
                'tokens_totales' => $operational['tokens_totales'],
                'costo_total_usd' => round($operational['costo_total_usd'], 6),
                'tasa_fallback' => round($operational['tasa_fallback'], 4),
            ],
        ];
    }

    private function precisionAtK(array $sortedRows, int $k, int $umbralRelevancia): float
    {
        $top = array_slice($sortedRows, 0, $k);
        $denom = count($top);
        if ($denom === 0) {
            return 0.0;
        }

        $hits = 0;
        foreach ($top as $row) {
            if ((int) $row['relevancia_esperada'] >= $umbralRelevancia) {
                $hits++;
            }
        }

        return $hits / $denom;
    }

    private function recallAtK(array $sortedRows, int $k, int $umbralRelevancia, int $relevantesTotal): float
    {
        if ($relevantesTotal <= 0) {
            return 0.0;
        }

        $top = array_slice($sortedRows, 0, $k);
        $hits = 0;
        foreach ($top as $row) {
            if ((int) $row['relevancia_esperada'] >= $umbralRelevancia) {
                $hits++;
            }
        }

        return $hits / $relevantesTotal;
    }

    private function ndcgAtK(array $sortedRows, int $k): float
    {
        $dcg = $this->dcgAtK(array_map(static fn ($r) => (int) $r['relevancia_esperada'], $sortedRows), $k);
        $ideal = array_map(static fn ($r) => (int) $r['relevancia_esperada'], $sortedRows);
        rsort($ideal);
        $idcg = $this->dcgAtK($ideal, $k);

        return $idcg > 0.0 ? ($dcg / $idcg) : 0.0;
    }

    private function dcgAtK(array $relevancias, int $k): float
    {
        $top = array_slice($relevancias, 0, $k);
        $sum = 0.0;
        foreach ($top as $idx => $rel) {
            $gain = (2 ** $rel) - 1;
            $discount = log($idx + 2, 2);
            $sum += $gain / $discount;
        }

        return $sum;
    }

    private function meanReciprocalRank(array $sortedRows, int $umbralRelevancia): float
    {
        foreach ($sortedRows as $idx => $row) {
            if ((int) $row['relevancia_esperada'] >= $umbralRelevancia) {
                return 1.0 / ($idx + 1);
            }
        }

        return 0.0;
    }

    private function binaryMetrics(array $rows, int $umbralRelevancia, float $umbralMatching): array
    {
        $tp = 0;
        $tn = 0;
        $fp = 0;
        $fn = 0;

        foreach ($rows as $row) {
            $actual = (int) $row['relevancia_esperada'] >= $umbralRelevancia;
            $predicted = (float) $row['puntaje_obtenido'] >= $umbralMatching;

            if ($actual && $predicted) {
                $tp++;
            } elseif (!$actual && !$predicted) {
                $tn++;
            } elseif (!$actual && $predicted) {
                $fp++;
            } else {
                $fn++;
            }
        }

        $total = $tp + $tn + $fp + $fn;
        $accuracy = $total > 0 ? ($tp + $tn) / $total : 0.0;
        $precision = ($tp + $fp) > 0 ? $tp / ($tp + $fp) : 0.0;
        $recall = ($tp + $fn) > 0 ? $tp / ($tp + $fn) : 0.0;
        $f1 = ($precision + $recall) > 0 ? (2 * $precision * $recall) / ($precision + $recall) : 0.0;

        return [
            'accuracy' => $accuracy,
            'f1' => $f1,
        ];
    }

    private function operationalMetrics(array $rows): array
    {
        $count = count($rows);
        if ($count === 0) {
            return [
                'latencia_media_ms' => 0.0,
                'latencia_p95_ms' => 0.0,
                'tokens_totales' => 0,
                'costo_total_usd' => 0.0,
                'tasa_fallback' => 0.0,
            ];
        }

        $latencias = [];
        $tokensTotales = 0;
        $costoTotal = 0.0;
        $fallbacks = 0;

        foreach ($rows as $row) {
            $latencias[] = (float) ($row['latencia_ms'] ?? 0);
            $tokensTotales += (int) ($row['tokens_entrada'] ?? 0) + (int) ($row['tokens_salida'] ?? 0);
            $costoTotal += (float) ($row['costo_estimado_usd'] ?? 0.0);
            if (($row['estado'] ?? 'ok') === 'fallback') {
                $fallbacks++;
            }
        }

        sort($latencias);
        $media = array_sum($latencias) / $count;
        $p95 = $this->percentile($latencias, 95.0);

        return [
            'latencia_media_ms' => $media,
            'latencia_p95_ms' => $p95,
            'tokens_totales' => $tokensTotales,
            'costo_total_usd' => $costoTotal,
            'tasa_fallback' => $fallbacks / $count,
        ];
    }

    private function percentile(array $sortedValues, float $p): float
    {
        $n = count($sortedValues);
        if ($n === 0) {
            return 0.0;
        }
        if ($n === 1) {
            return (float) $sortedValues[0];
        }

        $rank = ($p / 100.0) * ($n - 1);
        $lower = (int) floor($rank);
        $upper = (int) ceil($rank);
        $fraction = $rank - $lower;

        return (float) $sortedValues[$lower] + ($fraction * ((float) $sortedValues[$upper] - (float) $sortedValues[$lower]));
    }

    private function emptyMetrics(): array
    {
        return [
            'total_casos' => 0,
            'total_relevantes' => 0,
            'precision_at_3' => 0.0,
            'precision_at_5' => 0.0,
            'recall_at_5' => 0.0,
            'ndcg_at_5' => 0.0,
            'mrr' => 0.0,
            'accuracy_binaria' => 0.0,
            'f1_score' => 0.0,
            'latencia_media_ms' => 0.0,
            'latencia_p95_ms' => 0.0,
            'tokens_totales' => 0,
            'costo_total_usd' => 0.0,
            'tasa_fallback' => 0.0,
        ];
    }
}
