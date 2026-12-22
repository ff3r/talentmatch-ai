-- actualizacion incremental de unidad ii (v2) a unidad iii (v3) sin eliminar datos previos
-- compatible con mysql 8.0 y mariadb 10.4 en local o hosting compartido cpanel

SET NAMES utf8mb4;

-- agrega columnas de extraccion de texto pdf en curriculum solo si aun no existen
SET @col_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'curriculum'
      AND COLUMN_NAME = 'texto_extraido'
);
SET @sql_curriculum := IF(
    @col_exists = 0,
    "ALTER TABLE curriculum
        ADD COLUMN texto_extraido LONGTEXT NULL AFTER postulante_actual,
        ADD COLUMN estado_extraccion ENUM('pendiente', 'procesado', 'sin_texto', 'error') NOT NULL DEFAULT 'pendiente' AFTER texto_extraido,
        ADD COLUMN extraccion_error TEXT NULL AFTER estado_extraccion,
        ADD COLUMN fecha_extraccion DATETIME NULL AFTER extraccion_error",
    'SELECT 1'
);
PREPARE stmt_curriculum FROM @sql_curriculum;
EXECUTE stmt_curriculum;
DEALLOCATE PREPARE stmt_curriculum;

-- tablas de laravel sanctum y colas asincronas

CREATE TABLE IF NOT EXISTS personal_access_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tokenable_type VARCHAR(255) NOT NULL,
    tokenable_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    token VARCHAR(64) NOT NULL,
    abilities TEXT NULL,
    last_used_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    CONSTRAINT pk_personal_access_tokens PRIMARY KEY (id),
    CONSTRAINT uk_personal_access_tokens_token UNIQUE (token),
    INDEX ix_personal_access_tokens_tokenable (tokenable_type, tokenable_id)
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS jobs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    queue VARCHAR(255) NOT NULL,
    payload LONGTEXT NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL,
    reserved_at INT UNSIGNED NULL,
    available_at INT UNSIGNED NOT NULL,
    created_at INT UNSIGNED NOT NULL,
    CONSTRAINT pk_jobs PRIMARY KEY (id),
    INDEX ix_jobs_queue (queue)
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_batches (
    id VARCHAR(255) NOT NULL,
    name VARCHAR(255) NOT NULL,
    total_jobs INT NOT NULL,
    pending_jobs INT NOT NULL,
    failed_jobs INT NOT NULL,
    failed_job_ids LONGTEXT NOT NULL,
    options MEDIUMTEXT NULL,
    cancelled_at INT NULL,
    created_at INT NOT NULL,
    finished_at INT NULL,
    CONSTRAINT pk_job_batches PRIMARY KEY (id)
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS failed_jobs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    uuid VARCHAR(255) NOT NULL,
    connection TEXT NOT NULL,
    queue TEXT NOT NULL,
    payload LONGTEXT NOT NULL,
    exception LONGTEXT NOT NULL,
    failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_failed_jobs PRIMARY KEY (id),
    CONSTRAINT uk_failed_jobs_uuid UNIQUE (uuid)
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- tablas de trazabilidad ia, cache vectorial y evaluacion comparativa

CREATE TABLE IF NOT EXISTS ia_traza (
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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS embedding_cache (
    hash_texto CHAR(64) NOT NULL,
    modelo VARCHAR(100) NOT NULL,
    dimensiones SMALLINT UNSIGNED NOT NULL,
    vector_json LONGTEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_embedding_cache PRIMARY KEY (hash_texto)
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS experimento (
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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dataset_caso (
    id_dataset_caso INT NOT NULL AUTO_INCREMENT,
    id_experimento INT NOT NULL,
    codigo_caso VARCHAR(40) NOT NULL,
    id_oferta_laboral INT NOT NULL,
    id_postulante INT NOT NULL,
    id_curriculum INT NULL,
    relevancia_esperada TINYINT UNSIGNED NOT NULL,
    etiqueta_escenario VARCHAR(60) NOT NULL,
    justificacion_experta TEXT NOT NULL,
    CONSTRAINT pk_dataset_caso PRIMARY KEY (id_dataset_caso),
    CONSTRAINT uk_dataset_caso_pareja UNIQUE (id_experimento, id_oferta_laboral, id_postulante),
    CONSTRAINT uk_dataset_caso_codigo UNIQUE (id_experimento, codigo_caso),
    CONSTRAINT ck_dataset_caso_relevancia CHECK (relevancia_esperada BETWEEN 0 AND 3),
    CONSTRAINT fk_dataset_caso_experimento FOREIGN KEY (id_experimento) REFERENCES experimento (id_experimento) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_dataset_caso_oferta FOREIGN KEY (id_oferta_laboral) REFERENCES oferta_laboral (id_oferta_laboral) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_dataset_caso_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_dataset_caso_curriculum FOREIGN KEY (id_curriculum) REFERENCES curriculum (id_curriculum) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS experimento_ejecucion (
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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS experimento_metrica (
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
    accuracy_binaria DECIMAL(6,4) NOT NULL,
    f1_score DECIMAL(6,4) NOT NULL,
    latencia_media_ms DECIMAL(10,2) NOT NULL,
    latencia_p95_ms DECIMAL(10,2) NOT NULL,
    tokens_totales BIGINT UNSIGNED NOT NULL DEFAULT 0,
    costo_total_usd DECIMAL(10,6) NOT NULL DEFAULT 0,
    tasa_fallback DECIMAL(6,4) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_experimento_metrica PRIMARY KEY (id_metrica),
    CONSTRAINT fk_exp_metrica_experimento FOREIGN KEY (id_experimento) REFERENCES experimento (id_experimento) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_exp_metrica_oferta FOREIGN KEY (id_oferta_laboral) REFERENCES oferta_laboral (id_oferta_laboral) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;



-- indices auxiliares de ia_traza y experimento_metrica si no existen
SET @idx1 := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ia_traza' AND INDEX_NAME = 'ix_ia_traza_enfoque_fecha');
SET @sql_idx1 := IF(@idx1 = 0, 'CREATE INDEX ix_ia_traza_enfoque_fecha ON ia_traza (enfoque, created_at)', 'SELECT 1');
PREPARE s1 FROM @sql_idx1; EXECUTE s1; DEALLOCATE PREPARE s1;

SET @idx2 := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ia_traza' AND INDEX_NAME = 'ix_ia_traza_hash');
SET @sql_idx2 := IF(@idx2 = 0, 'CREATE INDEX ix_ia_traza_hash ON ia_traza (hash_entrada)', 'SELECT 1');
PREPARE s2 FROM @sql_idx2; EXECUTE s2; DEALLOCATE PREPARE s2;

SET @idx3 := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'experimento_metrica' AND INDEX_NAME = 'ix_exp_metrica_lookup');
SET @sql_idx3 := IF(@idx3 = 0, 'CREATE INDEX ix_exp_metrica_lookup ON experimento_metrica (id_experimento, enfoque, id_oferta_laboral)', 'SELECT 1');
PREPARE s3 FROM @sql_idx3; EXECUTE s3; DEALLOCATE PREPARE s3;

-- activa parametros de gobernanza ia introducidos en v3 sin sobrescribir configuraciones previas de negocio
INSERT INTO parametro_sistema (clave, valor, descripcion, updated_by)
VALUES
    ('analisis_semantico', '1', 'Habilita evaluacion semantica con IA en Unidad III', 'Administración TalentMatch'),
    ('ocr_parser_cv', '1', 'Habilita extraccion de texto desde archivos PDF', 'Administración TalentMatch'),
    ('estrategia_matching_default', 'hybrid_llm', 'Estrategia activa por defecto para el motor de matching', 'Administración TalentMatch')
ON DUPLICATE KEY UPDATE
    valor = VALUES(valor),
    descripcion = VALUES(descripcion),
    updated_at = CURRENT_TIMESTAMP;
