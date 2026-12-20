<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE oferta_laboral (
                id_oferta_laboral INT NOT NULL AUTO_INCREMENT,
                id_empresa INT NOT NULL,
                codigo_oferta VARCHAR(30) NOT NULL,
                titulo_puesto VARCHAR(150) NOT NULL,
                id_area INT NULL,
                descripcion TEXT NULL,
                funciones TEXT NULL,
                id_nivel_formacion INT NULL,
                modalidad ENUM('Remoto', 'Presencial', 'Hibrido') NULL,
                ubicacion VARCHAR(150) NULL,
                anos_experiencia_minima INT NULL,
                anos_experiencia_maxima INT NULL,
                salario_minimo DECIMAL(12,2) NULL,
                salario_maximo DECIMAL(12,2) NULL,
                moneda_salario CHAR(3) NULL,
                salario_visible BOOLEAN NOT NULL DEFAULT FALSE,
                beneficios TEXT NULL,
                estado ENUM('borrador', 'en_revision', 'activa', 'pausada', 'cerrada') NOT NULL DEFAULT 'borrador',
                fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_publicacion DATETIME NULL,
                fecha_vencimiento DATETIME NULL,
                CONSTRAINT pk_oferta_laboral PRIMARY KEY (id_oferta_laboral),
                CONSTRAINT uk_oferta_codigo UNIQUE (codigo_oferta),
                CONSTRAINT uk_oferta_empresa UNIQUE (id_oferta_laboral, id_empresa),
                CONSTRAINT ck_oferta_salario CHECK ((salario_minimo IS NULL OR salario_minimo >= 0) AND (salario_maximo IS NULL OR salario_maximo >= 0) AND (salario_minimo IS NULL OR salario_maximo IS NULL OR salario_maximo >= salario_minimo)),
                CONSTRAINT ck_oferta_experiencia CHECK ((anos_experiencia_minima IS NULL OR anos_experiencia_minima >= 0) AND (anos_experiencia_maxima IS NULL OR anos_experiencia_minima IS NULL OR anos_experiencia_maxima >= anos_experiencia_minima)),
                CONSTRAINT fk_oferta_empresa FOREIGN KEY (id_empresa) REFERENCES empresa (id_empresa) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_oferta_area FOREIGN KEY (id_area) REFERENCES catalogo_item (id_catalogo_item) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_oferta_formacion FOREIGN KEY (id_nivel_formacion) REFERENCES catalogo_item (id_catalogo_item) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE oferta_reclutador (
                id_oferta_laboral INT NOT NULL,
                id_reclutador INT NOT NULL,
                id_empresa INT NOT NULL,
                fecha_asignacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_oferta_reclutador PRIMARY KEY (id_oferta_laboral, id_reclutador),
                CONSTRAINT fk_asignacion_oferta_empresa FOREIGN KEY (id_oferta_laboral, id_empresa) REFERENCES oferta_laboral (id_oferta_laboral, id_empresa) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_asignacion_reclutador_empresa FOREIGN KEY (id_reclutador, id_empresa) REFERENCES reclutador (id_reclutador, id_empresa) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE requisito_oferta (
                id_requisito_oferta INT NOT NULL AUTO_INCREMENT,
                id_oferta_laboral INT NOT NULL,
                id_catalogo_item INT NOT NULL,
                nivel_requerido VARCHAR(50) NULL,
                obligatorio BOOLEAN NOT NULL DEFAULT TRUE,
                CONSTRAINT pk_requisito_oferta PRIMARY KEY (id_requisito_oferta),
                CONSTRAINT uk_requisito_oferta_item UNIQUE (id_oferta_laboral, id_catalogo_item),
                CONSTRAINT fk_requisito_oferta FOREIGN KEY (id_oferta_laboral) REFERENCES oferta_laboral (id_oferta_laboral) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_requisito_catalogo FOREIGN KEY (id_catalogo_item) REFERENCES catalogo_item (id_catalogo_item) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE oferta_guardada (
                id_oferta_laboral INT NOT NULL,
                id_postulante INT NOT NULL,
                fecha_guardado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_oferta_guardada PRIMARY KEY (id_oferta_laboral, id_postulante),
                CONSTRAINT fk_guardada_oferta FOREIGN KEY (id_oferta_laboral) REFERENCES oferta_laboral (id_oferta_laboral) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_guardada_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE postulacion (
                id_postulacion INT NOT NULL AUTO_INCREMENT,
                id_oferta_laboral INT NOT NULL,
                id_postulante INT NOT NULL,
                id_curriculum INT NULL,
                codigo_postulacion VARCHAR(30) NOT NULL,
                fecha_postulacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                estado ENUM('enviada', 'en_revision', 'preseleccionado', 'entrevista', 'contratado', 'descartado', 'retirada') NOT NULL DEFAULT 'enviada',
                pretension_salarial DECIMAL(12,2) NULL,
                moneda_pretension CHAR(3) NULL,
                disponibilidad VARCHAR(100) NULL,
                mensaje TEXT NULL,
                CONSTRAINT pk_postulacion PRIMARY KEY (id_postulacion),
                CONSTRAINT uk_postulacion_codigo UNIQUE (codigo_postulacion),
                CONSTRAINT uk_postulacion_candidato_oferta UNIQUE (id_oferta_laboral, id_postulante),
                CONSTRAINT ck_postulacion_salario CHECK (pretension_salarial IS NULL OR pretension_salarial >= 0),
                CONSTRAINT fk_postulacion_oferta FOREIGN KEY (id_oferta_laboral) REFERENCES oferta_laboral (id_oferta_laboral) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_postulacion_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_postulacion_curriculum FOREIGN KEY (id_curriculum, id_postulante) REFERENCES curriculum (id_curriculum, id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE historial_postulacion (
                id_historial INT NOT NULL AUTO_INCREMENT,
                id_postulacion INT NOT NULL,
                id_usuario_actor INT NULL,
                estado_anterior VARCHAR(30) NULL,
                estado_nuevo VARCHAR(30) NOT NULL,
                nota TEXT NULL,
                visible_postulante BOOLEAN NOT NULL DEFAULT FALSE,
                fecha_evento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_historial_postulacion PRIMARY KEY (id_historial),
                CONSTRAINT fk_historial_postulacion FOREIGN KEY (id_postulacion) REFERENCES postulacion (id_postulacion) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_historial_actor FOREIGN KEY (id_usuario_actor) REFERENCES usuario (id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE entrevista (
                id_entrevista INT NOT NULL AUTO_INCREMENT,
                id_postulacion INT NOT NULL,
                id_reclutador INT NOT NULL,
                fecha_hora DATETIME NOT NULL,
                enlace VARCHAR(500) NULL,
                mensaje TEXT NULL,
                estado ENUM('programada', 'realizada', 'cancelada') NOT NULL DEFAULT 'programada',
                CONSTRAINT pk_entrevista PRIMARY KEY (id_entrevista),
                CONSTRAINT fk_entrevista_postulacion FOREIGN KEY (id_postulacion) REFERENCES postulacion (id_postulacion) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_entrevista_reclutador FOREIGN KEY (id_reclutador) REFERENCES reclutador (id_reclutador) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE mensaje_seleccion (
                id_mensaje INT NOT NULL AUTO_INCREMENT,
                id_postulacion INT NOT NULL,
                id_remitente INT NOT NULL,
                id_destinatario INT NOT NULL,
                asunto VARCHAR(200) NOT NULL,
                contenido TEXT NOT NULL,
                estado ENUM('pendiente', 'enviado', 'fallido') NOT NULL DEFAULT 'pendiente',
                fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                fecha_envio DATETIME NULL,
                CONSTRAINT pk_mensaje_seleccion PRIMARY KEY (id_mensaje),
                CONSTRAINT fk_mensaje_postulacion FOREIGN KEY (id_postulacion) REFERENCES postulacion (id_postulacion) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_mensaje_remitente FOREIGN KEY (id_remitente) REFERENCES usuario (id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_mensaje_destinatario FOREIGN KEY (id_destinatario) REFERENCES usuario (id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('mensaje_seleccion');
        Schema::dropIfExists('entrevista');
        Schema::dropIfExists('historial_postulacion');
        Schema::dropIfExists('postulacion');
        Schema::dropIfExists('oferta_guardada');
        Schema::dropIfExists('requisito_oferta');
        Schema::dropIfExists('oferta_reclutador');
        Schema::dropIfExists('oferta_laboral');
    }
};
