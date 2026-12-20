<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_bearer_token_me_y_logout(): void
    {
        $res = $this->postJson('/api/v1/auth/login', [
            'email' => 'empresa@talentmatch.com',
            'password' => 'Empresa2026*',
            'emitir_token' => true,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.usuario.rol', 'empresa');

        $token = $res->json('data.token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.usuario.email', 'empresa@talentmatch.com');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_rechaza_accesos_cruzados_entre_roles_con_403(): void
    {
        $postulante = Usuario::query()->where('email', 'postulante@talentmatch.com')->firstOrFail();
        Sanctum::actingAs($postulante);

        $this->getJson('/api/v1/admin/dashboard')->assertStatus(403);
        $this->getJson('/api/v1/empresa/dashboard')->assertStatus(403);
        $this->getJson('/api/v1/reclutador/dashboard')->assertStatus(403);
        $this->getJson('/api/v1/postulante/dashboard')->assertStatus(200);
    }

    public function test_registro_empresa_postulante_y_activacion_de_reclutador(): void
    {
        $regEmp = $this->postJson('/api/v1/auth/registro-empresa', [
            'email' => 'nueva.empresa.test@talentmatch.local',
            'password' => 'ClaveSegura2026',
            'razon_social' => 'Empresa Test SAC',
            'ubicacion_sede' => 'Lima, Peru',
            'sector_industrial' => 'Tecnologia',
            'ruc' => '20999888777',
        ]);
        $regEmp->assertStatus(201)->assertJsonPath('success', true);

        $regPost = $this->postJson('/api/v1/auth/registro-postulante', [
            'email' => 'nuevo.postulante.test@talentmatch.local',
            'password' => 'ClaveSegura2026',
            'numero_documento' => '79887766',
            'nombres' => 'Luis',
            'apellidos' => 'Prueba',
        ]);
        $regPost->assertStatus(201)->assertJsonPath('success', true);

        $activar = $this->postJson('/api/v1/auth/activar-cuenta', [
            'email' => 'maria.invitada@techcorp.com',
            'token' => 'invitacion_demo_2026',
            'numero_documento' => '49887766',
            'password' => 'Activada2026',
            'nombres' => 'Maria Fernanda',
            'apellidos' => 'Gomez',
        ]);
        $activar->assertStatus(200)->assertJsonPath('success', true);
    }

    public function test_bloquea_login_de_empresa_suspendida(): void
    {
        $empresa = Empresa::query()->where('id_empresa', 1)->firstOrFail();
        $empresa->update(['suspendida' => true]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'empresa@talentmatch.com',
            'password' => 'Empresa2026*',
        ])->assertStatus(403);
    }
}
