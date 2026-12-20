<?php

namespace App\Console\Commands;

use App\Models\Experimento;
use App\Services\AI\GeminiClient;
use App\Services\Evaluation\BenchmarkRunnerService;
use Illuminate\Console\Command;
use Throwable;

class RunBenchmarkCommand extends Command
{
    protected $signature = 'talentmatch:benchmark
        {--experimento=EVAL-IA-01 : Código del experimento a ejecutar}
        {--enfoques=baseline_keywords,semantic_embeddings,hybrid_llm : Lista separada por comas de enfoques}
        {--delay-ms= : Pausa en milisegundos entre llamadas al LLM}
        {--resume : Omite casos ya ejecutados con estado ok}
        {--no-cache : Ignora embedding_cache al calcular embeddings}
        {--oferta= : ID opcional de una sola oferta para corrida parcial}
        {--export-dir=storage/app/exports/evaluacion_ia : Directorio de salida para CSV y JSON}';

    protected $description = 'Ejecuta la batería reproducible de evaluación de matching IA y exporta métricas CSV/JSON.';

    public function handle(BenchmarkRunnerService $runner, GeminiClient $geminiClient): int
    {
        $codigo = trim((string) $this->option('experimento'));
        $experimento = Experimento::query()->where('codigo', $codigo)->first();

        if (!$experimento) {
            $this->error("No existe el experimento '{$codigo}'. Ejecuta primero: php artisan db:seed --class=ExperimentalDatasetSeeder");

            return self::FAILURE;
        }

        $enfoques = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('enfoques')))));
        $delayOption = $this->option('delay-ms');
        $delayMs = ($delayOption !== null && $delayOption !== '')
            ? max(0, (int) $delayOption)
            : $geminiClient->getFreeTierDelayMs();
        $resume = (bool) $this->option('resume');
        $useCache = !(bool) $this->option('no-cache');
        $exportDir = trim((string) $this->option('export-dir'));
        $onlyOfferId = $this->option('oferta') ? (int) $this->option('oferta') : null;

        $this->info("Iniciando benchmark {$experimento->codigo} | enfoques=" . implode(',', $enfoques) . " | delay_ms={$delayMs} | resume=" . ($resume ? 'si' : 'no') . ' | cache=' . ($useCache ? 'si' : 'no'));

        try {
            $resultado = $runner->run(
                experimento: $experimento,
                enfoques: $enfoques,
                delayMs: $delayMs,
                resume: $resume,
                useCache: $useCache,
                exportDir: $exportDir,
                onlyOfferId: $onlyOfferId,
                onProgress: function (array $info): void {
                    $tag = $info['skipped'] ? 'SKIP' : strtoupper((string) $info['estado']);
                    $this->line(sprintf(
                        '  [%s] %-19s %-10s puntaje=%6.2f latencia=%dms',
                        $tag,
                        $info['enfoque'],
                        $info['codigo_caso'],
                        $info['puntaje'],
                        $info['latencia_ms']
                    ));
                }
            );
        } catch (Throwable $e) {
            $this->error('Error al ejecutar benchmark: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info(sprintf(
            'Benchmark finalizado: ejecutadas=%d, omitidas_resume=%d, fallbacks=%d',
            $resultado['ejecutadas'],
            $resultado['omitidas_resume'],
            $resultado['fallbacks']
        ));

        $tabla = [];
        foreach ($resultado['metricas'] as $enfoque => $data) {
            $g = $data['global'];
            $tabla[] = [
                $enfoque,
                number_format($g['precision_at_3'], 4),
                number_format($g['precision_at_5'], 4),
                number_format($g['recall_at_5'], 4),
                number_format($g['ndcg_at_5'], 4),
                number_format($g['mrr'], 4),
                number_format($g['accuracy_binaria'], 4),
                number_format($g['f1_score'], 4),
                number_format($g['latencia_media_ms'], 1),
                $g['tokens_totales'],
                number_format($g['tasa_fallback'] * 100, 1) . '%',
            ];
        }

        $this->table(
            ['Enfoque', 'P@3', 'P@5', 'R@5', 'NDCG@5', 'MRR', 'Acc', 'F1', 'Lat(ms)', 'Tokens', 'Fallback'],
            $tabla
        );

        if (!empty($resultado['archivos_exportados'])) {
            $this->info('Archivos exportados:');
            foreach ($resultado['archivos_exportados'] as $nombre => $ruta) {
                $this->line("  - {$nombre}: {$ruta}");
            }
        }

        return self::SUCCESS;
    }
}
