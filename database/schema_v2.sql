-- TalentMatch AI: esquema v2 para una instalación nueva.
-- No modifica ni migra una base existente. Crear previamente una base vacía
-- y seleccionarla en el cliente; no ejecutar sobre talentmatch_db en uso.
-- Las sesiones, autorizaciones, transiciones y recálculos corresponden a PHP.
-- Fechas y horas DATETIME se almacenan en UTC por acuerdo de la aplicación.

CREATE TABLE rol (
    id_rol INT NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(50) NOT NULL,
    descripcion VARCHAR(255) NULL,
    CONSTRAINT pk_rol PRIMARY KEY (id_rol),
    CONSTRAINT uk_rol_nombre UNIQUE (nombre)
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Los términos pendientes son visibles a su creador hasta aprobarse.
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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE postulante_competencia (
    id_postulante INT NOT NULL,
    id_catalogo_item INT NOT NULL,
    nivel VARCHAR(50) NULL,
    CONSTRAINT pk_postulante_competencia PRIMARY KEY (id_postulante, id_catalogo_item),
    CONSTRAINT fk_post_comp_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_post_comp_catalogo FOREIGN KEY (id_catalogo_item) REFERENCES catalogo_item (id_catalogo_item) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Cada fila representa una versión de archivo que no debe sobrescribirse.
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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE oferta_reclutador (
    id_oferta_laboral INT NOT NULL,
    id_reclutador INT NOT NULL,
    id_empresa INT NOT NULL,
    fecha_asignacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_oferta_reclutador PRIMARY KEY (id_oferta_laboral, id_reclutador),
    CONSTRAINT fk_asignacion_oferta_empresa FOREIGN KEY (id_oferta_laboral, id_empresa) REFERENCES oferta_laboral (id_oferta_laboral, id_empresa) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_asignacion_reclutador_empresa FOREIGN KEY (id_reclutador, id_empresa) REFERENCES reclutador (id_reclutador, id_empresa) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE oferta_guardada (
    id_oferta_laboral INT NOT NULL,
    id_postulante INT NOT NULL,
    fecha_guardado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_oferta_guardada PRIMARY KEY (id_oferta_laboral, id_postulante),
    CONSTRAINT fk_guardada_oferta FOREIGN KEY (id_oferta_laboral) REFERENCES oferta_laboral (id_oferta_laboral) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT fk_guardada_postulante FOREIGN KEY (id_postulante) REFERENCES postulante (id_postulante) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- La pareja existe antes o después de una postulación; apunta a una evaluación vigente.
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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE coincidencia
    ADD CONSTRAINT fk_coincidencia_evaluacion FOREIGN KEY (id_evaluacion_vigente, id_coincidencia) REFERENCES evaluacion_ia (id_evaluacion_ia, id_coincidencia) ON DELETE RESTRICT ON UPDATE RESTRICT;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE parametro_sistema (
    clave VARCHAR(80) NOT NULL,
    valor VARCHAR(255) NOT NULL,
    descripcion VARCHAR(255) NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_by VARCHAR(150) NULL,
    CONSTRAINT pk_parametro_sistema PRIMARY KEY (clave)
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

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
) ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE INDEX ix_oferta_empresa_estado ON oferta_laboral (id_empresa, estado);
CREATE INDEX ix_postulacion_postulante_estado ON postulacion (id_postulante, estado);
CREATE INDEX ix_entrevista_postulacion_fecha ON entrevista (id_postulacion, fecha_hora);
CREATE INDEX ix_evaluacion_pareja_fecha ON evaluacion_ia (id_coincidencia, fecha_evaluacion);
CREATE INDEX ix_auditoria_categoria_fecha ON auditoria_evento (categoria, created_at);
