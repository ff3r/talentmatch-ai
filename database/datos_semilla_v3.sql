-- datos semilla reproducibles de talentmatch ai v3
-- importar sobre la base seleccionada (local talentmatch_u3 o cpanel)
-- accesos de prueba:
-- empresa@talentmatch.com / Empresa2026*
-- reclutador@talentmatch.com / Reclutador2026*
-- postulante@talentmatch.com / Postulante2026*
-- admin@talentmatch.com / Admin2026*
-- demas cuentas activas: Prueba2026*
-- invitacion pendiente: maria.invitada@techcorp.com / token: invitacion_demo_2026

SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO rol (id_rol, nombre, descripcion)
VALUES
    (1, 'Empresa', 'Gestión corporativa'),
    (2, 'Reclutador', 'Gestión de selección'),
    (3, 'Postulante', 'Perfil y postulaciones'),
    (4, 'Administrador', 'Administración de la plataforma');

INSERT INTO usuario (id_usuario, id_rol, email, password_hash, nombre_completo, estado, token_activacion, token_expira_at)
VALUES
    (1, 1, 'empresa@talentmatch.com', '$2y$10$301mtOvmIFN8DFP9M2dJmeVXohYehAhC3JI8ySteo1J3R7JJdBKaC', 'TechCorp Internacional S.A.', 'activo', NULL, NULL),
    (2, 2, 'reclutador@talentmatch.com', '$2y$10$frjojEj5gOYim3F8A2LHeeeMCqIZWvtj8G.7uO72SOyQ241P.Wb/q', 'Ana Patricia Martínez', 'activo', NULL, NULL),
    (3, 3, 'postulante@talentmatch.com', '$2y$10$aeRZtdyXziEISUfAB4ZGMe.6iOZs39JHVHMzhxWhTIvFOeaV/Arq2', 'Carlos Eduardo López', 'activo', NULL, NULL),
    (4, 4, 'admin@talentmatch.com', '$2y$10$XA0p6KBS2AI1NzbgCFFhhe9lilAxBPgR8Z51qaxKrL5fvXzRxGEPq', 'Administración TalentMatch', 'activo', NULL, NULL),
    (5, 2, 'maria.invitada@techcorp.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'María Fernanda Gómez', 'pendiente', 'invitacion_demo_2026', DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 DAY)),
    (6, 1, 'empresa6@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Andes Analytics S.A.C.', 'activo', NULL, NULL),
    (7, 1, 'empresa7@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Nube Sur Digital S.A.C.', 'activo', NULL, NULL),
    (8, 1, 'empresa8@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Soluciones Pacífico S.A.C.', 'activo', NULL, NULL),
    (9, 2, 'reclutador9@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Luis Alberto Ramos', 'activo', NULL, NULL),
    (10, 2, 'reclutador10@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Valeria Núñez Torres', 'activo', NULL, NULL),
    (11, 2, 'reclutador11@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Jorge Salazar Vega', 'activo', NULL, NULL),
    (12, 2, 'reclutador12@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Andrea Paredes Ríos', 'activo', NULL, NULL),
    (13, 3, 'talento13@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Lucía Torres Salas', 'activo', NULL, NULL),
    (14, 3, 'talento14@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Diego Fernández Paredes', 'activo', NULL, NULL),
    (15, 3, 'talento15@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Valentina Rojas Castro', 'activo', NULL, NULL),
    (16, 3, 'talento16@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'José Manuel Vargas', 'activo', NULL, NULL),
    (17, 3, 'talento17@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Camila Espinoza Díaz', 'activo', NULL, NULL),
    (18, 3, 'talento18@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Andrés Mendoza Ruiz', 'activo', NULL, NULL),
    (19, 3, 'talento19@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Mariana Herrera Soto', 'activo', NULL, NULL),
    (20, 3, 'talento20@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Pedro Castillo Silva', 'activo', NULL, NULL),
    (21, 3, 'talento21@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Paola Gutiérrez León', 'activo', NULL, NULL),
    (22, 3, 'talento22@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Renato Flores Rivas', 'activo', NULL, NULL),
    (23, 3, 'talento23@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Daniela Acosta Vidal', 'activo', NULL, NULL),
    (24, 3, 'talento24@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Sergio Medina Campos', 'activo', NULL, NULL),
    (25, 3, 'talento25@ejemplo.com', '$2y$10$JPLFpYWQUb9esLIQDGxq1.Fz62Oornandn2B1I2cUQfNPvFufpOmm', 'Gabriela Chávez Ortiz', 'activo', NULL, NULL);

INSERT INTO empresa (id_empresa, id_usuario, ruc, razon_social, sector_industrial, ubicacion_sede, estado_verificacion)
VALUES
    (1, 1, '20601234567', 'TechCorp Internacional S.A.', 'Tecnología', 'San Isidro, Lima', 'verificada'),
    (2, 6, '20607891234', 'Andes Analytics S.A.C.', 'Analítica', 'Miraflores, Lima', 'verificada'),
    (3, 7, '20605432198', 'Nube Sur Digital S.A.C.', 'Servicios digitales', 'Arequipa, Perú', 'verificada'),
    (4, 8, '20609987654', 'Soluciones Pacífico S.A.C.', 'Consultoría', 'Trujillo, Perú', 'pendiente');

INSERT INTO reclutador (id_reclutador, id_usuario, id_empresa, numero_documento, cargo_empresa, area_departamento)
VALUES
    (1, 2, 1, '72345678', 'Reclutadora senior', 'Atracción de talento'),
    (2, 5, 1, NULL, 'Reclutadora', 'Recursos Humanos'),
    (3, 9, 1, '71234001', 'Reclutador', 'Recursos Humanos'),
    (4, 10, 2, '71234002', 'Reclutadora', 'Selección'),
    (5, 11, 3, '71234003', 'Reclutador', 'Selección'),
    (6, 12, 4, '71234004', 'Reclutadora', 'Recursos Humanos');

INSERT INTO catalogo_item (id_catalogo_item, categoria, codigo, nombre, descripcion, origen, estado)
VALUES
    (1, 'area', 'TEC', 'Tecnología', NULL, 'sistema', 'activo'),
    (2, 'area', 'DAT', 'Datos', NULL, 'sistema', 'activo'),
    (3, 'area', 'DIS', 'Diseño', NULL, 'sistema', 'activo'),
    (4, 'habilidad', 'COM', 'Comunicación', NULL, 'sistema', 'activo'),
    (5, 'habilidad', 'EQU', 'Trabajo en equipo', NULL, 'sistema', 'activo'),
    (6, 'habilidad', 'LID', 'Liderazgo', NULL, 'sistema', 'activo'),
    (7, 'tecnologia', 'PHP', 'PHP', NULL, 'sistema', 'activo'),
    (8, 'tecnologia', 'SQL', 'MySQL', NULL, 'sistema', 'activo'),
    (9, 'tecnologia', 'JS', 'JavaScript', NULL, 'sistema', 'activo'),
    (10, 'tecnologia', 'PY', 'Python', NULL, 'sistema', 'activo'),
    (11, 'tecnologia', 'REA', 'React', NULL, 'sistema', 'activo'),
    (12, 'tecnologia', 'FIG', 'Figma', NULL, 'sistema', 'activo'),
    (13, 'idioma', 'ING', 'Inglés', NULL, 'sistema', 'activo'),
    (14, 'idioma', 'ESP', 'Español', NULL, 'sistema', 'activo'),
    (15, 'formacion', 'BAC', 'Bachiller', NULL, 'sistema', 'activo'),
    (16, 'formacion', 'TEC', 'Técnico', NULL, 'sistema', 'activo'),
    (17, 'certificacion', 'SCR', 'Scrum Master', NULL, 'sistema', 'activo');

INSERT INTO postulante (id_postulante, id_usuario, numero_documento, titular_profesional, ciudad, pais)
VALUES
    (1, 3, '45678912', 'Desarrollador Full Stack', 'Lima', 'Perú'),
    (2, 13, '43000013', 'Profesional de tecnología', 'Lima', 'Perú'),
    (3, 14, '43000014', 'Profesional de tecnología', 'Arequipa', 'Perú'),
    (4, 15, '43000015', 'Analista de datos', 'Lima', 'Perú'),
    (5, 16, '43000016', 'Profesional de tecnología', 'Arequipa', 'Perú'),
    (6, 17, '43000017', 'Profesional de tecnología', 'Lima', 'Perú'),
    (7, 18, '43000018', 'Analista de datos', 'Arequipa', 'Perú'),
    (8, 19, '43000019', 'Profesional de tecnología', 'Lima', 'Perú'),
    (9, 20, '43000020', 'Profesional de tecnología', 'Arequipa', 'Perú'),
    (10, 21, '43000021', 'Analista de datos', 'Lima', 'Perú'),
    (11, 22, '43000022', 'Profesional de tecnología', 'Arequipa', 'Perú'),
    (12, 23, '43000023', 'Profesional de tecnología', 'Lima', 'Perú'),
    (13, 24, '43000024', 'Analista de datos', 'Arequipa', 'Perú'),
    (14, 25, '43000025', 'Profesional de tecnología', 'Lima', 'Perú');

INSERT INTO formacion (id_formacion, id_postulante, institucion, grado_obtenido, id_nivel_formacion, anio_inicio, anio_egreso)
VALUES
    (1, 1, 'Universidad Nacional de Ingeniería', 'Ingeniería de Software', 15, 2016, 2021),
    (2, 2, 'Instituto Tecnológico del Sur', 'Ciencia de Datos', 15, 2017, 2022),
    (3, 3, 'Universidad Nacional Mayor de San Marcos', 'Ingeniería de Sistemas', 15, 2018, 2023),
    (4, 4, 'Universidad Nacional de Ingeniería', 'Ingeniería de Software', 15, 2019, 2024),
    (5, 5, 'Instituto Tecnológico del Sur', 'Ciencia de Datos', 15, 2015, 2020),
    (6, 6, 'Universidad Nacional Mayor de San Marcos', 'Ingeniería de Sistemas', 15, 2016, 2021),
    (7, 7, 'Universidad Nacional de Ingeniería', 'Ingeniería de Software', 15, 2017, 2022),
    (8, 8, 'Instituto Tecnológico del Sur', 'Ciencia de Datos', 15, 2018, 2023),
    (9, 9, 'Universidad Nacional Mayor de San Marcos', 'Ingeniería de Sistemas', 15, 2019, 2024),
    (10, 10, 'Universidad Nacional de Ingeniería', 'Ingeniería de Software', 15, 2015, 2020),
    (11, 11, 'Instituto Tecnológico del Sur', 'Ciencia de Datos', 15, 2016, 2021),
    (12, 12, 'Universidad Nacional Mayor de San Marcos', 'Ingeniería de Sistemas', 15, 2017, 2022),
    (13, 13, 'Universidad Nacional de Ingeniería', 'Ingeniería de Software', 15, 2018, 2023),
    (14, 14, 'Instituto Tecnológico del Sur', 'Ciencia de Datos', 15, 2019, 2024);

INSERT INTO experiencia (id_experiencia, id_postulante, empresa, cargo, fecha_inicio, fecha_fin, funciones_desempenadas)
VALUES
    (1, 1, 'Soluciones del Pacífico', 'Analista de datos', '2020-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (2, 2, 'Innovación Norte', 'Diseñador de producto', '2021-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (3, 3, 'Servicios Digitales Andinos', 'Desarrollador web', '2022-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (4, 4, 'Soluciones del Pacífico', 'Analista de datos', '2019-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (5, 5, 'Innovación Norte', 'Diseñador de producto', '2020-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (6, 6, 'Servicios Digitales Andinos', 'Desarrollador web', '2021-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (7, 7, 'Soluciones del Pacífico', 'Analista de datos', '2022-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (8, 8, 'Innovación Norte', 'Diseñador de producto', '2019-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (9, 9, 'Servicios Digitales Andinos', 'Desarrollador web', '2020-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (10, 10, 'Soluciones del Pacífico', 'Analista de datos', '2021-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (11, 11, 'Innovación Norte', 'Diseñador de producto', '2022-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (12, 12, 'Servicios Digitales Andinos', 'Desarrollador web', '2019-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (13, 13, 'Soluciones del Pacífico', 'Analista de datos', '2020-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.'),
    (14, 14, 'Innovación Norte', 'Diseñador de producto', '2021-03-01', NULL, 'Desarrollo de soluciones y colaboración con equipos multidisciplinarios.');

INSERT INTO postulante_competencia (id_postulante, id_catalogo_item, nivel)
VALUES
    (1, 4, 'Intermedio'),
    (1, 8, 'Intermedio'),
    (1, 13, 'B2'),
    (2, 4, 'Intermedio'),
    (2, 8, 'Intermedio'),
    (2, 9, 'Intermedio'),
    (2, 13, 'B2'),
    (3, 4, 'Intermedio'),
    (3, 8, 'Intermedio'),
    (3, 10, 'Intermedio'),
    (3, 13, 'B2'),
    (4, 4, 'Intermedio'),
    (4, 8, 'Intermedio'),
    (4, 11, 'Intermedio'),
    (4, 13, 'B2'),
    (5, 4, 'Intermedio'),
    (5, 7, 'Intermedio'),
    (5, 8, 'Intermedio'),
    (5, 13, 'B2'),
    (6, 4, 'Intermedio'),
    (6, 8, 'Intermedio'),
    (6, 13, 'B2'),
    (7, 4, 'Intermedio'),
    (7, 8, 'Intermedio'),
    (7, 9, 'Intermedio'),
    (7, 13, 'B2'),
    (8, 4, 'Intermedio'),
    (8, 8, 'Intermedio'),
    (8, 10, 'Intermedio'),
    (8, 13, 'B2'),
    (9, 4, 'Intermedio'),
    (9, 8, 'Intermedio'),
    (9, 11, 'Intermedio'),
    (9, 13, 'B2'),
    (10, 4, 'Intermedio'),
    (10, 7, 'Intermedio'),
    (10, 8, 'Intermedio'),
    (10, 13, 'B2'),
    (11, 4, 'Intermedio'),
    (11, 8, 'Intermedio'),
    (11, 13, 'B2'),
    (12, 4, 'Intermedio'),
    (12, 8, 'Intermedio'),
    (12, 9, 'Intermedio'),
    (12, 13, 'B2'),
    (13, 4, 'Intermedio'),
    (13, 8, 'Intermedio'),
    (13, 10, 'Intermedio'),
    (13, 13, 'B2'),
    (14, 4, 'Intermedio'),
    (14, 8, 'Intermedio'),
    (14, 11, 'Intermedio'),
    (14, 13, 'B2');

INSERT INTO curso_postulante (id_curso, id_postulante, nombre, institucion, fecha_fin)
VALUES
    (1, 1, 'Diseño de API REST', 'Instituto Digital Andino', '2024-11-15'),
    (2, 2, 'Analítica con Python', 'Centro de Formación Técnica', '2025-06-20');

INSERT INTO proyecto_postulante (id_proyecto, id_postulante, nombre, descripcion)
VALUES
    (1, 1, 'Portal de empleos', 'Aplicación para gestionar convocatorias.'),
    (2, 2, 'Panel de indicadores', 'Visualización de indicadores operativos.');

INSERT INTO certificacion_postulante (id_certificacion, id_postulante, id_catalogo_item, nombre, emisor, anio)
VALUES
    (1, 1, 17, 'Scrum Master', 'Centro Ágil', '2024');

INSERT INTO curriculum (id_curriculum, id_postulante, nombre_archivo, ruta_archivo, tipo_mime, tamano_bytes, es_actual)
VALUES
    (1, 1, 'cv_postulante_1.pdf', 'privado/cv/demo_1.pdf', 'application/pdf', 120001, 1),
    (2, 2, 'cv_postulante_2.pdf', 'privado/cv/demo_2.pdf', 'application/pdf', 120002, 1),
    (3, 3, 'cv_postulante_3.pdf', 'privado/cv/demo_3.pdf', 'application/pdf', 120003, 1),
    (4, 4, 'cv_postulante_4.pdf', 'privado/cv/demo_4.pdf', 'application/pdf', 120004, 1),
    (5, 5, 'cv_postulante_5.pdf', 'privado/cv/demo_5.pdf', 'application/pdf', 120005, 1),
    (6, 6, 'cv_postulante_6.pdf', 'privado/cv/demo_6.pdf', 'application/pdf', 120006, 1),
    (7, 7, 'cv_postulante_7.pdf', 'privado/cv/demo_7.pdf', 'application/pdf', 120007, 1),
    (8, 8, 'cv_postulante_8.pdf', 'privado/cv/demo_8.pdf', 'application/pdf', 120008, 1),
    (9, 9, 'cv_postulante_9.pdf', 'privado/cv/demo_9.pdf', 'application/pdf', 120009, 1),
    (10, 10, 'cv_postulante_10.pdf', 'privado/cv/demo_10.pdf', 'application/pdf', 120010, 1),
    (11, 11, 'cv_postulante_11.pdf', 'privado/cv/demo_11.pdf', 'application/pdf', 120011, 1),
    (12, 12, 'cv_postulante_12.pdf', 'privado/cv/demo_12.pdf', 'application/pdf', 120012, 1),
    (13, 13, 'cv_postulante_13.pdf', 'privado/cv/demo_13.pdf', 'application/pdf', 120013, 1),
    (14, 14, 'cv_postulante_14.pdf', 'privado/cv/demo_14.pdf', 'application/pdf', 120014, 1);

INSERT INTO oferta_laboral (id_oferta_laboral, id_empresa, codigo_oferta, titulo_puesto, id_area, descripcion, funciones, modalidad, ubicacion, anos_experiencia_minima, salario_minimo, salario_maximo, moneda_salario, salario_visible, estado, fecha_publicacion)
VALUES
    (1, 1, 'OFE-2026-001', 'Desarrollador Full Stack Senior', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Presencial', 'Lima, Perú', 1, 3600, 5100, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (2, 2, 'OFE-2026-002', 'Analista de Datos', 2, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Hibrido', 'Lima, Perú', 2, 3700, 5200, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (3, 3, 'OFE-2026-003', 'Diseñador UX/UI', 3, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Remoto', 'Lima, Perú', 3, 3800, 5300, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (4, 4, 'OFE-2026-004', 'Desarrollador PHP', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Presencial', 'Lima, Perú', 0, 3900, 5400, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (5, 1, 'OFE-2026-005', 'Ingeniero de Datos', 2, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Hibrido', 'Lima, Perú', 1, 4000, 5500, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (6, 2, 'OFE-2026-006', 'Analista de Calidad', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Remoto', 'Lima, Perú', 2, 4100, 5600, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (7, 3, 'OFE-2026-007', 'Desarrollador Frontend', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Presencial', 'Lima, Perú', 3, 4200, 5700, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (8, 4, 'OFE-2026-008', 'Especialista Cloud', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Hibrido', 'Lima, Perú', 0, 4300, 5800, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (9, 1, 'OFE-2026-009', 'Analista de Seguridad', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Remoto', 'Lima, Perú', 1, 4400, 5900, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (10, 2, 'OFE-2026-010', 'Analista BI', 2, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Presencial', 'Lima, Perú', 2, 4500, 6000, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (11, 3, 'OFE-2026-011', 'Desarrollador Backend', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Hibrido', 'Lima, Perú', 3, 4600, 6100, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (12, 4, 'OFE-2026-012', 'Diseñador de Producto', 3, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Remoto', 'Lima, Perú', 0, 4700, 6200, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (13, 1, 'OFE-2026-013', 'Analista Funcional', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Presencial', 'Lima, Perú', 1, 4800, 6300, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (14, 2, 'OFE-2026-014', 'Ingeniero DevOps', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Hibrido', 'Lima, Perú', 2, 4900, 6400, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (15, 3, 'OFE-2026-015', 'Especialista en Soporte', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Remoto', 'Lima, Perú', 3, 5000, 6500, 'PEN', 1, 'activa', UTC_TIMESTAMP()),
    (16, 4, 'OFE-2026-016', 'Product Owner', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Presencial', 'Lima, Perú', 0, 5100, 6600, 'PEN', 1, 'cerrada', UTC_TIMESTAMP()),
    (17, 1, 'OFE-2026-017', 'Analista de Procesos', 2, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Hibrido', 'Lima, Perú', 1, 5200, 6700, 'PEN', 1, 'cerrada', UTC_TIMESTAMP()),
    (18, 2, 'OFE-2026-018', 'Ingeniero de Software', 1, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Remoto', 'Lima, Perú', 2, 5300, 6800, 'PEN', 1, 'cerrada', UTC_TIMESTAMP()),
    (19, 3, 'OFE-2026-019', 'Consultor de Datos', 2, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Presencial', 'Lima, Perú', 3, 5400, 6900, 'PEN', 1, 'borrador', NULL),
    (20, 4, 'OFE-2026-020', 'Diseñador Digital', 3, 'Buscamos profesionales para integrarse a un equipo multidisciplinario.', 'Participar en el diseño y mejora de soluciones.', 'Hibrido', 'Lima, Perú', 0, 5500, 7000, 'PEN', 1, 'borrador', NULL);

INSERT INTO oferta_reclutador (id_oferta_laboral, id_reclutador, id_empresa)
VALUES
    (1, 1, 1),
    (2, 4, 2),
    (3, 5, 3),
    (4, 6, 4),
    (5, 1, 1),
    (6, 4, 2),
    (7, 5, 3),
    (8, 6, 4),
    (9, 1, 1),
    (10, 4, 2),
    (11, 5, 3),
    (12, 6, 4),
    (13, 1, 1),
    (14, 4, 2),
    (15, 5, 3),
    (16, 6, 4),
    (17, 1, 1),
    (18, 4, 2),
    (19, 5, 3),
    (20, 6, 4),
    (1, 3, 1);

INSERT INTO requisito_oferta (id_oferta_laboral, id_catalogo_item, nivel_requerido, obligatorio)
VALUES
    (1, 4, 'Intermedio', 1),
    (1, 8, 'Intermedio', 1),
    (2, 4, 'Intermedio', 1),
    (2, 8, 'Intermedio', 1),
    (2, 9, 'Intermedio', 1),
    (3, 4, 'Intermedio', 1),
    (3, 8, 'Intermedio', 1),
    (3, 10, 'Intermedio', 1),
    (4, 4, 'Intermedio', 1),
    (4, 8, 'Intermedio', 1),
    (4, 11, 'Intermedio', 1),
    (5, 4, 'Intermedio', 1),
    (5, 7, 'Intermedio', 1),
    (5, 8, 'Intermedio', 1),
    (6, 4, 'Intermedio', 1),
    (6, 8, 'Intermedio', 1),
    (7, 4, 'Intermedio', 1),
    (7, 8, 'Intermedio', 1),
    (7, 9, 'Intermedio', 1),
    (8, 4, 'Intermedio', 1),
    (8, 8, 'Intermedio', 1),
    (8, 10, 'Intermedio', 1),
    (9, 4, 'Intermedio', 1),
    (9, 8, 'Intermedio', 1),
    (9, 11, 'Intermedio', 1),
    (10, 4, 'Intermedio', 1),
    (10, 7, 'Intermedio', 1),
    (10, 8, 'Intermedio', 1),
    (11, 4, 'Intermedio', 1),
    (11, 8, 'Intermedio', 1),
    (12, 4, 'Intermedio', 1),
    (12, 8, 'Intermedio', 1),
    (12, 9, 'Intermedio', 1),
    (13, 4, 'Intermedio', 1),
    (13, 8, 'Intermedio', 1),
    (13, 10, 'Intermedio', 1),
    (14, 4, 'Intermedio', 1),
    (14, 8, 'Intermedio', 1),
    (14, 11, 'Intermedio', 1),
    (15, 4, 'Intermedio', 1),
    (15, 7, 'Intermedio', 1),
    (15, 8, 'Intermedio', 1),
    (16, 4, 'Intermedio', 1),
    (16, 8, 'Intermedio', 1),
    (17, 4, 'Intermedio', 1),
    (17, 8, 'Intermedio', 1),
    (17, 9, 'Intermedio', 1),
    (18, 4, 'Intermedio', 1),
    (18, 8, 'Intermedio', 1),
    (18, 10, 'Intermedio', 1),
    (19, 4, 'Intermedio', 1),
    (19, 8, 'Intermedio', 1),
    (19, 11, 'Intermedio', 1),
    (20, 4, 'Intermedio', 1),
    (20, 7, 'Intermedio', 1),
    (20, 8, 'Intermedio', 1);

INSERT INTO oferta_guardada (id_oferta_laboral, id_postulante)
VALUES
    (1, 2),
    (2, 3),
    (3, 4),
    (4, 5),
    (5, 6),
    (6, 7),
    (7, 8),
    (8, 9),
    (9, 10),
    (10, 11);

INSERT INTO postulacion (id_postulacion, id_oferta_laboral, id_postulante, id_curriculum, codigo_postulacion, estado, pretension_salarial, moneda_pretension, mensaje)
VALUES
    (1, 1, 1, 1, 'POST-2026-001', 'enviada', 4050, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (2, 2, 2, 2, 'POST-2026-002', 'en_revision', 4100, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (3, 3, 3, 3, 'POST-2026-003', 'preseleccionado', 4150, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (4, 4, 4, 4, 'POST-2026-004', 'entrevista', 4200, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (5, 5, 5, 5, 'POST-2026-005', 'contratado', 4250, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (6, 6, 6, 6, 'POST-2026-006', 'descartado', 4300, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (7, 7, 7, 7, 'POST-2026-007', 'retirada', 4350, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (8, 8, 8, 8, 'POST-2026-008', 'enviada', 4400, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (9, 9, 9, 9, 'POST-2026-009', 'en_revision', 4450, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (10, 10, 10, 10, 'POST-2026-010', 'preseleccionado', 4500, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (11, 11, 11, 11, 'POST-2026-011', 'entrevista', 4550, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (12, 12, 12, 12, 'POST-2026-012', 'contratado', 4600, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (13, 13, 13, 13, 'POST-2026-013', 'descartado', 4650, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (14, 14, 14, 14, 'POST-2026-014', 'retirada', 4700, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (15, 15, 1, 1, 'POST-2026-015', 'enviada', 4750, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (16, 1, 2, 2, 'POST-2026-016', 'en_revision', 4800, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (17, 2, 3, 3, 'POST-2026-017', 'preseleccionado', 4850, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (18, 3, 4, 4, 'POST-2026-018', 'entrevista', 4900, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (19, 4, 5, 5, 'POST-2026-019', 'contratado', 4950, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (20, 5, 6, 6, 'POST-2026-020', 'descartado', 5000, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (21, 6, 7, 7, 'POST-2026-021', 'retirada', 5050, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (22, 7, 8, 8, 'POST-2026-022', 'enviada', 5100, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (23, 8, 9, 9, 'POST-2026-023', 'en_revision', 5150, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (24, 9, 10, 10, 'POST-2026-024', 'preseleccionado', 5200, 'PEN', 'Me interesa aportar experiencia al equipo.'),
    (25, 10, 11, 11, 'POST-2026-025', 'entrevista', 5250, 'PEN', 'Me interesa aportar experiencia al equipo.');

INSERT INTO historial_postulacion (id_postulacion, id_usuario_actor, estado_nuevo, visible_postulante)
VALUES
    (1, NULL, 'enviada', 1),
    (2, NULL, 'en_revision', 1),
    (3, NULL, 'preseleccionado', 1),
    (4, NULL, 'entrevista', 1),
    (5, NULL, 'contratado', 1),
    (6, NULL, 'descartado', 1),
    (7, NULL, 'retirada', 1),
    (8, NULL, 'enviada', 1),
    (9, NULL, 'en_revision', 1),
    (10, NULL, 'preseleccionado', 1),
    (11, NULL, 'entrevista', 1),
    (12, NULL, 'contratado', 1),
    (13, NULL, 'descartado', 1),
    (14, NULL, 'retirada', 1),
    (15, NULL, 'enviada', 1),
    (16, NULL, 'en_revision', 1),
    (17, NULL, 'preseleccionado', 1),
    (18, NULL, 'entrevista', 1),
    (19, NULL, 'contratado', 1),
    (20, NULL, 'descartado', 1),
    (21, NULL, 'retirada', 1),
    (22, NULL, 'enviada', 1),
    (23, NULL, 'en_revision', 1),
    (24, NULL, 'preseleccionado', 1),
    (25, NULL, 'entrevista', 1);

INSERT INTO entrevista (id_entrevista, id_postulacion, id_reclutador, fecha_hora, enlace, mensaje)
VALUES
    (1, 4, 6, '2027-01-15 15:00:00', 'https://meet.example.com/entrevista-1', 'Conversaremos sobre tu experiencia.'),
    (2, 4, 6, '2027-01-18 15:00:00', 'https://meet.example.com/entrevista-2', 'Entrevista técnica con el equipo.');

INSERT INTO coincidencia (id_coincidencia, id_oferta_laboral, id_postulante, requiere_recalculo)
VALUES
    (1, 1, 1, 0),
    (2, 2, 2, 0),
    (3, 3, 3, 0),
    (4, 4, 4, 0),
    (5, 5, 5, 0),
    (6, 6, 6, 0),
    (7, 7, 7, 0),
    (8, 8, 8, 0),
    (9, 9, 9, 0),
    (10, 10, 10, 0),
    (11, 11, 11, 0),
    (12, 12, 12, 0),
    (13, 13, 13, 0),
    (14, 14, 14, 0),
    (15, 15, 1, 0),
    (16, 1, 2, 0),
    (17, 2, 3, 0),
    (18, 3, 4, 0),
    (19, 4, 5, 0),
    (20, 5, 6, 0),
    (21, 6, 7, 0),
    (22, 7, 8, 0),
    (23, 8, 9, 0),
    (24, 9, 10, 0),
    (25, 10, 11, 0);

INSERT INTO evaluacion_ia (id_evaluacion_ia, id_coincidencia, puntaje_matching, clasificacion, justificacion_semantica, modelo_ia_utilizado)
VALUES
    (1, 1, 71, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (2, 2, 72, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (3, 3, 73, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (4, 4, 74, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (5, 5, 75, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (6, 6, 76, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (7, 7, 77, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (8, 8, 78, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (9, 9, 79, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (10, 10, 80, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (11, 11, 81, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (12, 12, 82, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (13, 13, 83, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (14, 14, 84, 'Medio', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (15, 15, 85, 'Alto', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (16, 16, 86, 'Alto', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (17, 17, 87, 'Alto', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (18, 18, 88, 'Alto', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (19, 19, 89, 'Alto', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (20, 20, 90, 'Alto', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (21, 21, 91, 'Alto', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (22, 22, 92, 'Alto', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (23, 23, 93, 'Alto', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (24, 24, 94, 'Alto', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL),
    (25, 25, 95, 'Alto', 'El perfil presenta coincidencias con los requisitos de la convocatoria.', NULL);

UPDATE coincidencia
SET id_evaluacion_vigente = id_coincidencia;

INSERT INTO evaluacion_detalle (id_evaluacion_ia, criterio, valor_oferta, valor_postulante, puntaje)
VALUES
    (1, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (2, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (3, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (4, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (5, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (6, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (7, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (8, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (9, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (10, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (11, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (12, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (13, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (14, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (15, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (16, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (17, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (18, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (19, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (20, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (21, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (22, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (23, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (24, 'Tecnologías', 'MySQL', 'MySQL', 85),
    (25, 'Tecnologías', 'MySQL', 'MySQL', 85);

INSERT INTO parametro_sistema (clave, valor, descripcion, updated_by)
VALUES
    ('umbral_matching', '60', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('peso_experiencia', '25', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('peso_tecnologias', '25', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('peso_formacion', '20', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('peso_competencias', '20', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('peso_idiomas', '10', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('analisis_semantico', '1', 'Habilita evaluacion semantica con IA en Unidad III', 'Administración TalentMatch'),
    ('estrategia_matching_default', 'hybrid_llm', 'Estrategia activa por defecto para el motor de matching', 'Administración TalentMatch'),
    ('formato_pdf', '1', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('formato_docx', '0', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('formato_doc', '0', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('max_file_size_mb', '10', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('ocr_parser_cv', '1', 'Habilita extraccion de texto desde archivos PDF', 'Administración TalentMatch'),
    ('limite_ofertas_empresa', '10', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('dias_expiracion_oferta', '30', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('session_timeout_min', '60', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('max_intentos_login', '5', 'Valor inicial de prueba', 'Administración TalentMatch'),
    ('registrar_alertas_seguridad', '1', 'Valor inicial de prueba', 'Administración TalentMatch');

INSERT INTO auditoria_evento (categoria, accion, id_usuario_actor, actor_nombre, entidad_objetivo, detalle, resultado)
VALUES
    ('empresa', 'Verificación RUC', 4, 'Administración TalentMatch', 'TechCorp Internacional S.A.', 'Verificación manual registrada.', 'OK'),
    ('catalogo', 'Alta de catálogo', 4, 'Administración TalentMatch', 'Tecnología', 'Opciones iniciales cargadas.', 'OK');

COMMIT;
