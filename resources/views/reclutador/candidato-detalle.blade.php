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
  <title>Panel de Reclutador | TalentMatch AI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Nunito:wght@400;500;600;700&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
  <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animations.css') }}">
  <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
  <link rel="stylesheet" href="{{ asset('css/pages/reclutador.css') }}">
</head>
<body class="tm-reclutador-page">
  <div class="tm-dashboard-layout">

    <aside class="tm-sidebar">
      <div class="tm-sidebar__header">
        <img src="{{ asset('assets/images/logo-black.png') }}" alt="TalentMatch AI" class="tm-sidebar__logo">
      </div>
      <nav class="tm-sidebar__nav">
        <a href="{{ url('/reclutador/dashboard') }}" class="tm-sidebar__item tm-sidebar__item--active">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
          <span class="tm-sidebar__label">Panel Principal</span>
        </a>
        <a href="{{ url('/reclutador/ofertas') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
          <span class="tm-sidebar__label">Ofertas Asignadas</span>
        </a>
        <a href="{{ url('/reclutador/candidatos') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          <span class="tm-sidebar__label">Candidatos</span>
        </a>
        <a href="{{ url('/reclutador/matching') }}" class="tm-sidebar__item">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a10 10 0 1 0 10 10H12V2z"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
          <span class="tm-sidebar__label">Análisis de Matching</span>
        </a>
      </nav>
    </aside>

    <header class="tm-navbar">
      <div class="tm-navbar__left">
        <button class="tm-navbar__toggle" aria-label="Toggle sidebar">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <h1 class="tm-navbar__title">Panel de Reclutador</h1>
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
              <p style="font-size: var(--text-body-sm); color: var(--color-neutral-600);" data-session-email></p>
            </div>
            <div style="padding: var(--space-2);">
              <a href="{{ url('/reclutador/ofertas') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                Mis ofertas
              </a>
              <a href="{{ url('/reclutador/matching') }}" class="tm-dropdown__item">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                Evaluar candidatos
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

        <main class="tm-main">
      <p id="aviso" class="tm-text-body" role="status" hidden></p>
      <div class="tm-candidato-detalle" hidden style="max-width: 1200px; margin: 0 auto; width: 100%; padding-bottom: var(--space-8);">

        <div style="margin-bottom: var(--space-6);">
          <a href="{{ url('/reclutador/candidatos') }}" style="color: var(--color-neutral-500); text-decoration: none; display: inline-flex; align-items: center; gap: 4px; font-size: var(--text-sm); font-weight: var(--font-weight-medium);">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            Volver a Candidatos
          </a>
        </div>

        <div class="tm-card" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: var(--space-6); flex-wrap: wrap; gap: var(--space-4);">
          <div style="display: flex; gap: var(--space-5); align-items: center; flex-wrap: wrap;">
            <div class="tm-avatar tm-avatar--lg" style="width: 100px; height: 100px; font-size: 32px;"><span data-valor="iniciales"></span></div>
            <div>
              <div style="display: flex; align-items: center; gap: var(--space-3); margin-bottom: var(--space-2);">
                <h1 class="tm-text-h1" style="margin: 0; color: var(--color-neutral-900);"><span data-valor="nombre_completo"></span></h1>
                <span class="tm-badge tm-badge--success"><span data-valor="estado"></span></span>
              </div>
              <p class="tm-text-body" style="color: var(--color-neutral-600); margin-bottom: var(--space-2); font-size: 1.125rem;"><span data-valor="titular_profesional"></span></p>
              <div style="display: flex; gap: var(--space-4); color: var(--color-neutral-500); font-size: var(--text-sm);">
                <span style="display: flex; align-items: center; gap: 4px;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                  <span data-valor="ubicacion"></span>
                </span>
                <span style="display: flex; align-items: center; gap: 4px;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                  <span data-valor="experiencia"></span>
                </span>
                <span style="display: flex; align-items: center; gap: 4px;">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                  <span data-valor="salario"></span>
                </span>
              </div>
            </div>
          </div>
          <div style="display: flex; align-items: center; gap: var(--space-6);">
            <div style="text-align: center;">
              <div id="puntaje"></div>
              <p style="font-size: var(--text-sm); font-weight: var(--font-weight-bold); color: var(--color-success-600); text-transform: uppercase; letter-spacing: 0.5px;">Afinidad</p>
            </div>
            <div style="display: flex; flex-direction: column; gap: var(--space-2);">
              <button class="tm-btn tm-btn--primary" data-abrir="modalAgendar">Agendar Entrevista</button>
              <button class="tm-btn tm-btn--secondary" data-abrir="modalMensaje">Enviar Mensaje</button>
            </div>
          </div>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: var(--space-6);">

          <div style="display: flex; flex-direction: column; gap: var(--space-6);">
            
            <section class="tm-card">
              <h2 class="tm-text-h3" style="margin-bottom: var(--space-4); display: flex; align-items: center; gap: 8px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--color-primary-600)"><path d="M12 2v20"></path><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                Evaluación del perfil
              </h2>
              <div style="background-color: var(--color-primary-50); padding: var(--space-4); border-radius: var(--radius-md); border-left: 4px solid var(--color-primary-600);">
                <p id="explicacion"></p><p class="tm-text-body-sm">El ranking apoya la decisión del reclutador. La contratación y el descarte requieren una decisión humana.</p>
              </div>
            </section>

            <section class="tm-card">
              <h2 class="tm-text-h3" style="margin-bottom: var(--space-6);">Experiencia Laboral</h2>
              <div id="experiencias" style="position: relative; padding-left: 24px; border-left: 2px solid var(--color-neutral-200); display: flex; flex-direction: column; gap: var(--space-6);"></div>
            </section>
            
            <section class="tm-card">
              <h2 class="tm-text-h3" style="margin-bottom: var(--space-6);">Formación Académica</h2>
              <div id="estudios" style="position: relative; padding-left: 24px; border-left: 2px solid var(--color-neutral-200); display: flex; flex-direction: column; gap: var(--space-6);"></div>
            </section>
            <section class="tm-card"><h2 class="tm-text-h3">Certificaciones, cursos y proyectos</h2><div id="extras"></div></section>
            <section class="tm-card" id="seguimiento" hidden>
              <h2 class="tm-text-h3">Seguimiento de la postulación</h2>
              <form id="etapaForm">
                <label class="tm-form__group">Etapa<select class="tm-form__input" name="estado" required></select></label>
                <label class="tm-form__group">Nota<textarea class="tm-form__input" name="nota" maxlength="5000"></textarea></label>
                <label><input type="checkbox" name="visible_postulante" checked> Mostrar evento al postulante</label>
                <button class="tm-btn tm-btn--primary">Guardar etapa</button>
              </form>
              <h3 class="tm-text-h4">Historial</h3><div id="eventos"></div>
              <h3 class="tm-text-h4">Entrevistas</h3><div id="entrevistas"></div>
              <h3 class="tm-text-h4">Mensajes</h3><div id="mensajes"></div>
            </section>

          </div>

          <div style="display: flex; flex-direction: column; gap: var(--space-6);">
            
            <section class="tm-card">
              <h2 class="tm-text-h4" style="margin-bottom: var(--space-4);">Match por Categorías</h2>
              <div id="barras" style="display: flex; flex-direction: column; gap: var(--space-4);"></div>
            </section>

            <section class="tm-card">
              <h2 class="tm-text-h4" style="margin-bottom: var(--space-4);">Habilidades Técnicas</h2>
              <div id="habilidades" style="display: flex; flex-wrap: wrap; gap: 8px;"></div>
            </section>

            <section class="tm-card">
              <h2 class="tm-text-h4" style="margin-bottom: var(--space-4);">Archivos Adjuntos</h2>
              <div style="border: 1px solid var(--color-neutral-200); border-radius: var(--radius-md); padding: var(--space-3); display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: var(--space-3);">
                  <div style="background-color: var(--color-primary-50); color: var(--color-primary-700); padding: 8px; border-radius: var(--radius-sm);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                  </div>
                  <div>
                    <p style="font-weight: var(--font-weight-medium); color: var(--color-neutral-900); font-size: var(--text-sm);"><span data-valor="nombre_archivo"></span></p>
                    <p style="color: var(--color-neutral-500); font-size: var(--text-xs);"><span data-valor="cvEstado"></span></p>
                  </div>
                </div>
                <button class="tm-btn tm-btn--ghost" id="descargar" aria-label="Descargar CV" style="color: var(--color-primary-600);">
                  <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                </button>
              </div>
            </section>

          </div>

        </div>

      </div>
    </main>

  </div>

    <style>
      .tm-modal-overlay {
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background-color: rgba(0,0,0,0.5);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        padding: var(--space-4);
      }
      .tm-modal-overlay--open {
        display: flex;
      }
      .tm-modal {
        background-color: white;
        border-radius: var(--radius-lg);
        width: 100%;
        max-width: 500px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        overflow: hidden;
        animation: modalFadeIn 0.2s ease-out forwards;
      }
      @keyframes modalFadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
      }
      .tm-modal__header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: var(--space-4) var(--space-6);
        border-bottom: 1px solid var(--color-neutral-200);
      }
      .tm-modal__body {
        padding: var(--space-6);
      }
      /* Estilos para formularios en los modales */
      .tm-form__group {
        display: flex;
        flex-direction: column;
        gap: var(--space-2);
      }
      .tm-form__label {
        font-size: var(--text-body-sm);
        font-weight: var(--font-weight-medium);
        color: var(--color-neutral-700);
      }
      .tm-form__input {
        width: 100%;
        height: 48px;
        padding: 0 var(--space-4);
        font-size: var(--text-body);
        font-family: inherit;
        color: var(--color-neutral-900);
        background-color: var(--color-neutral-50);
        border: 1.5px solid var(--color-neutral-200);
        border-radius: var(--radius-md);
        transition: all var(--duration-fast) var(--ease-standard);
      }
      .tm-form__input:focus {
        outline: none;
        border-color: var(--color-primary-700);
        background-color: var(--color-white);
        box-shadow: 0 0 0 4px var(--color-primary-100);
      }
      textarea.tm-form__input {
        height: auto;
        padding: var(--space-3) var(--space-4);
        resize: vertical;
      }
    </style>

    <div class="tm-modal-overlay" id="modalAgendar">
      <div class="tm-modal" role="dialog" aria-modal="true" aria-labelledby="tituloAgendar"><p class="tm-text-body" role="status"></p>
        <div class="tm-modal__header">
          <h3 id="tituloAgendar" class="tm-text-h3" style="margin: 0;">Agendar Entrevista</h3>
          <button class="tm-btn tm-btn--ghost" data-cerrar="modalAgendar" aria-label="Cerrar" style="padding: 4px; color: var(--color-neutral-500);">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
          </button>
        </div>
        <div class="tm-modal__body">
          <form style="display: flex; flex-direction: column; gap: var(--space-4);">
            <div class="tm-form__group" style="margin-bottom: 0;">
              <label class="tm-form__label" for="campo-fecha">Fecha</label>
              <input id="campo-fecha" name="fecha" required type="date" class="tm-form__input">
            </div>
            <div class="tm-form__group" style="margin-bottom: 0;">
              <label class="tm-form__label" for="campo-hora">Hora</label>
              <input id="campo-hora" name="hora" required type="time" class="tm-form__input">
            </div>
            <div class="tm-form__group" style="margin-bottom: 0;">
              <label class="tm-form__label" for="campo-enlace">Enlace de Videollamada (Meet / Zoom)</label>
              <input id="campo-enlace" name="enlace" type="url" class="tm-form__input" placeholder="https://meet.google.com/...">
            </div>
            <div class="tm-form__group" style="margin-bottom: 0;">
              <label class="tm-form__label" for="campo-mensaje">Mensaje para el candidato</label>
              <textarea id="campo-mensaje" name="mensaje" class="tm-form__input" rows="3" placeholder="Indicaciones para la entrevista"></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: var(--space-3); margin-top: var(--space-4);">
              <button type="button" class="tm-btn tm-btn--secondary" data-cerrar="modalAgendar">Cancelar</button>
              <button type="submit" class="tm-btn tm-btn--primary">Agendar</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="tm-modal-overlay" id="modalMensaje">
      <div class="tm-modal" role="dialog" aria-modal="true" aria-labelledby="tituloMensaje"><p class="tm-text-body" role="status"></p>
        <div class="tm-modal__header">
          <h3 id="tituloMensaje" class="tm-text-h3" style="margin: 0;">Enviar Mensaje</h3>
          <button class="tm-btn tm-btn--ghost" data-cerrar="modalMensaje" aria-label="Cerrar" style="padding: 4px; color: var(--color-neutral-500);">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
          </button>
        </div>
        <div class="tm-modal__body">
          <form style="display: flex; flex-direction: column; gap: var(--space-4);">
            <div class="tm-form__group" style="margin-bottom: 0;">
              <label class="tm-form__label" for="campo-asunto">Asunto</label>
              <input id="campo-asunto" name="asunto" required maxlength="200" type="text" class="tm-form__input" placeholder="Ej. Duda sobre tu experiencia en AWS">
            </div>
            <div class="tm-form__group" style="margin-bottom: 0;">
              <label class="tm-form__label" for="campo-contenido">Mensaje</label>
              <textarea id="campo-contenido" name="contenido" required class="tm-form__input" rows="5" placeholder="Escribe tu mensaje aquí..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: var(--space-3); margin-top: var(--space-4);">
              <button type="button" class="tm-btn tm-btn--secondary" data-cerrar="modalMensaje">Cancelar</button>
              <button type="submit" class="tm-btn tm-btn--primary">Enviar Mensaje</button>
            </div>
          </form>
        </div>
      </div>
    </div>

  <script src="{{ asset('js/services/reclutador.js') }}"></script>
  <script src="{{ asset('js/services/reclutador-perfil.js') }}"></script>
</body>
</html>
