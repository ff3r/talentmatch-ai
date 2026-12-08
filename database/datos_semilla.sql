-- ==============================================================================
-- sistema: talentmatch
-- descripcion: script dml de insercion de datos semilla
-- motor: mysql 8.0+
-- ==============================================================================

USE talentmatch_db;

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- limpieza preventiva de datos
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE auditoria_evento;
TRUNCATE TABLE parametro_sistema;
TRUNCATE TABLE catalogo_item;
TRUNCATE TABLE evaluacion_ia;
TRUNCATE TABLE postulacion;
TRUNCATE TABLE requisito_oferta;
TRUNCATE TABLE oferta_laboral;
TRUNCATE TABLE experiencia;
TRUNCATE TABLE formacion;
TRUNCATE TABLE postulante;
TRUNCATE TABLE reclutador;
TRUNCATE TABLE empresa;
TRUNCATE TABLE usuario;
TRUNCATE TABLE rol;
SET FOREIGN_KEY_CHECKS = 1;

-- tabla: rol
INSERT INTO rol (id_rol, nombre, descripcion) VALUES
(1, 'Empresa', 'Acceso al panel corporativo, gestión de ofertas de empleo y equipo de reclutadores'),
(2, 'Reclutador', 'Gestión de procesos de selección, evaluación de postulantes y filtros de talento'),
(3, 'Postulante', 'Búsqueda de empleo, registro de perfil profesional, CV y seguimiento de postulaciones'),
(4, 'Administrador', 'Control administrativo, verificación de empresas, curación de catálogos y parámetros');

-- tabla: usuario
INSERT INTO usuario (id_usuario, id_rol, email, password_hash, nombre_completo, telefono, estado, token_activacion, token_expira_at) VALUES
(1, 1, 'empresa@talentmatch.com',    '$2y$10$B4zOXpnL5HYtNMRQCHsEzerx.O2Z8y.zmv2EbokYQrvYM6uSsn5LW', 'TechCorp Internacional S.A.', '+51 987654321', 'activo',    NULL, NULL),
(2, 2, 'reclutador@talentmatch.com', '$2y$10$t2sBO07OuRIAPGUoh5HkGO/AbUjwAC1HuEEcgW2N7h1I54SYIdLZW', 'Ana Patricia Martinez',       '+51 912345678', 'activo',    NULL, NULL),
(3, 3, 'postulante@talentmatch.com', '$2y$10$SgH9E.GupFmePm/lzRz4XO91fHb2YqTeMCRXKXoE3ztjPVRutWNh.', 'Carlos Eduardo Lopez',        '+51 998877665', 'activo',    NULL, NULL),
(4, 4, 'admin@talentmatch.com',      '$2y$10$7gdt5iAO3VISqNbUeD5qbu/u0wuJOXlVcvMp0bkeCAkDPael0ljru', 'Administrador del Sistema',   '+51 900112233', 'activo',    NULL, NULL),
(5, 2, 'maria.invitada@techcorp.com','$2y$10$t2sBO07OuRIAPGUoh5HkGO/AbUjwAC1HuEEcgW2N7h1I54SYIdLZW', 'María Fernanda Gómez',        NULL,            'pendiente', 'tok_act_98f7a1c4e2b0', '2026-12-31 23:59:59'),
(6, 1, 'rrhh@pixelcraft.com',        '$2y$10$B4zOXpnL5HYtNMRQCHsEzerx.O2Z8y.zmv2EbokYQrvYM6uSsn5LW', 'PixelCraft Studios S.A.C.',   '+51 945112233', 'activo',    NULL, NULL),
(7, 1, 'contacto@nexosrl.com',       '$2y$10$B4zOXpnL5HYtNMRQCHsEzerx.O2Z8y.zmv2EbokYQrvYM6uSsn5LW', 'Consultora Nexo S.R.L.',      '+51 934887766', 'inactivo',  NULL, NULL),
(8, 3, 'maria.garcia@mail.com',      '$2y$10$SgH9E.GupFmePm/lzRz4XO91fHb2YqTeMCRXKXoE3ztjPVRutWNh.', 'María Fernanda García',       '+51 977665544', 'inactivo',  NULL, NULL);

-- tabla: empresa
INSERT INTO empresa (id_empresa, id_usuario, ruc, razon_social, sector_industrial, ubicacion_sede, sitio_web, estado_verificacion) VALUES
(1, 1, '20601234567', 'TechCorp Internacional S.A.', 'Tecnología y Desarrollo de Software', 'San Isidro, Lima, Perú', 'https://techcorp.example.com', 'verificada'),
(2, 6, '20609876543', 'PixelCraft Studios S.A.C.',   'Diseño Digital y Producto',           'Miraflores, Lima, Perú', 'https://pixelcraft.example.com', 'pendiente'),
(3, 7, '20548712390', 'Consultora Nexo S.R.L.',      'Consultoría Empresarial',             'Surco, Lima, Perú',      'https://nexosrl.example.com', 'suspendida');

-- tabla: reclutador
INSERT INTO reclutador (id_reclutador, id_usuario, id_empresa, numero_documento, cargo_empresa, area_departamento) VALUES
(1, 2, 1, '72345678', 'Reclutador Senior', 'Recursos Humanos y Atracción de Talento'),
(2, 5, 1, NULL,       'Reclutador',        'Recursos Humanos y Atracción de Talento');

-- tabla: postulante
INSERT INTO postulante (id_postulante, id_usuario, numero_documento, tipo_documento, titular_profesional, resumen_biografico, anos_experiencia, url_curriculum_pdf, porcentaje_completitud) VALUES
(1, 3, '45678912', 'DNI', 'Desarrollador Full Stack & Arquitecto de Software', 'Ingeniero de Sistemas con más de 5 años diseñando aplicaciones web de alto rendimiento y arquitecturas escalables.', 5, 'https://talentmatch.example.com/cvs/carlos-eduardo-lopez.pdf', 95.00),
(2, 8, '48912345', 'DNI', 'Desarrolladora Frontend', 'Especialista en interfaces web y sistemas de diseño.', 4, 'https://talentmatch.example.com/cvs/maria-garcia.pdf', 80.00);

-- tabla: formacion
INSERT INTO formacion (id_formacion, id_postulante, institucion, grado_obtenido, anio_egreso) VALUES
(1, 1, 'Universidad Nacional Mayor de San Marcos', 'Bachiller en Ingeniería de Sistemas', 2021);

-- tabla: experiencia
INSERT INTO experiencia (id_experiencia, id_postulante, empresa, cargo, periodo, funciones_desempenadas) VALUES
(1, 1, 'Innovatech Latam', 'Senior Software Engineer', '2022 - Actualidad', 'Liderazgo técnico en desarrollo de microservicios, optimización de queries SQL y arquitectura frontend.');

-- tabla: oferta_laboral
INSERT INTO oferta_laboral (id_oferta_laboral, id_empresa, id_reclutador, codigo_oferta, titulo_puesto, area_puesto, descripcion, modalidad, ubicacion, anos_experiencia_minima, estado) VALUES
(1, 1, 1, 'OFE-2026-001', 'Desarrollador Full Stack Senior', 'Desarrollo de Software', 'Buscamos un Ingeniero de Software para liderar el desarrollo de nuestros servicios cloud con PHP, MySQL y frontend reactivo.', 'Hibrido', 'Lima, Perú', 4, 'activa');

-- tabla: requisito_oferta
INSERT INTO requisito_oferta (id_requisito_oferta, id_oferta_laboral, descripcion_habilidad, tipo, nivel_requerido) VALUES
(1, 1, 'JavaScript & TypeScript', 'tecnico', 'Obligatorio'),
(2, 1, 'SQL (PostgreSQL / MySQL)', 'tecnico', 'Obligatorio'),
(3, 1, 'Inglés Intermedio (B2)', 'idioma', 'Deseable');

-- tabla: postulacion
INSERT INTO postulacion (id_postulacion, id_oferta_laboral, id_postulante, codigo_postulacion, fecha_postulacion, estado) VALUES
(1, 1, 1, 'POST-2026-001', CURRENT_TIMESTAMP, 'Preseleccionado');

-- tabla: evaluacion_ia
INSERT INTO evaluacion_ia (id_evaluacion_ia, id_postulacion, puntaje_matching, clasificacion, justificacion_semantica, modelo_ia_utilizado) VALUES
(1, 1, 95.00, 'Alto', 'El postulante cuenta con sólida formación en Ingeniería de Sistemas y 5 años de experiencia en desarrollo Full Stack y SQL, cumpliendo con todos los requisitos obligatorios del puesto.', 'TalentMatch-SentenceBERT-v1');

-- tabla: catalogo_item
INSERT INTO catalogo_item (categoria, codigo, nombre, descripcion, origen, estado, usos_referencia) VALUES
('area', 'DEV-SOFT', 'Desarrollo de Software', 'Frontend, Backend, Full Stack y aplicaciones', 'sistema', 'activo', 1),
('area', 'DATA-AI',  'Datos e Inteligencia Artificial', 'Ciencia de datos, analítica y machine learning', 'sistema', 'activo', 0),
('area', 'UX-UI',    'Diseño UX / UI', 'Interfaces de usuario y experiencia de producto', 'sistema', 'activo', 0),
('area', 'DEVOPS',   'DevOps & Infraestructura', 'Nube, servidores y despliegue continuo', 'sistema', 'activo', 0),
('area', 'MKT-DIG',  'Marketing Digital', 'Crecimiento, pauta digital y posicionamiento', 'sistema', 'activo', 0),
('area', 'FIN-CON',  'Finanzas y Contabilidad', 'Gestión financiera, auditoría y tesorería', 'sistema', 'activo', 0),
('area', 'RRHH',     'Recursos Humanos', 'Atracción de talento, clima y gestión de personas', 'sistema', 'activo', 0),
('area', 'SUG-ENE',  'Energía Solar y Renovables', 'Sugerida al registrar una oferta nueva', 'usuario', 'pendiente_revision', 1),
('habilidad', 'LID-01', 'Liderazgo de Equipos', 'Coordinación y acompañamiento técnico', 'sistema', 'activo', 0),
('habilidad', 'COM-02', 'Comunicación Clara', 'Transmisión efectiva de ideas y acuerdos', 'sistema', 'activo', 0),
('habilidad', 'RES-03', 'Resolución de Problemas', 'Análisis y respuesta ante incidencias', 'sistema', 'activo', 0),
('habilidad', 'COL-04', 'Trabajo en Equipo', 'Colaboración entre áreas y perfiles', 'sistema', 'activo', 0),
('tecnologia', 'PHP-LAR', 'PHP & Laravel', 'Desarrollo backend en PHP moderno', 'sistema', 'activo', 0),
('tecnologia', 'JS-TS',   'JavaScript & TypeScript', 'Desarrollo frontend y backend en JS/TS', 'sistema', 'activo', 1),
('tecnologia', 'SQL-DB',  'SQL (PostgreSQL / MySQL)', 'Bases de datos relacionales y consultas', 'sistema', 'activo', 1),
('tecnologia', 'REACT',   'React.js', 'Construcción de interfaces reactivas', 'sistema', 'activo', 0),
('tecnologia', 'PYTHON',  'Python', 'Automatización, APIs y ciencia de datos', 'sistema', 'activo', 0),
('tecnologia', 'SUG-JS',  'Javascript', 'Término ingresado por usuario con posible duplicado', 'usuario', 'pendiente_revision', 2),
('idioma', 'ES-NAT', 'Español Nativo', 'Dominio nativo del español', 'sistema', 'activo', 0),
('idioma', 'EN-B2',  'Inglés Intermedio (B2)', 'Conversación y lectura técnica fluida', 'sistema', 'activo', 1),
('idioma', 'EN-C1',  'Inglés Avanzado (C1/C2)', 'Dominio profesional completo', 'sistema', 'activo', 0),
('idioma', 'PT-B1',  'Portugués', 'Nivel conversacional', 'sistema', 'inactivo', 0),
('formacion', 'TEC-TIT', 'Técnico Titulado', 'Carrera técnica completa', 'sistema', 'activo', 0),
('formacion', 'UNI-BAC', 'Universitario Bachiller', 'Estudios superiores concluidos', 'sistema', 'activo', 1),
('formacion', 'UNI-TIT', 'Universitario Titulado', 'Título profesional acreditado', 'sistema', 'activo', 0),
('formacion', 'POS-MAS', 'Maestría / Posgrado', 'Estudios de especialización y posgrado', 'sistema', 'activo', 0);

-- tabla: parametro_sistema
INSERT INTO parametro_sistema (clave, valor, descripcion, updated_by) VALUES
('umbral_matching', '60', 'Puntaje mínimo para considerar un perfil compatible', 'admin@talentmatch.com'),
('peso_experiencia', '25', 'Ponderación de experiencia laboral en el matching', 'admin@talentmatch.com'),
('peso_tecnologias', '25', 'Ponderación de tecnologías y herramientas', 'admin@talentmatch.com'),
('peso_formacion', '20', 'Ponderación de formación académica', 'admin@talentmatch.com'),
('peso_competencias', '20', 'Ponderación de competencias blandas', 'admin@talentmatch.com'),
('peso_idiomas', '10', 'Ponderación de idiomas requeridos', 'admin@talentmatch.com'),
('analisis_semantico', '1', 'Activa equivalencias semánticas en el matching', 'admin@talentmatch.com'),
('formato_pdf', '1', 'Permite subida de currículums en PDF', 'admin@talentmatch.com'),
('formato_docx', '1', 'Permite subida de currículums en DOCX', 'admin@talentmatch.com'),
('formato_doc', '0', 'Permite subida de currículums en DOC legacy', 'admin@talentmatch.com'),
('max_file_size_mb', '10', 'Tamaño máximo permitido por archivo CV en MB', 'admin@talentmatch.com'),
('ocr_parser_cv', '1', 'Extracción automática de datos desde el CV', 'admin@talentmatch.com'),
('limite_ofertas_empresa', '10', 'Vacantes activas simultáneas por empresa', 'admin@talentmatch.com'),
('dias_expiracion_oferta', '30', 'Días corridos de vigencia automática de una oferta', 'admin@talentmatch.com'),
('session_timeout_min', '60', 'Minutos de inactividad antes de cerrar sesión', 'admin@talentmatch.com'),
('max_intentos_login', '5', 'Intentos fallidos antes de bloquear acceso temporal', 'admin@talentmatch.com'),
('registrar_alertas_seguridad', '1', 'Registrar alertas ante anomalías de autenticación', 'admin@talentmatch.com');

-- tabla: auditoria_evento
INSERT INTO auditoria_evento (categoria, accion, id_usuario_actor, actor_nombre, entidad_objetivo, detalle, ip_origen, resultado) VALUES
('empresa',   'Verificación RUC',      4, 'Administrador del Sistema', 'TechCorp Internacional S.A.', 'RUC 20601234567 verificado y cuenta corporativa habilitada', '127.0.0.1', 'OK'),
('empresa',   'Suspensión de Empresa', 4, 'Administrador del Sistema', 'Consultora Nexo S.R.L.', 'Empresa suspendida preventivamente por validación tributaria inconclusa', '127.0.0.1', 'OK'),
('cuenta',    'Bloqueo de Cuenta',     4, 'Administrador del Sistema', 'maria.garcia@mail.com', 'Cuenta suspendida temporalmente por reporte de soporte', '127.0.0.1', 'OK'),
('parametro', 'Ajuste de Parámetros',  4, 'Administrador del Sistema', 'umbral_matching', 'Umbral mínimo calibrado en 60% con ponderación balanceada', '127.0.0.1', 'OK'),
('seguridad', 'Intento de Login Fallido', NULL, 'acceso.desconocido@mail.com', '/api/auth/login.php', 'Contraseña incorrecta en intento de inicio de sesión', '190.237.45.12', 'DENEGADO');
