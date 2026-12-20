<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UsuariosBaseSeeder extends Seeder
{
    public function run(): void
    {
        $expiracionInvitacion = now('UTC')->addDays(30)->format('Y-m-d H:i:s');
        $hashPrueba = '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm';

        DB::table('rol')->insert([
            ['id_rol' => 1, 'nombre' => 'Empresa', 'descripcion' => 'Gestión corporativa'],
            ['id_rol' => 2, 'nombre' => 'Reclutador', 'descripcion' => 'Gestión de selección'],
            ['id_rol' => 3, 'nombre' => 'Postulante', 'descripcion' => 'Perfil y postulaciones'],
            ['id_rol' => 4, 'nombre' => 'Administrador', 'descripcion' => 'Administración de la plataforma'],
        ]);

        // credenciales semilla heredadas de v2 para los cuatro roles e invitacion pendiente
        DB::table('usuario')->insert([
            ['id_usuario' => 1, 'id_rol' => 1, 'email' => 'empresa@talentmatch.com', 'password_hash' => '$2y$10$301mtOvmIFN8DFP9M2dJmeVXohYehAhC3JI8ySteo1J3R7JJdBKaC', 'nombre_completo' => 'TechCorp Internacional S.A.', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 2, 'id_rol' => 2, 'email' => 'reclutador@talentmatch.com', 'password_hash' => '$2y$10$frjojEj5gOYim3F8A2LHeeeMCqIZWvtj8G.7uO72SOyQ241P.Wb/q', 'nombre_completo' => 'Ana Patricia Martínez', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 3, 'id_rol' => 3, 'email' => 'postulante@talentmatch.com', 'password_hash' => '$2y$10$aeRZtdyXziEISUfAB4ZGMe.6iOZs39JHVHMzhxWhTIvFOeaV/Arq2', 'nombre_completo' => 'Carlos Eduardo López', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 4, 'id_rol' => 4, 'email' => 'admin@talentmatch.com', 'password_hash' => '$2y$10$XA0p6KBS2AI1NzbgCFFhhe9lilAxBPgR8Z51qaxKrL5fvXzRxGEPq', 'nombre_completo' => 'Administración TalentMatch', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 5, 'id_rol' => 2, 'email' => 'maria.invitada@techcorp.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'María Fernanda Gómez', 'estado' => 'pendiente', 'token_activacion' => 'invitacion_demo_2026', 'token_expira_at' => $expiracionInvitacion],
            ['id_usuario' => 6, 'id_rol' => 1, 'email' => 'empresa6@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Andes Analytics S.A.C.', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 7, 'id_rol' => 1, 'email' => 'empresa7@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Nube Sur Digital S.A.C.', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 8, 'id_rol' => 1, 'email' => 'empresa8@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Soluciones Pacífico S.A.C.', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 9, 'id_rol' => 2, 'email' => 'reclutador9@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Luis Alberto Ramos', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 10, 'id_rol' => 2, 'email' => 'reclutador10@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Valeria Núñez Torres', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 11, 'id_rol' => 2, 'email' => 'reclutador11@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Jorge Salazar Vega', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 12, 'id_rol' => 2, 'email' => 'reclutador12@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Andrea Paredes Ríos', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 13, 'id_rol' => 3, 'email' => 'talento13@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Lucía Torres Salas', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 14, 'id_rol' => 3, 'email' => 'talento14@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Diego Fernández Paredes', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 15, 'id_rol' => 3, 'email' => 'talento15@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Valentina Rojas Castro', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 16, 'id_rol' => 3, 'email' => 'talento16@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'José Manuel Vargas', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 17, 'id_rol' => 3, 'email' => 'talento17@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Camila Espinoza Díaz', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 18, 'id_rol' => 3, 'email' => 'talento18@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Andrés Mendoza Ruiz', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 19, 'id_rol' => 3, 'email' => 'talento19@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Mariana Herrera Soto', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 20, 'id_rol' => 3, 'email' => 'talento20@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Pedro Castillo Silva', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 21, 'id_rol' => 3, 'email' => 'talento21@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Paola Gutiérrez León', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 22, 'id_rol' => 3, 'email' => 'talento22@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Renato Flores Rivas', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 23, 'id_rol' => 3, 'email' => 'talento23@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Daniela Acosta Vidal', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 24, 'id_rol' => 3, 'email' => 'talento24@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Sergio Medina Campos', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
            ['id_usuario' => 25, 'id_rol' => 3, 'email' => 'talento25@ejemplo.com', 'password_hash' => $hashPrueba, 'nombre_completo' => 'Gabriela Chávez Ortiz', 'estado' => 'activo', 'token_activacion' => null, 'token_expira_at' => null],
        ]);

        DB::table('empresa')->insert([
            ['id_empresa' => 1, 'id_usuario' => 1, 'ruc' => '20601234567', 'razon_social' => 'TechCorp Internacional S.A.', 'sector_industrial' => 'Tecnología', 'ubicacion_sede' => 'San Isidro, Lima', 'estado_verificacion' => 'verificada'],
            ['id_empresa' => 2, 'id_usuario' => 6, 'ruc' => '20607891234', 'razon_social' => 'Andes Analytics S.A.C.', 'sector_industrial' => 'Analítica', 'ubicacion_sede' => 'Miraflores, Lima', 'estado_verificacion' => 'verificada'],
            ['id_empresa' => 3, 'id_usuario' => 7, 'ruc' => '20605432198', 'razon_social' => 'Nube Sur Digital S.A.C.', 'sector_industrial' => 'Servicios digitales', 'ubicacion_sede' => 'Arequipa, Perú', 'estado_verificacion' => 'verificada'],
            ['id_empresa' => 4, 'id_usuario' => 8, 'ruc' => '20609987654', 'razon_social' => 'Soluciones Pacífico S.A.C.', 'sector_industrial' => 'Consultoría', 'ubicacion_sede' => 'Trujillo, Perú', 'estado_verificacion' => 'pendiente'],
        ]);

        DB::table('reclutador')->insert([
            ['id_reclutador' => 1, 'id_usuario' => 2, 'id_empresa' => 1, 'numero_documento' => '72345678', 'cargo_empresa' => 'Reclutadora senior', 'area_departamento' => 'Atracción de talento'],
            ['id_reclutador' => 2, 'id_usuario' => 5, 'id_empresa' => 1, 'numero_documento' => null, 'cargo_empresa' => 'Reclutadora', 'area_departamento' => 'Recursos Humanos'],
            ['id_reclutador' => 3, 'id_usuario' => 9, 'id_empresa' => 1, 'numero_documento' => '71234001', 'cargo_empresa' => 'Reclutador', 'area_departamento' => 'Recursos Humanos'],
            ['id_reclutador' => 4, 'id_usuario' => 10, 'id_empresa' => 2, 'numero_documento' => '71234002', 'cargo_empresa' => 'Reclutadora', 'area_departamento' => 'Selección'],
            ['id_reclutador' => 5, 'id_usuario' => 11, 'id_empresa' => 3, 'numero_documento' => '71234003', 'cargo_empresa' => 'Reclutador', 'area_departamento' => 'Selección'],
            ['id_reclutador' => 6, 'id_usuario' => 12, 'id_empresa' => 4, 'numero_documento' => '71234004', 'cargo_empresa' => 'Reclutadora', 'area_departamento' => 'Recursos Humanos'],
        ]);

        DB::table('postulante')->insert([
            ['id_postulante' => 1, 'id_usuario' => 3, 'numero_documento' => '45678912', 'titular_profesional' => 'Desarrollador Full Stack', 'ciudad' => 'Lima', 'pais' => 'Perú'],
            ['id_postulante' => 2, 'id_usuario' => 13, 'numero_documento' => '43000013', 'titular_profesional' => 'Profesional de tecnología', 'ciudad' => 'Lima', 'pais' => 'Perú'],
            ['id_postulante' => 3, 'id_usuario' => 14, 'numero_documento' => '43000014', 'titular_profesional' => 'Profesional de tecnología', 'ciudad' => 'Arequipa', 'pais' => 'Perú'],
            ['id_postulante' => 4, 'id_usuario' => 15, 'numero_documento' => '43000015', 'titular_profesional' => 'Analista de datos', 'ciudad' => 'Lima', 'pais' => 'Perú'],
            ['id_postulante' => 5, 'id_usuario' => 16, 'numero_documento' => '43000016', 'titular_profesional' => 'Profesional de tecnología', 'ciudad' => 'Arequipa', 'pais' => 'Perú'],
            ['id_postulante' => 6, 'id_usuario' => 17, 'numero_documento' => '43000017', 'titular_profesional' => 'Profesional de tecnología', 'ciudad' => 'Lima', 'pais' => 'Perú'],
            ['id_postulante' => 7, 'id_usuario' => 18, 'numero_documento' => '43000018', 'titular_profesional' => 'Analista de datos', 'ciudad' => 'Arequipa', 'pais' => 'Perú'],
            ['id_postulante' => 8, 'id_usuario' => 19, 'numero_documento' => '43000019', 'titular_profesional' => 'Profesional de tecnología', 'ciudad' => 'Lima', 'pais' => 'Perú'],
            ['id_postulante' => 9, 'id_usuario' => 20, 'numero_documento' => '43000020', 'titular_profesional' => 'Profesional de tecnología', 'ciudad' => 'Arequipa', 'pais' => 'Perú'],
            ['id_postulante' => 10, 'id_usuario' => 21, 'numero_documento' => '43000021', 'titular_profesional' => 'Analista de datos', 'ciudad' => 'Lima', 'pais' => 'Perú'],
            ['id_postulante' => 11, 'id_usuario' => 22, 'numero_documento' => '43000022', 'titular_profesional' => 'Profesional de tecnología', 'ciudad' => 'Arequipa', 'pais' => 'Perú'],
            ['id_postulante' => 12, 'id_usuario' => 23, 'numero_documento' => '43000023', 'titular_profesional' => 'Profesional de tecnología', 'ciudad' => 'Lima', 'pais' => 'Perú'],
            ['id_postulante' => 13, 'id_usuario' => 24, 'numero_documento' => '43000024', 'titular_profesional' => 'Analista de datos', 'ciudad' => 'Arequipa', 'pais' => 'Perú'],
            ['id_postulante' => 14, 'id_usuario' => 25, 'numero_documento' => '43000025', 'titular_profesional' => 'Profesional de tecnología', 'ciudad' => 'Lima', 'pais' => 'Perú'],
        ]);

        DB::table('formacion')->insert([
            ['id_formacion' => 1, 'id_postulante' => 1, 'institucion' => 'Universidad Nacional de Ingeniería', 'grado_obtenido' => 'Ingeniería de Software', 'id_nivel_formacion' => 15, 'anio_inicio' => 2016, 'anio_egreso' => 2021],
            ['id_formacion' => 2, 'id_postulante' => 2, 'institucion' => 'Instituto Tecnológico del Sur', 'grado_obtenido' => 'Ciencia de Datos', 'id_nivel_formacion' => 15, 'anio_inicio' => 2017, 'anio_egreso' => 2022],
            ['id_formacion' => 3, 'id_postulante' => 3, 'institucion' => 'Universidad Nacional Mayor de San Marcos', 'grado_obtenido' => 'Ingeniería de Sistemas', 'id_nivel_formacion' => 15, 'anio_inicio' => 2018, 'anio_egreso' => 2023],
            ['id_formacion' => 4, 'id_postulante' => 4, 'institucion' => 'Universidad Nacional de Ingeniería', 'grado_obtenido' => 'Ingeniería de Software', 'id_nivel_formacion' => 15, 'anio_inicio' => 2019, 'anio_egreso' => 2024],
            ['id_formacion' => 5, 'id_postulante' => 5, 'institucion' => 'Instituto Tecnológico del Sur', 'grado_obtenido' => 'Ciencia de Datos', 'id_nivel_formacion' => 15, 'anio_inicio' => 2015, 'anio_egreso' => 2020],
            ['id_formacion' => 6, 'id_postulante' => 6, 'institucion' => 'Universidad Nacional Mayor de San Marcos', 'grado_obtenido' => 'Ingeniería de Sistemas', 'id_nivel_formacion' => 15, 'anio_inicio' => 2016, 'anio_egreso' => 2021],
            ['id_formacion' => 7, 'id_postulante' => 7, 'institucion' => 'Universidad Nacional de Ingeniería', 'grado_obtenido' => 'Ingeniería de Software', 'id_nivel_formacion' => 15, 'anio_inicio' => 2017, 'anio_egreso' => 2022],
            ['id_formacion' => 8, 'id_postulante' => 8, 'institucion' => 'Instituto Tecnológico del Sur', 'grado_obtenido' => 'Ciencia de Datos', 'id_nivel_formacion' => 15, 'anio_inicio' => 2018, 'anio_egreso' => 2023],
            ['id_formacion' => 9, 'id_postulante' => 9, 'institucion' => 'Universidad Nacional Mayor de San Marcos', 'grado_obtenido' => 'Ingeniería de Sistemas', 'id_nivel_formacion' => 15, 'anio_inicio' => 2019, 'anio_egreso' => 2024],
            ['id_formacion' => 10, 'id_postulante' => 10, 'institucion' => 'Universidad Nacional de Ingeniería', 'grado_obtenido' => 'Ingeniería de Software', 'id_nivel_formacion' => 15, 'anio_inicio' => 2015, 'anio_egreso' => 2020],
            ['id_formacion' => 11, 'id_postulante' => 11, 'institucion' => 'Instituto Tecnológico del Sur', 'grado_obtenido' => 'Ciencia de Datos', 'id_nivel_formacion' => 15, 'anio_inicio' => 2016, 'anio_egreso' => 2021],
            ['id_formacion' => 12, 'id_postulante' => 12, 'institucion' => 'Universidad Nacional Mayor de San Marcos', 'grado_obtenido' => 'Ingeniería de Sistemas', 'id_nivel_formacion' => 15, 'anio_inicio' => 2017, 'anio_egreso' => 2022],
            ['id_formacion' => 13, 'id_postulante' => 13, 'institucion' => 'Universidad Nacional de Ingeniería', 'grado_obtenido' => 'Ingeniería de Software', 'id_nivel_formacion' => 15, 'anio_inicio' => 2018, 'anio_egreso' => 2023],
            ['id_formacion' => 14, 'id_postulante' => 14, 'institucion' => 'Instituto Tecnológico del Sur', 'grado_obtenido' => 'Ciencia de Datos', 'id_nivel_formacion' => 15, 'anio_inicio' => 2019, 'anio_egreso' => 2024],
        ]);

        $funcionesBase = 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.';
        DB::table('experiencia')->insert([
            ['id_experiencia' => 1, 'id_postulante' => 1, 'empresa' => 'Soluciones del Pacífico', 'cargo' => 'Analista de datos', 'fecha_inicio' => '2020-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 2, 'id_postulante' => 2, 'empresa' => 'Innovación Norte', 'cargo' => 'Diseñador de producto', 'fecha_inicio' => '2021-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 3, 'id_postulante' => 3, 'empresa' => 'Servicios Digitales Andinos', 'cargo' => 'Desarrollador web', 'fecha_inicio' => '2022-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 4, 'id_postulante' => 4, 'empresa' => 'Soluciones del Pacífico', 'cargo' => 'Analista de datos', 'fecha_inicio' => '2019-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 5, 'id_postulante' => 5, 'empresa' => 'Innovación Norte', 'cargo' => 'Diseñador de producto', 'fecha_inicio' => '2020-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 6, 'id_postulante' => 6, 'empresa' => 'Servicios Digitales Andinos', 'cargo' => 'Desarrollador web', 'fecha_inicio' => '2021-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 7, 'id_postulante' => 7, 'empresa' => 'Soluciones del Pacífico', 'cargo' => 'Analista de datos', 'fecha_inicio' => '2022-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 8, 'id_postulante' => 8, 'empresa' => 'Innovación Norte', 'cargo' => 'Diseñador de producto', 'fecha_inicio' => '2019-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 9, 'id_postulante' => 9, 'empresa' => 'Servicios Digitales Andinos', 'cargo' => 'Desarrollador web', 'fecha_inicio' => '2020-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 10, 'id_postulante' => 10, 'empresa' => 'Soluciones del Pacífico', 'cargo' => 'Analista de datos', 'fecha_inicio' => '2021-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 11, 'id_postulante' => 11, 'empresa' => 'Innovación Norte', 'cargo' => 'Diseñador de producto', 'fecha_inicio' => '2022-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 12, 'id_postulante' => 12, 'empresa' => 'Servicios Digitales Andinos', 'cargo' => 'Desarrollador web', 'fecha_inicio' => '2019-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 13, 'id_postulante' => 13, 'empresa' => 'Soluciones del Pacífico', 'cargo' => 'Analista de datos', 'fecha_inicio' => '2020-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
            ['id_experiencia' => 14, 'id_postulante' => 14, 'empresa' => 'Innovación Norte', 'cargo' => 'Diseñador de producto', 'fecha_inicio' => '2021-03-01', 'fecha_fin' => null, 'funciones_desempenadas' => $funcionesBase],
        ]);

        $competencias = [];
        $extraPorPostulante = [
            2 => 9,
            3 => 10,
            4 => 11,
            5 => 7,
            7 => 9,
            8 => 10,
            9 => 11,
            10 => 7,
            12 => 9,
            13 => 10,
            14 => 11,
        ];
        for ($postulanteId = 1; $postulanteId <= 14; $postulanteId++) {
            $competencias[] = ['id_postulante' => $postulanteId, 'id_catalogo_item' => 4, 'nivel' => 'Intermedio'];
            if (($extraPorPostulante[$postulanteId] ?? null) === 7) {
                $competencias[] = ['id_postulante' => $postulanteId, 'id_catalogo_item' => 7, 'nivel' => 'Intermedio'];
            }
            $competencias[] = ['id_postulante' => $postulanteId, 'id_catalogo_item' => 8, 'nivel' => 'Intermedio'];
            if (isset($extraPorPostulante[$postulanteId]) && $extraPorPostulante[$postulanteId] !== 7) {
                $competencias[] = ['id_postulante' => $postulanteId, 'id_catalogo_item' => $extraPorPostulante[$postulanteId], 'nivel' => 'Intermedio'];
            }
            $competencias[] = ['id_postulante' => $postulanteId, 'id_catalogo_item' => 13, 'nivel' => 'B2'];
        }
        DB::table('postulante_competencia')->insert($competencias);

        DB::table('curso_postulante')->insert([
            ['id_curso' => 1, 'id_postulante' => 1, 'nombre' => 'Diseño de API REST', 'institucion' => 'Instituto Digital Andino', 'fecha_fin' => '2024-11-15'],
            ['id_curso' => 2, 'id_postulante' => 2, 'nombre' => 'Analítica con Python', 'institucion' => 'Centro de Formación Técnica', 'fecha_fin' => '2025-06-20'],
        ]);

        DB::table('proyecto_postulante')->insert([
            ['id_proyecto' => 1, 'id_postulante' => 1, 'nombre' => 'Portal de empleos', 'descripcion' => 'Aplicación para gestionar convocatorias.'],
            ['id_proyecto' => 2, 'id_postulante' => 2, 'nombre' => 'Panel de indicadores', 'descripcion' => 'Visualización de indicadores operativos.'],
        ]);

        DB::table('certificacion_postulante')->insert([
            ['id_certificacion' => 1, 'id_postulante' => 1, 'id_catalogo_item' => 17, 'nombre' => 'Scrum Master', 'emisor' => 'Centro Ágil', 'anio' => 2024],
        ]);

        $curriculums = [];
        for ($i = 1; $i <= 14; $i++) {
            $curriculums[] = [
                'id_curriculum' => $i,
                'id_postulante' => $i,
                'nombre_archivo' => "cv_postulante_{$i}.pdf",
                'ruta_archivo' => "privado/cv/demo_{$i}.pdf",
                'tipo_mime' => 'application/pdf',
                'tamano_bytes' => 120000 + $i,
                'es_actual' => 1,
                'estado_extraccion' => 'pendiente',
            ];
        }
        DB::table('curriculum')->insert($curriculums);
    }
}
