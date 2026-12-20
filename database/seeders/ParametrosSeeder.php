<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ParametrosSeeder extends Seeder
{
    public function run(): void
    {
        $autor = 'Administración TalentMatch';

        DB::table('parametro_sistema')->insert([
            ['clave' => 'umbral_matching', 'valor' => '60', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'peso_experiencia', 'valor' => '25', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'peso_tecnologias', 'valor' => '25', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'peso_formacion', 'valor' => '20', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'peso_competencias', 'valor' => '20', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'peso_idiomas', 'valor' => '10', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'analisis_semantico', 'valor' => '1', 'descripcion' => 'Habilita evaluacion semantica con IA en Unidad III', 'updated_by' => $autor],
            ['clave' => 'estrategia_matching_default', 'valor' => 'hybrid_llm', 'descripcion' => 'Estrategia activa por defecto para el motor de matching', 'updated_by' => $autor],
            ['clave' => 'formato_pdf', 'valor' => '1', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'formato_docx', 'valor' => '0', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'formato_doc', 'valor' => '0', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'max_file_size_mb', 'valor' => '10', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'ocr_parser_cv', 'valor' => '1', 'descripcion' => 'Habilita extraccion de texto desde archivos PDF', 'updated_by' => $autor],
            ['clave' => 'limite_ofertas_empresa', 'valor' => '10', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'dias_expiracion_oferta', 'valor' => '30', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'session_timeout_min', 'valor' => '60', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'max_intentos_login', 'valor' => '5', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
            ['clave' => 'registrar_alertas_seguridad', 'valor' => '1', 'descripcion' => 'Valor inicial de prueba', 'updated_by' => $autor],
        ]);

        DB::table('auditoria_evento')->insert([
            [
                'categoria' => 'empresa',
                'accion' => 'Verificación RUC',
                'id_usuario_actor' => 4,
                'actor_nombre' => $autor,
                'entidad_objetivo' => 'TechCorp Internacional S.A.',
                'detalle' => 'Verificación manual registrada.',
                'resultado' => 'OK',
            ],
            [
                'categoria' => 'catalogo',
                'accion' => 'Alta de catálogo',
                'id_usuario_actor' => 4,
                'actor_nombre' => $autor,
                'entidad_objetivo' => 'Tecnología',
                'detalle' => 'Opciones iniciales cargadas.',
                'resultado' => 'OK',
            ],
        ]);
    }
}
