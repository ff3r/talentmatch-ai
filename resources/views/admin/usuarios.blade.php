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
  <title>Empresas y Cuentas | TalentMatch AI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Nunito:wght@400;500;600;700&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
  <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animations.css') }}">
  <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pages/admin.css') }}">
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
        <a href="{{ url('/admin/usuarios') }}" class="tm-sidebar__item tm-sidebar__item--active">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
          </svg>
          <span class="tm-sidebar__label">Empresas y Cuentas</span>
        </a>
        <a href="{{ url('/admin/catalogos') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
          </svg>
          <span class="tm-sidebar__label">Catálogos</span>
        </a>
        <a href="{{ url('/admin/parametros') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="3"/>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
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
        <h1 class="tm-navbar__title">Empresas y Cuentas</h1>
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
              <a href="{{ url('/admin/catalogos') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                Catálogos del Sistema
              </a>
              <a href="{{ url('/admin/parametros') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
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
            <h2 class="tm-admin-hero__title">Verificación de Empresas y Soporte</h2>
            <p class="tm-admin-hero__subtitle">
              Validación tributaria de empresas contratantes y búsqueda puntual de cuentas por correo o documento para soporte y control de acceso.
            </p>
          </div>
        </div>

        <section class="tm-kpi-grid">
          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--primary">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/>
                  </svg>
                </div>
                <span class="tm-badge tm-badge--primary" style="font-weight: 700;">Directorio B2B</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiTotalEmpresas">—</p>
              <p class="tm-kpi-card__label">Empresas Registradas</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span>Organizaciones empleadoras</span>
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
                <span class="tm-badge tm-badge--warning" style="font-weight: 700;">Revisión RUC</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiPendientesEmpresas">—</p>
              <p class="tm-kpi-card__label">Pendientes de Verificación</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span>Empresas en espera de validación</span>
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
                <span class="tm-badge tm-badge--success" style="font-weight: 700;">Habilitadas</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiVerificadasEmpresas">—</p>
              <p class="tm-kpi-card__label">Empresas Verificadas</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span style="color: #2E7D32;">RUC validado y activo</span>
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
                <span class="tm-badge tm-badge--error" style="font-weight: 700;">Control</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiSuspendidasEmpresas" style="color: #C62828;">—</p>
              <p class="tm-kpi-card__label">Empresas Suspendidas</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span style="color: #C62828;">Acceso corporativo restringido</span>
            </div>
          </div>
        </section>

        <section class="tm-feed-card">
          <div class="tm-tabs" style="margin-bottom: var(--space-6);">
            <button type="button" class="tm-tabs__tab tm-tabs__tab--active" id="tabBtnEmpresas" onclick="cambiarTab('empresas')">
              Empresas y Verificación RUC
            </button>
            <button type="button" class="tm-tabs__tab" id="tabBtnSoporte" onclick="cambiarTab('soporte')">
              Soporte de Cuentas
            </button>
          </div>

          <div id="panelEmpresas" class="tm-admin-tab">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: var(--space-4); margin-bottom: var(--space-6);">
              <div>
                <h3 class="tm-chart-card__title">Empresas Contratantes</h3>
                <p class="tm-chart-card__subtitle">Revisa el RUC, valida cuentas corporativas nuevas o suspende organizaciones infractoras</p>
              </div>
              <div style="display: flex; gap: var(--space-3); flex-wrap: wrap; align-items: center;">
                <select id="filtroEstadoEmpresa" class="tm-form__input" style="width: 190px;" onchange="cargarEmpresas()">
                  <option value="">Todos los estados</option>
                  <option value="pendiente">Pendientes de RUC</option>
                  <option value="verificada">Verificadas</option>
                  <option value="suspendida">Suspendidas</option>
                </select>
                <input type="search" id="empresaSearchInput" class="tm-form__input" style="width: 280px;" placeholder="Buscar por razón social, RUC o correo..." oninput="filtrarEmpresasLocal()">
              </div>
            </div>

            <div style="overflow-x: auto;">
              <table class="tm-table">
                <thead>
                  <tr>
                    <th>Empresa / RUC</th>
                    <th>Correo Corporativo</th>
                    <th>Sector y Sede</th>
                    <th>Actividad</th>
                    <th>Verificación</th>
                    <th style="text-align: right;">Acciones</th>
                  </tr>
                </thead>
                <tbody id="empresasTableBody">
                  <tr>
                    <td colspan="6" style="text-align: center; padding: 28px; color: var(--color-neutral-500);">Cargando empresas desde MySQL...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div id="panelSoporte" class="tm-admin-tab" style="display: none;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: var(--space-4); margin-bottom: var(--space-6);">
              <div>
                <h3 class="tm-chart-card__title">Búsqueda Puntual de Cuentas</h3>
                <p class="tm-chart-card__subtitle">
                  Busca una cuenta específica por correo electrónico o número de documento para atender tickets de soporte o revisar cuentas suspendidas.
                </p>
              </div>
              <button type="button" class="tm-btn tm-btn--secondary tm-btn--sm" onclick="verCuentasSuspendidas()">
                Ver solo suspendidas
              </button>
            </div>

            <form onsubmit="buscarCuentaSoporte(event)" style="display: flex; gap: var(--space-3); flex-wrap: wrap; margin-bottom: var(--space-6);">
              <input type="search" id="soporteSearchInput" class="tm-form__input" style="flex: 1; min-width: 260px;" placeholder="Ingresa correo electrónico, DNI o RUC (ej. postulante@talentmatch.com o 45678912)...">
              <button type="submit" class="tm-btn tm-btn--primary">Buscar cuenta</button>
            </form>

            <div id="soporteEmptyState" style="text-align: center; padding: var(--space-8); background: var(--color-neutral-50); border: 1px dashed var(--color-neutral-300); border-radius: var(--radius-lg); color: var(--color-neutral-600);">
              <p style="margin: 0; font-weight: 700; color: var(--color-neutral-800);">Búsqueda bajo demanda</p>
              <p style="margin: 6px 0 0; font-size: var(--text-body-sm);">Escribe un correo o documento arriba para consultar la cuenta, o haz clic en "Ver solo suspendidas".</p>
            </div>

            <div id="soporteTableWrapper" style="overflow-x: auto; display: none;">
              <table class="tm-table">
                <thead>
                  <tr>
                    <th>Cuenta</th>
                    <th>Correo Electrónico</th>
                    <th>Perfil</th>
                    <th>Documento</th>
                    <th>Estado</th>
                    <th style="text-align: right;">Acciones de Soporte</th>
                  </tr>
                </thead>
                <tbody id="soporteTableBody"></tbody>
              </table>
            </div>
          </div>
        </section>

      </div>
    </main>

  </div>

  <div class="tm-modal" id="modalInspeccionar" role="dialog" aria-modal="true">
    <div class="tm-modal__overlay" onclick="cerrarModalInspeccionar()"></div>
    <div class="tm-modal__dialog" style="max-width: 560px;">
      <div class="tm-modal__header">
        <div>
          <h3 class="tm-modal__title" id="inspModalTitle">Ficha Técnica</h3>
          <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 2px 0 0;" id="inspSubId">ID</p>
        </div>
        <button class="tm-modal__close" onclick="cerrarModalInspeccionar()" aria-label="Cerrar modal">&times;</button>
      </div>

      <div class="tm-modal__body">
        <div style="display: flex; align-items: center; gap: var(--space-4); margin-bottom: var(--space-5); padding-bottom: var(--space-4); border-bottom: 1px solid var(--color-neutral-200);">
          <div class="tm-avatar tm-avatar--lg" id="inspAvatar" style="background: var(--color-primary-700); font-weight: 700;">TM</div>
          <div>
            <h4 style="margin: 0 0 2px 0; font-size: 1.15rem; color: var(--color-neutral-900);" id="inspName">-</h4>
            <p style="margin: 0 0 6px 0; font-size: var(--text-body-sm); color: var(--color-neutral-600);" id="inspEmail">-</p>
            <div style="display: flex; gap: 6px;">
              <span class="tm-badge tm-badge--primary" id="inspBadgeTipo">-</span>
              <span class="tm-badge tm-badge--success" id="inspBadgeEstado">-</span>
            </div>
          </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-3); margin-bottom: var(--space-4);">
          <div style="background: var(--color-neutral-50); padding: var(--space-3); border-radius: var(--radius-md); border: 1px solid var(--color-neutral-200);">
            <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 0 0 2px 0; font-weight: 700;" id="inspField1Label">Documento / RUC</p>
            <p style="font-size: var(--text-body-sm); color: var(--color-neutral-900); margin: 0; font-weight: 600;" id="inspField1Val">-</p>
          </div>
          <div style="background: var(--color-neutral-50); padding: var(--space-3); border-radius: var(--radius-md); border: 1px solid var(--color-neutral-200);">
            <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 0 0 2px 0; font-weight: 700;" id="inspField2Label">Fecha de Alta</p>
            <p style="font-size: var(--text-body-sm); color: var(--color-neutral-900); margin: 0; font-weight: 600;" id="inspField2Val">-</p>
          </div>
        </div>

        <div style="background: var(--color-neutral-50); padding: var(--space-4); border-radius: var(--radius-md); border: 1px solid var(--color-neutral-200);" id="inspDetalleBloque">
          <div id="inspVerificacion" hidden><strong>Observación de verificación</strong><p id="inspVerificacionVal"></p></div>
          <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 0 0 4px 0; font-weight: 700;" id="inspExtraLabel">Información Adicional</p>
          <div style="font-size: var(--text-body-sm); color: var(--color-neutral-800); margin: 0;" id="inspExtraVal">-</div>
        </div>
      </div>

      <div class="tm-modal__footer">
        <button type="button" class="tm-btn tm-btn--primary" onclick="cerrarModalInspeccionar()">Cerrar Ficha</button>
      </div>
    </div>
  </div>

  <div id="tmToast" style="position: fixed; bottom: 24px; right: 24px; background: var(--color-neutral-900); color: var(--color-white); padding: 12px 20px; border-radius: var(--radius-md); box-shadow: var(--shadow-lg); font-size: var(--text-body-sm); display: flex; align-items: center; gap: 10px; z-index: 1000; transform: translateY(100px); opacity: 0; transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
    <span id="toastIcon"></span>
    <span id="toastMessage">Acción completada</span>
  </div>

  <div class="tm-modal" id="modalVerificacion" role="dialog" aria-modal="true" aria-labelledby="tituloVerificacion">
    <div class="tm-modal__overlay" onclick="cerrarVerificacion()"></div>
    <div class="tm-modal__dialog">
      <div class="tm-modal__header"><h2 id="tituloVerificacion" class="tm-modal__title">Verificar RUC</h2></div>
      <form id="formVerificacion">
        <div class="tm-modal__body">
          <label class="tm-form__group">Observación de verificación
            <textarea class="tm-form__input" name="observacion_verificacion" maxlength="1000"></textarea>
          </label>
        </div>
        <div class="tm-modal__footer">
          <button type="button" class="tm-btn tm-btn--secondary" onclick="cerrarVerificacion()">Cancelar</button>
          <button type="submit" class="tm-btn tm-btn--primary">Confirmar verificación</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const dashboardLayout = document.querySelector('.tm-dashboard-layout');
    if (sidebarToggle && dashboardLayout) {
      sidebarToggle.addEventListener('click', () => {
        dashboardLayout.classList.toggle('tm-sidebar-collapsed');
      });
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

    let empresasCache = [];
    let cuentasCache = [];

    function cambiarTab(tab) {
      const esEmpresas = tab === 'empresas';
      document.getElementById('tabBtnEmpresas').classList.toggle('tm-tabs__tab--active', esEmpresas);
      document.getElementById('tabBtnSoporte').classList.toggle('tm-tabs__tab--active', !esEmpresas);
      document.getElementById('panelEmpresas').style.display = esEmpresas ? 'block' : 'none';
      document.getElementById('panelSoporte').style.display = esEmpresas ? 'none' : 'block';
    }

    function badgeEstadoEmpresa(estado) {
      if (estado === 'verificada') return '<span class="tm-badge tm-badge--success" style="font-weight: 700;">Verificada</span>';
      return '<span class="tm-badge tm-badge--warning" style="font-weight: 700;">Pendiente RUC</span>';
    }

    function actualizarKpisEmpresas(lista) {
      document.getElementById('kpiTotalEmpresas').textContent = lista.length;
      document.getElementById('kpiPendientesEmpresas').textContent = lista.filter(e => e.estado_verificacion === 'pendiente').length;
      document.getElementById('kpiVerificadasEmpresas').textContent = lista.filter(e => e.estado_verificacion === 'verificada').length;
      document.getElementById('kpiSuspendidasEmpresas').textContent = lista.filter(e => Number(e.suspendida) === 1).length;
    }

    function renderEmpresas(lista) {
      const tbody = document.getElementById('empresasTableBody');
      if (!tbody) return;

      if (!lista || lista.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 28px; color: var(--color-neutral-500);">No se encontraron empresas con ese filtro.</td></tr>';
        return;
      }

      tbody.innerHTML = lista.map((emp) => {
        const iniciales = (emp.razon_social || 'EM').split(' ').filter(Boolean).map(p => p[0]).slice(0, 2).join('').toUpperCase();
        const bg = Number(emp.suspendida) === 1
          ? '#C62828'
          : (emp.estado_verificacion === 'pendiente' ? 'linear-gradient(135deg, #4A148C, #7B1FA2)' : 'linear-gradient(135deg, #0D47A1, #1976D2)');

        const suspendida = Number(emp.suspendida) === 1;
        const botonesEstado = (emp.estado_verificacion === 'pendiente'
          ? `<button class="tm-btn tm-btn--primary tm-btn--sm" onclick="verificarEmpresa(${Number(emp.id_empresa)})">Verificar RUC</button>` : '') +
          `<button class="tm-btn tm-btn--secondary tm-btn--sm" onclick="cambiarEstadoEmpresa(${Number(emp.id_empresa)}, {suspendida: ${suspendida ? 0 : 1} })">${suspendida ? 'Reactivar' : 'Suspender'}</button>`;
        return `
          <tr>
            <td>
              <div class="tm-feed-event-cell">
                <div class="tm-feed-avatar" style="background: ${bg};">${escapeHtml(iniciales)}</div>
                <div>
                  <strong style="color: var(--color-neutral-900);">${escapeHtml(emp.razon_social)}</strong>
                  <p style="margin: 0; font-size: 11px; color: var(--color-neutral-500);">RUC: ${escapeHtml(emp.ruc)}</p>
                </div>
              </div>
            </td>
            <td>${escapeHtml(emp.email)}</td>
            <td>
              <div style="font-size: 0.9rem; color: var(--color-neutral-800);">${escapeHtml(emp.sector_industrial || 'General')}</div>
              <div style="font-size: 11px; color: var(--color-neutral-500);">${escapeHtml(emp.ubicacion_sede || '-')}</div>
            </td>
            <td style="font-size: 0.88rem; color: var(--color-neutral-700);">
              ${escapeHtml(emp.total_reclutadores || 0)} recl. • ${escapeHtml(emp.total_ofertas || 0)} ofertas
            </td>
            <td>${badgeEstadoEmpresa(emp.estado_verificacion)}
              <span class="tm-badge ${suspendida ? 'tm-badge--error' : 'tm-badge--success'}">${suspendida ? 'Suspendida' : 'Habilitada'}</span></td>
            <td style="text-align: right; white-space: nowrap;">
              <div style="display: inline-flex; gap: 6px; justify-content: flex-end; flex-wrap: nowrap;">
                ${botonesEstado}
                <button class="tm-btn tm-btn--secondary tm-btn--sm" onclick="inspeccionarEmpresa(${emp.id_empresa})">Inspeccionar</button>
              </div>
            </td>
          </tr>
        `;
      }).join('');
    }

    async function cargarEmpresas() {
      try {
        const resTodas = await ApiClient.getAdminEmpresas('', '');
        if (resTodas && resTodas.success && Array.isArray(resTodas.data)) {
          empresasCache = resTodas.data;
          actualizarKpisEmpresas(empresasCache);
          filtrarEmpresasLocal();
          return;
        }
      } catch (err) {
        console.warn('backend offline en empresas:', err);
      }
      renderEmpresas([]);
    }

    function filtrarEmpresasLocal() {
      const q = (document.getElementById('empresaSearchInput').value || '').toLowerCase().trim();
      const estadoFiltro = document.getElementById('filtroEstadoEmpresa').value;
      const filtradas = empresasCache.filter(e => {
        const matchEstado = !estadoFiltro || (estadoFiltro === 'suspendida' ? Number(e.suspendida) === 1 : e.estado_verificacion === estadoFiltro);
        const txt = `${e.razon_social} ${e.ruc} ${e.email}`.toLowerCase();
        return matchEstado && (!q || txt.includes(q));
      });
      renderEmpresas(filtradas);
    }

    function verificarEmpresa(id) {
      const form = document.getElementById('formVerificacion');
      form.dataset.empresa = id;
      form.reset();
      document.getElementById('modalVerificacion').classList.add('tm-modal--open');
      form.elements.observacion_verificacion.focus();
    }

    async function cambiarEstadoEmpresa(idEmpresa, campos) {
      try {
        const res = await ApiClient.updateEstadoEmpresa(idEmpresa, campos);
        if (res && res.success) {
          showToast(res.message, 'success');
          cerrarVerificacion();
          await cargarEmpresas();
        } else {
          showToast(res.message || 'No se pudo actualizar la empresa', 'info');
        }
      } catch (err) {
        showToast('Error al conectar con el servidor', 'info');
      }
    }

    function cerrarVerificacion() {
      document.getElementById('modalVerificacion').classList.remove('tm-modal--open');
    }

    document.getElementById('formVerificacion').addEventListener('submit', async event => {
      event.preventDefault();
      const form = event.currentTarget;
      event.submitter.disabled = true;
      try {
        await cambiarEstadoEmpresa(Number(form.dataset.empresa), {
          estado_verificacion: 'verificada',
          observacion_verificacion: form.elements.observacion_verificacion.value
        });
      } finally {
        event.submitter.disabled = false;
      }
    });

    function inspeccionarEmpresa(idEmpresa) {
      const emp = empresasCache.find(e => Number(e.id_empresa) === Number(idEmpresa));
      if (!emp) return;

      const iniciales = (emp.razon_social || 'EM').split(' ').filter(Boolean).map(p => p[0]).slice(0, 2).join('').toUpperCase();
      document.getElementById('inspModalTitle').textContent = 'Ficha de Empresa';
      document.getElementById('inspSubId').textContent = `EMP-${emp.id_empresa} • RUC ${emp.ruc}`;
      document.getElementById('inspAvatar').textContent = iniciales;
      document.getElementById('inspName').textContent = emp.razon_social;
      document.getElementById('inspEmail').textContent = emp.email;
      document.getElementById('inspBadgeTipo').textContent = 'Empresa';
      document.getElementById('inspBadgeEstado').innerHTML = badgeEstadoEmpresa(emp.estado_verificacion)
        + (Number(emp.suspendida) ? ' · Suspendida' : ' · Habilitada');
      document.getElementById('inspVerificacion').hidden = false;
      document.getElementById('inspVerificacionVal').textContent = [
        emp.observacion_verificacion, emp.fecha_verificacion && emp.fecha_verificacion + ' UTC', emp.verificador
      ].filter(Boolean).join(' · ') || 'Sin revisión registrada.';
      document.getElementById('inspField1Label').textContent = 'RUC / Sector';
      document.getElementById('inspField1Val').textContent = `${emp.ruc} • ${emp.sector_industrial || 'General'}`;
      document.getElementById('inspField2Label').textContent = 'Ubicación / Registro';
      document.getElementById('inspField2Val').textContent = `${emp.ubicacion_sede || '-'} (${emp.created_at || '-'})`;

      document.getElementById('inspExtraLabel').textContent = `Reclutadores Asociados (${(emp.reclutadores || []).length})`;
      if (emp.reclutadores && emp.reclutadores.length > 0) {
        document.getElementById('inspExtraVal').innerHTML = emp.reclutadores.map(r =>
          `<div style="padding: 4px 0; border-bottom: 1px solid var(--color-neutral-200);"><strong>${escapeHtml(r.nombre_completo)}</strong> (${escapeHtml(r.cargo_empresa)}) — ${escapeHtml(r.email)} [${escapeHtml(r.estado)}]</div>`
        ).join('');
      } else {
        document.getElementById('inspExtraVal').textContent = 'Esta empresa aún no tiene reclutadores vinculados.';
      }

      document.getElementById('modalInspeccionar').classList.add('tm-modal--open');
    }

    // soporte puntual de cuentas
    async function buscarCuentaSoporte(e) {
      if (e) e.preventDefault();
      const q = (document.getElementById('soporteSearchInput').value || '').trim();
      if (!q) {
        showToast('Ingresa un correo electrónico o documento para buscar', 'info');
        return;
      }
      await ejecutarBusquedaCuentas(q, false);
    }

    async function verCuentasSuspendidas() {
      document.getElementById('soporteSearchInput').value = '';
      await ejecutarBusquedaCuentas('', true);
    }

    async function ejecutarBusquedaCuentas(q, soloSuspendidas) {
      try {
        const res = await ApiClient.buscarCuentasAdmin(q, soloSuspendidas);
        if (res && res.success && Array.isArray(res.data)) {
          cuentasCache = res.data;
          renderCuentasSoporte(cuentasCache);
          return;
        }
      } catch (err) {
        showToast('Error al consultar cuentas en el servidor', 'info');
      }
    }

    function renderCuentasSoporte(lista) {
      const empty = document.getElementById('soporteEmptyState');
      const wrap = document.getElementById('soporteTableWrapper');
      const tbody = document.getElementById('soporteTableBody');

      if (!lista || lista.length === 0) {
        empty.style.display = 'block';
        empty.innerHTML = '<p style="margin: 0; font-weight: 700; color: var(--color-neutral-800);">Sin coincidencias</p><p style="margin: 6px 0 0; font-size: var(--text-body-sm);">No se encontró ninguna cuenta con ese criterio de búsqueda.</p>';
        wrap.style.display = 'none';
        return;
      }

      empty.style.display = 'none';
      wrap.style.display = 'block';

      tbody.innerHTML = lista.map((u) => {
        const iniciales = (u.nombre_completo || u.email || 'US').split(' ').filter(Boolean).map(p => p[0]).slice(0, 2).join('').toUpperCase();
        const esInactivo = u.estado === 'inactivo';
        const estadoBadge = esInactivo
          ? '<span class="tm-badge tm-badge--error" style="font-weight: 700;">Suspendida</span>'
          : (u.estado === 'pendiente'
              ? '<span class="tm-badge tm-badge--warning" style="font-weight: 700;">Pendiente</span>'
              : '<span class="tm-badge tm-badge--success" style="font-weight: 700;">Activa</span>');

        const btnAccion = esInactivo
          ? `<button class="tm-btn tm-btn--secondary tm-btn--sm" style="color: #2E7D32; border-color: #A5D6A7; background-color: #F1F8E9;" onclick="cambiarEstadoCuenta(${u.id_usuario}, 'activo')">Reactivar</button>`
          : `<button class="tm-btn tm-btn--secondary tm-btn--sm" onclick="cambiarEstadoCuenta(${u.id_usuario}, 'inactivo')">Suspender</button>`;

        return `
          <tr>
            <td>
              <div class="tm-feed-event-cell">
                <div class="tm-feed-avatar" style="background: ${esInactivo ? '#C62828' : 'linear-gradient(135deg, #1A1A2E, #2D2D44)'};">${escapeHtml(iniciales)}</div>
                <div>
                  <strong style="color: var(--color-neutral-900);">${escapeHtml(u.nombre_completo || 'Sin nombre')}</strong>
                  <p style="margin: 0; font-size: 11px; color: var(--color-neutral-500);">${escapeHtml(u.detalle_perfil || 'Cuenta registrada')}</p>
                </div>
              </div>
            </td>
            <td>${escapeHtml(u.email)}</td>
            <td><span class="tm-badge tm-badge--info" style="font-weight: 700;">${escapeHtml(u.rol_nombre)}</span></td>
            <td>${escapeHtml(u.documento || '—')}</td>
            <td>${estadoBadge}</td>
            <td style="text-align: right;">
              <div style="display: inline-flex; gap: 6px;">
                ${btnAccion}
                <button class="tm-btn tm-btn--primary tm-btn--sm" onclick="inspeccionarCuenta(${u.id_usuario})">Inspeccionar</button>
              </div>
            </td>
          </tr>
        `;
      }).join('');
    }

    async function cambiarEstadoCuenta(idUsuario, nuevoEstado) {
      try {
        const res = await ApiClient.toggleEstadoCuentaAdmin(idUsuario, nuevoEstado);
        if (res && res.success) {
          showToast(nuevoEstado === 'inactivo' ? 'Cuenta suspendida correctamente' : 'Cuenta reactivada correctamente', 'success');
          const q = (document.getElementById('soporteSearchInput').value || '').trim();
          await ejecutarBusquedaCuentas(q, q === '');
          await cargarEmpresas();
        } else {
          showToast(res.message || 'No se pudo actualizar la cuenta', 'info');
        }
      } catch (err) {
        showToast('Error al actualizar estado de cuenta', 'info');
      }
    }

    function inspeccionarCuenta(idUsuario) {
      document.getElementById('inspVerificacion').hidden = true;
      const u = cuentasCache.find(item => Number(item.id_usuario) === Number(idUsuario));
      if (!u) return;

      const iniciales = (u.nombre_completo || u.email || 'US').split(' ').filter(Boolean).map(p => p[0]).slice(0, 2).join('').toUpperCase();
      document.getElementById('inspModalTitle').textContent = 'Ficha de Cuenta';
      document.getElementById('inspSubId').textContent = `USR-${u.id_usuario}`;
      document.getElementById('inspAvatar').textContent = iniciales;
      document.getElementById('inspName').textContent = u.nombre_completo || 'Sin nombre';
      document.getElementById('inspEmail').textContent = u.email;
      document.getElementById('inspBadgeTipo').textContent = u.rol_nombre;
      document.getElementById('inspBadgeEstado').textContent = u.estado;
      document.getElementById('inspField1Label').textContent = 'Documento / Teléfono';
      document.getElementById('inspField1Val').textContent = `${u.documento || 'No registrado'} • ${u.telefono || 'Sin teléfono'}`;
      document.getElementById('inspField2Label').textContent = 'Fecha de Alta';
      document.getElementById('inspField2Val').textContent = u.created_at || '-';
      document.getElementById('inspExtraLabel').textContent = 'Perfil Asociado';
      document.getElementById('inspExtraVal').textContent = u.detalle_perfil || 'Sin detalle adicional';

      document.getElementById('modalInspeccionar').classList.add('tm-modal--open');
    }

    function cerrarModalInspeccionar() {
      document.getElementById('modalInspeccionar').classList.remove('tm-modal--open');
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        cerrarModalInspeccionar();
      }
    });

    document.addEventListener('DOMContentLoaded', () => {
      cargarEmpresas();
      if (window.location.hash === '#soporte') {
        cambiarTab('soporte');
      }
    });
  </script>
</body>
</html>
