<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE curriculum
            ADD COLUMN texto_extraido LONGTEXT NULL AFTER postulante_actual,
            ADD COLUMN estado_extraccion ENUM('pendiente', 'procesado', 'sin_texto', 'error') NOT NULL DEFAULT 'pendiente' AFTER texto_extraido,
            ADD COLUMN extraccion_error TEXT NULL AFTER estado_extraccion,
            ADD COLUMN fecha_extraccion DATETIME NULL AFTER extraccion_error
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE curriculum
            DROP COLUMN fecha_extraccion,
            DROP COLUMN extraccion_error,
            DROP COLUMN estado_extraccion,
            DROP COLUMN texto_extraido
        ");
    }
};
