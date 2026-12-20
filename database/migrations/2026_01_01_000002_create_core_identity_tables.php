<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE rol (
                id_rol INT NOT NULL AUTO_INCREMENT,
                nombre VARCHAR(50) NOT NULL,
                descripcion VARCHAR(255) NULL,
                CONSTRAINT pk_rol PRIMARY KEY (id_rol),
                CONSTRAINT uk_rol_nombre UNIQUE (nombre)
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE usuario (
                id_usuario INT NOT NULL AUTO_INCREMENT,
                id_rol INT NOT NULL,
                email VARCHAR(150) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                nombre_completo VARCHAR(150) NULL,
                nombres VARCHAR(100) NULL,
                apellidos VARCHAR(100) NULL,
                telefono VARCHAR(30) NULL,
                estado ENUM('activo', 'inactivo', 'pendiente') NOT NULL DEFAULT 'pendiente',
                token_activacion VARCHAR(255) NULL,
                token_expira_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_usuario PRIMARY KEY (id_usuario),
                CONSTRAINT uk_usuario_email UNIQUE (email),
                CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol) REFERENCES rol (id_rol) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE empresa (
                id_empresa INT NOT NULL AUTO_INCREMENT,
                id_usuario INT NOT NULL,
                ruc VARCHAR(20) NOT NULL,
                razon_social VARCHAR(150) NOT NULL,
                sector_industrial VARCHAR(100) NULL,
                ubicacion_sede VARCHAR(150) NOT NULL,
                sitio_web VARCHAR(255) NULL,
                estado_verificacion ENUM('pendiente', 'verificada') NOT NULL DEFAULT 'pendiente',
                suspendida BOOLEAN NOT NULL DEFAULT FALSE,
                observacion_verificacion TEXT NULL,
                fecha_verificacion DATETIME NULL,
                id_usuario_verificador INT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_empresa PRIMARY KEY (id_empresa),
                CONSTRAINT uk_empresa_usuario UNIQUE (id_usuario),
                CONSTRAINT uk_empresa_ruc UNIQUE (ruc),
                CONSTRAINT fk_empresa_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_empresa_verificador FOREIGN KEY (id_usuario_verificador) REFERENCES usuario (id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE reclutador (
                id_reclutador INT NOT NULL AUTO_INCREMENT,
                id_usuario INT NOT NULL,
                id_empresa INT NOT NULL,
                numero_documento VARCHAR(20) NULL,
                cargo_empresa VARCHAR(100) NOT NULL,
                area_departamento VARCHAR(100) NULL,
                CONSTRAINT pk_reclutador PRIMARY KEY (id_reclutador),
                CONSTRAINT uk_reclutador_usuario UNIQUE (id_usuario),
                CONSTRAINT uk_reclutador_documento UNIQUE (numero_documento),
                CONSTRAINT uk_reclutador_empresa UNIQUE (id_reclutador, id_empresa),
                CONSTRAINT fk_reclutador_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_reclutador_empresa FOREIGN KEY (id_empresa) REFERENCES empresa (id_empresa) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE catalogo_item (
                id_catalogo_item INT NOT NULL AUTO_INCREMENT,
                categoria ENUM('area', 'habilidad', 'tecnologia', 'idioma', 'formacion', 'certificacion') NOT NULL,
                codigo VARCHAR(30) NOT NULL,
                nombre VARCHAR(150) NOT NULL,
                descripcion VARCHAR(255) NULL,
                origen ENUM('sistema', 'usuario') NOT NULL DEFAULT 'sistema',
                estado ENUM('activo', 'inactivo', 'pendiente_revision') NOT NULL DEFAULT 'activo',
                id_usuario_creador INT NULL,
                id_catalogo_destino INT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_catalogo_item PRIMARY KEY (id_catalogo_item),
                CONSTRAINT uk_catalogo_categoria_nombre UNIQUE (categoria, nombre),
                CONSTRAINT uk_catalogo_categoria_codigo UNIQUE (categoria, codigo),
                CONSTRAINT fk_catalogo_creador FOREIGN KEY (id_usuario_creador) REFERENCES usuario (id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_catalogo_destino FOREIGN KEY (id_catalogo_destino) REFERENCES catalogo_item (id_catalogo_item) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE postulante (
                id_postulante INT NOT NULL AUTO_INCREMENT,
                id_usuario INT NOT NULL,
                numero_documento VARCHAR(20) NOT NULL,
                tipo_documento VARCHAR(20) NOT NULL DEFAULT 'DNI',
                titular_profesional VARCHAR(150) NULL,
                resumen_biografico TEXT NULL,
                ciudad VARCHAR(100) NULL,
                pais VARCHAR(100) NULL,
                url_portafolio VARCHAR(255) NULL,
                puesto_deseado VARCHAR(150) NULL,
                salario_minimo DECIMAL(12,2) NULL,
                moneda_salario CHAR(3) NULL,
                modalidad_preferida VARCHAR(30) NULL,
                disponibilidad VARCHAR(100) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_postulante PRIMARY KEY (id_postulante),
                CONSTRAINT uk_postulante_usuario UNIQUE (id_usuario),
                CONSTRAINT uk_postulante_documento UNIQUE (tipo_documento, numero_documento),
                CONSTRAINT ck_postulante_salario CHECK (salario_minimo IS NULL OR salario_minimo >= 0),
                CONSTRAINT fk_postulante_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('postulante');
        Schema::dropIfExists('catalogo_item');
        Schema::dropIfExists('reclutador');
        Schema::dropIfExists('empresa');
        Schema::dropIfExists('usuario');
        Schema::dropIfExists('rol');
    }
};
