<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OfertasPostulacionesSeeder extends Seeder
{
    public function run(): void
    {
        $ahoraUtc = now('UTC')->format('Y-m-d H:i:s');
        $descripcionBase = 'Buscamos profesionales para integrarse a un equipo multidisciplinario.';
        $funcionesBase = 'Participar en el diseño y mejora de soluciones.';

        $ofertasRaw = [
            [1, 1, 'OFE-2026-001', 'Desarrollador Full Stack Senior', 1, 'Presencial', 1, 3600, 5100, 'activa', $ahoraUtc],
            [2, 2, 'OFE-2026-002', 'Analista de Datos', 2, 'Hibrido', 2, 3700, 5200, 'activa', $ahoraUtc],
            [3, 3, 'OFE-2026-003', 'Diseñador UX/UI', 3, 'Remoto', 3, 3800, 5300, 'activa', $ahoraUtc],
            [4, 4, 'OFE-2026-004', 'Desarrollador PHP', 1, 'Presencial', 0, 3900, 5400, 'activa', $ahoraUtc],
            [5, 1, 'OFE-2026-005', 'Ingeniero de Datos', 2, 'Hibrido', 1, 4000, 5500, 'activa', $ahoraUtc],
            [6, 2, 'OFE-2026-006', 'Analista de Calidad', 1, 'Remoto', 2, 4100, 5600, 'activa', $ahoraUtc],
            [7, 3, 'OFE-2026-007', 'Desarrollador Frontend', 1, 'Presencial', 3, 4200, 5700, 'activa', $ahoraUtc],
            [8, 4, 'OFE-2026-008', 'Especialista Cloud', 1, 'Hibrido', 0, 4300, 5800, 'activa', $ahoraUtc],
            [9, 1, 'OFE-2026-009', 'Analista de Seguridad', 1, 'Remoto', 1, 4400, 5900, 'activa', $ahoraUtc],
            [10, 2, 'OFE-2026-010', 'Analista BI', 2, 'Presencial', 2, 4500, 6000, 'activa', $ahoraUtc],
            [11, 3, 'OFE-2026-011', 'Desarrollador Backend', 1, 'Hibrido', 3, 4600, 6100, 'activa', $ahoraUtc],
            [12, 4, 'OFE-2026-012', 'Diseñador de Producto', 3, 'Remoto', 0, 4700, 6200, 'activa', $ahoraUtc],
            [13, 1, 'OFE-2026-013', 'Analista Funcional', 1, 'Presencial', 1, 4800, 6300, 'activa', $ahoraUtc],
            [14, 2, 'OFE-2026-014', 'Ingeniero DevOps', 1, 'Hibrido', 2, 4900, 6400, 'activa', $ahoraUtc],
            [15, 3, 'OFE-2026-015', 'Especialista en Soporte', 1, 'Remoto', 3, 5000, 6500, 'activa', $ahoraUtc],
            [16, 4, 'OFE-2026-016', 'Product Owner', 1, 'Presencial', 0, 5100, 6600, 'cerrada', $ahoraUtc],
            [17, 1, 'OFE-2026-017', 'Analista de Procesos', 2, 'Hibrido', 1, 5200, 6700, 'cerrada', $ahoraUtc],
            [18, 2, 'OFE-2026-018', 'Ingeniero de Software', 1, 'Remoto', 2, 5300, 6800, 'cerrada', $ahoraUtc],
            [19, 3, 'OFE-2026-019', 'Consultor de Datos', 2, 'Presencial', 3, 5400, 6900, 'borrador', null],
            [20, 4, 'OFE-2026-020', 'Diseñador Digital', 3, 'Hibrido', 0, 5500, 7000, 'borrador', null],
        ];

        $ofertas = [];
        foreach ($ofertasRaw as $row) {
            $ofertas[] = [
                'id_oferta_laboral' => $row[0],
                'id_empresa' => $row[1],
                'codigo_oferta' => $row[2],
                'titulo_puesto' => $row[3],
                'id_area' => $row[4],
                'descripcion' => $descripcionBase,
                'funciones' => $funcionesBase,
                'modalidad' => $row[5],
                'ubicacion' => 'Lima, Perú',
                'anos_experiencia_minima' => $row[6],
                'salario_minimo' => $row[7],
                'salario_maximo' => $row[8],
                'moneda_salario' => 'PEN',
                'salario_visible' => 1,
                'estado' => $row[9],
                'fecha_publicacion' => $row[10],
            ];
        }
        DB::table('oferta_laboral')->insert($ofertas);

        $reclutadorPorEmpresa = [1 => 1, 2 => 4, 3 => 5, 4 => 6];
        $asignaciones = [];
        foreach ($ofertasRaw as $row) {
            $asignaciones[] = [
                'id_oferta_laboral' => $row[0],
                'id_reclutador' => $reclutadorPorEmpresa[$row[1]],
                'id_empresa' => $row[1],
            ];
        }
        $asignaciones[] = ['id_oferta_laboral' => 1, 'id_reclutador' => 3, 'id_empresa' => 1];
        DB::table('oferta_reclutador')->insert($asignaciones);

        $extraReqPorModulo = [
            2 => 9,
            3 => 10,
            4 => 11,
            0 => 7,
        ];
        $requisitos = [];
        for ($ofertaId = 1; $ofertaId <= 20; $ofertaId++) {
            $mod = $ofertaId % 5;
            $requisitos[] = ['id_oferta_laboral' => $ofertaId, 'id_catalogo_item' => 4, 'nivel_requerido' => 'Intermedio', 'obligatorio' => 1];
            if ($mod === 0) {
                $requisitos[] = ['id_oferta_laboral' => $ofertaId, 'id_catalogo_item' => 7, 'nivel_requerido' => 'Intermedio', 'obligatorio' => 1];
            }
            $requisitos[] = ['id_oferta_laboral' => $ofertaId, 'id_catalogo_item' => 8, 'nivel_requerido' => 'Intermedio', 'obligatorio' => 1];
            if (isset($extraReqPorModulo[$mod]) && $mod !== 0) {
                $requisitos[] = ['id_oferta_laboral' => $ofertaId, 'id_catalogo_item' => $extraReqPorModulo[$mod], 'nivel_requerido' => 'Intermedio', 'obligatorio' => 1];
            }
        }
        DB::table('requisito_oferta')->insert($requisitos);

        $guardadas = [];
        for ($i = 1; $i <= 10; $i++) {
            $guardadas[] = ['id_oferta_laboral' => $i, 'id_postulante' => $i + 1];
        }
        DB::table('oferta_guardada')->insert($guardadas);

        $estados = ['enviada', 'en_revision', 'preseleccionado', 'entrevista', 'contratado', 'descartado', 'retirada'];
        $postulaciones = [];
        $historiales = [];
        $coincidencias = [];
        $evaluaciones = [];
        $detalles = [];

        for ($i = 1; $i <= 25; $i++) {
            $ofertaId = $i <= 15 ? $i : $i - 15;
            $postulanteId = $i <= 14 ? $i : ($i === 15 ? 1 : $i - 14);
            $estado = $estados[($i - 1) % 7];
            $puntaje = 70 + $i;

            $postulaciones[] = [
                'id_postulacion' => $i,
                'id_oferta_laboral' => $ofertaId,
                'id_postulante' => $postulanteId,
                'id_curriculum' => $postulanteId,
                'codigo_postulacion' => sprintf('POST-2026-%03d', $i),
                'estado' => $estado,
                'pretension_salarial' => 4000 + ($i * 50),
                'moneda_pretension' => 'PEN',
                'mensaje' => 'Me interesa aportar experiencia al equipo.',
            ];

            $historiales[] = [
                'id_postulacion' => $i,
                'id_usuario_actor' => null,
                'estado_nuevo' => $estado,
                'visible_postulante' => 1,
            ];

            $coincidencias[] = [
                'id_coincidencia' => $i,
                'id_oferta_laboral' => $ofertaId,
                'id_postulante' => $postulanteId,
                'requiere_recalculo' => 0,
            ];

            $evaluaciones[] = [
                'id_evaluacion_ia' => $i,
                'id_coincidencia' => $i,
                'puntaje_matching' => $puntaje,
                'clasificacion' => $puntaje >= 85 ? 'Alto' : 'Medio',
                'justificacion_semantica' => 'El perfil presenta coincidencias con los requisitos de la convocatoria.',
                'modelo_ia_utilizado' => null,
            ];

            $detalles[] = [
                'id_evaluacion_ia' => $i,
                'criterio' => 'Tecnologías',
                'valor_oferta' => 'MySQL',
                'valor_postulante' => 'MySQL',
                'puntaje' => 85,
            ];
        }

        DB::table('postulacion')->insert($postulaciones);
        DB::table('historial_postulacion')->insert($historiales);

        DB::table('entrevista')->insert([
            ['id_entrevista' => 1, 'id_postulacion' => 4, 'id_reclutador' => 6, 'fecha_hora' => '2027-01-15 15:00:00', 'enlace' => 'https://meet.example.com/entrevista-1', 'mensaje' => 'Conversaremos sobre tu experiencia.'],
            ['id_entrevista' => 2, 'id_postulacion' => 4, 'id_reclutador' => 6, 'fecha_hora' => '2027-01-18 15:00:00', 'enlace' => 'https://meet.example.com/entrevista-2', 'mensaje' => 'Entrevista técnica con el equipo.'],
        ]);

        DB::table('coincidencia')->insert($coincidencias);
        DB::table('evaluacion_ia')->insert($evaluaciones);

        // enlaza cada coincidencia con su evaluacion vigente una vez creadas ambas tablas
        DB::statement('UPDATE coincidencia SET id_evaluacion_vigente = id_coincidencia');
        DB::table('evaluacion_detalle')->insert($detalles);
    }
}
