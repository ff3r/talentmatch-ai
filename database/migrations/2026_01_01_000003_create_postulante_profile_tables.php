<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE formacion (
                id_formacion INT NOT NULL AUTO_INCREMENT,
                id_postulante INT NOT NULL,
                institucion VARCHAR(150) NOT NULL,
                grado_obtenido VARCHAR(150) NOT NULL,
                id_nivel_formacion INT NULL,
                anio_inicio SMALLINT NULL,
                anio_egreso SMALLINT NULL,
                descripcion TEXT NULL,
                CONSTRAINT pk_formacion PRIMARY KEY (id_formacion),
                CONSTRAINT ck_formacion_anios CHECK (anio_egreso IS NULL OR anio_inicio IS NULL OR anio_egreso >= anio_inicio),
                CONSTRAINT fk_formacion_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_formacion_nivel FOREIGN KEY (id_nivel_formacion) REFERENCES catalogo_item (id_catalogo_item) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE experiencia (
                id_experiencia INT NOT NULL AUTO_INCREMENT,
                id_postulante INT NOT NULL,
                empresa VARCHAR(150) NOT NULL,
                cargo VARCHAR(150) NOT NULL,
                fecha_inicio DATE NULL,
                fecha_fin DATE NULL,
                periodo_original VARCHAR(100) NULL,
                modalidad_ubicacion VARCHAR(150) NULL,
                funciones_desempenadas TEXT NULL,
                CONSTRAINT pk_experiencia PRIMARY KEY (id_experiencia),
                CONSTRAINT ck_experiencia_fechas CHECK (fecha_fin IS NULL OR fecha_inicio IS NULL OR fecha_fin >= fecha_inicio),
                CONSTRAINT fk_experiencia_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE postulante_competencia (
                id_postulante INT NOT NULL,
                id_catalogo_item INT NOT NULL,
                nivel VARCHAR(50) NULL,
                CONSTRAINT pk_postulante_competencia PRIMARY KEY (id_postulante, id_catalogo_item),
                CONSTRAINT fk_post_comp_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_post_comp_catalogo FOREIGN KEY (id_catalogo_item) REFERENCES catalogo_item (id_catalogo_item) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE certificacion_postulante (
                id_certificacion INT NOT NULL AUTO_INCREMENT,
                id_postulante INT NOT NULL,
                id_catalogo_item INT NULL,
                nombre VARCHAR(150) NOT NULL,
                emisor VARCHAR(150) NULL,
                anio SMALLINT NULL,
                CONSTRAINT pk_certificacion_postulante PRIMARY KEY (id_certificacion),
                CONSTRAINT fk_cert_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_cert_catalogo FOREIGN KEY (id_catalogo_item) REFERENCES catalogo_item (id_catalogo_item) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE curso_postulante (
                id_curso INT NOT NULL AUTO_INCREMENT,
                id_postulante INT NOT NULL,
                nombre VARCHAR(150) NOT NULL,
                institucion VARCHAR(150) NULL,
                fecha_inicio DATE NULL,
                fecha_fin DATE NULL,
                descripcion TEXT NULL,
                CONSTRAINT pk_curso_postulante PRIMARY KEY (id_curso),
                CONSTRAINT ck_curso_fechas CHECK (fecha_fin IS NULL OR fecha_inicio IS NULL OR fecha_fin >= fecha_inicio),
                CONSTRAINT fk_curso_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE proyecto_postulante (
                id_proyecto INT NOT NULL AUTO_INCREMENT,
                id_postulante INT NOT NULL,
                nombre VARCHAR(150) NOT NULL,
                descripcion TEXT NULL,
                enlace VARCHAR(255) NULL,
                fecha_inicio DATE NULL,
                fecha_fin DATE NULL,
                CONSTRAINT pk_proyecto_postulante PRIMARY KEY (id_proyecto),
                CONSTRAINT ck_proyecto_fechas CHECK (fecha_fin IS NULL OR fecha_inicio IS NULL OR fecha_fin >= fecha_inicio),
                CONSTRAINT fk_proyecto_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        // columna generada garantiza un solo curriculum vigente por postulante a nivel de bd
        DB::statement("
            CREATE TABLE curriculum (
                id_curriculum INT NOT NULL AUTO_INCREMENT,
                id_postulante INT NOT NULL,
                nombre_archivo VARCHAR(255) NOT NULL,
                ruta_archivo VARCHAR(500) NOT NULL,
                tipo_mime VARCHAR(100) NOT NULL,
                tamano_bytes BIGINT NOT NULL,
                fecha_carga DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                es_actual BOOLEAN NOT NULL DEFAULT FALSE,
                postulante_actual INT GENERATED ALWAYS AS (CASE WHEN es_actual = TRUE THEN id_postulante ELSE NULL END) STORED,
                CONSTRAINT pk_curriculum PRIMARY KEY (id_curriculum),
                CONSTRAINT uk_curriculum_propietario UNIQUE (id_curriculum, id_postulante),
                CONSTRAINT uk_curriculum_actual UNIQUE (postulante_actual),
                CONSTRAINT ck_curriculum_tamano CHECK (tamano_bytes > 0),
                CONSTRAINT fk_curriculum_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('curriculum');
        Schema::dropIfExists('proyecto_postulante');
        Schema::dropIfExists('curso_postulante');
        Schema::dropIfExists('certificacion_postulante');
        Schema::dropIfExists('postulante_competencia');
        Schema::dropIfExists('experiencia');
        Schema::dropIfExists('formacion');
    }
};
