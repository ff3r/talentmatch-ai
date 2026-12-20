<?php

namespace Tests\Unit;

use App\Services\Evaluation\RankingMetricsService;
use PHPUnit\Framework\TestCase;

class RankingMetricsServiceTest extends TestCase
{
    public function test_calcula_metricas_conocidas_por_oferta_de_forma_exacta(): void
    {
        $service = new RankingMetricsService();

        // conjunto ordenado manualmente: rels [3, 1, 2, 3, 0, 2] con puntajes [95, 80, 72, 61, 50, 30]
        $rows = [
            ['id_dataset_caso' => 6, 'relevancia_esperada' => 2, 'puntaje_obtenido' => 30.0, 'latencia_ms' => 100, 'tokens_entrada' => 10, 'tokens_salida' => 5, 'costo_estimado_usd' => 0.001, 'estado' => 'ok'],
            ['id_dataset_caso' => 2, 'relevancia_esperada' => 1, 'puntaje_obtenido' => 80.0, 'latencia_ms' => 200, 'tokens_entrada' => 20, 'tokens_salida' => 10, 'costo_estimado_usd' => 0.002, 'estado' => 'fallback'],
            ['id_dataset_caso' => 1, 'relevancia_esperada' => 3, 'puntaje_obtenido' => 95.0, 'latencia_ms' => 300, 'tokens_entrada' => 30, 'tokens_salida' => 15, 'costo_estimado_usd' => 0.003, 'estado' => 'ok'],
            ['id_dataset_caso' => 5, 'relevancia_esperada' => 0, 'puntaje_obtenido' => 50.0, 'latencia_ms' => 400, 'tokens_entrada' => 40, 'tokens_salida' => 20, 'costo_estimado_usd' => 0.004, 'estado' => 'ok'],
            ['id_dataset_caso' => 3, 'relevancia_esperada' => 2, 'puntaje_obtenido' => 72.0, 'latencia_ms' => 500, 'tokens_entrada' => 50, 'tokens_salida' => 25, 'costo_estimado_usd' => 0.005, 'estado' => 'ok'],
            ['id_dataset_caso' => 4, 'relevancia_esperada' => 3, 'puntaje_obtenido' => 61.0, 'latencia_ms' => 600, 'tokens_entrada' => 60, 'tokens_salida' => 30, 'costo_estimado_usd' => 0.006, 'estado' => 'ok'],
        ];

        $m = $service->evaluateOffer($rows, umbralRelevancia: 2, umbralMatching: 60.0);

        $this->assertSame(6, $m['total_casos']);
        $this->assertSame(4, $m['total_relevantes']);
        $this->assertSame(0.6667, $m['precision_at_3']);
        $this->assertSame(0.6, $m['precision_at_5']);
        $this->assertSame(0.75, $m['recall_at_5']);
        $this->assertSame(0.8322, $m['ndcg_at_5']);
        $this->assertSame(1.0, $m['mrr']);
        $this->assertSame(0.6667, $m['accuracy_binaria']);
        $this->assertSame(0.75, $m['f1_score']);
        $this->assertSame(350.0, $m['latencia_media_ms']);
        $this->assertSame(575.0, $m['latencia_p95_ms']);
        $this->assertSame(315, $m['tokens_totales']);
        $this->assertSame(0.021, $m['costo_total_usd']);
        $this->assertSame(0.1667, $m['tasa_fallback']);
    }

    public function test_calcula_mrr_y_resumen_global_con_multiples_ofertas(): void
    {
        $service = new RankingMetricsService();

        $porOferta = [
            1 => [
                ['id_dataset_caso' => 1, 'relevancia_esperada' => 0, 'puntaje_obtenido' => 70.0, 'latencia_ms' => 100, 'tokens_entrada' => 0, 'tokens_salida' => 0, 'costo_estimado_usd' => 0.0, 'estado' => 'ok'],
                ['id_dataset_caso' => 2, 'relevancia_esperada' => 3, 'puntaje_obtenido' => 65.0, 'latencia_ms' => 200, 'tokens_entrada' => 0, 'tokens_salida' => 0, 'costo_estimado_usd' => 0.0, 'estado' => 'ok'],
            ],
            2 => [
                ['id_dataset_caso' => 3, 'relevancia_esperada' => 3, 'puntaje_obtenido' => 90.0, 'latencia_ms' => 300, 'tokens_entrada' => 0, 'tokens_salida' => 0, 'costo_estimado_usd' => 0.0, 'estado' => 'ok'],
                ['id_dataset_caso' => 4, 'relevancia_esperada' => 0, 'puntaje_obtenido' => 20.0, 'latencia_ms' => 400, 'tokens_entrada' => 0, 'tokens_salida' => 0, 'costo_estimado_usd' => 0.0, 'estado' => 'ok'],
            ],
        ];

        $res = $service->evaluateGlobal($porOferta, umbralRelevancia: 2, umbralMatching: 60.0);

        $this->assertSame(0.5, $res['por_oferta'][1]['mrr']);
        $this->assertSame(1.0, $res['por_oferta'][2]['mrr']);
        // macro promedio de mrr entre ambas ofertas: (0.5 + 1.0) / 2
        $this->assertSame(0.75, $res['global']['mrr']);
        $this->assertSame(4, $res['global']['total_casos']);
        $this->assertSame(2, $res['global']['total_relevantes']);
        // confusion global: tp=2, fp=1, tn=1, fn=0 -> accuracy=0.75, f1=0.8
        $this->assertSame(0.75, $res['global']['accuracy_binaria']);
        $this->assertSame(0.8, $res['global']['f1_score']);
    }
}
