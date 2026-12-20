<?php

namespace Tests\Feature;

use App\Models\Coincidencia;
use App\Models\ParametroHistorial;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminAndParamsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_admin_empresas_cuentas_catalogos_y_stats_publicos(): void
    {
        $this->getJson('/api/v1/public/stats')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['empresas_verificadas', 'ofertas_activas', 'postulantes_registrados', 'evaluaciones_registradas'],
            ]);

        $admin = Usuario::query()->where('email', 'admin@talentmatch.com')->firstOrFail();
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['kpis', 'ia_resumen', 'distribucion', 'eventos']]);

        // no permite mezclar verificacion y suspension en un solo patch
        $this->patchJson('/api/v1/admin/empresas', [
            'id_empresa' => 1,
            'estado_verificacion' => 'verificada',
            'suspendida' => 1,
        ])->assertStatus(422);

        // no permite modificar cuentas administrativas
        $this->patchJson('/api/v1/admin/cuentas', [
            'id_usuario' => (int) $admin->id_usuario,
            'estado' => 'inactivo',
        ])->assertStatus(403);

        // alta y fusion de terminos en categoria certificacion
        $a = $this->postJson('/api/v1/admin/catalogos', [
            'categoria' => 'certificacion',
            'codigo' => 'TST-CERT-A',
            'nombre' => 'Certificacion Test Origen',
            'estado' => 'activo',
        ])->assertStatus(201);
        $b = $this->postJson('/api/v1/admin/catalogos', [
            'categoria' => 'certificacion',
            'codigo' => 'TST-CERT-B',
            'nombre' => 'Certificacion Test Destino',
            'estado' => 'activo',
        ])->assertStatus(201);

        $this->patchJson('/api/v1/admin/catalogos', [
            'accion' => 'fusionar',
            'id_origen' => (int) $a->json('data.id_catalogo_item'),
            'id_destino' => (int) $b->json('data.id_catalogo_item'),
        ])->assertStatus(200);
    }

    public function test_cambio_de_pesos_registra_historial_y_marca_recalculo(): void
    {
        $admin = Usuario::query()->where('email', 'admin@talentmatch.com')->firstOrFail();
        Sanctum::actingAs($admin);

        // pesos que no suman 100 deben rechazarse con 422
        $this->putJson('/api/v1/admin/parametros', [
            'parametros' => [
                'peso_experiencia' => 50,
                'peso_tecnologias' => 40,
                'peso_formacion' => 20,
                'peso_competencias' => 10,
                'peso_idiomas' => 10,
            ],
            'motivo' => 'Suma invalida',
        ])->assertStatus(422);

        $histAntes = ParametroHistorial::query()->count();

        $this->putJson('/api/v1/admin/parametros', [
            'parametros' => [
                'umbral_matching' => 65,
                'peso_experiencia' => 30,
                'peso_tecnologias' => 25,
                'peso_formacion' => 15,
                'peso_competencias' => 20,
                'peso_idiomas' => 10,
                'estrategia_matching_default' => 'semantic_embeddings',
                'analisis_semantico' => true,
                'ocr_parser_cv' => false,
            ],
            'motivo' => 'Prueba automatizada de gobernanza IA',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertGreaterThan($histAntes, ParametroHistorial::query()->count());
        $this->assertSame(
            0,
            Coincidencia::query()->where('requiere_recalculo', 0)->count()
        );
    }
}
