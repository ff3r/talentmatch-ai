<?php

namespace Tests\Feature;

use App\Models\Curriculum;
use App\Models\Postulacion;
use App\Models\Usuario;
use App\Services\Evaluation\HarvardResumePdfGenerator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostulanteCvAndApplyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sube_pdf_real_extrae_texto_rechaza_falso_pdf_y_congela_cv_al_postular(): void
    {
        $postulanteUser = Usuario::query()->where('email', 'postulante@talentmatch.com')->firstOrFail();
        Sanctum::actingAs($postulanteUser);

        $createdFiles = [];
        $generator = new HarvardResumePdfGenerator();

        $tmpPdf1 = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tm_post_cv1_' . uniqid() . '.pdf';
        $tmpPdf2 = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tm_post_cv2_' . uniqid() . '.pdf';
        $tmpFake = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tm_post_fake_' . uniqid() . '.pdf';

        $generator->generateToFile([
            'nombre' => 'Carlos Lopez',
            'titular' => 'Ingeniero Full Stack PHP Laravel',
            'resumen' => 'Experiencia en APIs REST MySQL React y liderazgo tecnico.',
        ], $tmpPdf1);
        $generator->generateToFile([
            'nombre' => 'Carlos Lopez v2',
            'titular' => 'Senior Backend Architect',
            'resumen' => 'Segunda version de curriculum actualizada.',
        ], $tmpPdf2);
        file_put_contents($tmpFake, 'este archivo es texto plano disfrazado de pdf');

        try {
            // rechaza txt renombrado a pdf
            $fakeUpload = new UploadedFile($tmpFake, 'falso.pdf', 'application/pdf', null, true);
            $this->post('/api/v1/postulante/cv', ['cv' => $fakeUpload], ['Accept' => 'application/json'])
                ->assertStatus(422);

            // sube primer pdf real y verifica extraccion
            $upload1 = new UploadedFile($tmpPdf1, 'cv_v1.pdf', 'application/pdf', null, true);
            $res1 = $this->post('/api/v1/postulante/cv', ['cv' => $upload1], ['Accept' => 'application/json']);
            $res1->assertStatus(201)->assertJsonPath('data.estado_extraccion', 'procesado');
            $cv1Id = (int) $res1->json('data.id_curriculum');
            $cv1 = Curriculum::query()->findOrFail($cv1Id);
            $createdFiles[] = storage_path('app/private/cv/' . basename($cv1->ruta_archivo));
            $this->assertStringContainsString('Laravel', (string) $cv1->texto_extraido);

            // postula a una oferta sin postulacion previa (id 2)
            $postRes = $this->postJson('/api/v1/postulante/postulaciones', [
                'id_oferta_laboral' => 2,
                'id_curriculum' => $cv1Id,
            ]);
            $postRes->assertStatus(201);
            $idPostulacion = (int) $postRes->json('data.id_postulacion');

            // duplicado debe devolver 409
            $this->postJson('/api/v1/postulante/postulaciones', [
                'id_oferta_laboral' => 2,
                'id_curriculum' => $cv1Id,
            ])->assertStatus(409);

            // sube segundo cv y comprueba que la postulacion conserva congelado cv1
            $upload2 = new UploadedFile($tmpPdf2, 'cv_v2.pdf', 'application/pdf', null, true);
            $res2 = $this->post('/api/v1/postulante/cv', ['cv' => $upload2], ['Accept' => 'application/json']);
            $res2->assertStatus(201);
            $cv2Id = (int) $res2->json('data.id_curriculum');
            $cv2 = Curriculum::query()->findOrFail($cv2Id);
            $createdFiles[] = storage_path('app/private/cv/' . basename($cv2->ruta_archivo));

            $postulacion = Postulacion::query()->findOrFail($idPostulacion);
            $this->assertSame($cv1Id, (int) $postulacion->id_curriculum);
            $this->assertNotSame($cv2Id, (int) $postulacion->id_curriculum);
        } finally {
            foreach (array_merge([$tmpPdf1, $tmpPdf2, $tmpFake], $createdFiles) as $f) {
                if (is_file($f)) {
                    @unlink($f);
                }
            }
        }
    }
}
