# TalentMatch AI

Plataforma distribuida de reclutamiento, gestión de convocatorias y evaluación de afinidad entre perfiles y ofertas laborales sobre **Laravel 11 MVC**. Permite a las empresas publicar vacantes y gestionar su equipo de reclutadores, a los postulantes administrar su perfil y CV en PDF, a los reclutadores comparar candidatos con apoyo de inteligencia artificial trazable y a administración gobernar catálogos, cuentas, parámetros globales y auditoría.

## Arquitectura técnica

| Capa | Implementación |
| --- | --- |
| Frontend | Vistas Blade (`resources/views/`) con CSS modular (`public/css/`) y servicios JavaScript (`public/js/services/`) que consumen `/api/v1/*` vía `fetch` y `FormData`. |
| Backend | Laravel 11 (`PHP 8.2+`), controladores REST delgados en `app/Http/Controllers/Api/V1/`, FormRequests, Policies de aislamiento por empresa/oferta y servicios de dominio. |
| Autenticación y seguridad | Laravel Sanctum en modo dual: sesión stateful con cookie `HttpOnly`/`SameSite=Lax` + CSRF para navegador y tokens `Bearer` opcionales para clientes REST. Control de intentos fallidos y bloqueo de cuentas/empresas suspendidas. |
| Persistencia | MySQL 8.0 o MariaDB 10.4+ con 37 tablas de dominio/IA/colas, migraciones en `database/migrations/` y scripts SQL listos para local, Docker y hosting compartido en `database/`. |
| Procesamiento de CV PDF | Validación estricta (extensión `.pdf`, MIME real con `finfo`, cabecera `%PDF-` y límite configurable), almacenamiento privado en `storage/app/private/cv/` y extracción real de texto con `smalot/pdfparser`. |
| Motor de matching IA | Patrón Adapter (`MatchingStrategyInterface`) con tres estrategias comparables: `baseline_keywords`, `semantic_embeddings` (`gemini-embedding-001` con caché vectorial en `embedding_cache`) e `hybrid_llm` (`gemini-3.5-flash-lite` en JSON estricto, `temperature=0.1` y verificación determinística previa de requisitos obligatorios). |
| Trazabilidad y colas | Registro completo por ejecución en `ia_traza` (modelo, latencia, tokens, costo estimado USD, caché y estado `ok`/`fallback`), fallback automático ante fallos externos y ejecución asíncrona mediante `EvaluatePostulacionJob` (`QUEUE_CONNECTION=database`). |

```mermaid
sequenceDiagram
    participant P as Postulante
    participant API as Laravel API v1
    participant PDF as PdfParser
    participant AI as Gemini API
    participant DB as MySQL

    P->>API: POST /api/v1/postulante/cv (PDF)
    API->>PDF: Extrae texto seleccionable
    API->>DB: Guarda CV privado y texto_extraido
    P->>API: POST /api/v1/postulante/postulaciones
    API->>DB: Congela id_curriculum y encola evaluacion
    API->>AI: Evalua afinidad (Embeddings o Flash Lite)
    AI-->>API: JSON estructurado o vector
    API->>DB: Persiste evaluacion_ia, detalle e ia_traza
```

Las puntuaciones e informes de afinidad actúan siempre como apoyo a la decisión humana: el sistema nunca descarta ni contrata de forma automática y expone de forma explícita cualquier requisito obligatorio faltante.

## Puesta en marcha local (XAMPP / PHP CLI)

1. Requisitos: PHP 8.2+, Composer 2, MySQL 8.0 o MariaDB 10.4+ (`pdo_mysql`, `mbstring`, `fileinfo`, `intl`, `zip`).
2. Instala dependencias y prepara el entorno:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

3. Configura en `.env` tu conexión local (`DB_DATABASE=talentmatch_u3`) y tu clave real de Google AI Studio (`GEMINI_API_KEY=...`, `GEMINI_LLM_MODEL=gemini-3.5-flash-lite`, `GEMINI_EMBEDDING_MODEL=gemini-embedding-001`).
4. Crea la base `talentmatch_u3`, ejecuta migraciones y semilla base:

```bash
php artisan migrate:fresh --seed
```

5. Inicia el servidor y el worker de colas:

```bash
php artisan serve
php artisan queue:work database
```

### Cuentas semilla de prueba

| Rol | Correo | Contraseña |
| --- | --- | --- |
| Empresa | `empresa@talentmatch.com` | `Empresa2026*` |
| Reclutador | `reclutador@talentmatch.com` | `Reclutador2026*` |
| Postulante | `postulante@talentmatch.com` | `Postulante2026*` |
| Administrador | `admin@talentmatch.com` | `Admin2026*` |

Invitación de reclutador pendiente de activación: `maria.invitada@techcorp.com` con token `invitacion_demo_2026`.

## Puesta en marcha con Docker Compose

El proyecto incluye `Dockerfile`, `docker/nginx/default.conf` y `docker-compose.yml` con los servicios `app` (PHP 8.2-FPM), `nginx`, `mysql` (8.0 con healthcheck) y `queue-worker`. Las credenciales de MySQL del contenedor usan `DOCKER_DB_USERNAME`, `DOCKER_DB_PASSWORD` y `DOCKER_DB_ROOT_PASSWORD` para no interferir con un `.env` local de XAMPP.

```bash
docker compose up -d --build
docker compose exec -T app php artisan migrate:fresh --seed
```

- Aplicación web: `http://localhost:8000`
- Estado del servicio: `http://localhost:8000/api/v1/health`
- Documentación interactiva OpenAPI: `http://localhost:8000/docs`

## Despliegue en hosting compartido (cPanel)

- El archivo `.htaccess` en la raíz redirige las peticiones hacia `public/` tanto en dominio raíz como en subcarpeta y bloquea el acceso directo a `.env` y carpetas internas.
- Para instalaciones limpias en cPanel, importa `database/schema_v3_hosting.sql` (sin `CREATE DATABASE` ni `USE`) y luego `database/datos_semilla_v3.sql`.
- Para actualizar una base existente de la versión anterior sin perder datos, importa `database/upgrade_v2_to_v3.sql`.
- Asegura permisos de escritura en `storage/` y `bootstrap/cache/`.

## Documentación API REST (OpenAPI / Scribe)

La documentación de los 71 endpoints `/api/v1/*` se genera con `knuckleswtf/scribe`:

```bash
php artisan scribe:generate
```

- Interfaz web: `/docs`
- Especificación OpenAPI 3.0.3: `public/docs/openapi.yaml`
- Colección Postman v2.1: `public/docs/collection.json`

## Evaluación comparativa de matching IA

Incluye una batería reproducible de 24 CVs PDF estilo Harvard/ATS distribuidos en 3 convocatorias y un runner CLI que calcula métricas de ranking (`P@3`, `P@5`, `Recall@5`, `NDCG@5`, `MRR`), clasificación (`Accuracy`, `F1-Score`) y desempeño operativo (`latencia`, `tokens`, `costo`, `fallback`):

```bash
php artisan db:seed --class=ExperimentalDatasetSeeder
php artisan talentmatch:benchmark --experimento=EVAL-IA-01 --delay-ms=4500
python scripts/generar_analisis_cientifico.py
```

Los resultados se consultan también en el panel `/admin/evaluacion-ia` y se exportan en `storage/app/exports/evaluacion_ia/`.

## Pruebas automatizadas

La suite PHPUnit se ejecuta contra una base aislada (`talentmatch_u3_test` en `phpunit.xml`) utilizando transacciones y `Http::fake()` para no depender de conectividad externa ni alterar datos locales:

```bash
php artisan test
```

Cobertura actual: **25 pruebas pasando (165 aserciones)** entre pruebas unitarias (`RankingMetricsServiceTest`, `CvPdfExtractorServiceTest`) e integración (`AuthAndRbacTest`, `EmpresaFlowTest`, `PostulanteCvAndApplyTest`, `ReclutadorMatchingAiTest`, `MatchingAiEngineTest`, `AdminAndParamsTest`, `EvaluationBenchmarkTest`).
