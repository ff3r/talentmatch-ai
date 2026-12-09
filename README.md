# TalentMatch AI · Semana 11

Portal de reclutamiento y selección. La empresa publica ofertas y asigna reclutadores. El postulante registra su perfil, carga su CV y sigue sus postulaciones. El reclutador compara perfiles con los requisitos de la oferta, gestiona etapas y agenda entrevistas. Administración supervisa empresas, cuentas, catálogos, parámetros y auditoría.

## Arquitectura

| Capa | Implementación |
| --- | --- |
| Cliente | HTML, CSS y JavaScript. Las vistas consumen la API por HTTP/JSON con el cliente de `js/services/api-client.js` y envían CV mediante `FormData`. |
| Servidor | PHP nativo en `api/`, con endpoints por rol, validación y transacciones para cambios relacionados. |
| Persistencia | MySQL o MariaDB con PDO, consultas preparadas nativas, claves foráneas y fechas de negocio en UTC. El esquema y la semilla se encuentran en `database/`. |
| Archivos | `storage/cv/` conserva las versiones del PDF. Apache deniega el acceso directo y el endpoint de descarga comprueba la autorización. Cada postulación conserva la versión del CV con la que se envió. |

El motor `reglas-ponderadas-v1` compara experiencia, formación, tecnologías, competencias e idiomas. Lee ponderaciones y umbral desde la BD, redistribuye el peso de los criterios aplicables y limita la clasificación cuando faltan requisitos obligatorios. Se ejecuta al postular y por solicitud del reclutador. Cada versión tiene un desglose y la coincidencia apunta a la evaluación vigente. Las decisiones de contratación y descarte corresponden al equipo de selección.

La autenticación usa bcrypt y sesiones PHP con cookie HttpOnly y SameSite. Las mutaciones autenticadas requieren `X-CSRF-Token`. El servidor valida rol, pertenencia y asignación. El cliente inserta datos con `textContent` o con escape de HTML. La carga de CV verifica extensión, MIME real, firma PDF y el tamaño permitido.

```mermaid
sequenceDiagram
    participant P as Postulante
    participant A as API PHP
    participant D as MySQL
    participant R as Reclutador
    P->>A: Envía postulación con sesión y CSRF
    A->>D: Guarda postulación, historial, CV y evaluación
    D-->>A: Confirma transacción
    A-->>P: HTTP 201
    R->>A: Consulta oferta asignada y agenda entrevista
    A->>D: Valida asignación y registra entrevista
    P->>A: Consulta seguimiento
    A-->>P: Etapas, entrevista y mensajes
```

## Puesta en marcha local

1. Instala PHP 8.1 o superior con `pdo_mysql`, `mbstring` y `fileinfo`, Apache 2.4 con PHP, y MariaDB 10.4+ o MySQL 8.0+. En XAMPP, inicia Apache y MySQL.
2. Para inicializar una base desechable de desarrollo, importa primero `database/schema_v2.sql` y luego `database/datos_semilla_v2.sql`. El primer script elimina y recrea `talentmatch_db`.
3. Ajusta `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS` mediante variables de entorno o un `.env` local. El conector prioriza el entorno. Habilita las reglas de `.htaccess` de Apache y permite a PHP escribir en `storage/cv/`.
4. Sirve el repositorio por Apache, por ejemplo desde `htdocs/talentmatch-ai`, y abre `http://localhost/talentmatch-ai/`.

| Cuenta semilla | Correo | Contraseña de prueba |
| --- | --- | --- |
| Empresa | `empresa@talentmatch.com` | `Empresa2026*` |
| Reclutador | `reclutador@talentmatch.com` | `Reclutador2026*` |
| Postulante | `postulante@talentmatch.com` | `Postulante2026*` |
| Administrador | `admin@talentmatch.com` | `Admin2026*` |

Los registros de CV semilla carecen de archivo PDF. Carga un PDF desde el perfil para probar descargas o nuevas postulaciones.

## Endpoints de Semana 11

Cada grupo es relativo a `api/`. Los nombres de esta tabla llevan extensión `.php`.

| Grupo | Endpoints |
| --- | --- |
| Públicos | `public/stats` GET, `db` GET |
| Autenticación | `auth/login` POST, `auth/me` GET, `auth/logout` POST, `auth/registro-empresa` POST, `auth/registro-postulante` POST, `auth/activar-cuenta` POST |
| Empresa | `empresa/dashboard` GET, `empresa/perfil` GET/PUT, `empresa/ofertas` GET/POST/PUT/PATCH, `empresa/reclutadores` GET/POST/PUT/PATCH |
| Postulante | `postulante/dashboard` GET, `postulante/perfil` GET/POST/PUT/DELETE, `postulante/cv` GET/POST, `postulante/ofertas` GET, `postulante/favoritas` GET/POST/DELETE, `postulante/postulaciones` GET/POST/PATCH |
| Reclutador | `reclutador/dashboard` GET, `reclutador/ofertas` GET, `reclutador/candidatos` GET, `reclutador/postulaciones` GET/PATCH, `reclutador/entrevistas` GET/POST/PATCH, `reclutador/mensajes` GET/POST, `reclutador/matching` GET/POST |
| Administrador | `admin/dashboard` GET, `admin/empresas` GET/PATCH, `admin/cuentas` GET/PATCH, `admin/catalogos` GET/POST/PUT/PATCH/DELETE, `admin/parametros` GET/PUT/POST |
| Compartidos | `catalogos/activos` GET, `cv/descargar` GET |

## Matriz de permisos

| Acción | Empresa | Reclutador | Postulante | Administrador |
| --- | --- | --- | --- | --- |
| Crear, publicar o editar ofertas | Propias. Publicación con empresa verificada | — | — | — |
| Asignar e invitar reclutadores | Equipo propio | Activar invitación propia | — | — |
| Gestionar perfil, CV y favoritos | Perfil de empresa | — | Propios | — |
| Explorar ofertas y postular | — | Consultar ofertas asignadas | Explorar ofertas activas y vigentes, enviar y retirar postulaciones propias | — |
| Comparar perfiles, calcular ranking y gestionar etapas | Consultar postulaciones de ofertas propias | Ofertas de su empresa asignadas a su cuenta | Ver seguimiento de sus postulaciones | — |
| Descargar CV | CV asociado a una postulación en oferta propia | CV asociado a una postulación en oferta asignada | Versiones propias | — |
| Entrevistas y mensajes | — | Gestionar en postulaciones de ofertas asignadas | Consultar los propios | — |
| Verificación, soporte, catálogos, parámetros y auditoría | — | — | — | Gestionar empresas y cuentas de negocio. Roles y cuentas administrativas quedan fuera de soporte |

## Matriz de trazabilidad para el Informe 4.1

Los identificadores de la última columna coinciden con la salida de la suite. La numeración RF y RNF identifica esta matriz y puede vincularse con el catálogo de requisitos del informe.

| RF/RNF | Caso de uso | Módulo | Tablas v2 | Caso de prueba |
| --- | --- | --- | --- | --- |
| RF-01 | Iniciar sesión por rol | Auth | usuario, rol, auditoria_evento | RF-01, RF-12 |
| RF-02 | Crear y publicar convocatoria | Empresa | oferta_laboral, requisito_oferta, oferta_reclutador | RF-02 |
| RF-03 | Actualizar perfil y consultar métricas | Postulante | usuario, postulante, experiencia, formacion, postulante_competencia, curriculum | RF-03 |
| RF-04 | Guardar favorita y versionar CV | Postulante | oferta_guardada, curriculum | RF-04, RF-05 |
| RF-05 | Postular, seguir y retirar postulación | Postulante | postulacion, historial_postulacion, curriculum | RF-05, RF-08, SEG-08 |
| RF-06 | Evaluar y recalcular afinidad | Reclutador | parametro_sistema, coincidencia, evaluacion_ia, evaluacion_detalle | RF-05, RF-06, RF-11 |
| RF-07 | Cambiar de etapa, agendar y enviar mensaje | Reclutador | postulacion, historial_postulacion, entrevista, mensaje_seleccion | RF-07, RF-08 |
| RF-08 | Verificar y suspender empresas | Administración | empresa, usuario, auditoria_evento | RF-09 |
| RF-09 | Aprobar y fusionar términos | Administración | catalogo_item, requisito_oferta, postulante_competencia | RF-10 |
| RF-10 | Cambiar un parámetro con trazabilidad | Administración | parametro_sistema, parametro_historial, coincidencia, auditoria_evento | RF-11 |
| RF-11 | Consultar indicadores de portada | Público | empresa, oferta_laboral, postulante, evaluacion_ia | RF-12 |
| RNF-01 | Controlar sesión, rol y pertenencia | API | usuario, rol, oferta_reclutador | SEG-01, SEG-02, SEG-04 |
| RNF-02 | Validar CSRF e invitaciones | API/Auth | usuario, auditoria_evento | SEG-03, SEG-10 |
| RNF-03 | Tratar entradas como texto | Soporte y seguimiento | empresa, usuario, mensaje_seleccion | SEG-05, SEG-09 |
| RNF-04 | Validar y proteger PDFs | CV | curriculum, postulacion, oferta_reclutador | SEG-06, SEG-07, RF-06 |

## Pruebas integrales CLI

Desde la raíz del repositorio:

```powershell
php tests/verify_integration.php
```

La suite requiere XAMPP para Windows, `curl` y `pdo_mysql` en PHP CLI y Node.js para comprobar el helper de escape utilizado en el seguimiento. Usa `C:/xampp` por defecto. Para otra instalación, configura `TM_XAMPP_ROOT`. Mantén iniciada la instancia local de MySQL o MariaDB con permisos de creación y eliminación de bases. La suite inicia su propio Apache en loopback, importa la semilla en una base con nombre aleatorio y elimina esa base y los archivos temporales al terminar. La salida incluye versiones, conteos iniciales, resultados, tiempos y un código de salida distinto de cero ante un fallo.
