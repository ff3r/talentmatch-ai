<?php

namespace Tests\Feature;

use App\Jobs\EvaluatePostulacionJob;
use App\Models\Coincidencia;
use App\Models\Curriculum;
use App\Models\EmbeddingCache;
use App\Models\EvaluacionDetalle;
use App\Models\EvaluacionIa;
use App\Models\IaTraza;
use App\Models\OfertaLaboral;
use App\Models\Postulacion;
use App\Models\Postulante;
use App\Services\AI\MatchingOrchestratorService;
use App\Services\CvPdfExtractorService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MatchingAiEngineTest extends TestCase
{
    use DatabaseTransactions;

    public function test_baseline_keywords_evalua_texto_extraido_de_pdf_real_y_persiste_traza(): void
    {
        $tmpPdf = storage_path('app/private/cv/test_b5_real.pdf');
        if (!is_dir(dirname($tmpPdf))) {
            mkdir(dirname($tmpPdf), 0755, true);
        }
        file_put_contents($tmpPdf, $this->buildMinimalPdf(
            'Carlos Eduardo Lopez Desarrollador Full Stack PHP MySQL Comunicacion Liderazgo 6 anos de experiencia'
        ));

        try {
            $extractor = app(CvPdfExtractorService::class);
            $extraction = $extractor->extractFromFile($tmpPdf);
            $this->assertSame('procesado', $extraction['estado_extraccion']);

            $cv = Curriculum::query()->where('id_postulante', 1)->where('es_actual', true)->firstOrFail();
            $cv->update($extraction);

            $oferta = OfertaLaboral::query()->findOrFail(1);
            $postulante = Postulante::query()->findOrFail(1);

            $orchestrator = app(MatchingOrchestratorService::class);
            $res = $orchestrator->evaluateAndPersist($oferta, $postulante, $cv, 'baseline_keywords');

            $this->assertSame('baseline_keywords', $res['enfoque']);
            $this->assertGreaterThan(0, $res['puntaje_matching']);
            $this->assertSame('ok', $res['traza']['estado']);
            $this->assertSame('local', $res['traza']['proveedor']);

            $coincidencia = Coincidencia::query()->findOrFail($res['id_coincidencia']);
            $this->assertSame($res['id_evaluacion_ia'], (int) $coincidencia->id_evaluacion_vigente);
            $this->assertFalse((bool) $coincidencia->requiere_recalculo);

            $this->assertSame(5, EvaluacionDetalle::query()->where('id_evaluacion_ia', $res['id_evaluacion_ia'])->count());
            $traza = IaTraza::query()->findOrFail($res['id_ia_traza']);
            $this->assertSame('baseline_keywords', $traza->enfoque);
            $this->assertSame('ok', $traza->estado);
            $this->assertSame($res['id_evaluacion_ia'], (int) $traza->id_evaluacion_ia);
        } finally {
            if (is_file($tmpPdf)) {
                @unlink($tmpPdf);
            }
        }
    }

    public function test_semantic_embeddings_calcula_coseno_y_reutiliza_embedding_cache(): void
    {
        config()->set('services.gemini.api_key', 'clave-prueba-embeddings');
        config()->set('services.gemini.embedding_model', 'gemini-embedding-001');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['embedding' => ['values' => [0.8, 0.6, 0.0, 0.0]]], 200)
                ->push(['embedding' => ['values' => [0.78, 0.62, 0.0, 0.0]]], 200),
        ]);

        $oferta = OfertaLaboral::query()->findOrFail(1);
        $postulante = Postulante::query()->findOrFail(1);
        $cv = Curriculum::query()->where('id_postulante', 1)->where('es_actual', true)->first();

        $orchestrator = app(MatchingOrchestratorService::class);
        $cacheAntes = EmbeddingCache::query()->count();

        $primera = $orchestrator->evaluateAndPersist($oferta, $postulante, $cv, 'semantic_embeddings');
        $this->assertSame('semantic_embeddings', $primera['enfoque']);
        $this->assertSame('ok', $primera['traza']['estado']);
        $this->assertFalse($primera['traza']['cache_hit']);
        $this->assertSame($cacheAntes + 2, EmbeddingCache::query()->count());
        Http::assertSentCount(2);

        // la segunda corrida con mismos textos debe resolver 100 por ciento desde embedding_cache
        $segunda = $orchestrator->evaluateAndPersist($oferta, $postulante, $cv, 'semantic_embeddings');
        $this->assertSame('ok', $segunda['traza']['estado']);
        $this->assertTrue($segunda['traza']['cache_hit']);
        $this->assertSame(0, $segunda['traza']['tokens_entrada']);
        Http::assertSentCount(2);
    }

    public function test_hybrid_llm_valido_envia_parametros_estrictos_y_respeta_obligatorios_faltantes(): void
    {
        config()->set('services.gemini.api_key', 'clave-prueba-flash');
        config()->set('services.gemini.llm_model', 'gemini-3.5-flash-lite');

        $llmPayload = [
            'puntaje_matching' => 91.5,
            'dimensiones' => [
                ['criterio' => 'Experiencia', 'puntaje' => 92, 'evidencia_cv' => '5 anos en desarrollo backend', 'observacion' => 'Supera el minimo pedido'],
                ['criterio' => 'Tecnologías', 'puntaje' => 88, 'evidencia_cv' => 'Experiencia en MySQL y APIs', 'observacion' => 'Buen dominio tecnico'],
                ['criterio' => 'Formación', 'puntaje' => 90, 'evidencia_cv' => 'Bachiller en Ingenieria de Software', 'observacion' => 'Formacion acorde'],
                ['criterio' => 'Competencias', 'puntaje' => 90, 'evidencia_cv' => 'Trabajo colaborativo', 'observacion' => 'Comunicacion adecuada'],
                ['criterio' => 'Idiomas', 'puntaje' => 85, 'evidencia_cv' => 'Ingles B2', 'observacion' => 'Nivel intermedio alto'],
            ],
            'fortalezas' => ['Experiencia solida en backend'],
            'brechas' => ['Falta demostrar tecnologia obligatoria faltante'],
            'justificacion_semantica' => 'El candidato muestra experiencia real en proyectos web y manejo de bases de datos.',
        ];

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['error' => ['message' => 'Rate limited']], 429)
                ->push([
                    'candidates' => [
                        ['content' => ['parts' => [['text' => json_encode($llmPayload)]]]],
                    ],
                    'usageMetadata' => [
                        'promptTokenCount' => 420,
                        'candidatesTokenCount' => 180,
                    ],
                ], 200),
        ]);

        // oferta 2 exige JavaScript obligatorio que el postulante 1 no registra en catalogo
        $oferta = OfertaLaboral::query()->findOrFail(2);
        $postulante = Postulante::query()->findOrFail(1);
        $cv = Curriculum::query()->where('id_postulante', 1)->where('es_actual', true)->first();

        $orchestrator = app(MatchingOrchestratorService::class);
        $res = $orchestrator->evaluateAndPersist($oferta, $postulante, $cv, 'hybrid_llm');

        Http::assertSent(function ($request) {
            $body = $request->data();
            return str_contains($request->url(), 'gemini-3.5-flash-lite:generateContent')
                && $request->hasHeader('x-goog-api-key', 'clave-prueba-flash')
                && ($body['generationConfig']['temperature'] ?? null) === 0.1
                && ($body['generationConfig']['responseMimeType'] ?? null) === 'application/json';
        });

        $this->assertSame('hybrid_llm', $res['enfoque']);
        $this->assertSame('ok', $res['traza']['estado']);
        $this->assertNotEmpty($res['obligatorios_faltantes']);
        // aunque el llm dio 91.5, un obligatorio faltante limita la clasificacion a Medio
        $this->assertSame('Medio', $res['clasificacion']);
        $this->assertStringContainsString('Obligatorios faltantes:', $res['justificacion_semantica']);

        $traza = IaTraza::query()->findOrFail($res['id_ia_traza']);
        $this->assertSame(420, (int) $traza->tokens_entrada);
        $this->assertSame(180, (int) $traza->tokens_salida);
        $this->assertGreaterThan(0, (float) $traza->costo_estimado_usd);
    }

    public function test_hybrid_llm_cae_a_fallback_ante_clave_invalida_error_http_o_json_malformado(): void
    {
        $oferta = OfertaLaboral::query()->findOrFail(1);
        $postulante = Postulante::query()->findOrFail(1);
        $cv = Curriculum::query()->where('id_postulante', 1)->where('es_actual', true)->first();
        $orchestrator = app(MatchingOrchestratorService::class);

        // caso sin api key configurada
        config()->set('services.gemini.api_key', '');
        $sinKey = $orchestrator->evaluateAndPersist($oferta, $postulante, $cv, 'hybrid_llm');
        $this->assertSame('fallback', $sinKey['traza']['estado']);
        $this->assertStringContainsString('GEMINI_API_KEY', (string) $sinKey['traza']['error_detalle']);

        // caso json malformado seguido de error http 500 en la misma secuencia
        config()->set('services.gemini.api_key', 'clave-prueba');
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'candidates' => [
                        ['content' => ['parts' => [['text' => 'esto no es json valido']]]],
                    ],
                ], 200)
                ->push(['error' => 'internal'], 500),
        ]);

        $malJson = $orchestrator->evaluateAndPersist($oferta, $postulante, $cv, 'hybrid_llm');
        $this->assertSame('fallback', $malJson['traza']['estado']);
        $this->assertStringContainsString('malformada', (string) $malJson['traza']['error_detalle']);

        $err500 = $orchestrator->evaluateAndPersist($oferta, $postulante, $cv, 'hybrid_llm');
        $this->assertSame('fallback', $err500['traza']['estado']);
        $this->assertStringContainsString('500', (string) $err500['traza']['error_detalle']);
        $this->assertNotNull(EvaluacionIa::query()->find($err500['id_evaluacion_ia']));
    }

    public function test_evaluate_postulacion_job_ejecuta_evaluacion_y_actualiza_coincidencia(): void
    {
        $postulacion = Postulacion::query()->findOrFail(1);

        EvaluatePostulacionJob::dispatchSync($postulacion->id_postulacion, 'baseline_keywords');

        $coincidencia = Coincidencia::query()
            ->where('id_oferta_laboral', $postulacion->id_oferta_laboral)
            ->where('id_postulante', $postulacion->id_postulante)
            ->firstOrFail();

        $this->assertFalse((bool) $coincidencia->requiere_recalculo);
        $traza = IaTraza::query()->where('id_evaluacion_ia', $coincidencia->id_evaluacion_vigente)->first();
        $this->assertNotNull($traza);
        $this->assertSame('baseline_keywords', $traza->enfoque);
        $this->assertSame('ok', $traza->estado);
    }

    private function buildMinimalPdf(string $text): string
    {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT\n/F1 12 Tf\n50 750 Td\n({$escaped}) Tj\nET\n";
        $objs = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            4 => '<< /Length ' . strlen($stream) . " >>\nstream\n{$stream}endstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objs as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objs); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= 'trailer' . "\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }
}
