<?php

namespace Tests\Feature;

use App\Models\Coincidencia;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmpresaFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_empresa_crea_oferta_asigna_reclutador_y_invita_nuevo(): void
    {
        $empresaUser = Usuario::query()->where('email', 'empresa@talentmatch.com')->firstOrFail();
        Sanctum::actingAs($empresaUser);

        $this->getJson('/api/v1/empresa/dashboard')->assertStatus(200)->assertJsonPath('success', true);

        $created = $this->postJson('/api/v1/empresa/ofertas', [
            'titulo_puesto' => 'Arquitecto PHP Laravel Test',
            'descripcion' => 'Descripcion de oferta para prueba de integracion.',
            'funciones' => 'Disenar APIs REST y revisar calidad de codigo.',
            'modalidad' => 'Remoto',
            'ubicacion' => 'Lima, Peru',
            'estado' => 'borrador',
            'id_area' => 1,
            'id_nivel_formacion' => 15,
            'anos_experiencia_minima' => 3,
            'requisitos' => [
                ['id_catalogo_item' => 7, 'obligatorio' => 1, 'nivel_requerido' => 'Avanzado'],
                ['id_catalogo_item' => 8, 'obligatorio' => 0, 'nivel_requerido' => 'Intermedio'],
            ],
            'reclutadores' => [1],
        ]);
        $created->assertStatus(201)->assertJsonPath('success', true);
        $idOferta = (int) $created->json('data.id_oferta_laboral');
        $this->assertGreaterThan(0, $idOferta);

        $this->patchJson("/api/v1/empresa/ofertas/{$idOferta}", [
            'estado' => 'activa',
        ])->assertStatus(200)->assertJsonPath('success', true);

        // al cambiar experiencia minima o requisitos se marca requiere_recalculo
        $this->patchJson('/api/v1/empresa/ofertas/1', [
            'anos_experiencia_minima' => 5,
        ])->assertStatus(200);
        $this->assertTrue(
            Coincidencia::query()->where('id_oferta_laboral', 1)->where('requiere_recalculo', 1)->exists()
        );

        $invite = $this->postJson('/api/v1/empresa/reclutadores', [
            'nombres' => 'Nuevo',
            'apellidos' => 'Reclutador',
            'email' => 'nuevo.reclutador.test@techcorp.local',
            'cargo' => 'Talent Acquisition',
        ]);
        $invite->assertStatus(201)->assertJsonPath('success', true);
    }

    public function test_otra_empresa_no_puede_leer_ni_editar_oferta_ajena(): void
    {
        $otraEmpresa = Usuario::query()->where('email', 'empresa6@ejemplo.com')->firstOrFail();
        Sanctum::actingAs($otraEmpresa);

        $this->getJson('/api/v1/empresa/ofertas/1')->assertStatus(403);
        $this->patchJson('/api/v1/empresa/ofertas/1', [
            'titulo_puesto' => 'Intento no autorizado',
        ])->assertStatus(403);
    }
}
