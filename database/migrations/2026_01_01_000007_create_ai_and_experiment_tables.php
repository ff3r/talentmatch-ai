<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            CREATE TABLE ia_traza (
                id_ia_traza INT NOT NULL AUTO_INCREMENT,
                id_evaluacion_ia INT NULL,
                enfoque ENUM('baseline_keywords', 'semantic_embeddings', 'hybrid_llm') NOT NULL,
                proveedor VARCHAR(50) NOT NULL,
                modelo VARCHAR(100) NOT NULL,
                hash_entrada CHAR(64) NOT NULL,
                prompt_resumen MEDIUMTEXT NULL,
                respuesta_cruda_json LONGTEXT NULL,
                latencia_ms INT UNSIGNED NOT NULL DEFAULT 0,
                tokens_entrada INT UNSIGNED NULL,
                tokens_salida INT UNSIGNED NULL,
                costo_estimado_usd DECIMAL(10,6) NOT NULL DEFAULT 0,
                cache_hit BOOLEAN NOT NULL DEFAULT FALSE,
                estado ENUM('ok', 'fallback', 'error') NOT NULL DEFAULT 'ok',
                error_detalle TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_ia_traza PRIMARY KEY (id_ia_traza),
                CONSTRAINT fk_ia_traza_evaluacion FOREIGN KEY (id_evaluacion_ia) REFERENCES evaluacion_ia (id_evaluacion_ia) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE embedding_cache (
                hash_texto CHAR(64) NOT NULL,
                modelo VARCHAR(100) NOT NULL,
                dimensiones SMALLINT UNSIGNED NOT NULL,
                vector_json LONGTEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_embedding_cache PRIMARY KEY (hash_texto)
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE experimento (
                id_experimento INT NOT NULL AUTO_INCREMENT,
                codigo VARCHAR(40) NOT NULL,
                nombre VARCHAR(150) NOT NULL,
                descripcion TEXT NOT NULL,
                origen_datos ENUM('sintetico', 'anonimizado', 'publico', 'mixto') NOT NULL DEFAULT 'sintetico',
                criterios_etiquetado TEXT NOT NULL,
                umbral_relevancia TINYINT UNSIGNED NOT NULL DEFAULT 2,
                k_valores VARCHAR(30) NOT NULL DEFAULT '3,5',
                parametros_json JSON NULL,
                id_usuario_creador INT NOT NULL,
                estado ENUM('borrador', 'ejecutando', 'completado', 'fallido') NOT NULL DEFAULT 'borrador',
                fecha_inicio DATETIME NULL,
                fecha_fin DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_experimento PRIMARY KEY (id_experimento),
                CONSTRAINT uk_experimento_codigo UNIQUE (codigo),
                CONSTRAINT fk_experimento_creador FOREIGN KEY (id_usuario_creador) REFERENCES usuario (id_usuario) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE dataset_caso (
                id_dataset_caso INT NOT NULL AUTO_INCREMENT,
                id_experimento INT NOT NULL,
                codigo_caso VARCHAR(40) NOT NULL,
                id_oferta_laboral INT NOT NULL,
                id_postulante INT NOT NULL,
                id_curriculum INT NULL,
                relevancia_esperada TINYINT UNSIGNED NOT NULL,
                etiqueta_escenario VARCHAR(60) NOT NULL,
                es_control_sesgo BOOLEAN NOT NULL DEFAULT FALSE,
                grupo_control VARCHAR(40) NULL,
                justificacion_experta TEXT NOT NULL,
                CONSTRAINT pk_dataset_caso PRIMARY KEY (id_dataset_caso),
                CONSTRAINT uk_dataset_caso_pareja UNIQUE (id_experimento, id_oferta_laboral, id_postulante),
                CONSTRAINT uk_dataset_caso_codigo UNIQUE (id_experimento, codigo_caso),
                CONSTRAINT ck_dataset_caso_relevancia CHECK (relevancia_esperada BETWEEN 0 AND 3),
                CONSTRAINT fk_dataset_caso_experimento FOREIGN KEY (id_experimento) REFERENCES experimento (id_experimento) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_dataset_caso_oferta FOREIGN KEY (id_oferta_laboral) REFERENCES oferta_laboral (id_oferta_laboral) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_dataset_caso_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_dataset_caso_curriculum FOREIGN KEY (id_curriculum) REFERENCES curriculum (id_curriculum) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE experimento_ejecucion (
                id_ejecucion INT NOT NULL AUTO_INCREMENT,
                id_experimento INT NOT NULL,
                id_dataset_caso INT NOT NULL,
                enfoque ENUM('baseline_keywords', 'semantic_embeddings', 'hybrid_llm') NOT NULL,
                modelo VARCHAR(100) NOT NULL,
                puntaje_obtenido DECIMAL(5,2) NOT NULL,
                clasificacion ENUM('Alto', 'Medio', 'Bajo') NOT NULL,
                obligatorios_faltantes_json JSON NULL,
                justificacion TEXT NULL,
                id_ia_traza INT NULL,
                latencia_ms INT UNSIGNED NOT NULL DEFAULT 0,
                tokens_entrada INT UNSIGNED NOT NULL DEFAULT 0,
                tokens_salida INT UNSIGNED NOT NULL DEFAULT 0,
                costo_estimado_usd DECIMAL(10,6) NOT NULL DEFAULT 0,
                estado ENUM('ok', 'fallback', 'error') NOT NULL DEFAULT 'ok',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_experimento_ejecucion PRIMARY KEY (id_ejecucion),
                CONSTRAINT uk_experimento_ejecucion_caso UNIQUE (id_experimento, id_dataset_caso, enfoque),
                CONSTRAINT ck_experimento_ejecucion_puntaje CHECK (puntaje_obtenido BETWEEN 0 AND 100),
                CONSTRAINT fk_exp_ejecucion_experimento FOREIGN KEY (id_experimento) REFERENCES experimento (id_experimento) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_exp_ejecucion_caso FOREIGN KEY (id_dataset_caso) REFERENCES dataset_caso (id_dataset_caso) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_exp_ejecucion_traza FOREIGN KEY (id_ia_traza) REFERENCES ia_traza (id_ia_traza) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement("
            CREATE TABLE experimento_metrica (
                id_metrica INT NOT NULL AUTO_INCREMENT,
                id_experimento INT NOT NULL,
                enfoque ENUM('baseline_keywords', 'semantic_embeddings', 'hybrid_llm') NOT NULL,
                id_oferta_laboral INT NULL,
                total_casos INT UNSIGNED NOT NULL,
                total_relevantes INT UNSIGNED NOT NULL,
                precision_at_3 DECIMAL(6,4) NOT NULL,
                precision_at_5 DECIMAL(6,4) NOT NULL,
                recall_at_5 DECIMAL(6,4) NOT NULL,
                ndcg_at_5 DECIMAL(6,4) NOT NULL,
                mrr DECIMAL(6,4) NOT NULL,
                spearman_rho DECIMAL(7,4) NULL,
                kendall_tau DECIMAL(7,4) NULL,
                accuracy_binaria DECIMAL(6,4) NOT NULL,
                f1_score DECIMAL(6,4) NOT NULL,
                latencia_media_ms DECIMAL(10,2) NOT NULL,
                latencia_p95_ms DECIMAL(10,2) NOT NULL,
                tokens_totales BIGINT UNSIGNED NOT NULL DEFAULT 0,
                costo_total_usd DECIMAL(10,6) NOT NULL DEFAULT 0,
                tasa_fallback DECIMAL(6,4) NOT NULL DEFAULT 0,
                diferencia_media_sesgo DECIMAL(6,2) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pk_experimento_metrica PRIMARY KEY (id_metrica),
                CONSTRAINT fk_exp_metrica_experimento FOREIGN KEY (id_experimento) REFERENCES experimento (id_experimento) ON DELETE RESTRICT ON UPDATE RESTRICT,
                CONSTRAINT fk_exp_metrica_oferta FOREIGN KEY (id_oferta_laboral) REFERENCES oferta_laboral (id_oferta_laboral) ON DELETE RESTRICT ON UPDATE RESTRICT
            ) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci
        ");

        DB::statement('CREATE INDEX ix_ia_traza_enfoque_fecha ON ia_traza (enfoque, created_at)');
        DB::statement('CREATE INDEX ix_ia_traza_hash ON ia_traza (hash_entrada)');
        DB::statement('CREATE INDEX ix_exp_metrica_lookup ON experimento_metrica (id_experimento, enfoque, id_oferta_laboral)');
    }

    public function down(): void
    {
        Schema::dropIfExists('experimento_metrica');
        Schema::dropIfExists('experimento_ejecucion');
        Schema::dropIfExists('dataset_caso');
        Schema::dropIfExists('experimento');
        Schema::dropIfExists('embedding_cache');
        Schema::dropIfExists('ia_traza');
    }
};
