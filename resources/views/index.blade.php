<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="api-base" content="{{ rtrim(url('/api/v1'), '/') }}">
  <meta name="app-base" content="{{ rtrim(url('/'), '/') }}">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TalentMatch AI | El Encuentro</title>
  <meta name="description" content="Portal de ofertas, postulaciones y evaluación de afinidad por criterios.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bungee&family=Nunito:wght@400;500;600;700&family=Syne:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="{{ asset('css/variables.css') }}">
  <link rel="stylesheet" href="{{ asset('css/reset.css') }}">
  <link rel="stylesheet" href="{{ asset('css/animations.css') }}">
  <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}">
  <link rel="stylesheet" href="{{ asset('css/responsive.css') }}">

  <link rel="stylesheet" href="{{ asset('css/pages/landing.css') }}">
</head>
<body>

  <header class="tm-landing-navbar" id="top">
    <div class="tm-landing-navbar__container">
      <img src="{{ asset('assets/images/logo-black.png') }}" alt="TalentMatch AI" class="tm-landing-navbar__logo">

      <button class="tm-landing-navbar__hamburger" id="navToggle" aria-label="Abrir menú">
        <span></span><span></span><span></span>
      </button>

      <nav class="tm-landing-navbar__menu" id="navMenu">
        <a href="#como-funciona" class="tm-landing-navbar__link">Cómo funciona</a>
        <a href="#beneficios" class="tm-landing-navbar__link">Beneficios</a>
        <a href="#alcance" class="tm-landing-navbar__link">Flujo</a>
        <a href="#faq" class="tm-landing-navbar__link">FAQ</a>
      </nav>

      <div class="tm-landing-navbar__actions">
        <a href="{{ url('/auth/login') }}" class="tm-btn tm-btn--ghost">Iniciar Sesión</a>
        <a href="{{ url('/auth/registro-empresa') }}" class="tm-btn tm-btn--primary">Registrar empresa</a>
      </div>
    </div>
  </header>

  <main>

    <section class="tm-hero">
      <h1 class="tm-hero__title">
        Un <span class="tm-hero__title--accent">encuentro</span><br>entre Talento y Empresas
      </h1>
      <p class="tm-hero__subtitle">Publica ofertas, postula y compara perfiles con requisitos definidos por cada empresa.</p>

      <div class="tm-hero__actions">
        <a href="{{ url('/auth/registro-empresa') }}" class="tm-btn tm-btn--primary tm-btn--lg">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
          Soy Empresa
        </a>
        <a href="{{ url('/auth/registro-postulante') }}" class="tm-btn tm-btn--secondary tm-btn--lg">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          Soy Talento
        </a>
      </div>
    </section>

    <section class="tm-stats" aria-label="Indicadores de la plataforma" aria-live="polite">
      <div class="tm-stats__inner">
        <div class="tm-stats__item">
          <span class="tm-stats__number" data-estadistica="empresas_verificadas">—</span>
          <span class="tm-stats__label">Empresas verificadas</span>
        </div>
        <div class="tm-stats__divider"></div>
        <div class="tm-stats__item">
          <span class="tm-stats__number" data-estadistica="ofertas_activas">—</span>
          <span class="tm-stats__label">Ofertas activas</span>
        </div>
        <div class="tm-stats__divider"></div>
        <div class="tm-stats__item">
          <span class="tm-stats__number" data-estadistica="postulantes_registrados">—</span>
          <span class="tm-stats__label">Postulantes registrados</span>
        </div>
        <div class="tm-stats__divider"></div>
        <div class="tm-stats__item">
          <span class="tm-stats__number" data-estadistica="evaluaciones_registradas">—</span>
          <span class="tm-stats__label">Evaluaciones registradas</span>
        </div>
      </div>
    </section>

    <section id="como-funciona" class="tm-how">
      <div class="tm-how__container">
        <div class="tm-section-header">
          <span class="tm-section-header__label">Proceso simple</span>
          <h2 class="tm-section-header__title">Conecta en 3 pasos</h2>
          <p class="tm-section-header__desc">Consulta los pasos para publicar una oferta o enviar una postulación.</p>
        </div>

        <div class="tm-how__tabs">
          <button class="tm-how__tab tm-how__tab--active" data-tab="empresa">Para Empresas</button>
          <button class="tm-how__tab" data-tab="talento">Para Talento</button>
        </div>

        <div class="tm-how__steps" id="stepsEmpresa">
          <div class="tm-step">
            <div class="tm-step__number">01</div>
            <div class="tm-step__content">
              <h3 class="tm-step__title">Publica tu oferta</h3>
              <p class="tm-step__desc">Define el puesto, la experiencia requerida y las competencias de la oferta.</p>
            </div>
          </div>
          <div class="tm-step__arrow">→</div>
          <div class="tm-step">
            <div class="tm-step__number">02</div>
            <div class="tm-step__content">
              <h3 class="tm-step__title">Compara perfiles</h3>
              <p class="tm-step__desc">Compara los perfiles registrados con los requisitos de la oferta.</p>
            </div>
          </div>
          <div class="tm-step__arrow">→</div>
          <div class="tm-step">
            <div class="tm-step__number">03</div>
            <div class="tm-step__content">
              <h3 class="tm-step__title">Revisa y entrevista</h3>
              <p class="tm-step__desc">Revisa perfiles, agenda entrevistas y decide cómo avanza el proceso.</p>
            </div>
          </div>
        </div>

        <div class="tm-how__steps tm-how__steps--hidden" id="stepsTalento">
          <div class="tm-step">
            <div class="tm-step__number">01</div>
            <div class="tm-step__content">
              <h3 class="tm-step__title">Completa tu perfil</h3>
              <p class="tm-step__desc">Registra tu formación y competencias y adjunta tu CV en PDF.</p>
            </div>
          </div>
          <div class="tm-step__arrow">→</div>
          <div class="tm-step">
            <div class="tm-step__number">02</div>
            <div class="tm-step__content">
              <h3 class="tm-step__title">Explora ofertas</h3>
              <p class="tm-step__desc">Busca por área o modalidad y guarda las ofertas que te interesen.</p>
            </div>
          </div>
          <div class="tm-step__arrow">→</div>
          <div class="tm-step">
            <div class="tm-step__number">03</div>
            <div class="tm-step__content">
              <h3 class="tm-step__title">Envía tu postulación</h3>
              <p class="tm-step__desc">Envía tu postulación y consulta el historial, las entrevistas y los mensajes.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="beneficios" class="tm-features">
      <div class="tm-features__container">
        <div class="tm-section-header">
          <span class="tm-section-header__label">Tecnología de punta</span>
          <h2 class="tm-section-header__title">¿Por qué elegir TalentMatch AI?</h2>
          <p class="tm-section-header__desc">Herramientas para consultar requisitos, gestionar postulaciones y coordinar entrevistas.</p>
        </div>

        <div class="tm-features__grid tm-stagger-children">
          <article class="tm-feature-card">
            <div class="tm-feature-card__icon">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/>
              </svg>
            </div>
            <h3 class="tm-feature-card__title">Afinidad por criterios</h3>
            <p class="tm-feature-card__text">El ranking pondera la experiencia, formación, tecnologías, competencias e idiomas que pide la oferta.</p>
          </article>

          <article class="tm-feature-card">
            <div class="tm-feature-card__icon">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
              </svg>
            </div>
            <h3 class="tm-feature-card__title">Desglose de requisitos</h3>
            <p class="tm-feature-card__text">El desglose identifica los requisitos obligatorios faltantes. El equipo de selección decide cómo avanza cada candidatura.</p>
          </article>

          <article class="tm-feature-card">
            <div class="tm-feature-card__icon">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
              </svg>
            </div>
            <h3 class="tm-feature-card__title">Seguimiento del proceso</h3>
            <p class="tm-feature-card__text">Registra cambios de etapa y consulta el historial de las postulaciones.</p>
          </article>

          <article class="tm-feature-card">
            <div class="tm-feature-card__icon">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
              </svg>
            </div>
            <h3 class="tm-feature-card__title">Acceso autorizado al CV</h3>
            <p class="tm-feature-card__text">El CV en PDF se descarga mediante una sesión con permisos sobre la postulación.</p>
          </article>

          <article class="tm-feature-card">
            <div class="tm-feature-card__icon">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
                <line x1="6" y1="20" x2="6" y2="14"/>
              </svg>
            </div>
            <h3 class="tm-feature-card__title">Indicadores por rol</h3>
            <p class="tm-feature-card__text">Cada panel muestra indicadores de las ofertas, perfiles o postulaciones que le corresponden.</p>
          </article>

          <article class="tm-feature-card">
            <div class="tm-feature-card__icon">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
              </svg>
            </div>
            <h3 class="tm-feature-card__title">Comunicación interna</h3>
            <p class="tm-feature-card__text">Agenda entrevistas y envía mensajes desde la postulación.</p>
          </article>
        </div>
      </div>
    </section>

    <section id="alcance" class="tm-testimonials">
      <div class="tm-testimonials__container">
        <div class="tm-section-header">
          <span class="tm-section-header__label">Proceso de selección</span>
          <h2 class="tm-section-header__title">Del perfil a la entrevista</h2>
        </div>

        <div class="tm-testimonials__grid tm-stagger-children">
          <article class="tm-testimonial-card">
            <h3 class="tm-testimonial-card__name">Ofertas</h3>
            <p class="tm-testimonial-card__quote">Define las condiciones de la oferta y asigna a los reclutadores responsables.</p>
            <p class="tm-testimonial-card__role">Empresa</p>
          </article>

          <article class="tm-testimonial-card tm-testimonial-card--featured">
            <h3 class="tm-testimonial-card__name">Perfil y CV</h3>
            <p class="tm-testimonial-card__quote">Registra tus competencias, adjunta tu CV en PDF y consulta el estado de tus postulaciones.</p>
            <p class="tm-testimonial-card__role">Postulante</p>
          </article>

          <article class="tm-testimonial-card">
            <h3 class="tm-testimonial-card__name">Selección</h3>
            <p class="tm-testimonial-card__quote">Consulta el desglose de afinidad, cambia etapas y agenda entrevistas.</p>
            <p class="tm-testimonial-card__role">Reclutador</p>
          </article>
        </div>
      </div>
    </section>

    <section id="faq" class="tm-faq">
      <div class="tm-faq__container">
        <div class="tm-section-header">
          <span class="tm-section-header__label">Preguntas frecuentes</span>
          <h2 class="tm-section-header__title">Resolvemos tus dudas</h2>
        </div>

        <div class="tm-faq__list">
          <details class="tm-faq__item">
            <summary class="tm-faq__question">
              ¿Cómo funciona el algoritmo de matching?
              <span class="tm-faq__icon">+</span>
            </summary>
            <div class="tm-faq__answer">
              <p>El motor aplica reglas ponderadas a los requisitos de la oferta y al perfil. La puntuación apoya la decisión del reclutador.</p>
            </div>
          </details>

          <details class="tm-faq__item">
            <summary class="tm-faq__question">
              ¿Cómo creo un perfil?
              <span class="tm-faq__icon">+</span>
            </summary>
            <div class="tm-faq__answer">
              <p>Regístrate como postulante, completa tus datos y adjunta un CV en PDF.</p>
            </div>
          </details>

          <details id="acceso-datos" class="tm-faq__item">
            <summary class="tm-faq__question">
              ¿Qué pasa con la privacidad de mis datos?
              <span class="tm-faq__icon">+</span>
            </summary>
            <div class="tm-faq__answer">
              <p>Una empresa y sus reclutadores asignados pueden consultar el CV asociado a una postulación. Los reclutadores pueden comparar perfiles registrados desde sus ofertas asignadas.</p>
            </div>
          </details>

          <details class="tm-faq__item">
            <summary class="tm-faq__question">
              ¿Cuánto tiempo tarda en aparecer candidatos o empleos?
              <span class="tm-faq__icon">+</span>
            </summary>
            <div class="tm-faq__answer">
              <p>Las ofertas publicadas aparecen mientras estén activas y vigentes. La afinidad se calcula al postular o cuando el reclutador ejecuta el ranking.</p>
            </div>
          </details>

          <details class="tm-faq__item">
            <summary class="tm-faq__question">
              ¿Cómo busco ofertas?
              <span class="tm-faq__icon">+</span>
            </summary>
            <div class="tm-faq__answer">
              <p>Filtra las vacantes por área o modalidad y revisa la ubicación en el detalle de la oferta.</p>
            </div>
          </details>
        </div>
      </div>
    </section>

    <section class="tm-cta">
      <div class="tm-cta__container">
        <h2 class="tm-cta__title">Empieza tu <span>proceso de selección</span></h2>
        <p class="tm-cta__subtitle">Crea una cuenta para publicar ofertas o enviar postulaciones.</p>
        <div class="tm-cta__actions">
          <a href="{{ url('/auth/registro-empresa') }}" class="tm-btn tm-btn--primary tm-btn--lg">Publicar una oferta</a>
          <a href="{{ url('/auth/registro-postulante') }}" class="tm-btn tm-btn--secondary tm-btn--lg">Encontrar empleo</a>
        </div>
      </div>
    </section>

  </main>

  <footer class="tm-landing-footer">
    <div class="tm-landing-footer__container">
      <div class="tm-landing-footer__brand">
        <img src="{{ asset('assets/images/logo-black.png') }}" alt="TalentMatch AI" class="tm-landing-footer__logo">
        <p class="tm-landing-footer__tagline">Ofertas, perfiles y seguimiento de postulaciones.</p>
      </div>

      <div class="tm-landing-footer__links">
        <div class="tm-landing-footer__col">
          <h4 class="tm-landing-footer__heading">Plataforma</h4>
          <a href="{{ url('/auth/registro-empresa') }}">Para Empresas</a>
          <a href="{{ url('/auth/registro-postulante') }}">Para Postulantes</a>
          <a href="#beneficios">Beneficios</a>
        </div>
        <div class="tm-landing-footer__col">
          <h4 class="tm-landing-footer__heading">Cómo se usa</h4>
          <a href="#como-funciona">Cómo funciona</a>
          <a href="#acceso-datos">Acceso a datos y CV</a>
          <a href="#alcance">Flujo de selección</a>
        </div>
        <div class="tm-landing-footer__col">
          <h4 class="tm-landing-footer__heading">Soporte</h4>
          <a href="{{ url('/auth/login') }}">Iniciar sesión</a>
          <a href="#faq">FAQ</a>
        </div>
      </div>
    </div>
    <div class="tm-landing-footer__bottom">
      <p>&copy; 2026 TalentMatch AI. Todos los derechos reservados.</p>
      <a href="#top" class="tm-landing-footer__back-top">↑ Volver arriba</a>
    </div>
  </footer>

  <script src="{{ asset('js/services/landing-stats.js') }}" defer></script>
  <script>

    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    navToggle.addEventListener('click', () => {
      navMenu.classList.toggle('is-open');
      navToggle.classList.toggle('is-open');
    });
    navMenu.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', () => {
        navMenu.classList.remove('is-open');
        navToggle.classList.remove('is-open');
      });
    });


    const tabs = document.querySelectorAll('.tm-how__tab');
    const stepsEmpresa = document.getElementById('stepsEmpresa');
    const stepsTalento = document.getElementById('stepsTalento');
    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('tm-how__tab--active'));
        tab.classList.add('tm-how__tab--active');
        if (tab.dataset.tab === 'empresa') {
          stepsEmpresa.classList.remove('tm-how__steps--hidden');
          stepsTalento.classList.add('tm-how__steps--hidden');
        } else {
          stepsTalento.classList.remove('tm-how__steps--hidden');
          stepsEmpresa.classList.add('tm-how__steps--hidden');
        }
      });
    });

    // sticky navbar shadow on scroll
    const navbar = document.querySelector('.tm-landing-navbar');
    window.addEventListener('scroll', () => {
      navbar.classList.toggle('tm-landing-navbar--scrolled', window.scrollY > 20);
    });

    // intersection observer for scroll-in animations
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('tm-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });

    document.querySelectorAll('.tm-feature-card, .tm-testimonial-card, .tm-step, .tm-faq__item').forEach(el => {
      el.classList.add('tm-observe');
      observer.observe(el);
    });
  </script>

</body>
</html>
