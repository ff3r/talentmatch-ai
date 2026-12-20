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
  <title>Análisis de Matching | TalentMatch AI</title>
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
  <style>
    .tm-form__group { display: flex; flex-direction: column; gap: var(--space-2); margin-bottom: var(--space-4); }
    .tm-form__label { font-size: var(--text-body-sm); font-weight: var(--font-weight-medium); color: var(--color-neutral-700); }
    .tm-form__input { width: 100%; height: 48px; padding: 0 var(--space-4); font-size: var(--text-body); font-family: inherit; color: var(--color-neutral-900); background-color: var(--color-neutral-50); border: 1.5px solid var(--color-neutral-200); border-radius: var(--radius-md); transition: all var(--duration-fast) var(--ease-standard); }
    .tm-form__input:focus { outline: none; border-color: var(--color-primary-700); background-color: var(--color-white); box-shadow: 0 0 0 4px var(--color-primary-100); }
    
    .tm-matching-container {
      max-width: 1200px;
      margin: 0 auto;
      width: 100%;
    }
    
    .tm-matching-header {
      background: var(--color-white);
      border: 1px solid var(--color-neutral-200);
      border-radius: var(--radius-lg);
      padding: var(--space-6);
      margin-bottom: var(--space-6);
      display: flex;
      flex-wrap: wrap;
      gap: var(--space-4);
      align-items: flex-end;
      box-shadow: var(--shadow-sm);
    }

    .tm-matching-alert {
      background-color: var(--color-warning-50, #FFF8E1);
      border: 1px solid var(--color-warning-500, #F59E0B);
      border-radius: var(--radius-md);
      padding: var(--space-3) var(--space-4);
      color: var(--color-neutral-900);
      font-size: var(--text-body-sm);
    }

    .tm-matching-alert strong {
      display: block;
      margin-bottom: var(--space-1);
      color: var(--color-warning-700, #B45309);
    }

    .tm-matching-explanation {
      background-color: var(--color-neutral-50);
      border: 1px solid var(--color-neutral-200);
      border-radius: var(--radius-md);
      padding: var(--space-4);
      font-size: var(--text-body-sm);
      color: var(--color-neutral-800);
      white-space: pre-wrap;
      line-height: 1.55;
    }

    .tm-matching-explanation__meta {
      margin-top: var(--space-2);
      font-size: var(--text-caption);
      color: var(--color-neutral-500);
    }

    .tm-matching-trace {
      border: 1px solid var(--color-neutral-200);
      border-radius: var(--radius-md);
      background-color: var(--color-neutral-50);
      padding: var(--space-3) var(--space-4);
      font-size: var(--text-body-sm);
    }

    .tm-matching-trace summary {
      cursor: pointer;
      font-weight: var(--font-weight-bold);
      color: var(--color-primary-700);
      list-style: none;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: var(--space-2);
    }

    .tm-matching-trace__grid {
      margin-top: var(--space-3);
      padding-top: var(--space-3);
      border-top: 1px solid var(--color-neutral-200);
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: var(--space-3);
    }

    .tm-matching-trace__item {
      display: flex;
      flex-direction: column;
      gap: 2px;
    }

    .tm-matching-trace__label {
      font-size: var(--text-caption);
      color: var(--color-neutral-500);
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }

    .tm-matching-trace__value {
      font-weight: var(--font-weight-semibold);
      color: var(--color-neutral-900);
      word-break: break-word;
    }
    
    .tm-matching-list {
      display: flex;
      flex-direction: column;
      gap: var(--space-6);
    }
    
    .tm-matching-card {
      background: var(--color-white);
      border: 1px solid var(--color-neutral-200);
      border-radius: var(--radius-lg);
      padding: var(--space-6);
      box-shadow: var(--shadow-sm);
      display: flex;
      flex-direction: column;
      gap: var(--space-6);
      transition: all var(--duration-fast) var(--ease-standard);
      position: relative;
    }
    
    .tm-matching-card:hover {
      box-shadow: var(--shadow-md);
      transform: translateY(-2px);
      border-color: var(--color-primary-200);
    }
    
    .tm-matching-card__header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding-bottom: var(--space-4);
      border-bottom: 1px solid var(--color-neutral-100);
    }
    
    .tm-matching-card__profile {
      display: flex;
      align-items: center;
      gap: var(--space-4);
    }
    
    .tm-matching-card__score-badge {
      display: flex;
      align-items: center;
      gap: var(--space-3);
      background-color: var(--color-neutral-50);
      padding: var(--space-2) var(--space-4);
      border-radius: var(--radius-full);
      border: 1px solid var(--color-neutral-200);
    }
    
    .tm-matching-card__score-text {
      font-size: var(--text-h2);
      font-weight: 800;
      font-family: 'Sora', sans-serif;
    }
    
    .text-high { color: var(--color-success-600); }
    .text-medium { color: var(--color-warning-600); }
    .text-low { color: var(--color-danger-600); }
    
    .tm-matching-card__body {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: var(--space-6);
    }
    
    .tm-matching-category {
      display: flex;
      flex-direction: column;
      gap: var(--space-2);
    }
    
    .tm-matching-category__header {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .tm-matching-category__name {
      font-size: var(--text-caption);
      font-weight: var(--font-weight-bold);
      color: var(--color-neutral-600);
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    
    .tm-matching-category__value {
      font-size: var(--text-caption);
      font-weight: var(--font-weight-bold);
    }
    
    .tm-matching-category__bar-bg {
      height: 8px;
      background-color: var(--color-neutral-200);
      border-radius: var(--radius-full);
      overflow: hidden;
    }
    
    .tm-matching-category__bar-fill {
      height: 100%;
      border-radius: var(--radius-full);
      transition: width 1s var(--ease-decelerate);
    }
    
    .bg-high { background-color: var(--color-success-500); }
    .bg-medium { background-color: var(--color-warning-500); }
    .bg-low { background-color: var(--color-danger-500); }
    
    .tm-matching-card__footer {
      display: flex;
      justify-content: flex-end;
      gap: var(--space-3);
      padding-top: var(--space-4);
    }
    
    /* Estilos de tabla mejorados */
    .tm-matching-table-wrapper {
      margin-top: var(--space-4);
      border: 1px solid var(--color-neutral-200);
      border-radius: var(--radius-md);
      overflow: hidden;
      box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    }

    .tm-matching-table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
      font-size: var(--text-body);
    }
    
    .tm-matching-table th {
      padding: var(--space-4) var(--space-5);
      font-weight: var(--font-weight-bold);
      color: var(--color-neutral-700);
      background-color: var(--color-neutral-50);
      border-bottom: 2px solid var(--color-neutral-200);
      font-size: var(--text-body-sm);
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }
    
    .tm-matching-table td {
      padding: var(--space-4) var(--space-5);
      border-bottom: 1px solid var(--color-neutral-100);
      vertical-align: middle;
      color: var(--color-neutral-800);
    }
    
    .tm-matching-table tbody tr:last-child td {
      border-bottom: none;
    }
    
    .tm-matching-table tbody tr:hover {
      background-color: var(--color-neutral-50);
    }

    .tm-status-icon {
      display: flex;
      justify-content: center;
      align-items: center;
    }
    
    @media (max-width: 1024px) {
      .tm-matching-card__body {
        grid-template-columns: repeat(3, 1fr);
      }
    }
    
    @media (max-width: 768px) {
      .tm-matching-card__header {
        flex-direction: column;
        align-items: flex-start;
        gap: var(--space-4);
      }
      .tm-matching-card__body {
        grid-template-columns: repeat(2, 1fr);
      }
    }
    
    @media (max-width: 480px) {
      .tm-matching-card__body {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body class="tm-reclutador-page">
  <div class="tm-dashboard-layout">

    <aside class="tm-sidebar">
      <div class="tm-sidebar__header">
        <img src="{{ asset('assets/images/logo-black.png') }}" alt="TalentMatch AI" class="tm-sidebar__logo">
      </div>
      <nav class="tm-sidebar__nav">
        <a href="{{ url('/reclutador/dashboard') }}" class="tm-sidebar__item">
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
        <a href="{{ url('/reclutador/matching') }}" class="tm-sidebar__item tm-sidebar__item--active">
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
      <div class="tm-matching-container">

        <div style="margin-bottom: var(--space-6);">
          <h2 class="tm-text-h2">Análisis de Matching</h2>
          <p class="tm-text-body" style="color: var(--color-neutral-600);">El ranking apoya la decisión del reclutador. La contratación y el descarte requieren una decisión humana.</p>
        </div>

        <div class="tm-matching-header">
          <div class="tm-form__group" style="flex: 1 1 260px; margin: 0;">
            <label class="tm-form__label" for="ofertaSelect">Seleccionar Oferta</label>
            <select id="ofertaSelect" class="tm-form__input" style="font-weight: var(--font-weight-bold);"></select>
          </div>
          <div class="tm-form__group" style="flex: 0 1 210px; margin: 0;">
            <label class="tm-form__label" for="ambito">Candidatos</label>
            <select id="ambito" class="tm-form__input">
              <option value="talentos">Base de talentos</option>
              <option value="postulados">Postulados a esta oferta</option>
            </select>
          </div>
          <div class="tm-form__group" style="flex: 0 1 240px; margin: 0;">
            <label class="tm-form__label" for="estrategiaSelect">Estrategia de evaluación</label>
            <select id="estrategiaSelect" class="tm-form__input">
              <option value="hybrid_llm">Híbrido + LLM (Gemini)</option>
              <option value="semantic_embeddings">Embeddings Semánticos (Gemini)</option>
              <option value="baseline_keywords">Línea Base (Palabras Clave)</option>
            </select>
          </div>
          <button id="evaluarTodos" class="tm-btn tm-btn--primary" style="height: 48px;">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
            Recalcular ranking
          </button>
        </div>

        <div class="tm-matching-list">

          </div>
      </div>
    </main>

  </div>

  <script src="{{ asset('js/services/reclutador.js') }}"></script>
</body>
</html>
