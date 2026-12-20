<!DOCTYPE html>
<html lang="es" hidden>
<head>
  <meta charset="UTF-8">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="api-base" content="{{ rtrim(url('/api/v1'), '/') }}">
  <meta name="app-base" content="{{ rtrim(url('/'), '/') }}">
  <script src="{{ asset('js/services/api-client.js') }}"></script>
  <script src="{{ asset('js/auth/auth-service.js') }}" defer></script>
  <script src="{{ asset('js/auth/auth-guard.js') }}" defer></script>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Catálogos del Sistema | TalentMatch AI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Nunito:wght@400;500;600;700;800&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
  <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animations.css') }}">
  <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pages/admin.css') }}">
  <style>
    /* estilos claros y amplios para catalogos */
    .tm-cat-tab-btn {
      padding: 12px 20px;
      font-size: 1rem;
      font-weight: 700;
      color: var(--color-neutral-600);
      background: none;
      border: none;
      border-bottom: 3px solid transparent;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.2s ease;
      white-space: nowrap;
    }

    .tm-cat-tab-btn:hover {
      color: var(--color-primary-700);
    }

    .tm-cat-tab-btn--active {
      color: var(--color-primary-700);
      border-bottom-color: var(--color-primary-700);
    }

    .tm-cat-tab-badge {
      font-size: 12px;
      padding: 2px 8px;
      border-radius: var(--radius-full);
      background: var(--color-neutral-100);
      color: var(--color-neutral-700);
    }

    .tm-cat-tab-btn--active .tm-cat-tab-badge {
      background: var(--color-primary-100);
      color: var(--color-primary-700);
      font-weight: 800;
    }
  </style>
</head>
<body class="tm-admin-page">
  <div class="tm-dashboard-layout">

    <aside class="tm-sidebar" id="tmSidebar">
      <div class="tm-sidebar__header">
        <a href="{{ url('/admin/dashboard') }}" style="display: flex; align-items: center; text-decoration: none;">
          <img src="{{ asset('assets/images/logo-black.png') }}" alt="TalentMatch AI" class="tm-sidebar__logo">
        </a>
      </div>
      <nav class="tm-sidebar__nav">
        <a href="{{ url('/admin/dashboard') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
          </svg>
          <span class="tm-sidebar__label">Panel Principal</span>
        </a>
        <a href="{{ url('/admin/usuarios') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
          </svg>
          <span class="tm-sidebar__label">Empresas y Cuentas</span>
        </a>
        <a href="{{ url('/admin/catalogos') }}" class="tm-sidebar__item tm-sidebar__item--active">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
          </svg>
          <span class="tm-sidebar__label">Catálogos</span>
        </a>
        <a href="{{ url('/admin/parametros') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="3"/>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
          </svg>
          <span class="tm-sidebar__label">Parámetros</span>
        </a>
        <a href="{{ url('/admin/evaluacion-ia') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
          </svg>
          <span class="tm-sidebar__label">Evaluación IA</span>
        </a>
      </nav>
    </aside>

    <header class="tm-navbar">
      <div class="tm-navbar__left">
        <button class="tm-navbar__toggle" id="sidebarToggle" aria-label="Alternar barra lateral">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>
          </svg>
        </button>
        <h1 class="tm-navbar__title">Catálogos del Sistema</h1>
      </div>

      <div class="tm-navbar__right">
        <div class="tm-health-indicator" style="margin-right: var(--space-2); display: flex; align-items: center; gap: 6px;">
          <span class="tm-health-dot"></span>
          <span style="font-size: var(--text-caption); font-weight: 700; color: #2E7D32;">Sistema en línea</span>
        </div>

        <div class="tm-dropdown">
          <button class="tm-dropdown__toggle" id="profileDropdownBtn">
            <span class="tm-avatar tm-avatar--sm">AD</span>
            <span class="tm-navbar__username">Administrador</span>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-neutral-500)">
              <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
          </button>

          <div class="tm-dropdown__menu" id="profileDropdownMenu">
            <div style="padding: var(--space-4); border-bottom: 1px solid var(--color-neutral-200);">
              <p style="font-weight: var(--font-weight-bold); color: var(--color-neutral-900); margin: 0 0 2px 0;">Administrador del Sistema</p>
              <p style="font-size: var(--text-body-sm); color: var(--color-neutral-600); margin: 0 0 var(--space-2) 0;">admin@talentmatch.com</p>
              <span class="tm-badge tm-badge--primary" style="font-size: 11px; font-weight: 700;">Administrador</span>
            </div>
            <div style="padding: var(--space-2);">
              <a href="{{ url('/admin/dashboard') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Panel Principal
              </a>
              <a href="{{ url('/admin/usuarios') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Empresas y Cuentas
              </a>
              <a href="{{ url('/admin/parametros') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Parámetros del Sistema
              </a>
            </div>
            <div style="padding: var(--space-2); border-top: 1px solid var(--color-neutral-200);">
              <button type="button" data-logout class="tm-dropdown__item tm-dropdown__item--danger">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Cerrar Sesión
              </button>
            </div>
          </div>
        </div>
      </div>
    </header>

    <main class="tm-main tm-page-content">
      <div class="tm-admin-dashboard" style="max-width: 1300px; margin: 0 auto;">

        <div class="tm-admin-hero">
          <div>
            <h2 class="tm-admin-hero__title">Curación de Catálogos</h2>
            <p class="tm-admin-hero__subtitle" style="max-width: 780px;">
              Lista base para autocompletado y curación de términos nuevos ingresados por empresas o postulantes sin bloquear registros.
            </p>
          </div>
          <div style="display: flex; gap: var(--space-3); align-items: center;">
            <button class="tm-btn tm-btn--primary" onclick="abrirModalCrear()">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
              </svg>
              Agregar Opción
            </button>
          </div>
        </div>

        <section class="tm-kpi-grid">
          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--primary">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                  </svg>
                </div>
                <span class="tm-badge tm-badge--primary" style="font-weight: 700;">6 catálogos</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiTotalItems">0</p>
              <p class="tm-kpi-card__label">Total Opciones</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span>Opciones registradas en BD</span>
            </div>
          </div>

          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--success">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                  </svg>
                </div>
                <span class="tm-badge tm-badge--success" style="font-weight: 700;">Oficiales</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiActivos">0</p>
              <p class="tm-kpi-card__label">Opciones Visibles</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span style="color: #2E7D32;">Disponibles en autocompletado</span>
            </div>
          </div>

          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--warning">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                  </svg>
                </div>
                <span class="tm-badge tm-badge--warning" style="font-weight: 700;">Por curar</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiPendientes">0</p>
              <p class="tm-kpi-card__label">Sugeridas por Usuarios</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span>Pendientes de aprobar o fusionar</span>
            </div>
          </div>

          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--warning" style="background: #FFEBEE; color: #C62828;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                  </svg>
                </div>
                <span class="tm-badge tm-badge--neutral" style="font-weight: 700;">Archivadas</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiInactivos" style="color: var(--color-neutral-700);">0</p>
              <p class="tm-kpi-card__label">Ocultas o Fusionadas</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span>No aparecen en nuevos formularios</span>
            </div>
          </div>
        </section>

        <section class="tm-feed-card">
          <div style="border-bottom: 2px solid var(--color-neutral-200); display: flex; gap: var(--space-2); overflow-x: auto; margin-bottom: var(--space-6);">
            <button class="tm-cat-tab-btn" onclick="cambiarCatalogo('pendientes', this)">
              Pendientes de Curación <span class="tm-cat-tab-badge" id="badgeTabPendientes">0</span>
            </button>
            <button class="tm-cat-tab-btn tm-cat-tab-btn--active" onclick="cambiarCatalogo('area', this)">
              Áreas Laborales <span class="tm-cat-tab-badge" id="badgeTabArea">0</span>
            </button>
            <button class="tm-cat-tab-btn" onclick="cambiarCatalogo('habilidad', this)">
              Habilidades <span class="tm-cat-tab-badge" id="badgeTabHabilidad">0</span>
            </button>
            <button class="tm-cat-tab-btn" onclick="cambiarCatalogo('tecnologia', this)">
              Tecnologías <span class="tm-cat-tab-badge" id="badgeTabTecnologia">0</span>
            </button>
            <button class="tm-cat-tab-btn" onclick="cambiarCatalogo('idioma', this)">
              Idiomas <span class="tm-cat-tab-badge" id="badgeTabIdioma">0</span>
            </button>
            <button class="tm-cat-tab-btn" onclick="cambiarCatalogo('formacion', this)">
              Niveles de Estudio <span class="tm-cat-tab-badge" id="badgeTabFormacion">0</span>
            </button>
            <button class="tm-cat-tab-btn" onclick="cambiarCatalogo('certificacion', this)">
              Certificaciones <span class="tm-cat-tab-badge" id="badgeTabCertificacion">0</span>
            </button>
          </div>

          <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--space-4); margin-bottom: var(--space-6);">
            <div>
              <h3 id="catalogoTitulo" style="font-size: 1.35rem; font-weight: 800; color: var(--color-neutral-900); margin: 0;">
                Áreas Laborales
              </h3>
              <p id="catalogoSubtitulo" style="font-size: 0.95rem; color: var(--color-neutral-500); margin: 4px 0 0;">
                Ramas profesionales base y términos sugeridos por empresas al publicar vacantes.
              </p>
            </div>

            <div style="display: flex; gap: var(--space-3); flex-wrap: wrap; align-items: center; width: 100%; max-width: 500px; justify-content: flex-end;">
              <select id="filtroEstadoSelect" class="tm-form__input" style="width: 170px;" onchange="filtrarCatalogo()">
                <option value="todos">Todos</option>
                <option value="activo">Solo Visibles</option>
                <option value="pendiente_revision">Por Curar</option>
                <option value="inactivo">Solo Ocultos</option>
              </select>
              <div style="flex: 1; min-width: 200px;">
                <input type="search" id="catalogoSearchInput" class="tm-form__input" style="width: 100%;" placeholder="Buscar por nombre..." oninput="filtrarCatalogo()">
              </div>
            </div>
          </div>

          <div style="overflow-x: auto;">
            <table class="tm-table" style="font-size: 0.95rem;">
              <thead>
                <tr>
                  <th style="padding: 14px 16px; width: 120px;">Código</th>
                  <th style="padding: 14px 16px;">Nombre de la Opción</th>
                  <th style="padding: 14px 16px;">Descripción</th>
                  <th style="padding: 14px 16px; text-align: center; width: 110px;">En uso</th>
                  <th style="padding: 14px 16px; width: 110px;">Estado</th>
                  <th style="padding: 14px 16px; text-align: right; width: 230px;">Acciones</th>
                </tr>
              </thead>
              <tbody id="catalogoTableBody">
              </tbody>
            </table>
          </div>

          <div id="catalogoEmptyState" style="display: none; text-align: center; padding: var(--space-8); color: var(--color-neutral-500);">
            <p style="font-size: 1.1rem; font-weight: 700; margin: 0;">No se encontraron resultados para la búsqueda.</p>
          </div>

        </section>

      </div>
    </main>

  </div>

  <div class="tm-modal" id="modalCatalogoItem" role="dialog" aria-modal="true">
    <div class="tm-modal__overlay" onclick="cerrarModalCatalogo()"></div>
    <div class="tm-modal__dialog" style="max-width: 520px; padding: var(--space-6);">
      <div class="tm-modal__header" style="padding: 0 0 var(--space-4) 0;">
        <div>
          <h3 class="tm-modal__title" id="modalCatalogoTitle" style="font-size: 1.3rem; font-weight: 800; color: var(--color-neutral-900);">Agregar Opción</h3>
          <p style="font-size: 0.95rem; color: var(--color-neutral-500); margin: 2px 0 0;" id="modalCatalogoSubtitle">Áreas Laborales</p>
        </div>
        <button class="tm-modal__close" onclick="cerrarModalCatalogo()" aria-label="Cerrar modal">&times;</button>
      </div>

      <div class="tm-modal__body" style="padding: var(--space-4) 0 0 0;">
        <form id="formCatalogoItem" onsubmit="guardarItemCatalogo(event)">
          <input type="hidden" id="itemModalId">

          <div class="tm-form__group" style="margin-bottom: var(--space-4);">
            <label class="tm-form__label" for="itemCodigoInput">Código Corto</label>
            <input type="text" id="itemCodigoInput" maxlength="30" class="tm-form__input" placeholder="ej. DEV-BACK" required>
          </div>

          <div class="tm-form__group" style="margin-bottom: var(--space-4);">
            <label class="tm-form__label" for="itemNombreInput">Nombre de la Opción</label>
            <input type="text" id="itemNombreInput" maxlength="150" class="tm-form__input" placeholder="ej. Desarrollo Cloud" required>
          </div>

          <div class="tm-form__group" style="margin-bottom: var(--space-4);">
            <label class="tm-form__label" for="itemDetalleInput">Descripción (opcional)</label>
            <input type="text" id="itemDetalleInput" maxlength="255" class="tm-form__input" placeholder="Breve descripción de la opción">
          </div>

          <div class="tm-form__group" style="margin-bottom: var(--space-4);">
            <label class="tm-form__label" for="itemEstadoSelect">Visibilidad</label>
            <select id="itemEstadoSelect" class="tm-form__input">
              <option value="activo">Visible (aparece en los formularios)</option>
              <option value="inactivo">Oculto (no aparece para nuevas ofertas)</option>
            </select>
          </div>

          <div class="tm-modal__footer" style="padding: var(--space-5) 0 0 0; margin-top: var(--space-6); background: transparent; border-top: 1.5px solid var(--color-neutral-200);">
            <button type="button" class="tm-btn tm-btn--secondary" onclick="cerrarModalCatalogo()" style="min-height: 44px; padding: 0 var(--space-6);">Cancelar</button>
            <button type="submit" class="tm-btn tm-btn--primary" style="min-height: 44px; padding: 0 var(--space-6); font-weight: 800;">Guardar Opción</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="tm-modal" id="modalFusionarItem" role="dialog" aria-modal="true">
    <div class="tm-modal__overlay" onclick="cerrarModalFusionar()"></div>
    <div class="tm-modal__dialog" style="max-width: 520px; padding: var(--space-6);">
      <div class="tm-modal__header" style="padding: 0 0 var(--space-4) 0;">
        <div>
          <h3 class="tm-modal__title" style="font-size: 1.3rem; font-weight: 800; color: var(--color-neutral-900);">Fusionar con otra Opción</h3>
          <p style="font-size: 0.95rem; color: var(--color-neutral-500); margin: 2px 0 0;">Migración segura de dependencias</p>
        </div>
        <button class="tm-modal__close" onclick="cerrarModalFusionar()" aria-label="Cerrar modal">&times;</button>
      </div>

      <div class="tm-modal__body" style="padding: var(--space-4) 0 0 0;">
        <div style="background: #E3F2FD; border: 1.5px solid #90CAF9; padding: var(--space-4); border-radius: var(--radius-lg); margin-bottom: var(--space-4);">
          <p style="margin: 0; font-size: 0.92rem; color: #0D47A1; line-height: 1.45;">
            Vas a unificar <strong id="fusionOrigenNombre"></strong> (<span id="fusionOrigenUsos">0</span> usos vinculados). Todas las ofertas y perfiles que la tienen pasarán automáticamente a la opción de destino que elijas.
          </p>
        </div>

        <div class="tm-form__group" style="margin-bottom: var(--space-4);">
          <label class="tm-form__label" for="selectOpcionDestino">Seleccionar Opción de Destino Principal</label>
          <select id="selectOpcionDestino" class="tm-form__input" style="width: 100%;">
          </select>
        </div>

        <div class="tm-modal__footer" style="padding: var(--space-5) 0 0 0; margin-top: var(--space-6); background: transparent; border-top: 1.5px solid var(--color-neutral-200);">
          <button type="button" class="tm-btn tm-btn--secondary" onclick="cerrarModalFusionar()" style="min-height: 44px; padding: 0 var(--space-6);">Cancelar</button>
          <button type="button" class="tm-btn tm-btn--primary" onclick="ejecutarFusion()" style="min-height: 44px; padding: 0 var(--space-6); font-weight: 800;">Confirmar Fusión</button>
        </div>
      </div>
    </div>
  </div>

  <div class="tm-modal" id="modalEliminarConfirm" role="dialog" aria-modal="true">
    <div class="tm-modal__overlay" onclick="cerrarModalEliminar()"></div>
    <div class="tm-modal__dialog" style="max-width: 480px; padding: var(--space-6);">
      <div class="tm-modal__header" style="padding: 0 0 var(--space-4) 0;">
        <h3 class="tm-modal__title" style="color: #C62828; font-size: 1.3rem; font-weight: 800;">¿Eliminar esta opción?</h3>
        <button class="tm-modal__close" onclick="cerrarModalEliminar()" aria-label="Cerrar modal">&times;</button>
      </div>
      <div class="tm-modal__body" style="padding: var(--space-3) 0 0 0;">
        <p style="margin: 0 0 var(--space-3) 0; font-size: 1rem; color: var(--color-neutral-800);">
          Estás por eliminar permanentemente la opción <strong id="deleteItemNombre"></strong> (0 perfiles vinculados).
        </p>
        <p style="font-size: 0.9rem; color: var(--color-neutral-600); margin: 0;">
          Al no tener dependencias ni usos activos, puede eliminarse con total seguridad sin afectar datos existentes.
        </p>
        <div class="tm-modal__footer" style="padding: var(--space-5) 0 0 0; margin-top: var(--space-5); background: transparent; border-top: 1.5px solid var(--color-neutral-200);">
          <button type="button" class="tm-btn tm-btn--secondary" onclick="cerrarModalEliminar()" style="min-height: 44px; padding: 0 var(--space-6);">Cancelar</button>
          <button type="button" class="tm-btn tm-btn--danger" id="btnConfirmarEliminar" onclick="ejecutarEliminacion()" style="min-height: 44px; padding: 0 var(--space-6); font-weight: 800;">Sí, eliminar</button>
        </div>
      </div>
    </div>
  </div>

  <div id="tmToast" style="position: fixed; bottom: 24px; right: 24px; z-index: 9999; transform: translateY(100px); opacity: 0; transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
    <div style="background: #1A1A2E; color: white; padding: 14px 24px; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.25); display: flex; align-items: center; gap: 12px; font-size: 15px; font-weight: 700; border-left: 4px solid var(--color-primary-700);">
      <span id="toastIcon" style="color: #4CAF50; display: flex; align-items: center;"></span>
      <span id="toastMessage">Acción completada</span>
    </div>
  </div>

  <script>
    let itemsCatalogo = [];
    let catalogoActual = 'area';
    let itemAEliminarId = null;
    let itemAFusionar = null;

    const catalogoMeta = {
      pendientes: {
        titulo: 'Pendientes de Curación',
        subtitulo: 'Términos nuevos escritos por empresas o postulantes. Aprueba los válidos o fusiónalos con una opción oficial.',
        modalTitle: 'Opción de Catálogo'
      },
      area: {
        titulo: 'Áreas Laborales',
        subtitulo: 'Ramas profesionales base y términos sugeridos por empresas al publicar vacantes.',
        modalTitle: 'Área Laboral'
      },
      habilidad: {
        titulo: 'Habilidades',
        subtitulo: 'Habilidades personales y profesionales para perfiles y requisitos.',
        modalTitle: 'Habilidad'
      },
      tecnologia: {
        titulo: 'Tecnologías',
        subtitulo: 'Lenguajes, librerías y herramientas técnicas estandarizadas.',
        modalTitle: 'Tecnología'
      },
      idioma: {
        titulo: 'Idiomas',
        subtitulo: 'Idiomas y niveles requeridos para postulaciones.',
        modalTitle: 'Idioma'
      },
      formacion: {
        titulo: 'Niveles de Estudio',
        subtitulo: 'Grados académicos aceptados en la plataforma.',
        modalTitle: 'Nivel de Estudio'
      },
      certificacion: {
        titulo: 'Certificaciones',
        subtitulo: 'Certificaciones vinculadas a perfiles y requisitos de ofertas.',
        modalTitle: 'Certificación'
      }
    };

    async function cargarCatalogosBD() {
      try {
        const res = await ApiClient.getAdminCatalogos('', false, '');
        if (res && res.success && res.data) {
          itemsCatalogo = Array.isArray(res.data.items) ? res.data.items : [];
          actualizarResumen(res.data.resumen);
          renderizarTabla();
        }
      } catch (err) {
        console.warn('backend offline en catalogos:', err);
        showToast('No se pudo conectar con la base de datos de catálogos', 'info');
      }
    }

    function actualizarResumen(resumen) {
      if (!resumen) return;
      document.getElementById('kpiTotalItems').textContent = resumen.total || 0;
      document.getElementById('kpiActivos').textContent = resumen.activos || 0;
      document.getElementById('kpiPendientes').textContent = resumen.pendientes || 0;
      document.getElementById('kpiInactivos').textContent = resumen.inactivos || 0;

      document.getElementById('badgeTabPendientes').textContent = resumen.pendientes || 0;
      const pc = resumen.por_categoria || {};
      document.getElementById('badgeTabArea').textContent = pc.area || 0;
      document.getElementById('badgeTabHabilidad').textContent = pc.habilidad || 0;
      document.getElementById('badgeTabTecnologia').textContent = pc.tecnologia || 0;
      document.getElementById('badgeTabIdioma').textContent = pc.idioma || 0;
      document.getElementById('badgeTabCertificacion').textContent = pc.certificacion || 0;
      document.getElementById('badgeTabFormacion').textContent = pc.formacion || 0;
    }

    function renderizarTabla() {
      const tbody = document.getElementById('catalogoTableBody');
      const emptyState = document.getElementById('catalogoEmptyState');
      const query = document.getElementById('catalogoSearchInput').value.toLowerCase().trim();
      const estadoFiltro = document.getElementById('filtroEstadoSelect').value;

      const filtrados = itemsCatalogo.filter(item => {
        const matchesTab = catalogoActual === 'pendientes'
          ? item.estado === 'pendiente_revision'
          : item.categoria === catalogoActual;
        if (!matchesTab) return false;

        const matchesQuery = !query ||
          item.nombre.toLowerCase().includes(query) ||
          item.codigo.toLowerCase().includes(query) ||
          (item.descripcion && item.descripcion.toLowerCase().includes(query));

        const matchesEstado = catalogoActual === 'pendientes'
          || estadoFiltro === 'todos'
          || item.estado === estadoFiltro;

        return matchesQuery && matchesEstado;
      });

      if (filtrados.length === 0) {
        tbody.innerHTML = '';
        emptyState.style.display = 'block';
        return;
      }

      emptyState.style.display = 'none';
      tbody.innerHTML = filtrados.map(item => {
        const esPendiente = item.estado === 'pendiente_revision';
        const esActivo = item.estado === 'activo';
        const usos = Number(item.usos_referencia || 0);

        const badgeClass = esPendiente ? 'tm-badge--warning' : (esActivo ? 'tm-badge--success' : 'tm-badge--neutral');
        const badgeTexto = esPendiente ? 'Por curar' : (esActivo ? 'Visible' : 'Oculto');
        const origenBadge = item.origen === 'usuario'
          ? ' <span class="tm-badge tm-badge--warning" style="font-size: 10px; padding: 2px 6px; margin-left: 4px;">Sugerido</span>'
          : '';

        let accionesHtml = '';
        if (item.id_catalogo_destino) {
          accionesHtml = '<span class="tm-badge tm-badge--info">Fusionado</span>';
        } else if (esPendiente) {
          accionesHtml = `
            <button class="tm-btn tm-btn--primary tm-btn--sm" onclick="aprobarItem(${item.id_catalogo_item})">Aprobar</button>
            <button class="tm-btn tm-btn--secondary tm-btn--sm" onclick="abrirModalFusionar(${item.id_catalogo_item})">Fusionar</button>
            <button class="tm-btn tm-btn--secondary tm-btn--sm" onclick="abrirModalEditar(${item.id_catalogo_item})">Editar</button>
          `;
        } else {
          const toggleText = esActivo ? 'Ocultar' : 'Mostrar';
          const toggleStyle = esActivo ? '' : 'color: #2E7D32; border-color: #A5D6A7; background-color: #F1F8E9;';
          const accionFinal = usos > 0
            ? `<button class="tm-btn tm-btn--secondary tm-btn--sm" onclick="abrirModalFusionar(${item.id_catalogo_item})">Fusionar</button>`
            : `<button class="tm-btn tm-btn--danger tm-btn--sm" onclick="solicitarEliminar(${Number(item.id_catalogo_item)})">Eliminar</button>`;

          accionesHtml = `
            <button class="tm-btn tm-btn--secondary tm-btn--sm" onclick="abrirModalEditar(${item.id_catalogo_item})">Editar</button>
            <button class="tm-btn tm-btn--secondary tm-btn--sm" style="${toggleStyle}" onclick="toggleEstadoItem(${item.id_catalogo_item})">${toggleText}</button>
            ${accionFinal}
          `;
        }

        return `
          <tr>
            <td style="padding: 14px 16px;">
              <span style="font-family: monospace; font-size: 12px; font-weight: 700; background: var(--color-neutral-100); padding: 4px 8px; border-radius: 4px; color: var(--color-neutral-800);">
                ${escapeHtml(item.codigo)}
              </span>
            </td>
            <td style="padding: 14px 16px;">
              <strong style="color: var(--color-neutral-900); font-size: 1rem;">${escapeHtml(item.nombre)}</strong>${origenBadge}
              ${catalogoActual === 'pendientes' ? `<div style="font-size: 11px; color: var(--color-neutral-500);">Categoría: ${escapeHtml(item.categoria)}</div>` : ''}
            </td>
            <td style="padding: 14px 16px; color: var(--color-neutral-600); max-width: 320px; white-space: normal; font-size: 0.92rem;">
              ${escapeHtml(item.descripcion || '—')}
            </td>
            <td style="padding: 14px 16px; text-align: center;">
              <strong style="color: ${usos > 0 ? 'var(--color-neutral-900)' : 'var(--color-neutral-400)'};">${usos}</strong>
            </td>
            <td style="padding: 14px 16px;">
              <span class="tm-badge ${badgeClass}" style="font-weight: 700; font-size: 12px; padding: 4px 8px;">${badgeTexto}</span>
            </td>
            <td style="padding: 14px 16px; text-align: right; white-space: nowrap;">
              <div style="display: inline-flex; gap: 6px; justify-content: flex-end; flex-wrap: nowrap;">
                ${accionesHtml}
              </div>
            </td>
          </tr>
        `;
      }).join('');
    }

    function cambiarCatalogo(catalogo, tabBtn) {
      catalogoActual = catalogo;
      document.querySelectorAll('.tm-cat-tab-btn').forEach(t => t.classList.remove('tm-cat-tab-btn--active'));
      if (tabBtn) tabBtn.classList.add('tm-cat-tab-btn--active');

      const meta = catalogoMeta[catalogo];
      if (meta) {
        document.getElementById('catalogoTitulo').textContent = meta.titulo;
        document.getElementById('catalogoSubtitulo').textContent = meta.subtitulo;
      }

      document.getElementById('catalogoSearchInput').value = '';
      document.getElementById('filtroEstadoSelect').value = 'todos';
      renderizarTabla();
    }

    function filtrarCatalogo() {
      renderizarTabla();
    }

    async function aprobarItem(id) {
      const res = await ApiClient.actualizarCatalogoItem({ id_catalogo_item: id, accion: 'aprobar' });
      if (res && res.success) {
        showToast('Término aprobado y habilitado en el catálogo oficial', 'success');
        await cargarCatalogosBD();
      } else {
        showToast(res.message || 'No se pudo aprobar el término', 'info');
      }
    }

    async function toggleEstadoItem(id) {
      const res = await ApiClient.actualizarCatalogoItem({ id_catalogo_item: id, accion: 'toggle' });
      if (res && res.success) {
        showToast('Visibilidad actualizada en base de datos', 'success');
        await cargarCatalogosBD();
      } else {
        showToast(res.message || 'Error al cambiar visibilidad', 'info');
      }
    }

    function abrirModalCrear() {
      const cat = catalogoActual === 'pendientes' ? 'area' : catalogoActual;
      const meta = catalogoMeta[cat];
      document.getElementById('modalCatalogoTitle').textContent = `Nueva opción en ${meta.modalTitle}`;
      document.getElementById('modalCatalogoSubtitle').textContent = `Catálogo: ${meta.titulo}`;
      document.getElementById('itemModalId').value = '';
      document.getElementById('itemCodigoInput').value = '';
      document.getElementById('itemNombreInput').value = '';
      document.getElementById('itemDetalleInput').value = '';
      document.getElementById('itemEstadoSelect').value = 'activo';

      document.getElementById('modalCatalogoItem').classList.add('tm-modal--open');
    }

    function abrirModalEditar(id) {
      const item = itemsCatalogo.find(i => Number(i.id_catalogo_item) === Number(id));
      if (!item) return;

      const meta = catalogoMeta[item.categoria] || catalogoMeta.area;
      document.getElementById('modalCatalogoTitle').textContent = `Editar ${meta.modalTitle}`;
      document.getElementById('modalCatalogoSubtitle').textContent = `Código: ${item.codigo}`;
      document.getElementById('itemModalId').value = item.id_catalogo_item;
      document.getElementById('itemCodigoInput').value = item.codigo;
      document.getElementById('itemNombreInput').value = item.nombre;
      document.getElementById('itemDetalleInput').value = item.descripcion || '';
      document.getElementById('itemEstadoSelect').value = item.estado === 'inactivo' ? 'inactivo' : 'activo';

      document.getElementById('modalCatalogoItem').classList.add('tm-modal--open');
    }

    function cerrarModalCatalogo() {
      document.getElementById('modalCatalogoItem').classList.remove('tm-modal--open');
    }

    async function guardarItemCatalogo(e) {
      e.preventDefault();
      const id = document.getElementById('itemModalId').value;
      const codigo = document.getElementById('itemCodigoInput').value.trim().toUpperCase();
      const nombre = document.getElementById('itemNombreInput').value.trim();
      const descripcion = document.getElementById('itemDetalleInput').value.trim();
      const estado = document.getElementById('itemEstadoSelect').value;

      let res;
      if (id) {
        res = await ApiClient.actualizarCatalogoItem({
          id_catalogo_item: Number(id),
          accion: 'editar',
          codigo,
          nombre,
          descripcion,
          estado
        });
      } else {
        const categoria = catalogoActual === 'pendientes' ? 'area' : catalogoActual;
        res = await ApiClient.crearCatalogoItem({
          categoria,
          codigo,
          nombre,
          descripcion,
          estado,
          origen: 'sistema'
        });
      }

      if (res && res.success) {
        showToast(res.message || 'Catálogo actualizado', 'success');
        cerrarModalCatalogo();
        await cargarCatalogosBD();
      } else {
        showToast(res.message || 'No se pudo guardar la opción', 'info');
      }
    }

    function abrirModalFusionar(id) {
      itemAFusionar = itemsCatalogo.find(i => Number(i.id_catalogo_item) === Number(id));
      if (!itemAFusionar) return;

      document.getElementById('fusionOrigenNombre').textContent = `"${itemAFusionar.nombre}"`;
      document.getElementById('fusionOrigenUsos').textContent = itemAFusionar.usos_referencia || 0;

      const selectDestino = document.getElementById('selectOpcionDestino');
      const opcionesDestino = itemsCatalogo.filter(i =>
        Number(i.id_catalogo_item) !== Number(id) &&
        i.categoria === itemAFusionar.categoria &&
        i.estado === 'activo'
      );

      selectDestino.innerHTML = opcionesDestino.map(i =>
        `<option value="${i.id_catalogo_item}">${escapeHtml(i.nombre)} (${i.usos_referencia || 0} usos)</option>`
      ).join('');

      document.getElementById('modalFusionarItem').classList.add('tm-modal--open');
    }

    function cerrarModalFusionar() {
      document.getElementById('modalFusionarItem').classList.remove('tm-modal--open');
      itemAFusionar = null;
    }

    async function ejecutarFusion() {
      if (!itemAFusionar) return;
      const idDestino = Number(document.getElementById('selectOpcionDestino').value);
      if (!idDestino) {
        showToast('Selecciona una opción oficial de destino', 'info');
        return;
      }

      const res = await ApiClient.actualizarCatalogoItem({
        accion: 'fusionar',
        id_origen: Number(itemAFusionar.id_catalogo_item),
        id_destino: idDestino
      });

      if (res && res.success) {
        showToast('Fusión completada y referencias actualizadas', 'success');
        cerrarModalFusionar();
        await cargarCatalogosBD();
      } else {
        showToast(res.message || 'No se pudo ejecutar la fusión', 'info');
      }
    }

    function solicitarEliminar(id) {
      const nombre = itemsCatalogo.find(item => Number(item.id_catalogo_item) === Number(id))?.nombre;
      itemAEliminarId = id;
      document.getElementById('deleteItemNombre').textContent = `"${nombre}"`;
      document.getElementById('modalEliminarConfirm').classList.add('tm-modal--open');
    }

    function cerrarModalEliminar() {
      document.getElementById('modalEliminarConfirm').classList.remove('tm-modal--open');
      itemAEliminarId = null;
    }

    async function ejecutarEliminacion() {
      if (!itemAEliminarId) return;
      const res = await ApiClient.eliminarCatalogoItem(Number(itemAEliminarId));
      if (res && res.success) {
        showToast('Opción eliminada correctamente', 'info');
        cerrarModalEliminar();
        await cargarCatalogosBD();
      } else {
        showToast(res.message || 'No se pudo eliminar', 'info');
      }
    }

    const profileDropdownBtn = document.getElementById('profileDropdownBtn');
    const profileDropdownMenu = document.getElementById('profileDropdownMenu');
    if (profileDropdownBtn && profileDropdownMenu) {
      profileDropdownBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        profileDropdownMenu.classList.toggle('is-active');
        profileDropdownMenu.classList.toggle('tm-dropdown__menu--open');
      });
      document.addEventListener('click', (e) => {
        if (!profileDropdownBtn.contains(e.target)) {
          profileDropdownMenu.classList.remove('is-active');
          profileDropdownMenu.classList.remove('tm-dropdown__menu--open');
        }
      });
    }

    const sidebarToggle = document.getElementById('sidebarToggle');
    const dashboardLayout = document.querySelector('.tm-dashboard-layout');
    if (sidebarToggle && dashboardLayout) {
      sidebarToggle.addEventListener('click', () => {
        dashboardLayout.classList.toggle('tm-sidebar-collapsed');
      });
    }


    function showToast(message, type = 'success') {
      const toast = document.getElementById('tmToast');
      const toastMsg = document.getElementById('toastMessage');
      const toastIcon = document.getElementById('toastIcon');
      if (toast && toastMsg) {
        toastMsg.textContent = message;
        toastIcon.innerHTML = type === 'info'
          ? '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
          : '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
        toast.style.transform = 'translateY(0)';
        toast.style.opacity = '1';
        setTimeout(() => {
          toast.style.transform = 'translateY(100px)';
          toast.style.opacity = '0';
        }, 3200);
      }
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        cerrarModalCatalogo();
        cerrarModalEliminar();
        cerrarModalFusionar();
      }
    });

    document.addEventListener('DOMContentLoaded', () => {
      cargarCatalogosBD();
    });
  </script>
</body>
</html>
