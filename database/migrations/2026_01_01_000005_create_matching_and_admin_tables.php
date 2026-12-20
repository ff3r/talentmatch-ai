<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE coincidencia (
                id_coincidencia INT NOT NULL AUTO_INCREMENT,
                id_oferta_laboral INT NOT NULL,
                id_postulante INT NOT NULL,
                id_evaluacion_vigente INT NULL,
                requiere_recalculo BOOLEAN NOT NULL DEFAULT TRUE,
                CONSTRAINT pk_coincidencia PRIMARY KEY (id_coincidencia),
                CONSTRAINT uk_coincidencia_pareja UNIQUE (id_oferta_laboral, id_postulante),
                CONSTRAINT fk_coincidencia_oferta FOREIGN KEY (id_oferta_laboral) REFERENCES oferta_laboral (id_oferta_laboral) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_coincidencia_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE evaluacion_ia (
                id_evaluacion_ia INT NOT NULL AUTO_INCREMENT,
                id_coincidencia INT NOT NULL,
                puntaje_matching DECIMAL(5,2) NOT NULL,
                clasificacion ENUM('Alto', 'Medio', 'Bajo') NOT NULL DEFAULT 'Medio',
                justificacion_semantica TEXT NULL,
                modelo_ia_utilizado VARCHAR(100) NULL,
                fecha_evaluacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_evaluacion_ia PRIMARY KEY (id_evaluacion_ia),
                CONSTRAINT uk_evaluacion_coincidencia UNIQUE (id_evaluacion_ia, id_coincidencia),
                CONSTRAINT ck_evaluacion_puntaje CHECK (puntaje_matching BETWEEN 0 AND 100),
                CONSTRAINT fk_evaluacion_coincidencia FOREIGN KEY (id_coincidencia) REFERENCES coincidencia (id_coincidencia) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            ALTER TABLE coincidencia
            ADD CONSTRAINT fk_coincidencia_evaluacion
            FOREIGN KEY (id_evaluacion_vigente, id_coincidencia)
            REFERENCES evaluacion_ia (id_evaluacion_ia, id_coincidencia)
            ON DELETE RESTRICT ON UPDATE RESTRICT
        ");

        DB::statement("
            CREATE TABLE evaluacion_detalle (
                id_evaluacion_detalle INT NOT NULL AUTO_INCREMENT,
                id_evaluacion_ia INT NOT NULL,
                criterio VARCHAR(100) NOT NULL,
                valor_oferta TEXT NULL,
                valor_postulante TEXT NULL,
                puntaje DECIMAL(5,2) NULL,
                observacion TEXT NULL,
                CONSTRAINT pk_evaluacion_detalle PRIMARY KEY (id_evaluacion_detalle),
                CONSTRAINT ck_evaluacion_detalle_puntaje CHECK (puntaje IS NULL OR puntaje BETWEEN 0 AND 100),
                CONSTRAINT fk_detalle_evaluacion FOREIGN KEY (id_evaluacion_ia) REFERENCES evaluacion_ia (id_evaluacion_ia) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE parametro_sistema (
                clave VARCHAR(80) NOT NULL,
                valor VARCHAR(255) NOT NULL,
                descripcion VARCHAR(255) NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_by VARCHAR(150) NULL,
                CONSTRAINT pk_parametro_sistema PRIMARY KEY (clave)
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE auditoria_evento (
                id_evento INT NOT NULL AUTO_INCREMENT,
                categoria ENUM('empresa', 'cuenta', 'catalogo', 'parametro', 'seguridad') NOT NULL,
                accion VARCHAR(100) NOT NULL,
                id_usuario_actor INT NULL,
                actor_nombre VARCHAR(150) NOT NULL,
                entidad_objetivo VARCHAR(150) NULL,
                detalle TEXT NOT NULL,
                ip_origen VARCHAR(45) NULL,
                resultado VARCHAR(50) NOT NULL DEFAULT 'OK',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_auditoria_evento PRIMARY KEY (id_evento),
                CONSTRAINT fk_auditoria_usuario FOREIGN KEY (id_usuario_actor) REFERENCES usuario (id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE parametro_historial (
                id_parametro_historial INT NOT NULL AUTO_INCREMENT,
                clave VARCHAR(80) NOT NULL,
                valor_anterior VARCHAR(255) NULL,
                valor_nuevo VARCHAR(255) NOT NULL,
                motivo TEXT NOT NULL,
                id_usuario_actor INT NOT NULL,
                fecha_cambio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_parametro_historial PRIMARY KEY (id_parametro_historial),
                CONSTRAINT fk_param_hist_clave FOREIGN KEY (clave) REFERENCES parametro_sistema (clave) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_param_hist_actor FOREIGN KEY (id_usuario_actor) REFERENCES usuario (id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement('CREATE INDEX ix_oferta_empresa_estado ON oferta_laboral (id_empresa, estado)');
        DB::statement('CREATE INDEX ix_postulacion_postulante_estado ON postulacion (id_postulante, estado)');
        DB::statement('CREATE INDEX ix_entrevista_postulacion_fecha ON entrevista (id_postulacion, fecha_hora)');
        DB::statement('CREATE INDEX ix_evaluacion_pareja_fecha ON evaluacion_ia (id_coincidencia, fecha_evaluacion)');
        DB::statement('CREATE INDEX ix_auditoria_categoria_fecha ON auditoria_evento (categoria, created_at)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE coincidencia DROP FOREIGN KEY fk_coincidencia_evaluacion');
        Schema::dropIfExists('parametro_historial');
        Schema::dropIfExists('auditoria_evento');
        Schema::dropIfExists('parametro_sistema');
        Schema::dropIfExists('evaluacion_detalle');
        Schema::dropIfExists('evaluacion_ia');
        Schema::dropIfExists('coincidencia');
    }
};
