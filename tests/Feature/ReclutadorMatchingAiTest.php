<?php

namespace Tests\Feature;

use App\Models\IaTraza;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReclutadorMatchingAiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_evaluacion_hybrid_llm_valida_y_traza_en_ia_traza(): void
    {
        config()->set('services.gemini.api_key', 'clave-fake-reclutador');
        config()->set('services.gemini.llm_model', 'gemini-3.5-flash-lite');

        $payload = [
            'puntaje_matching' => 88.5,
            'dimensiones' => [
                ['criterio' => 'Experiencia', 'puntaje' => 90, 'evidencia_cv' => '5 anos PHP', 'observacion' => 'Solida experiencia'],
                ['criterio' => 'Tecnologías', 'puntaje' => 88, 'evidencia_cv' => 'Laravel y MySQL', 'observacion' => 'Stack afin'],
                ['criterio' => 'Formación', 'puntaje' => 85, 'evidencia_cv' => 'Bachiller', 'observacion' => 'Cumple nivel'],
                ['criterio' => 'Competencias', 'puntaje' => 85, 'evidencia_cv' => 'Comunicacion', 'observacion' => 'Buena colaboracion'],
                ['criterio' => 'Idiomas', 'puntaje' => 80, 'evidencia_cv' => 'Ingles B2', 'observacion' => 'Adecuado'],
            ],
            'fortalezas' => ['Dominio de PHP y MySQL'],
            'brechas' => ['Sin brechas criticas'],
            'justificacion_semantica' => 'Candidato con afinidad alta respaldada por experiencia verificable.',
        ];

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => json_encode($payload)]]]]],
                'usageMetadata' => ['promptTokenCount' => 310, 'candidatesTokenCount' => 140],
            ], 200),
        ]);

        $reclutador = Usuario::query()->where('email', 'reclutador@talentmatch.com')->firstOrFail();
        Sanctum::actingAs($reclutador);

        $res = $this->postJson('/api/v1/reclutador/matching/evaluar', [
            'id_oferta_laboral' => 1,
            'id_postulante' => 1,
            'estrategia' => 'hybrid_llm',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.traza.enfoque', 'hybrid_llm')
            ->assertJsonPath('data.0.traza.estado', 'ok');

        $idTraza = (int) $res->json('data.0.id_ia_traza');
        $traza = IaTraza::query()->findOrFail($idTraza);
        $this->assertSame('gemini-3.5-flash-lite', $traza->modelo);
        $this->assertSame(310, (int) $traza->tokens_entrada);
        $this->assertSame(140, (int) $traza->tokens_salida);
    }

    public function test_json_malformado_y_errores_429_500_activan_fallback_con_traza(): void
    {
        config()->set('services.gemini.api_key', 'clave-fake-fallback');
        config()->set('services.gemini.llm_model', 'gemini-3.5-flash-lite');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['candidates' => [['content' => ['parts' => [['text' => '{json roto']]]]]], 200)
                ->push(['error' => 'quota'], 429)
                ->push(['error' => 'quota'], 429)
                ->push(['error' => 'quota'], 429)
                ->push(['error' => 'server'], 500),
        ]);

        $reclutador = Usuario::query()->where('email', 'reclutador@talentmatch.com')->firstOrFail();
        Sanctum::actingAs($reclutador);

        $badJson = $this->postJson('/api/v1/reclutador/matching/evaluar', [
            'id_oferta_laboral' => 1,
            'id_postulante' => 1,
            'estrategia' => 'hybrid_llm',
        ]);
        $badJson->assertStatus(200)->assertJsonPath('data.0.traza.estado', 'fallback');
        $traza1 = IaTraza::query()->findOrFail((int) $badJson->json('data.0.id_ia_traza'));
        $this->assertStringContainsString('malformada', (string) $traza1->error_detalle);

        $err429 = $this->postJson('/api/v1/reclutador/matching/evaluar', [
            'id_oferta_laboral' => 1,
            'id_postulante' => 1,
            'estrategia' => 'hybrid_llm',
        ]);
        $err429->assertStatus(200)->assertJsonPath('data.0.traza.estado', 'fallback');
        $traza2 = IaTraza::query()->findOrFail((int) $err429->json('data.0.id_ia_traza'));
        $this->assertStringContainsString('429', (string) $traza2->error_detalle);

        $err500 = $this->postJson('/api/v1/reclutador/matching/evaluar', [
            'id_oferta_laboral' => 1,
            'id_postulante' => 1,
            'estrategia' => 'hybrid_llm',
        ]);
        $err500->assertStatus(200)->assertJsonPath('data.0.traza.estado', 'fallback');
        $traza3 = IaTraza::query()->findOrFail((int) $err500->json('data.0.id_ia_traza'));
        $this->assertStringContainsString('500', (string) $traza3->error_detalle);
    }

    public function test_reclutador_no_asignado_recibe_403(): void
    {
        $ajeno = Usuario::query()->where('email', 'reclutador10@ejemplo.com')->firstOrFail();
        Sanctum::actingAs($ajeno);

        $this->getJson('/api/v1/reclutador/matching?id_oferta=1')->assertStatus(403);
        $this->postJson('/api/v1/reclutador/matching/evaluar', [
            'id_oferta_laboral' => 1,
            'id_postulante' => 1,
            'estrategia' => 'baseline_keywords',
        ])->assertStatus(403);
    }
}
