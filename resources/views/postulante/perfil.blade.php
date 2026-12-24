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
  <title>Mi Perfil Profesional | TalentMatch AI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Nunito:wght@400;500;600;700&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
  <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animations.css') }}">
  <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pages/postulante.css') }}?v={{ filemtime(public_path('css/pages/postulante.css')) }}">
</head>
<body class="tm-postulante-page">
  <div class="tm-dashboard-layout">

    <!-- Sidebar Limpio y Estandarizado (4 opciones clave) -->
    <aside class="tm-sidebar">
      <div class="tm-sidebar__header">
        <img src="{{ asset('assets/images/logo-black.png') }}" alt="TalentMatch AI" class="tm-sidebar__logo">
      </div>
      <nav class="tm-sidebar__nav">
        <a href="{{ url('/postulante/dashboard') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
          <span class="tm-sidebar__label">Mi Panel</span>
        </a>
        <a href="{{ url('/postulante/perfil') }}" class="tm-sidebar__item tm-sidebar__item--active">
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

    <!-- Navbar Estandarizado -->
    <header class="tm-navbar">
      <div class="tm-navbar__left">
        <button class="tm-navbar__toggle" aria-label="Toggle sidebar">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <h1 class="tm-navbar__title">Mi Perfil</h1>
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

    <!-- Contenido Principal -->
    <main class="tm-main">
      <p id="postulanteAviso" class="tm-text-body" role="status" hidden></p>
      <div class="tm-perfil">

        <!-- Toast de Guardado -->
        <div id="perfilToast" style="display: none; background-color: #dcfce7; border: 1.5px solid #86efac; color: #15803d; padding: var(--space-4) var(--space-5); border-radius: var(--radius-lg); align-items: center; justify-content: space-between; gap: var(--space-3); animation: tm-fadeIn 0.3s ease-out;">
          <div style="display: flex; align-items: center; gap: var(--space-3);">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            <div>
              <strong style="display: block; font-size: 0.95rem;">¡Perfil actualizado exitosamente!</strong>
              <span style="font-size: var(--text-body-sm); color: #166534;">Los cambios se guardaron y tu compatibilidad de matching se ha recalculado.</span>
            </div>
          </div>
          <button type="button" onclick="document.getElementById('perfilToast').style.display='none'" style="background: none; border: none; color: #15803d; cursor: pointer;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
          </button>
        </div>

        <!-- Header Card de Perfil -->
        <div class="tm-perfil__header">
          <div class="tm-perfil__user-main">
            <div class="tm-perfil__avatar"></div>
            <div>
              <div style="display: flex; align-items: center; gap: var(--space-3); flex-wrap: wrap;">
                <h2 class="tm-perfil__name"></h2>
                <span class="tm-badge tm-badge--success" style="font-weight: 700;" id="perfilEstado"></span>
              </div>
              <p class="tm-perfil__headline"></p>
              <div class="tm-perfil__meta">
                <span style="display: flex; align-items: center; gap: 4px;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                  <span id="perfilUbicacion"></span>
                </span>
                <span style="display: flex; align-items: center; gap: 4px;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                  <span id="perfilExperiencia"></span>
                </span>
                <span style="display: flex; align-items: center; gap: 4px;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                  <span id="perfilCv"></span>
                </span>
              </div>
            </div>
          </div>

          <!-- Barra de Completitud del Perfil -->
          <div class="tm-perfil__progress-box">
            <div class="tm-progress-bar__header">
              <span class="tm-progress-bar__label">Completitud del perfil</span>
              <span class="tm-progress-bar__value">—</span>
            </div>
            <div class="tm-progress-bar__track">
              <div class="tm-progress-bar__fill" style="--progress-value: 0%; width: 0%;"></div>
            </div>
            <p style="margin: var(--space-2) 0 0; font-size: var(--text-caption); color: var(--color-neutral-500);">
              Avance calculado a partir de los datos de tu perfil.
            </p>
          </div>
        </div>

        <!-- Pestañas de Navegación del Perfil (Tabs) -->
        <nav class="tm-tabs" role="tablist">
          <button type="button" class="tm-tab-btn tm-tab-btn--active" onclick="cambiarTab(this, 'tabGeneral')" role="tab">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Información General</span>
          </button>
          <button type="button" class="tm-tab-btn" onclick="cambiarTab(this, 'tabExperiencia')" role="tab">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            <span>Experiencia y Formación</span>
          </button>
          <button type="button" class="tm-tab-btn" onclick="cambiarTab(this, 'tabHabilidades')" role="tab">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            <span>Habilidades e Idiomas</span>
          </button>
          <button type="button" class="tm-tab-btn" onclick="cambiarTab(this, 'tabCV')" role="tab">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            <span>CV y Preferencias</span>
          </button>
        </nav>

        <form method="post" id="formPerfil" onsubmit="guardarPerfil(event)" class="tm-perfil__form">

          <!-- ==========================================
               PESTAÑA 1: INFORMACIÓN GENERAL
               ========================================== -->
          <div class="tm-tab-pane tm-tab-pane--active" id="tabGeneral">
            
            <!-- Datos Personales -->
            <section class="tm-perfil__section">
              <div class="tm-perfil__section-header">
                <div>
                  <h3 class="tm-perfil__section-title">Datos Personales</h3>
                  <p class="tm-perfil__section-desc">Información básica de contacto y visibilidad para reclutadores</p>
                </div>
              </div>
              <div class="tm-perfil__grid">
                <div class="tm-form__group">
                  <label for="nombre" class="tm-form__label">Nombres</label>
                  <input type="text" id="nombre" name="nombres" class="tm-form__input" required>
                </div>
                <div class="tm-form__group">
                  <label for="apellidos" class="tm-form__label">Apellidos</label>
                  <input type="text" id="apellidos" name="apellidos" class="tm-form__input" required>
                </div>
                <div class="tm-form__group">
                  <label for="email" class="tm-form__label">Correo electrónico (solo lectura)</label>
                  <input type="email" id="email" name="email" class="tm-form__input" readonly style="background-color: var(--color-neutral-100); color: var(--color-neutral-600); cursor: not-allowed;">
                </div>
                <div class="tm-form__group">
                  <label for="telefono" class="tm-form__label">Teléfono / WhatsApp</label>
                  <input type="tel" id="telefono" name="telefono" class="tm-form__input" maxlength="30">
                </div>
                <div class="tm-form__group">
                  <label for="ubicacion" class="tm-form__label">Ciudad de residencia</label>
                  <input type="text" id="ubicacion" name="ciudad" class="tm-form__input">
                </div>

              <div class="tm-form__group"><label class="tm-form__label" for="pais">País</label>
                <input id="pais" name="pais" type="text" class="tm-form__input" maxlength="100">
              </div>

              <div class="tm-form__group"><label class="tm-form__label" for="titular_profesional">Titular profesional</label>
                <input id="titular_profesional" name="titular_profesional" type="text" class="tm-form__input" maxlength="150">
              </div>
                <div class="tm-form__group">
                  <label for="linkedin" class="tm-form__label">Perfil de LinkedIn o Portafolio Web</label>
                  <input type="url" id="linkedin" name="url_portafolio" class="tm-form__input">
                </div>
              </div>
            </section>

            <!-- Resumen Profesional -->
            <section class="tm-perfil__section">
              <div class="tm-perfil__section-header">
                <div>
                  <h3 class="tm-perfil__section-title">Resumen Profesional</h3>
                  <p class="tm-perfil__section-desc">Tu presentación sintetizada que la IA de TalentMatch analiza para recomendar vacantes</p>
                </div>
              </div>
              <div class="tm-form__group">
                <label for="resumen" class="tm-form__label">Biografía Profesional / Titular</label>
                <textarea id="resumen" name="resumen_biografico" class="tm-form__input" rows="4" style="height: auto; padding: var(--space-3); line-height: 1.6;" placeholder="Describe brevemente tus fortalezas técnicas, proyectos clave y objetivos de carrera..."></textarea>
              </div>
            </section>

          </div>

          <!-- ==========================================
               PESTAÑA 2: EXPERIENCIA Y FORMACIÓN
               ========================================== -->
          <div class="tm-tab-pane" id="tabExperiencia">

            <!-- Experiencia Laboral -->
            <section class="tm-perfil__section">
              <div class="tm-perfil__section-header">
                <div>
                  <h3 class="tm-perfil__section-title">Experiencia Laboral</h3>
                  <p class="tm-perfil__section-desc">Tu trayectoria en empresas y proyectos clave</p>
                </div>
                <button type="button" class="tm-btn tm-btn--primary tm-btn--sm" onclick="abrirModalExperiencia()">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                  Agregar Experiencia
                </button>
              </div>

              <!-- Timeline de Experiencia -->
              <div class="tm-timeline" id="timelineExperiencia"></div>
            </section>

            <!-- Formación Académica -->
            <section class="tm-perfil__section">
              <div class="tm-perfil__section-header">
                <div>
                  <h3 class="tm-perfil__section-title">Formación Académica</h3>
                  <p class="tm-perfil__section-desc">Títulos universitarios, institucionales y posgrados</p>
                </div>
                <button type="button" class="tm-btn tm-btn--primary tm-btn--sm" onclick="abrirModalFormacion()">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                  Agregar Formación
                </button>
              </div>

              <!-- Timeline de Educación -->
              <div class="tm-timeline" id="timelineFormacion"></div>
            </section>

          <section class="tm-perfil__section tm-card">
              <div class="tm-perfil__section-header"><h3 class="tm-perfil__section-title">Cursos</h3>
                <button type="button" class="tm-btn tm-btn--secondary tm-btn--sm" data-extra="curso">Añadir</button>
              </div>
              <div class="tm-timeline" id="cursoLista"></div>
            </section>
            <section class="tm-perfil__section tm-card">
              <div class="tm-perfil__section-header"><h3 class="tm-perfil__section-title">Proyectos</h3>
                <button type="button" class="tm-btn tm-btn--secondary tm-btn--sm" data-extra="proyecto">Añadir</button>
              </div>
              <div class="tm-timeline" id="proyectoLista"></div>
            </section>
            </div>

          <!-- ==========================================
               PESTAÑA 3: HABILIDADES E IDIOMAS
               ========================================== -->
          <div class="tm-tab-pane" id="tabHabilidades">

            <!-- Competencias Clave -->
            <section class="tm-perfil__section">
              <div class="tm-perfil__section-header">
                <div>
                  <h3 class="tm-perfil__section-title">Competencias Clave</h3>
                  <p class="tm-perfil__section-desc">Escribe una competencia y presiona Enter o Agregar para sumarla a tu perfil</p>
                </div>
              </div>

              <div style="display: flex; gap: var(--space-2); margin-bottom: var(--space-3);">
                <select id="inputCompetencia" aria-label="Elemento del catálogo" class="tm-form__input"></select>
                <button type="button" class="tm-btn tm-btn--secondary" onclick="agregarCompetencia()" style="white-space: nowrap;">
                  Agregar
                </button>
              </div>

              <div class="tm-chips-container" id="chipsCompetencias"></div>
            </section>

            <!-- Tecnologías & Herramientas -->
            <section class="tm-perfil__section">
              <div class="tm-perfil__section-header">
                <div>
                  <h3 class="tm-perfil__section-title">Tecnologías & Herramientas</h3>
                  <p class="tm-perfil__section-desc">Escribe el nombre del framework, lenguaje o herramienta para agregarlo</p>
                </div>
              </div>

              <div style="display: flex; gap: var(--space-2); margin-bottom: var(--space-3);">
                <select id="inputTecnologia" aria-label="Elemento del catálogo" class="tm-form__input"></select>
                <button type="button" class="tm-btn tm-btn--secondary" onclick="agregarTecnologia()" style="white-space: nowrap;">
                  Agregar
                </button>
              </div>

              <div class="tm-chips-container" id="chipsTecnologias"></div>
            </section>

            <!-- Idiomas -->
            <section class="tm-perfil__section">
              <div class="tm-perfil__section-header">
                <div>
                  <h3 class="tm-perfil__section-title">Idiomas</h3>
                  <p class="tm-perfil__section-desc">Indica los idiomas que dominas y tu nivel de fluidez</p>
                </div>
              </div>

              <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: var(--space-3); margin-bottom: var(--space-4); align-items: end;">
                <div class="tm-form__group">
                  <label for="selectIdioma" class="tm-form__label">Idioma</label>
                  <select id="selectIdioma" aria-label="Elemento del catálogo" class="tm-form__input"></select>
                </div>
                <div class="tm-form__group">
                  <label for="selectNivelIdioma" class="tm-form__label">Nivel de Dominio</label>
                  <select id="selectNivelIdioma" class="tm-form__input">
                    <option value="Nativo / Bilingüe">Nativo / Bilingüe</option>
                    <option value="Avanzado (C1/C2 - Fluido profesional)">Avanzado (C1/C2 - Fluido profesional)</option>
                    <option value="Intermedio (B1/B2 - Conversacional)">Intermedio (B1/B2 - Conversacional)</option>
                    <option value="Básico (A1/A2)">Básico (A1/A2)</option>
                  </select>
                </div>
                <button type="button" class="tm-btn tm-btn--secondary" onclick="agregarIdioma()" style="height: 48px;">
                  Agregar Idioma
                </button>
              </div>

              <div id="listaIdiomas" style="display: flex; flex-direction: column; gap: var(--space-2);"></div>
            </section>

            <!-- Certificaciones -->
            <section class="tm-perfil__section">
              <div class="tm-perfil__section-header">
                <div>
                  <h3 class="tm-perfil__section-title">Certificaciones Profesionales</h3>
                  <p class="tm-perfil__section-desc">Añade credenciales y certificaciones oficiales para aumentar tu match</p>
                </div>
              </div>

              <div style="display: grid; grid-template-columns: 2fr 1fr auto; gap: var(--space-3); margin-bottom: var(--space-4); align-items: end;">
                <div class="tm-form__group">
                  <label for="inputCertNombre" class="tm-form__label">Nombre de la Certificación</label>
                  <input type="text" id="inputCertNombre" class="tm-form__input" placeholder="Ej: AWS Certified Developer Associate">
                </div>
                <div class="tm-form__group">
                  <label for="inputCertEmisor" class="tm-form__label">Emisor y Año</label>
                  <input type="text" id="inputCertEmisor" class="tm-form__input" placeholder="Ej: Amazon Web Services · 2024">
                </div>
              <div class="tm-form__group"><label class="tm-form__label" for="inputCertAnio">Año</label>
                <input id="inputCertAnio" name="inputCertAnio" type="number" class="tm-form__input" min="1900">
              </div>
                <div class="tm-form__group"><label class="tm-form__label" for="inputCertCatalogo">Certificación del catálogo</label><select class="tm-form__input" id="inputCertCatalogo"></select></div>

                <button type="button" class="tm-btn tm-btn--secondary" onclick="agregarCertificacion()" style="height: 48px;">
                  Agregar
                </button>
              </div>

              <div id="listaCertificaciones" style="display: flex; flex-direction: column; gap: var(--space-2);"></div>
            </section>

          </div>

          <!-- ==========================================
               PESTAÑA 4: CV Y PREFERENCIAS
               ========================================== -->
          <div class="tm-tab-pane" id="tabCV">

            <!-- Expectativa Laboral -->
            <section class="tm-perfil__section">
              <div class="tm-perfil__section-header">
                <div>
                  <h3 class="tm-perfil__section-title">Expectativa Laboral</h3>
                  <p class="tm-perfil__section-desc">Parámetros para sugerirte las mejores vacantes afines</p>
                </div>
              </div>
              <div class="tm-perfil__grid">
                <div class="tm-form__group">
                  <label for="puestoDeseado" class="tm-form__label">Puesto o Rol Deseado</label>
                  <input type="text" id="puestoDeseado" name="puesto_deseado" class="tm-form__input">
                </div>
                <div class="tm-form__group">
                  <label for="salarioMinimo" class="tm-form__label">Pretensión Salarial Mensual Mínima (S/ netos)</label>
                  <input type="number" id="salarioMinimo" name="salario_minimo" class="tm-form__input" min="0" step="0.01">
                </div>

              <div class="tm-form__group"><label class="tm-form__label" for="moneda_salario">Moneda salarial</label>
                <input id="moneda_salario" name="moneda_salario" type="text" class="tm-form__input" maxlength="3" placeholder="PEN">
              </div>
                <div class="tm-form__group">
                  <label for="modalidadPref" class="tm-form__label">Modalidad de Trabajo Preferida</label>
                  <select id="modalidadPref" name="modalidad_preferida" class="tm-form__input">
                    <option value="">Seleccionar modalidad</option>
                    <option value="Remoto">100% Remoto</option>
                    <option value="Hibrido">Híbrido</option>
                    <option value="Presencial">Presencial</option>
                  </select>
                </div>
                <div class="tm-form__group">
                  <label for="disponibilidadPref" class="tm-form__label">Disponibilidad de Incorporación</label>
                  <select id="disponibilidadPref" name="disponibilidad" class="tm-form__input">
                    <option value="">Seleccionar disponibilidad</option>
                    <option value="Inmediata">Disponibilidad Inmediata</option>
                    <option value="En 15 días">En 15 días (Preaviso estándar)</option>
                    <option value="En 1 mes">En 1 mes</option>
                  </select>
                </div>
              </div>
            </section>

            <!-- Curriculum Vitae en PDF -->
            <section class="tm-perfil__section">
              <div class="tm-perfil__section-header">
                <div>
                  <h3 class="tm-perfil__section-title">Curriculum Vitae en PDF</h3>
                  <p class="tm-perfil__section-desc">Cada postulación conserva una copia de la versión vigente al enviarla.</p>
                </div>
              </div>

              <!-- Ficha de CV Actual -->
              <div style="background-color: var(--color-neutral-50); border: 1.5px solid var(--color-neutral-200); border-radius: var(--radius-lg); padding: var(--space-4); margin-bottom: var(--space-4);">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: var(--space-3); flex-wrap: wrap;">
                  <div style="display: flex; align-items: center; gap: var(--space-3);">
                    <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background-color: var(--color-primary-50); color: var(--color-primary-700); display: flex; align-items: center; justify-content: center;">
                      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </div>
                    <div>
                      <p style="margin: 0; font-weight: 700; color: var(--color-neutral-900); font-size: 0.95rem;" id="cvNameDisplay"></p>
                      <p style="margin: 2px 0 0; font-size: var(--text-caption); color: var(--color-neutral-500);" id="cvInfo"></p>
                    </div>
                  </div>
                  <div style="display: flex; align-items: center; gap: var(--space-2);">
                    <input type="file" id="cvFileInput" accept=".pdf" style="display: none;" onchange="actualizarCVArchivo(this)">
                    <button type="button" class="tm-btn tm-btn--secondary tm-btn--sm" onclick="document.getElementById('cvFileInput').click()">
                      Reemplazar CV
                    </button>
                  </div>
                </div>
              </div>

              <!-- Zona de Subida Alternativa -->
              <div class="tm-upload-zone" role="button" tabindex="0" onclick="document.getElementById('cvFileInput').click()" style="padding: var(--space-6);">
                <div class="tm-upload-zone__content">
                  <div class="tm-upload-zone__icon" style="width: 44px; height: 44px; margin-bottom: 0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                  </div>
                  <p class="tm-upload-zone__text" style="font-size: 0.95rem;">O arrastra un nuevo archivo PDF aquí para reemplazarlo</p>
                  <p class="tm-upload-zone__hint">Formato admitido: PDF</p>
                </div>
              </div>
            <div id="cvVersiones"></div>
            </section>

          </div>

          <!-- Acciones de Formulario (Siempre visibles abajo) -->
          <div class="tm-perfil__actions" style="flex-wrap: wrap; align-items: center;">
            <span id="perfilSaveStatus" role="status" aria-live="polite" style="display:none;margin-right:auto;padding:8px 14px;border-radius:8px;font-size:0.9rem;font-weight:700;"></span>
            <a href="{{ url('/postulante/dashboard') }}" class="tm-btn tm-btn--ghost">Cancelar</a>
            <button type="submit" class="tm-btn tm-btn--primary" id="btnGuardarPerfil" style="padding: 12px 28px; font-size: 1rem;">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
              Guardar Cambios del Perfil
            </button>
          </div>

        </form>

      </div>
    </main>

  </div>

  <!-- Modal Interactivo: Agregar Experiencia -->
  <div class="tm-modal-overlay" id="modalExperiencia" style="display: none;">
    <div class="tm-modal">
      <div class="tm-modal__header">
        <div>
          <h3 class="tm-modal__title">Agregar Experiencia Laboral</h3>
          <p style="font-size: var(--text-body-sm); color: var(--color-neutral-500); margin: 2px 0 0;">
            Añade un puesto o rol anterior a tu trayectoria
          </p>
        </div>
        <button class="tm-modal__close" onclick="cerrarModal('modalExperiencia')" aria-label="Cerrar modal">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
      </div>

      <div class="tm-modal__body">
        <form method="post" id="formNuevaExperiencia" onsubmit="guardarNuevaExperiencia(event)" style="display: flex; flex-direction: column; gap: var(--space-4);">
          <div class="tm-form__group">
            <label class="tm-form__label">Empresa / Organización *</label>
            <input type="text" id="expEmpresa" class="tm-form__input" placeholder="Ej: Mercado Libre, Banco de Crédito, Startup..." required>
          </div>
          <div class="tm-form__group">
            <label class="tm-form__label">Cargo o Puesto *</label>
            <input type="text" id="expCargo" class="tm-form__input" placeholder="Ej: Desarrollador Backend, Tech Lead..." required>
          </div>
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
            <div class="tm-form__group">
              <label class="tm-form__label">Fecha de Inicio *</label>
              <input type="month" id="expInicio" class="tm-form__input" required>
            </div>
            <div class="tm-form__group">
              <label class="tm-form__label">Fecha de Fin</label>
              <input type="month" id="expFin" class="tm-form__input">
            </div>
          </div>
          <div style="display: flex; align-items: center; gap: var(--space-2);">
            <input type="checkbox" id="expActual" onchange="toggleExpActual(this)">
            <label for="expActual" style="font-size: var(--text-body-sm); color: var(--color-neutral-700); cursor: pointer;">Actualmente trabajo en este puesto</label>
          </div>
          <div class="tm-form__group">
            <label class="tm-form__label">Modalidad / Ubicación</label>
            <input type="text" id="expUbicacion" class="tm-form__input" placeholder="Ej: 100% Remoto o Lima, Perú">
          </div>
          <div class="tm-form__group">
            <label class="tm-form__label">Principales responsabilidades y logros</label>
            <textarea id="expDescripcion" class="tm-form__input" rows="3" style="height: auto; padding: var(--space-3);" placeholder="Describe las tecnologías que utilizaste y tu impacto en el proyecto..."></textarea>
          </div>
          <div class="tm-modal__footer" style="padding: var(--space-4) 0 0; background: transparent;">
            <button type="button" class="tm-btn tm-btn--secondary" onclick="cerrarModal('modalExperiencia')">Cancelar</button>
            <button type="submit" class="tm-btn tm-btn--primary">Agregar al Historial</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Interactivo: Agregar Formación -->
  <div class="tm-modal-overlay" id="modalFormacion" style="display: none;">
    <div class="tm-modal">
      <div class="tm-modal__header">
        <div>
          <h3 class="tm-modal__title">Agregar Formación Académica</h3>
          <p style="font-size: var(--text-body-sm); color: var(--color-neutral-500); margin: 2px 0 0;">
            Añade tus estudios superiores, diplomados o cursos técnicos
          </p>
        </div>
        <button class="tm-modal__close" onclick="cerrarModal('modalFormacion')" aria-label="Cerrar modal">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
      </div>

      <div class="tm-modal__body">
        <form method="post" id="formNuevaFormacion" onsubmit="guardarNuevaFormacion(event)" style="display: flex; flex-direction: column; gap: var(--space-4);">
          <div class="tm-form__group">
            <label class="tm-form__label">Institución o Universidad *</label>
            <input type="text" id="eduInstitucion" class="tm-form__input" placeholder="Ej: UNMSM, PUCP, Platzi, Coderhouse..." required>
          </div>
          <div class="tm-form__group">
            <label class="tm-form__label">Título o Carrera *</label>
            <input type="text" id="eduTitulo" class="tm-form__input" placeholder="Ej: Ingeniería de Sistemas, Diplomado en Cloud..." required>
          </div>
          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
            <div class="tm-form__group">
              <label class="tm-form__label">Año de Inicio *</label>
              <input type="number" id="eduInicio" class="tm-form__input" placeholder="Ej: 2018" min="1970" max="2030" required>
            </div>
            <div class="tm-form__group">
              <label class="tm-form__label">Año de Fin</label>
              <input type="number" id="eduFin" class="tm-form__input" placeholder="Ej: 2022" min="1970" max="2030">
            </div>
          </div>
          <div style="display: flex; align-items: center; gap: var(--space-2);">
            <input type="checkbox" id="eduActual" onchange="toggleEduActual(this)">
            <label for="eduActual" style="font-size: var(--text-body-sm); color: var(--color-neutral-700); cursor: pointer;">Actualmente cursando</label>
          </div>
          <div class="tm-form__group"><label for="eduNivel" class="tm-form__label">Nivel de formación</label><select id="eduNivel" class="tm-form__input"></select></div>
                <div class="tm-form__group">
            <label class="tm-form__label">Detalles o Mención (opcional)</label>
            <textarea id="eduDescripcion" class="tm-form__input" rows="2" style="height: auto; padding: var(--space-3);" placeholder="Área de estudio, logros académicos destacados..."></textarea>
          </div>
          <div class="tm-modal__footer" style="padding: var(--space-4) 0 0; background: transparent;">
            <button type="button" class="tm-btn tm-btn--secondary" onclick="cerrarModal('modalFormacion')">Cancelar</button>
            <button type="submit" class="tm-btn tm-btn--primary">Agregar al Historial</button>
          </div>
        </form>
      </div>
    </div>
  </div>


  <script src="{{ asset('js/services/postulante.js') }}?v={{ filemtime(public_path('js/services/postulante.js')) }}" defer></script>
  <script src="{{ asset('js/services/postulante-perfil.js') }}?v={{ filemtime(public_path('js/services/postulante-perfil.js')) }}" defer></script>
</body>
</html>
