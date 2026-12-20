<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('catalogo_item')->insert([
            ['id_catalogo_item' => 1, 'categoria' => 'area', 'codigo' => 'TEC', 'nombre' => 'Tecnología', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 2, 'categoria' => 'area', 'codigo' => 'DAT', 'nombre' => 'Datos', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 3, 'categoria' => 'area', 'codigo' => 'DIS', 'nombre' => 'Diseño', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 4, 'categoria' => 'habilidad', 'codigo' => 'COM', 'nombre' => 'Comunicación', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 5, 'categoria' => 'habilidad', 'codigo' => 'EQU', 'nombre' => 'Trabajo en equipo', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 6, 'categoria' => 'habilidad', 'codigo' => 'LID', 'nombre' => 'Liderazgo', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 7, 'categoria' => 'tecnologia', 'codigo' => 'PHP', 'nombre' => 'PHP', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 8, 'categoria' => 'tecnologia', 'codigo' => 'SQL', 'nombre' => 'MySQL', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 9, 'categoria' => 'tecnologia', 'codigo' => 'JS', 'nombre' => 'JavaScript', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 10, 'categoria' => 'tecnologia', 'codigo' => 'PY', 'nombre' => 'Python', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 11, 'categoria' => 'tecnologia', 'codigo' => 'REA', 'nombre' => 'React', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 12, 'categoria' => 'tecnologia', 'codigo' => 'FIG', 'nombre' => 'Figma', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 13, 'categoria' => 'idioma', 'codigo' => 'ING', 'nombre' => 'Inglés', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 14, 'categoria' => 'idioma', 'codigo' => 'ESP', 'nombre' => 'Español', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 15, 'categoria' => 'formacion', 'codigo' => 'BAC', 'nombre' => 'Bachiller', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 16, 'categoria' => 'formacion', 'codigo' => 'TEC', 'nombre' => 'Técnico', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
            ['id_catalogo_item' => 17, 'categoria' => 'certificacion', 'codigo' => 'SCR', 'nombre' => 'Scrum Master', 'descripcion' => null, 'origen' => 'sistema', 'estado' => 'activo'],
        ]);
    }
}
