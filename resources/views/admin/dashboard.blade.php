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
  <title>Panel de Administración | TalentMatch AI</title>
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
        <a href="{{ url('/admin/dashboard') }}" class="tm-sidebar__item tm-sidebar__item--active">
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
        <h1 class="tm-navbar__title">Panel de Administración</h1>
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
              <a href="{{ url('/admin/usuarios') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                Empresas y Cuentas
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
            <h2 class="tm-admin-hero__title">Panel de Control Global</h2>
            <p class="tm-admin-hero__subtitle">
              Supervisión de verificación de empresas, salud de cuentas, curación de catálogos y auditoría de seguridad en tiempo real.
            </p>
          </div>

          <div style="display: flex; align-items: center; gap: var(--space-3); flex-wrap: wrap;">
            <button type="button" class="tm-btn tm-btn--secondary tm-btn--sm" onclick="recargarDashboard(this)" title="Actualizar métricas">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/>
              </svg>
              Actualizar
            </button>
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
                <span class="tm-badge tm-badge--warning" id="kpiBadgeEmpresas" style="font-size: 11px; font-weight: 700;">—</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiValEmpresas">—</p>
              <p class="tm-kpi-card__label">Empresas Registradas</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span id="kpiSubEmpresas">—</span>
              <a href="{{ url('/admin/usuarios') }}" style="color: var(--color-primary-700); font-weight: 700; text-decoration: none;">Revisar</a>
            </div>
          </div>

          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--success">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                  </svg>
                </div>
                <span class="tm-badge tm-badge--success" id="kpiBadgeActivos" style="font-size: 11px; font-weight: 700;">Operativas</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiValActivos">—</p>
              <p class="tm-kpi-card__label">Cuentas Activas en Plataforma</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span id="kpiSubActivos" style="color: var(--color-neutral-600);">—</span>
              <a href="{{ url('/admin/usuarios') }}#soporte" style="color: var(--color-primary-700); font-weight: 700; text-decoration: none;">Soporte</a>
            </div>
          </div>

          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--info">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
                  </svg>
                </div>
                <span class="tm-badge tm-badge--info" id="kpiBadgeOfertas" style="font-size: 11px; font-weight: 700;">En curso</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiValOfertas">—</p>
              <p class="tm-kpi-card__label">Ofertas Laborales Activas</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span id="kpiSubOfertas">—</span>
              <span id="kpiPostCount" style="color: var(--color-primary-700); font-weight: 600;">—</span>
            </div>
          </div>

          <div class="tm-kpi-card">
            <div>
              <div class="tm-kpi-card__header">
                <div class="tm-kpi-card__icon tm-kpi-card__icon--warning">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                  </svg>
                </div>
                <span class="tm-badge tm-badge--warning" id="kpiBadgeCatalogos" style="font-size: 11px; font-weight: 700;">Por curar</span>
              </div>
              <p class="tm-kpi-card__value" id="kpiValCatalogos">—</p>
              <p class="tm-kpi-card__label">Términos de Catálogo Pendientes</p>
            </div>
            <div class="tm-kpi-card__footer">
              <span id="kpiSubSeguridad">—</span>
              <a href="{{ url('/admin/catalogos') }}" style="color: var(--color-primary-700); font-weight: 700; text-decoration: none;">Curar</a>
            </div>
          </div>
        </section>

        <section class="tm-admin-grid-2col">
          <div class="tm-chart-card" style="display: flex; flex-direction: column; justify-content: space-between; gap: var(--space-5);">
            <div>
              <h3 class="tm-chart-card__title">Estado Operativo de Módulos</h3>
              <p class="tm-chart-card__subtitle">Indicadores calculados directamente con los registros actuales en base de datos</p>
            </div>

            <div style="display: flex; flex-direction: column; gap: var(--space-5);">
              <div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 6px;">
                  <span style="font-size: var(--text-body-sm); font-weight: 700; color: var(--color-neutral-800);">Verificación de Empresas (RUC)</span>
                  <span id="opEmpResumen" style="font-size: var(--text-caption); font-weight: 700; color: var(--color-neutral-600);">0 de 0 verificadas</span>
                </div>
                <div style="height: 10px; background: var(--color-neutral-200); border-radius: var(--radius-full); overflow: hidden;">
                  <div id="opEmpBar" style="height: 100%; width: 0%; background: #2E7D32; transition: width 0.3s ease;"></div>
                </div>
              </div>

              <div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 6px;">
                  <span style="font-size: var(--text-body-sm); font-weight: 700; color: var(--color-neutral-800);">Salud de Cuentas Activas</span>
                  <span id="opUsrResumen" style="font-size: var(--text-caption); font-weight: 700; color: var(--color-neutral-600);">0 de 0 activas</span>
                </div>
                <div style="height: 10px; background: var(--color-neutral-200); border-radius: var(--radius-full); overflow: hidden;">
                  <div id="opUsrBar" style="height: 100%; width: 0%; background: var(--color-primary-700); transition: width 0.3s ease;"></div>
                </div>
              </div>

              <div>
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 6px;">
                  <span style="font-size: var(--text-body-sm); font-weight: 700; color: var(--color-neutral-800);">Ofertas Vigentes</span>
                  <span id="opOfResumen" style="font-size: var(--text-caption); font-weight: 700; color: var(--color-neutral-600);">0 activas de 0 publicadas</span>
                </div>
                <div style="height: 10px; background: var(--color-neutral-200); border-radius: var(--radius-full); overflow: hidden;">
                  <div id="opOfBar" style="height: 100%; width: 0%; background: #1976D2; transition: width 0.3s ease;"></div>
                </div>
              </div>
            </div>

            <div style="display: flex; gap: var(--space-3); flex-wrap: wrap; padding-top: var(--space-4); border-top: 1px solid var(--color-neutral-200);">
              <a href="{{ url('/admin/usuarios') }}" class="tm-btn tm-btn--secondary tm-btn--sm">Verificar empresas</a>
              <a href="{{ url('/admin/catalogos') }}" class="tm-btn tm-btn--secondary tm-btn--sm">Curar catálogos</a>
              <a href="{{ url('/admin/parametros') }}" class="tm-btn tm-btn--secondary tm-btn--sm">Ajustar parámetros</a>
            </div>
          </div>

          <div class="tm-chart-card">
            <h3 class="tm-chart-card__title">Distribución del Ecosistema</h3>
            <p class="tm-chart-card__subtitle" id="ecoSubtitle">Desglose de cuentas registradas por tipo de perfil</p>

            <div class="tm-segment-bar">
              <div class="tm-segment-bar__slice" id="barPostulantes" style="width: 34%; background: var(--color-primary-700);" title="Postulantes"></div>
              <div class="tm-segment-bar__slice" id="barEmpresas" style="width: 33%; background: #2196F3;" title="Empresas"></div>
              <div class="tm-segment-bar__slice" id="barReclutadores" style="width: 33%; background: #F57F17;" title="Reclutadores"></div>
            </div>

            <div class="tm-ecosystem-list">
              <div class="tm-ecosystem-item">
                <div class="tm-ecosystem-item__info">
                  <span class="tm-ecosystem-item__dot" style="background: var(--color-primary-700);"></span>
                  <p class="tm-ecosystem-item__name">Postulantes</p>
                </div>
                <div class="tm-ecosystem-item__values">
                  <span class="tm-ecosystem-item__count" id="ecoCountPost">2</span>
                  <span class="tm-ecosystem-item__percent" id="ecoPctPost">(28.6%)</span>
                </div>
              </div>

              <div class="tm-ecosystem-item">
                <div class="tm-ecosystem-item__info">
                  <span class="tm-ecosystem-item__dot" style="background: #2196F3;"></span>
                  <p class="tm-ecosystem-item__name">Empresas Contratantes</p>
                </div>
                <div class="tm-ecosystem-item__values">
                  <span class="tm-ecosystem-item__count" id="ecoCountEmp">3</span>
                  <span class="tm-ecosystem-item__percent" id="ecoPctEmp">(42.8%)</span>
                </div>
              </div>

              <div class="tm-ecosystem-item">
                <div class="tm-ecosystem-item__info">
                  <span class="tm-ecosystem-item__dot" style="background: #F57F17;"></span>
                  <p class="tm-ecosystem-item__name">Reclutadores</p>
                </div>
                <div class="tm-ecosystem-item__values">
                  <span class="tm-ecosystem-item__count" id="ecoCountRec">2</span>
                  <span class="tm-ecosystem-item__percent" id="ecoPctRec">(28.6%)</span>
                </div>
              </div>
            </div>

            <div class="tm-health-card">
              <div class="tm-health-row">
                <span style="font-size: var(--text-caption); font-weight: 600; color: var(--color-neutral-700);">Base de Datos MySQL</span>
                <span class="tm-health-indicator" id="healthDbLabel">
                  <span class="tm-health-dot"></span>
                  Conectado Laravel
                </span>
              </div>
              <div class="tm-health-row">
                <span style="font-size: var(--text-caption); font-weight: 600; color: var(--color-neutral-700);">Afinidad promedio vigente</span>
                <span id="healthMatchAvg" style="font-size: var(--text-caption); font-weight: 700; color: var(--color-neutral-800);">—</span>
              </div>
              <div class="tm-health-row">
                <span style="font-size: var(--text-caption); font-weight: 600; color: var(--color-neutral-700);">Evaluaciones IA (trazas)</span>
                <span id="healthIaTotal" style="font-size: var(--text-caption); font-weight: 700; color: var(--color-neutral-800);">—</span>
              </div>
              <div class="tm-health-row">
                <span style="font-size: var(--text-caption); font-weight: 600; color: var(--color-neutral-700);">Latencia promedio IA</span>
                <span id="healthIaLatencia" style="font-size: var(--text-caption); font-weight: 700; color: var(--color-neutral-800);">—</span>
              </div>
              <div class="tm-health-row">
                <span style="font-size: var(--text-caption); font-weight: 600; color: var(--color-neutral-700);">Tasa de fallback IA</span>
                <span id="healthIaFallback" style="font-size: var(--text-caption); font-weight: 700; color: #2E7D32;">—</span>
              </div>
              <div class="tm-health-row">
                <span style="font-size: var(--text-caption); font-weight: 600; color: var(--color-neutral-700);">Auditoría de Accesos</span>
                <span id="healthAuditStatus" style="font-size: var(--text-caption); font-weight: 700; color: #2E7D32;">Activa</span>
              </div>
            </div>
          </div>
        </section>

        <section class="tm-feed-card">
          <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: var(--space-3); margin-bottom: var(--space-4);">
            <div>
              <h3 class="tm-chart-card__title">Actividad y Auditoría del Sistema</h3>
              <p class="tm-chart-card__subtitle">Registro de verificación de empresas, soporte de cuentas, curación de catálogos, parámetros e inicios de sesión</p>
            </div>
            <div class="tm-feed-filters" id="feedFilterBar">
              <button type="button" class="tm-feed-filter-btn tm-feed-filter-btn--active" onclick="filterFeed(this, 'all')">Todos</button>
              <button type="button" class="tm-feed-filter-btn" onclick="filterFeed(this, 'empresa')">Empresas</button>
              <button type="button" class="tm-feed-filter-btn" onclick="filterFeed(this, 'cuenta')">Cuentas</button>
              <button type="button" class="tm-feed-filter-btn" onclick="filterFeed(this, 'catalogo')">Catálogos</button>
              <button type="button" class="tm-feed-filter-btn" onclick="filterFeed(this, 'parametro')">Parámetros</button>
              <button type="button" class="tm-feed-filter-btn" onclick="filterFeed(this, 'seguridad')">Seguridad</button>
            </div>
          </div>

          <div style="overflow-x: auto;">
            <table class="tm-feed-table">
              <thead>
                <tr>
                  <th>Tipo</th>
                  <th>Actor / Entidad</th>
                  <th>Detalle del Evento</th>
                  <th>Timestamp</th>
                  <th style="text-align: right;">Auditoría</th>
                </tr>
              </thead>
              <tbody id="feedTableBody">
                <tr>
                  <td colspan="5" style="text-align: center; padding: 28px; color: var(--color-neutral-500);">Cargando registros de auditoría desde MySQL...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

      </div>
    </main>

  </div>

  <div class="tm-modal" id="modalInspeccion" role="dialog" aria-modal="true">
    <div class="tm-modal__overlay" onclick="cerrarModalInspeccion()"></div>
    <div class="tm-modal__dialog" style="max-width: 540px;">
      <div class="tm-modal__header">
        <div>
          <h3 class="tm-modal__title" id="modalInspTitle">Detalle del Evento</h3>
          <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 2px 0 0;" id="modalInspId">EVT-0</p>
        </div>
        <button class="tm-modal__close" onclick="cerrarModalInspeccion()" aria-label="Cerrar modal">&times;</button>
      </div>

      <div class="tm-modal__body">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-3); margin-bottom: var(--space-4);">
          <div style="background: var(--color-neutral-50); padding: var(--space-3); border-radius: var(--radius-md); border: 1px solid var(--color-neutral-200);">
            <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 0 0 2px 0; font-weight: 700;">Acción</p>
            <p style="font-size: var(--text-body-sm); color: var(--color-neutral-900); margin: 0; font-weight: 600;" id="inspJsonCat">-</p>
          </div>
          <div style="background: var(--color-neutral-50); padding: var(--space-3); border-radius: var(--radius-md); border: 1px solid var(--color-neutral-200);">
            <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 0 0 2px 0; font-weight: 700;">Resultado</p>
            <p style="font-size: var(--text-body-sm); color: var(--color-neutral-900); margin: 0; font-weight: 600;" id="inspJsonStatus">-</p>
          </div>
          <div style="background: var(--color-neutral-50); padding: var(--space-3); border-radius: var(--radius-md); border: 1px solid var(--color-neutral-200);">
            <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 0 0 2px 0; font-weight: 700;">Actor</p>
            <p style="font-size: var(--text-body-sm); color: var(--color-neutral-900); margin: 0; font-weight: 600;" id="inspJsonActor">-</p>
          </div>
          <div style="background: var(--color-neutral-50); padding: var(--space-3); border-radius: var(--radius-md); border: 1px solid var(--color-neutral-200);">
            <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 0 0 2px 0; font-weight: 700;">IP de Origen</p>
            <p style="font-size: var(--text-body-sm); color: var(--color-neutral-900); margin: 0; font-weight: 600;" id="inspJsonIp">-</p>
          </div>
        </div>

        <div style="background: var(--color-neutral-50); padding: var(--space-4); border-radius: var(--radius-md); border: 1px solid var(--color-neutral-200); margin-bottom: var(--space-3);">
          <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 0 0 4px 0; font-weight: 700;">Entidad / Destino</p>
          <p style="font-size: var(--text-body-sm); color: var(--color-neutral-900); margin: 0 0 10px 0; font-weight: 600;" id="inspJsonEndpoint">-</p>
          <p style="font-size: var(--text-caption); color: var(--color-neutral-500); margin: 0 0 4px 0; font-weight: 700;">Detalle</p>
          <p style="font-size: var(--text-body-sm); color: var(--color-neutral-800); margin: 0;" id="inspJsonDetail">-</p>
        </div>
        <span id="inspJsonId" style="display: none;"></span>
      </div>

      <div class="tm-modal__footer">
        <button type="button" class="tm-btn tm-btn--secondary" onclick="copiarLog()">Copiar JSON</button>
        <button type="button" class="tm-btn tm-btn--primary" onclick="cerrarModalInspeccion()">Cerrar</button>
      </div>
    </div>
  </div>

  <div id="tmToast" style="position: fixed; bottom: 24px; right: 24px; background: var(--color-neutral-900); color: var(--color-white); padding: 12px 20px; border-radius: var(--radius-md); box-shadow: var(--shadow-lg); font-size: var(--text-body-sm); display: flex; align-items: center; gap: 10px; z-index: 1000; transform: translateY(100px); opacity: 0; transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
    <span id="toastIcon">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
    </span>
    <span id="toastMessage">Acción completada</span>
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
        if (type === 'info') {
          toastIcon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>';
        } else {
          toastIcon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
        }
        toast.style.transform = 'translateY(0)';
        toast.style.opacity = '1';
        setTimeout(() => {
          toast.style.transform = 'translateY(100px)';
          toast.style.opacity = '0';
        }, 3200);
      }
    }

    let eventosAuditoria = [];
    let categoriaActiva = 'all';

    function badgePorCategoria(cat, resultado) {
      if (resultado === 'DENEGADO') return 'tm-badge--error';
      if (cat === 'empresa') return 'tm-badge--primary';
      if (cat === 'cuenta') return 'tm-badge--warning';
      if (cat === 'catalogo') return 'tm-badge--info';
      if (cat === 'parametro') return 'tm-badge--success';
      return 'tm-badge--error';
    }

    function colorAvatarPorCategoria(cat, resultado) {
      if (resultado === 'DENEGADO') return '#C62828';
      if (cat === 'empresa') return 'linear-gradient(135deg, #1A1A2E, #2D2D44)';
      if (cat === 'cuenta') return 'linear-gradient(135deg, #F57F17, #FFA000)';
      if (cat === 'catalogo') return 'linear-gradient(135deg, #4A148C, #7B1FA2)';
      if (cat === 'parametro') return 'linear-gradient(135deg, #0D47A1, #1976D2)';
      return 'linear-gradient(135deg, #2E7D32, #43A047)';
    }

    function renderizarEventos() {
      const tbody = document.getElementById('feedTableBody');
      if (!tbody) return;

      const filtrados = categoriaActiva === 'all'
        ? eventosAuditoria
        : eventosAuditoria.filter(ev => ev.categoria === categoriaActiva);

      if (filtrados.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; padding: 28px; color: var(--color-neutral-500);">No hay eventos registrados para esta categoría.</td></tr>';
        return;
      }

      tbody.innerHTML = filtrados.map((ev, idx) => {
        const iniciales = (ev.actor_nombre || 'SY').split(' ').filter(Boolean).map(p => p[0]).slice(0, 2).join('').toUpperCase() || 'SY';
        const badgeCls = badgePorCategoria(ev.categoria, ev.resultado);
        const bgAvatar = colorAvatarPorCategoria(ev.categoria, ev.resultado);

        return `
          <tr data-category="${escapeHtml(ev.categoria)}">
            <td>
              <span class="tm-badge ${badgeCls}" style="font-weight: 700; font-size: 11px;">${escapeHtml(ev.accion)}</span>
            </td>
            <td>
              <div class="tm-feed-event-cell">
                <div class="tm-feed-avatar" style="background: ${bgAvatar};">${escapeHtml(iniciales)}</div>
                <div>
                  <strong style="color: var(--color-neutral-900);">${escapeHtml(ev.actor_nombre)}</strong>
                  <p style="margin: 0; font-size: 11px; color: var(--color-neutral-500);">${escapeHtml(ev.entidad_objetivo || ev.categoria)}</p>
                </div>
              </div>
            </td>
            <td>${escapeHtml(ev.detalle)}</td>
            <td style="color: var(--color-neutral-500); white-space: nowrap;">${escapeHtml(ev.created_at)}</td>
            <td style="text-align: right;">
              <button class="tm-btn tm-btn--secondary tm-btn--sm" onclick="inspeccionarEventoIndice(${idx})">
                Inspeccionar
              </button>
            </td>
          </tr>
        `;
      }).join('');
    }

    async function cargarDashboardBD(notificar = false) {
      try {
        if (typeof ApiClient === 'undefined') return;
        const res = await ApiClient.getAdminDashboard('all');
        if (!res || !res.success || !res.data) return;

        const { kpis, ia_resumen: iaResumen, distribucion, eventos } = res.data;

        document.getElementById('kpiValEmpresas').textContent = kpis.empresas_total;
        document.getElementById('kpiBadgeEmpresas').textContent = `${kpis.empresas_pendientes} pendiente${kpis.empresas_pendientes === 1 ? '' : 's'} RUC`;
        document.getElementById('kpiSubEmpresas').textContent = `${kpis.empresas_verificadas} verificadas • ${kpis.empresas_pendientes} pendientes • ${kpis.empresas_suspendidas} suspendidas`;

        document.getElementById('kpiValActivos').textContent = kpis.usuarios_activos;
        document.getElementById('kpiSubActivos').textContent = `${kpis.usuarios_suspendidos} suspendidas • ${kpis.usuarios_total} totales`;

        document.getElementById('kpiValOfertas').textContent = kpis.ofertas_activas;
        document.getElementById('kpiSubOfertas').textContent = `${kpis.ofertas_total} publicadas • ${kpis.ofertas_cerradas} cerradas`;
        document.getElementById('kpiPostCount').textContent = `${kpis.postulaciones_total} postulaciones`;

        document.getElementById('kpiValCatalogos').textContent = kpis.catalogos_pendientes;
        document.getElementById('kpiSubSeguridad').textContent = `${kpis.login_fallidos} accesos fallidos registrados`;
        document.getElementById('healthMatchAvg').textContent = `${kpis.match_promedio || 0}%`;

        const iaEval = iaResumen?.evaluaciones_ia ?? kpis.ia_evaluaciones_total ?? 0;
        const iaLat = iaResumen?.latencia_promedio_ms ?? kpis.ia_latencia_promedio_ms ?? 0;
        const iaFb = iaResumen?.tasa_fallback ?? kpis.ia_tasa_fallback ?? 0;
        document.getElementById('healthIaTotal').textContent = `${iaEval}`;
        document.getElementById('healthIaLatencia').textContent = iaEval > 0 ? `${iaLat} ms` : 'Sin trazas';
        const fbEl = document.getElementById('healthIaFallback');
        fbEl.textContent = iaEval > 0 ? `${iaFb}%` : '0%';
        fbEl.style.color = iaFb > 20 ? '#C62828' : '#2E7D32';

        // actualizar barras operativas reales
        const empPct = kpis.empresas_total > 0 ? Math.round((kpis.empresas_verificadas / kpis.empresas_total) * 100) : 0;
        const usrPct = kpis.usuarios_total > 0 ? Math.round((kpis.usuarios_activos / kpis.usuarios_total) * 100) : 0;
        const ofPct = kpis.ofertas_total > 0 ? Math.round((kpis.ofertas_activas / kpis.ofertas_total) * 100) : 0;

        document.getElementById('opEmpResumen').textContent = `${kpis.empresas_verificadas} de ${kpis.empresas_total} verificadas (${empPct}%)`;
        document.getElementById('opEmpBar').style.width = `${empPct}%`;
        document.getElementById('opUsrResumen').textContent = `${kpis.usuarios_activos} de ${kpis.usuarios_total} activas (${usrPct}%)`;
        document.getElementById('opUsrBar').style.width = `${usrPct}%`;
        document.getElementById('opOfResumen').textContent = `${kpis.ofertas_activas} activas de ${kpis.ofertas_total} publicadas (${ofPct}%)`;
        document.getElementById('opOfBar').style.width = `${ofPct}%`;

        // distribucion del ecosistema
        const totalRoles = (distribucion.postulante || 0) + (distribucion.empresa || 0) + (distribucion.reclutador || 0);
        const pct = (val) => totalRoles > 0 ? ((val / totalRoles) * 100).toFixed(1) : '0.0';

        document.getElementById('ecoSubtitle').textContent = `Desglose de ${totalRoles} cuentas de negocio registradas`;
        document.getElementById('ecoCountPost').textContent = distribucion.postulante || 0;
        document.getElementById('ecoPctPost').textContent = `(${pct(distribucion.postulante || 0)}%)`;
        document.getElementById('barPostulantes').style.width = `${pct(distribucion.postulante || 0)}%`;

        document.getElementById('ecoCountEmp').textContent = distribucion.empresa || 0;
        document.getElementById('ecoPctEmp').textContent = `(${pct(distribucion.empresa || 0)}%)`;
        document.getElementById('barEmpresas').style.width = `${pct(distribucion.empresa || 0)}%`;

        document.getElementById('ecoCountRec').textContent = distribucion.reclutador || 0;
        document.getElementById('ecoPctRec').textContent = `(${pct(distribucion.reclutador || 0)}%)`;
        document.getElementById('barReclutadores').style.width = `${pct(distribucion.reclutador || 0)}%`;

        eventosAuditoria = Array.isArray(eventos) ? eventos : [];
        renderizarEventos();

        if (notificar) {
          showToast('Métricas y auditoría sincronizadas desde MySQL', 'success');
        }
      } catch (err) {
        console.warn('backend offline en dashboard admin:', err);
      }
    }

    async function recargarDashboard(btn) {
      if (btn) btn.disabled = true;
      await cargarDashboardBD(true);
      if (btn) btn.disabled = false;
    }

    function filterFeed(btn, category) {
      document.querySelectorAll('.tm-feed-filter-btn').forEach(b => b.classList.remove('tm-feed-filter-btn--active'));
      btn.classList.add('tm-feed-filter-btn--active');
      categoriaActiva = category;
      if (eventosAuditoria.length > 0) {
        renderizarEventos();
      } else {
        document.querySelectorAll('#feedTableBody tr').forEach(row => {
          row.style.display = (category === 'all' || row.dataset.category === category) ? '' : 'none';
        });
      }
    }

    const modalInspeccion = document.getElementById('modalInspeccion');

    function inspeccionarEventoIndice(idx) {
      const filtrados = categoriaActiva === 'all'
        ? eventosAuditoria
        : eventosAuditoria.filter(ev => ev.categoria === categoriaActiva);
      const ev = filtrados[idx];
      if (!ev) return;

      inspeccionarEvento(
        `EVT-${ev.id_evento}`,
        ev.accion,
        ev.actor_nombre,
        ev.detalle,
        ev.ip_origen || '127.0.0.1',
        ev.entidad_objetivo || ev.categoria,
        ev.resultado || 'OK'
      );
    }

    function inspeccionarEvento(id, cat, actor, detail, ip, endpoint, status) {
      document.getElementById('modalInspId').textContent = id;
      document.getElementById('inspJsonId').textContent = id;
      document.getElementById('inspJsonCat').textContent = cat;
      document.getElementById('inspJsonActor').textContent = actor;
      document.getElementById('inspJsonDetail').textContent = detail;
      document.getElementById('inspJsonIp').textContent = ip;
      document.getElementById('inspJsonEndpoint').textContent = endpoint;
      document.getElementById('inspJsonStatus').textContent = status;

      modalInspeccion.classList.add('tm-modal--open');
    }

    function cerrarModalInspeccion() {
      modalInspeccion.classList.remove('tm-modal--open');
    }

    function copiarLog() {
      const payload = {
        event_id: document.getElementById('inspJsonId').textContent,
        category: document.getElementById('inspJsonCat').textContent,
        actor: document.getElementById('inspJsonActor').textContent,
        detail: document.getElementById('inspJsonDetail').textContent,
        client_ip: document.getElementById('inspJsonIp').textContent,
        target: document.getElementById('inspJsonEndpoint').textContent,
        status: document.getElementById('inspJsonStatus').textContent
      };

      navigator.clipboard.writeText(JSON.stringify(payload, null, 2)).then(() => {
        showToast('JSON de auditoría copiado al portapapeles', 'success');
      }).catch(() => {
        showToast('Registro preparado para inspección', 'info');
      });
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && modalInspeccion.classList.contains('tm-modal--open')) {
        cerrarModalInspeccion();
      }
    });

    document.addEventListener('DOMContentLoaded', () => {
      cargarDashboardBD(false);
    });
  </script>
</body>
</html>
