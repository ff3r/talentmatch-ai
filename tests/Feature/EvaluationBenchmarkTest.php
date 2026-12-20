<?php

namespace Tests\Feature;

use App\Models\DatasetCaso;
use App\Models\Experimento;
use App\Models\ExperimentoEjecucion;
use App\Models\ExperimentoMetrica;
use App\Models\Usuario;
use App\Services\Evaluation\BenchmarkRunnerService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EvaluationBenchmarkTest extends TestCase
{
    use DatabaseTransactions;

    public function test_benchmark_runner_persiste_ejecuciones_metricas_y_exporta_csv_json(): void
    {
        config()->set('services.gemini.api_key', 'clave-fake-benchmark');
        config()->set('services.gemini.embedding_model', 'gemini-embedding-001');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'embedding' => ['values' => [0.75, 0.55, 0.25, 0.15]],
                'usageMetadata' => ['promptTokenCount' => 120],
            ], 200),
        ]);

        $admin = Usuario::query()->where('email', 'admin@talentmatch.com')->firstOrFail();

        $exp = Experimento::query()->create([
            'codigo' => 'TEST-BENCH-01',
            'nombre' => 'Experimento de prueba PHPUnit',
            'descripcion' => 'Valida ejecucion y exportacion sin red externa.',
            'origen_datos' => 'sintetico',
            'criterios_etiquetado' => 'Escala 0-3',
            'umbral_relevancia' => 2,
            'k_valores' => '3,5',
            'id_usuario_creador' => $admin->id_usuario,
            'estado' => 'borrador',
        ]);

        DatasetCaso::query()->create([
            'id_experimento' => $exp->id_experimento,
            'codigo_caso' => 'TB-01',
            'id_oferta_laboral' => 1,
            'id_postulante' => 1,
            'id_curriculum' => null,
            'relevancia_esperada' => 3,
            'etiqueta_escenario' => 'match_ideal',
            'justificacion_experta' => 'Caso ideal de prueba.',
        ]);
        DatasetCaso::query()->create([
            'id_experimento' => $exp->id_experimento,
            'codigo_caso' => 'TB-02',
            'id_oferta_laboral' => 1,
            'id_postulante' => 2,
            'id_curriculum' => null,
            'relevancia_esperada' => 0,
            'etiqueta_escenario' => 'perfil_no_afin',
            'justificacion_experta' => 'Caso no afin de prueba.',
        ]);

        $exportDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tm_bench_export_' . uniqid();

        try {
            $runner = app(BenchmarkRunnerService::class);
            $res = $runner->run(
                experimento: $exp,
                enfoques: ['baseline_keywords', 'semantic_embeddings'],
                delayMs: 0,
                resume: false,
                useCache: false,
                exportDir: $exportDir
            );

            $this->assertSame(4, $res['ejecutadas']);
            $this->assertSame(4, ExperimentoEjecucion::query()->where('id_experimento', $exp->id_experimento)->count());
            $this->assertSame(4, ExperimentoMetrica::query()->where('id_experimento', $exp->id_experimento)->count());

            foreach (['resumen_metricas.csv', 'ejecuciones_detalle.csv', 'rubrica_dataset.csv', 'reporte_evaluacion.json'] as $file) {
                $this->assertFileExists($exportDir . DIRECTORY_SEPARATOR . $file);
            }

            Sanctum::actingAs($admin);
            $this->getJson("/api/v1/admin/experimentos/{$exp->id_experimento}")
                ->assertStatus(200)
                ->assertJsonPath('data.experimento.codigo', 'TEST-BENCH-01');

            $this->get("/api/v1/admin/experimentos/{$exp->id_experimento}/exportar?formato=resumen_csv")
                ->assertStatus(200);
        } finally {
            if (is_dir($exportDir)) {
                foreach (glob($exportDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
                    @unlink($f);
                }
                @rmdir($exportDir);
            }
        }
    }
}
