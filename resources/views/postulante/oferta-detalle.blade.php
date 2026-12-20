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
  <title>Desarrollador Full Stack Senior | TalentMatch AI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Nunito:wght@400;500;600;700&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
  <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animations.css') }}">
  <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pages/postulante.css') }}">
</head>
<body class="tm-postulante-page">
  <div class="tm-dashboard-layout">

    <!-- Sidebar -->
    <aside class="tm-sidebar">
      <div class="tm-sidebar__header">
        <img src="{{ asset('assets/images/logo-black.png') }}" alt="TalentMatch AI" class="tm-sidebar__logo">
      </div>
      <nav class="tm-sidebar__nav">
        <a href="{{ url('/postulante/dashboard') }}" class="tm-sidebar__item tm-sidebar__item--active">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
          <span class="tm-sidebar__label">Mi Panel</span>
        </a>
        <a href="{{ url('/postulante/perfil') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <span class="tm-sidebar__label">Mi Perfil</span>
        </a>
        <a href="{{ url('/postulante/ofertas-disponibles') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <span class="tm-sidebar__label">Ofertas Disponibles</span>
        </a>
        <a href="{{ url('/postulante/aplicaciones') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
          <span class="tm-sidebar__label">Mis Aplicaciones</span>
        </a>
      </nav>
    </aside>

    <!-- Navbar -->
    <header class="tm-navbar">
      <div class="tm-navbar__left">
        <button class="tm-navbar__toggle" aria-label="Toggle sidebar">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <h1 class="tm-navbar__title">Detalle de Oferta</h1>
      </div>
      <div class="tm-navbar__right">
        <div class="tm-dropdown">
          <button class="tm-dropdown__toggle" id="profileDropdownBtn">
            <span class="tm-avatar tm-avatar--sm"></span>
            <span class="tm-navbar__username"></span>
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-neutral-500)"><polyline points="6 9 12 15 18 9"></polyline></svg>
          </button>
          
          <div class="tm-dropdown__menu" id="profileDropdownMenu">
            <div style="padding: var(--space-4); border-bottom: 1px solid var(--color-neutral-200);">
              <p style="font-weight: var(--font-weight-bold); color: var(--color-neutral-900);"></p>
              <p style="font-size: var(--text-body-sm); color: var(--color-neutral-600);">Postulante</p>
            </div>
            <div style="padding: var(--space-2);">
              <a href="{{ url('/postulante/perfil') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                Mi Perfil
              </a>
              <a href="{{ url('/postulante/perfil') }}#tabCV" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                CV y preferencias
              </a>
            </div>
            <div style="padding: var(--space-2); border-top: 1px solid var(--color-neutral-200);">
              <button type="button" data-logout class="tm-dropdown__item tm-dropdown__item--danger">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                Cerrar Sesión
              </button>
            </div>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="tm-main">
      <p id="postulanteAviso" class="tm-text-body" role="status" hidden></p>
      <div class="tm-oferta-detalle-container">

        <!-- Navegación de retorno -->
        <div>
          <a href="{{ url('/postulante/ofertas-disponibles') }}" style="color: var(--color-neutral-600); text-decoration: none; display: inline-flex; align-items: center; gap: 6px; font-size: var(--text-body-sm); font-weight: var(--font-weight-medium); transition: color var(--duration-fast);">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            Volver a Ofertas
          </a>
        </div>

        <!-- Banner / Hero Card de la Oferta -->
        <div class="tm-card" style="padding: var(--space-6);">
          <div class="tm-oferta-hero">
            <div class="tm-oferta-hero__main">
              <div class="tm-company-badge-avatar"><span id="offerLogo"></span></div>
              <div style="flex: 1;">
                <div style="display: flex; align-items: center; gap: var(--space-3); flex-wrap: wrap; margin-bottom: var(--space-2);">
                  <h1 class="tm-text-h2" style="margin: 0; color: var(--color-neutral-900);"><span id="offerTitle"></span></h1>
                  <span class="tm-badge tm-badge--success" style="font-weight: 700; font-size: 0.85rem; padding: 4px 10px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 4px;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <span id="offerMatch"></span>
                  </span>
                </div>
                <p style="font-size: 1.1rem; color: var(--color-neutral-700); font-weight: var(--font-weight-semibold); margin-bottom: var(--space-3);">
                  <span id="offerCompany"></span>
                </p>
                <div style="display: flex; gap: var(--space-5); flex-wrap: wrap; color: var(--color-neutral-600); font-size: var(--text-body-sm);">
                  <span style="display: flex; align-items: center; gap: 6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-primary-700);"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span id="offerUbicacion"></span>
                  </span>
                  <span style="display: flex; align-items: center; gap: 6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-primary-700);"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                    <span id="offerNivel"></span>
                  </span>
                  <span style="display: flex; align-items: center; gap: 6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-primary-700);"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span id="offerFecha"></span>
                  </span>
                  <span style="display: flex; align-items: center; gap: 6px; font-weight: var(--font-weight-bold); color: var(--color-neutral-900);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #16a34a;"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    <span id="offerSalario"></span>
                  </span>
                </div>
              </div>
            </div>

            <!-- Botones de Acción Hero -->
            <div style="display: flex; align-items: center; gap: var(--space-3); flex-wrap: wrap;">
              <button class="tm-btn tm-btn--secondary" id="btnGuardarOferta" onclick="toggleGuardarOferta(this)">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
                <span>Guardar</span>
              </button>
              <button class="tm-btn tm-btn--primary" onclick="abrirModalAplicar()" style="padding: 12px 24px; font-size: 1rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Aplicar Ahora</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Layout 2 Columnas -->
        <div class="tm-oferta-detalle__grid">

          <!-- Columna Principal (Izquierda) -->
          <div style="display: flex; flex-direction: column; gap: var(--space-6);">

            <!-- Sección: Análisis de Inteligencia Artificial (TalentMatch AI) -->
            <section class="tm-card" style="border: 1.5px solid #86efac; background: linear-gradient(180deg, #f0fdf4 0%, #ffffff 100%);">
              <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-4); flex-wrap: wrap; gap: var(--space-3);">
                <h2 class="tm-text-h3">Afinidad con tu perfil</h2>
                <p id="offerAnalisis"></p>
              </div>

            </section>

            <!-- Sección: Descripción del Puesto -->
            <section class="tm-card">
              <h2 class="tm-text-h3" style="margin-bottom: var(--space-4); color: var(--color-neutral-900);">Descripción del Puesto</h2>
              <div style="color: var(--color-neutral-700); font-size: 1rem; line-height: 1.7; display: flex; flex-direction: column; gap: var(--space-4);">
                <p id="offerDesc"></p>
              </div>
            </section>

            <!-- Sección: Responsabilidades Principales -->
            <section class="tm-card">
              <h2 class="tm-text-h3" style="margin-bottom: var(--space-4); color: var(--color-neutral-900);">Responsabilidades Principales</h2>
              <ul style="color: var(--color-neutral-700); font-size: 1rem; line-height: 1.8; padding-left: 20px; display: flex; flex-direction: column; gap: var(--space-2);" id="offerFunciones"></ul>
            </section>

            <!-- Sección: Requisitos del Perfil -->
            <section class="tm-card">
              <h2 class="tm-text-h3" style="margin-bottom: var(--space-4); color: var(--color-neutral-900);">Requisitos del Puesto</h2>
              
              <div style="margin-bottom: var(--space-4);">
                <h4 style="font-weight: 700; color: var(--color-neutral-800); margin-bottom: var(--space-2);">Requisitos Esenciales:</h4>
                <ul style="color: var(--color-neutral-700); font-size: 1rem; line-height: 1.8; padding-left: 20px; display: flex; flex-direction: column; gap: var(--space-2);" id="offerObligatorios"></ul>
              </div>

              <div>
                <h4 style="font-weight: 700; color: var(--color-neutral-800); margin-bottom: var(--space-2);">Habilidades Deseables:</h4>
                <ul style="color: var(--color-neutral-700); font-size: 1rem; line-height: 1.8; padding-left: 20px; display: flex; flex-direction: column; gap: var(--space-2);" id="offerOpcionales"></ul>
              </div>
            </section>

            <!-- Sección: Beneficios y Cultura -->
            <section class="tm-card">
              <h2 class="tm-text-h3" style="margin-bottom: var(--space-4); color: var(--color-neutral-900);">Beneficios & Compensación</h2>
              <div style="display: flex; flex-direction: column; gap: var(--space-2);" id="offerBeneficios"></div>
            </section>

          </div>

          <!-- Columna Lateral (Derecha) -->
          <div style="display: flex; flex-direction: column; gap: var(--space-6); position: sticky; top: calc(var(--navbar-height) + var(--space-6));">

            <!-- Ficha Resumen Rápido -->
            <div class="tm-card" style="padding: var(--space-6);">
              <h3 class="tm-text-h4" style="margin-bottom: var(--space-4); color: var(--color-neutral-900); padding-bottom: var(--space-3); border-bottom: 1px solid var(--color-neutral-200);">
                Resumen de la Vacante
              </h3>
              
              <div style="display: flex; flex-direction: column; gap: var(--space-4);">
                <div>
                  <span style="font-size: var(--text-caption); text-transform: uppercase; color: var(--color-neutral-500); font-weight: 700; letter-spacing: 0.5px;">Rango Salarial</span>
                  <p style="margin: 4px 0 0; font-size: 1.25rem; font-weight: 800; color: #15803d; font-family: var(--font-family-heading);">
                    <span id="resumenSalario"></span>
                  </p>
                  <span style="font-size: var(--text-caption); color: var(--color-neutral-500);">Rango divulgado por la empresa</span>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4); padding-top: var(--space-3); border-top: 1px solid var(--color-neutral-100);">
                  <div>
                    <span style="font-size: var(--text-caption); text-transform: uppercase; color: var(--color-neutral-500); font-weight: 700;">Modalidad</span>
                    <p style="margin: 2px 0 0; font-weight: 600; color: var(--color-neutral-800);"><span id="resumenModalidad"></span></p>
                  </div>
                  <div>
                    <span style="font-size: var(--text-caption); text-transform: uppercase; color: var(--color-neutral-500); font-weight: 700;">Área</span>
                    <p style="margin: 2px 0 0; font-weight: 600; color: var(--color-neutral-800);"><span id="resumenArea"></span></p>
                  </div>
                  <div>
                    <span style="font-size: var(--text-caption); text-transform: uppercase; color: var(--color-neutral-500); font-weight: 700;">Vencimiento</span>
                    <p style="margin: 2px 0 0; font-weight: 600; color: var(--color-neutral-800);"><span id="resumenVencimiento"></span></p>
                  </div>
                  <div>
                    <span style="font-size: var(--text-caption); text-transform: uppercase; color: var(--color-neutral-500); font-weight: 700;">Postulantes</span>
                    <p style="margin: 2px 0 0; font-weight: 600; color: var(--color-neutral-800);"><span id="resumenPostulantes"></span></p>
                  </div>
                </div>

                <div style="padding-top: var(--space-4); border-top: 1px solid var(--color-neutral-200); display: flex; flex-direction: column; gap: var(--space-3);">
                  <button class="tm-btn tm-btn--primary" style="width: 100%; justify-content: center; padding: 14px;" onclick="abrirModalAplicar()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    Postular a esta Oferta
                  </button>
                  <button class="tm-btn tm-btn--secondary" style="width: 100%; justify-content: center;" onclick="abrirModalCompartir()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                    Compartir Vacante
                  </button>
                </div>
              </div>
            </div>

            <!-- Sobre la Empresa -->
            <div class="tm-card" style="padding: var(--space-6);">
              <h3 class="tm-text-h4" style="margin-bottom: var(--space-3); color: var(--color-neutral-900);">
                Sobre la Empresa
              </h3>
              <p style="font-weight: 700; color: var(--color-neutral-800); margin-bottom: 4px;" id="empresaNombre"></p>
              <p style="font-size: var(--text-body-sm); color: var(--color-neutral-600); line-height: 1.5; margin-bottom: var(--space-4);">
                <span id="empresaSector"></span></p>
              <div style="display: flex; flex-direction: column; gap: var(--space-2); font-size: var(--text-body-sm); color: var(--color-neutral-600);">
                <div style="display: flex; align-items: center; gap: 8px;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>
                  <span id="empresaWeb"></span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                  <span id="empresaSede"></span>
                </div>
                <div style="display: flex; align-items: center; gap: 8px; color: #15803d; font-weight: 600;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                  <span id="empresaVerificacion"></span>
                </div>
              </div>
            </div>

          </div>

        </div>

      </div>
    </main>

  </div>

  <!-- Modal Interactivo: Aplicar Ahora -->
  <div class="tm-modal-overlay" id="modalAplicar">
    <div class="tm-modal">
      <div class="tm-modal__header">
        <div>
          <h3 class="tm-modal__title">Postular a la Vacante</h3>
          <p style="font-size: var(--text-body-sm); color: var(--color-neutral-500); margin: 2px 0 0;">
            <span id="applySubtitle"></span>
          </p>
        </div>
        <button class="tm-modal__close" onclick="cerrarModalAplicar()" aria-label="Cerrar modal">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
      </div>

      <div class="tm-modal__body" id="modalAplicarBody">
        <form method="post" id="formPostulacion" onsubmit="enviarPostulacion(event)" style="display: flex; flex-direction: column; gap: var(--space-4);">
          <p class="tm-text-body" data-modal-error role="status" hidden></p>
          
          <!-- CV Adjunto Activo -->
          <div style="background-color: var(--color-neutral-50); border: 1.5px solid var(--color-neutral-200); border-radius: var(--radius-lg); padding: var(--space-4);">
            <label class="tm-form__label" style="margin-bottom: var(--space-2); display: block;">Curriculum Vitae adjunto:</label>
            <div style="display: flex; align-items: center; justify-content: space-between; gap: var(--space-3); flex-wrap: wrap;">
              <div style="display: flex; align-items: center; gap: var(--space-3);">
                <div style="width: 42px; height: 42px; border-radius: var(--radius-md); background-color: var(--color-primary-50); color: var(--color-primary-700); display: flex; align-items: center; justify-content: center;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                </div>
                <div>
                  <p style="margin: 0; font-weight: 700; color: var(--color-neutral-900); font-size: 0.95rem;" id="modalCvNombre"></p>
                  <p style="margin: 2px 0 0; font-size: var(--text-caption); color: var(--color-neutral-500);" id="modalCvEstado"></p>
                </div>
              </div>
              <span class="tm-badge tm-badge--success" style="font-weight: 700;" id="modalCvBadge"></span>
            </div>
          </div>

          <!-- Pretensión Salarial -->
          <div class="tm-form__group">
            <label class="tm-form__label" for="pretensionSalarial">Pretensión Salarial Mensual</label>
            <input type="number" id="pretensionSalarial" class="tm-form__input" min="0" step="0.01">
          </div>

          <!-- Disponibilidad -->
                          <div class="tm-form__group"><label class="tm-form__label" for="moneda_pretension">Moneda de la pretensión</label><input id="moneda_pretension" name="moneda_pretension" type="text" class="tm-form__input" maxlength="3" placeholder="PEN"></div>
          <div class="tm-form__group">
            <label class="tm-form__label" for="disponibilidad">Disponibilidad para incorporarte:</label>
            <select id="disponibilidad" class="tm-form__input" required>
              <option value="inmediata" selected>Disponibilidad Inmediata</option>
              <option value="2semanas">En 2 semanas (Preaviso estándar)</option>
              <option value="1mes">En 1 mes</option>
            </select>
          </div>

          <!-- Carta de Presentación Opcional -->
          <div class="tm-form__group">
            <label class="tm-form__label" for="mensajePostulante">Mensaje para el equipo de selección (opcional):</label>
            <textarea id="mensajePostulante" class="tm-form__input" rows="3" style="height: auto; padding: var(--space-3);" placeholder="Cuéntale a la empresa por qué te emociona este rol y cómo tu experiencia aportará valor al equipo..."></textarea>
          </div>

          <div class="tm-modal__footer" style="padding-left: 0; padding-right: 0; padding-bottom: 0; background: transparent;">
            <button type="button" class="tm-btn tm-btn--secondary" onclick="cerrarModalAplicar()">Cancelar</button>
            <button type="submit" class="tm-btn tm-btn--primary" id="btnConfirmarPostulacion">
              Confirmar y Enviar Postulación
            </button>
          </div>
        </form>

        <!-- Estado de Éxito al Postular -->
        <div id="postulacionExitosa" style="display: none; text-align: center; padding: var(--space-6) var(--space-4);">
          <div style="width: 64px; height: 64px; border-radius: 50%; background-color: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; margin: 0 auto var(--space-4);">
            <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
          </div>
          <h3 class="tm-text-h3" style="color: var(--color-neutral-900); margin-bottom: var(--space-2);">¡Postulación Enviada con Éxito!</h3>
          <p style="color: var(--color-neutral-600); max-width: 440px; margin: 0 auto var(--space-6); line-height: 1.6;">
            Tu postulación y el CV enviado están disponibles en Mis Aplicaciones.
          </p>
          <div style="display: flex; justify-content: center; gap: var(--space-3);">
            <a href="{{ url('/postulante/dashboard') }}" class="tm-btn tm-btn--primary">Ir a Mi Panel</a>
            <button type="button" class="tm-btn tm-btn--secondary" onclick="cerrarModalAplicar()">Cerrar</button>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Modal Interactivo: Compartir Vacante -->
  <div class="tm-modal-overlay" id="modalCompartir">
    <div class="tm-modal" style="max-width: 520px;">
      <div class="tm-modal__header">
        <div>
          <h3 class="tm-modal__title">Compartir Vacante</h3>
          <p style="font-size: var(--text-body-sm); color: var(--color-neutral-500); margin: 2px 0 0;">
            <span id="shareSubtitle"></span>
          </p>
        </div>
        <button class="tm-modal__close" onclick="cerrarModalCompartir()" aria-label="Cerrar modal">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
      </div>

      <div class="tm-modal__body" style="display: flex; flex-direction: column; gap: var(--space-5);">
        
        <!-- Enlace Directo para Copiar -->
        <div>
          <label class="tm-form__label" style="margin-bottom: var(--space-2); display: block;">Enlace de la oferta:</label>
          <div style="display: flex; gap: var(--space-2);">
            <input type="text" id="shareUrlInput" class="tm-form__input" readonly style="background-color: var(--color-neutral-50); font-size: var(--text-body-sm);">
            <button type="button" class="tm-btn tm-btn--primary" id="btnCopiarEnlace" onclick="copiarEnlaceCompartir()" style="white-space: nowrap; padding: 0 var(--space-4);">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
              <span>Copiar</span>
            </button>
          </div>
        </div>

        <!-- Canales Rápidos -->
        <div>
          <label class="tm-form__label" style="margin-bottom: var(--space-3); display: block;">Compartir en redes o mensajería:</label>
          <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: var(--space-3);">
            
            <!-- WhatsApp -->
            <a  target="_blank" rel="noopener noreferrer" class="tm-share-option" style="display: flex; flex-direction: column; align-items: center; padding: var(--space-3) var(--space-2); border-radius: var(--radius-lg); gap: 8px; font-size: var(--text-body-sm); color: var(--color-neutral-700); text-decoration: none; transition: all var(--duration-fast) var(--ease-standard);">
              <div style="width: 44px; height: 44px; border-radius: 50%; background-color: #25D366; color: white; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(37, 211, 102, 0.25);">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
              </div>
              <span style="font-weight: 600;">WhatsApp</span>
            </a>

            <!-- LinkedIn -->
            <a  target="_blank" rel="noopener noreferrer" class="tm-share-option" style="display: flex; flex-direction: column; align-items: center; padding: var(--space-3) var(--space-2); border-radius: var(--radius-lg); gap: 8px; font-size: var(--text-body-sm); color: var(--color-neutral-700); text-decoration: none; transition: all var(--duration-fast) var(--ease-standard);">
              <div style="width: 44px; height: 44px; border-radius: 50%; background-color: #0A66C2; color: white; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(10, 102, 194, 0.25);">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"></path><rect x="2" y="9" width="4" height="12"></rect><circle cx="4" cy="4" r="2"></circle></svg>
              </div>
              <span style="font-weight: 600;">LinkedIn</span>
            </a>

            <!-- Email -->
            <a  class="tm-share-option" style="display: flex; flex-direction: column; align-items: center; padding: var(--space-3) var(--space-2); border-radius: var(--radius-lg); gap: 8px; font-size: var(--text-body-sm); color: var(--color-neutral-700); text-decoration: none; transition: all var(--duration-fast) var(--ease-standard);">
              <div style="width: 44px; height: 44px; border-radius: 50%; background-color: var(--color-neutral-700); color: white; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(51, 65, 85, 0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
              </div>
              <span style="font-weight: 600;">Email</span>
            </a>

          </div>
        </div>

      </div>

      <div class="tm-modal__footer">
        <button type="button" class="tm-btn tm-btn--secondary" onclick="cerrarModalCompartir()">Cerrar</button>
      </div>
    </div>
  </div>


  <script src="{{ asset('js/services/postulante.js') }}" defer></script>
  <script src="{{ asset('js/services/postulante-vistas.js') }}" defer></script>
</body>
</html>
