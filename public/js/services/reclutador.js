const ReclutadorUI = (() => {
  const $ = selector => document.querySelector(selector);
  const esc = escapeHtml;
  const params = new URLSearchParams(location.search);
  const page = location.pathname.split('/').filter(Boolean).pop()?.replace(/\.html$/, '') || '';
  const etapas = { enviada: 'Enviada', en_revision: 'En revisión', preseleccionado: 'Preseleccionado',
    entrevista: 'Entrevista', contratado: 'Contratado', descartado: 'Descartado', retirada: 'Retirada' };
  const enfoques = {
    hybrid_llm: 'Híbrido + LLM',
    semantic_embeddings: 'Embeddings Semánticos',
    baseline_keywords: 'Línea Base (Palabras Clave)'
  };
  const etiqueta = value => etapas[value] || value || 'Sin postulación';
  const iniciales = value => value.trim().split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase();
  const ubicacion = p => [p.ciudad, p.pais].filter(Boolean).join(', ');
  const porcentaje = n => n == null ? 'No aplica' : Number(n) + '%';
  const color = n => n >= 80 ? 'high' : n >= 60 ? 'medium' : 'low';
  const link = (vista, oferta, extras = {}) => ApiClient.appUrl('reclutador/' + vista + '?' + new URLSearchParams({ oferta, ...extras }));
  const perfilUrl = (oferta, id) => link('candidato-detalle', oferta, { id });
  const lista = (rows, render, vacio = 'Sin registros.') => rows.length ? rows.map(render).join('') : '<p>' + esc(vacio) + '</p>';
  const tags = rows => rows.map(r => `<span class="tm-tag">${esc([r.nombre, r.nivel].filter(Boolean).join(' · '))}</span>`).join(' ');
  const contexto = () => ({
    id_oferta_laboral: $('#ofertaSelect').value,
    ambito: $('#ambito')?.value || 'talentos',
    ...($('#estrategiaSelect') ? { estrategia: $('#estrategiaSelect').value } : {})
  });

  async function api(resource, fields = {}, method = 'GET') {
    const result = await ApiClient.reclutador(resource, method, fields);
    if (!result.success) throw new Error(result.message);
    return result.data;
  }

  function aviso(message, target = $('#aviso')) {
    target.textContent = message;
    target.hidden = !message;
  }

  async function accion(task, button = null, target = $('#aviso')) {
    if (button?.disabled) return;
    if (button) button.disabled = true;
    aviso('', target);
    try {
      await task();
    } catch (error) {
      aviso(error.message, target);
    } finally {
      if (button) button.disabled = false;
    }
  }

  function valores(root, values) {
    root.querySelectorAll('[data-valor]').forEach(el => { el.textContent = values[el.dataset.valor] ?? '—'; });
  }

  function anillo(row) {
    const n = row.puntaje_matching;
    const tone = { Alto: 'high', Medio: 'medium', Bajo: 'low' }[row.clasificacion] || 'low';
    return `<div class="tm-match-score tm-match-score--${tone}" title="${esc(row.clasificacion || 'Pendiente de evaluación')}">
      <svg class="tm-match-score__ring" viewBox="0 0 80 80" aria-hidden="true"><circle class="tm-match-score__ring-bg" cx="40" cy="40" r="34"/>
        <circle class="tm-match-score__ring-fill" cx="40" cy="40" r="34" style="stroke-dashoffset:${213.6 * (1 - Number(n) / 100)}"/></svg>
      <span class="tm-match-score__value">${n == null ? '—' : porcentaje(n)}</span></div>`;
  }

  function barras(detalles) {
    return lista(detalles, d => `<div class="tm-panel__analisis-item"><span class="tm-panel__analisis-label">${esc(d.criterio)}</span>
      <div class="tm-panel__analisis-bar"><div class="tm-panel__analisis-bar-fill" style="width:${Number(d.puntaje)}%"></div></div>
      <span class="tm-panel__analisis-value">${porcentaje(d.puntaje)}</span></div>`, 'Pendiente de evaluación.');
  }

  function card(row, oferta, panel) {
    const url = perfilUrl(oferta, row.id_postulante);
    const accionBtn = panel
      ? `<button class="tm-btn tm-btn--secondary tm-btn--sm" data-panel="${Number(row.id_postulante)}">Ver resumen</button>`
      : `<a class="tm-btn tm-btn--secondary tm-btn--sm" href="${esc(url)}">Ver perfil completo</a>`;
    return `<article class="tm-card tm-candidato-card">
      <div class="tm-candidato-card__header"><div class="tm-candidato-card__info">
        <div class="tm-candidato-card__avatar"><span class="tm-avatar">${esc(iniciales(row.nombre_completo))}</span></div>
        <div class="tm-candidato-card__details"><h3 class="tm-candidato-card__name">${esc(row.nombre_completo)}</h3>
          <p class="tm-candidato-card__title">${esc(row.titular_profesional)}</p>
          <p class="tm-candidato-card__meta">${esc(ubicacion(row))} · ${Number(row.anos_experiencia)} años exp.</p></div></div>
        <div class="tm-candidato-card__match">${anillo(row)}<span class="tm-match-score__label">${esc(row.clasificacion || 'Pendiente')}</span></div></div>
      <div class="tm-candidato-card__skills">${tags(row.postulante_competencia)}</div>
      ${alerta(row)}<div style="margin-top:var(--space-4)">${accionBtn}</div></article>`;
  }

  function alerta(row) {
    const faltantes = Array.isArray(row.obligatorios_faltantes) ? row.obligatorios_faltantes : [];
    if (faltantes.length) {
      return `<div class="tm-matching-alert" role="alert"><strong>Requisitos obligatorios faltantes</strong>${esc(faltantes.join(', '))}</div>`;
    }
    const primeraLinea = row.justificacion_semantica?.split('\n')[0] || '';
    return primeraLinea.startsWith('Obligatorios faltantes:')
      ? `<div class="tm-matching-alert" role="alert"><strong>Alerta de requisitos</strong>${esc(primeraLinea)}</div>`
      : '';
  }

  function trazaHtml(traza) {
    if (!traza) return '';
    const estadoBadge = traza.estado === 'ok'
      ? '<span class="tm-badge tm-badge--success">ok</span>'
      : `<span class="tm-badge tm-badge--warning">${esc(traza.estado)}</span>`;
    const tokens = (traza.tokens_entrada != null || traza.tokens_salida != null)
      ? `${traza.tokens_entrada ?? 0} entrada / ${traza.tokens_salida ?? 0} salida`
      : '0 / 0';
    return `<details class="tm-matching-trace">
      <summary><span>Ver traza técnica IA</span>${estadoBadge}</summary>
      <div class="tm-matching-trace__grid">
        <div class="tm-matching-trace__item"><span class="tm-matching-trace__label">Estrategia</span><span class="tm-matching-trace__value">${esc(enfoques[traza.enfoque] || traza.enfoque)}</span></div>
        <div class="tm-matching-trace__item"><span class="tm-matching-trace__label">Modelo</span><span class="tm-matching-trace__value">${esc(traza.modelo)}</span></div>
        <div class="tm-matching-trace__item"><span class="tm-matching-trace__label">Latencia</span><span class="tm-matching-trace__value">${Number(traza.latencia_ms)} ms</span></div>
        <div class="tm-matching-trace__item"><span class="tm-matching-trace__label">Tokens</span><span class="tm-matching-trace__value">${esc(tokens)}</span></div>
        <div class="tm-matching-trace__item"><span class="tm-matching-trace__label">Estado</span><span class="tm-matching-trace__value">${esc(traza.estado)}${traza.cache_hit ? ' (cache)' : ''}</span></div>
      </div>
      ${traza.error_detalle ? `<p style="margin-top:var(--space-2);color:var(--color-warning-700, #B45309);">Detalle fallback: ${esc(traza.error_detalle)}</p>` : ''}
    </details>`;
  }

  function mostrarOfertas(rows) {
    const grid = $('.tm-ofertas-grid');
    if (!rows.length) grid.textContent = 'Aún no tienes ofertas asignadas.';
    for (const row of rows) {
      const item = $('#ofertaCard').content.cloneNode(true);
      valores(item, { ...row, publicacion: row.fecha_publicacion?.slice(0, 10) || 'Sin publicar' });
      const estado = { activa:'success', en_revision:'warning', pausada:'warning', cerrada:'neutral', borrador:'neutral' };
      item.querySelector('[data-valor="estado"]').classList.add('tm-badge--' + (estado[row.estado] || 'neutral'));
      const id = row.id_oferta_laboral;
      item.querySelector('[data-ranking]').href = link('matching', id);
      const detail = item.querySelector('[data-detalle]');
      const btn = item.querySelector('[data-opciones]');
      detail.innerHTML = `<p>${esc(row.descripcion)}</p>
        ${lista(row.requisitos, r => `<p>${esc(r.nombre)} · ${esc(r.nivel_requerido)} ${r.obligatorio ? '(obligatorio)' : '(deseable)'}</p>`, 'Sin requisitos de catálogo.')}
        <a class="tm-btn tm-btn--secondary tm-btn--sm" href="${esc(link('candidatos', id, {ambito:'postulados'}))}">Ver postulaciones</a>`;
      btn.onclick = () => { detail.hidden = !detail.hidden; btn.setAttribute('aria-expanded', String(!detail.hidden)); };
      grid.append(item);
    }
  }

  let revision = 0;
  let panelActual = 0;
  function cerrarPanel() {
    panelActual++;
    $('#candidatoPanel')?.classList.remove('tm-panel-visible');
    $('.tm-reclutador-dashboard__content')?.classList.remove('has-panel-open');
  }

  async function panel(id) {
    const actual = ++panelActual;
    const oferta = contexto().id_oferta_laboral;
    const row = await api('candidatos', {id_oferta_laboral:oferta, id});
    if (actual !== panelActual) return;
    const el = $('#candidatoPanel');
    el.innerHTML = `<div class="tm-panel" style="position:relative">
      <button class="tm-panel__close" aria-label="Cerrar panel">×</button>
      <div class="tm-panel__header"><span class="tm-avatar tm-avatar--lg">${esc(iniciales(row.nombre_completo))}</span>
        <div class="tm-panel__info"><h3 class="tm-panel__name">${esc(row.nombre_completo)}</h3><p class="tm-panel__title">${esc(row.titular_profesional)}</p>
        <p class="tm-panel__meta">${esc(ubicacion(row))}</p></div><div class="tm-panel__match">${anillo(row)}</div></div>
      <div class="tm-panel__section"><h4 class="tm-panel__section-title">Competencias</h4><div class="tm-panel__tags">${tags(row.postulante_competencia)}</div></div>
      <div class="tm-panel__section"><h4 class="tm-panel__section-title">Evaluación por criterio</h4>${barras(row.detalle)}</div>
      <div class="tm-panel__section"><div class="tm-panel__summary">${esc(row.justificacion_semantica || 'Pendiente de evaluación.')}</div></div>
      <div class="tm-panel__actions"><a class="tm-btn tm-btn--primary tm-btn--sm" href="${esc(perfilUrl(oferta,id))}">Ver perfil completo</a>
      ${row.url_cv ? `<a class="tm-btn tm-btn--secondary tm-btn--sm" href="${esc(ApiClient.cvUrl(row.id_curriculum))}">Descargar CV</a>` : 'CV no disponible'}</div></div>`;
    el.querySelector('button').onclick = cerrarPanel;
    el.classList.add('tm-panel-visible');
    $('.tm-reclutador-dashboard__content').classList.add('has-panel-open');
  }

  function filtrar(rows) {
    const q = $('#buscar').value.trim().toLocaleLowerCase();
    const nivel = $('#experiencia').value;
    const min = $('#minimo').value;
    return rows.filter(row => {
      const texto = [row.nombre_completo, row.titular_profesional, row.resumen_biografico,
        ...row.postulante_competencia.map(c => c.nombre)].join(' ').toLocaleLowerCase();
      const anos = row.meses_experiencia / 12;
      const experiencia = { jr: anos >= 1 && anos < 3, ssr: anos >= 3 && anos < 5, sr: anos >= 5 };
      return texto.includes(q) && (!nivel || experiencia[nivel]) && (!min || (row.puntaje_matching != null && Number(row.puntaje_matching) >= Number(min)));
    });
  }

  function tabla(detalles) {
    return `<div class="tm-matching-table-wrapper"><table class="tm-matching-table">
      <thead><tr><th>Criterio</th><th>La oferta pide</th><th>El candidato tiene</th><th>Resultado</th></tr></thead>
      <tbody>${detalles.map(d => `<tr><td>${esc(d.criterio)}</td><td>${esc(d.valor_oferta || '—')}</td><td>${esc(d.valor_postulante || '—')}</td>
        <td style="white-space:pre-wrap;">${porcentaje(d.puntaje)} · ${esc(d.observacion)}</td></tr>`).join('')}</tbody></table></div>`;
  }

  function rankingCard(row, oferta) {
    const id = Number(row.id_postulante);
    const puntuacion = row.puntaje_matching;
    const explicacion = row.justificacion_semantica
      ? `<div class="tm-matching-explanation">${esc(row.justificacion_semantica)}<div class="tm-matching-explanation__meta">Apoyo a la decisión humana · Motor: ${esc(row.modelo_ia_utilizado || 'Sin evaluar')}</div></div>`
      : '';
    return `<article class="tm-matching-card" data-candidato="${id}">
      <div class="tm-matching-card__header"><div class="tm-matching-card__profile"><span class="tm-avatar">${esc(iniciales(row.nombre_completo))}</span>
      <div><h3 class="tm-text-h4">${esc(row.nombre_completo)}</h3><p class="tm-text-body-sm">${esc(row.titular_profesional)}</p></div></div>
      <div class="tm-matching-card__score-badge"><span>${esc(row.clasificacion || 'Pendiente')}</span>
      <span class="tm-matching-card__score-text text-${{Alto:'high',Medio:'medium',Bajo:'low'}[row.clasificacion] || 'low'}">${puntuacion == null ? '—' : porcentaje(puntuacion)}</span></div></div>
      ${alerta(row)}
      <div class="tm-matching-card__body">${row.detalle.map(d => `<div class="tm-matching-category"><div class="tm-matching-category__header">
        <span class="tm-matching-category__name">${esc(d.criterio)}</span><span class="tm-matching-category__value">${porcentaje(d.puntaje)}</span></div>
        <div class="tm-matching-category__bar-bg"><div class="tm-matching-category__bar-fill bg-${color(d.puntaje)}" style="width:${Number(d.puntaje)}%"></div></div></div>`).join('')}</div>
      ${explicacion}
      ${trazaHtml(row.traza)}
      <div class="tm-matching-card__footer"><a class="tm-btn tm-btn--secondary" href="${esc(perfilUrl(oferta,id))}">Ver perfil</a>
      <button class="tm-btn tm-btn--secondary" data-recalcular>Evaluar candidato</button>
      <button class="tm-btn tm-btn--secondary tm-btn-match-detail" data-historial aria-expanded="false">Detalle e historial</button></div>
      <div data-versiones hidden></div></article>`;
  }

  async function actualizar() {
    const actual = ++revision;
    cerrarPanel();
    const fields = contexto();
    const matching = page === 'matching';
    const dash = page === 'dashboard';
    const target = matching ? $('.tm-matching-list') : dash ? $('.tm-reclutador-dashboard__candidatos') : $('.tm-candidatos-grid');
    target.replaceChildren();
    const queryFields = { id_oferta_laboral: fields.id_oferta_laboral, ambito: fields.ambito };
    const rows = fields.id_oferta_laboral ? await api(matching ? 'matching' : 'candidatos', queryFields) : [];
    if (actual !== revision) return;
    const visibles = page === 'candidatos' ? filtrar(rows) : rows;
    if (dash) $('.tm-reclutador-dashboard__section-header .tm-badge').textContent = visibles.length + ' candidatos';
    target.innerHTML = lista(visibles, row => matching ? rankingCard(row, fields.id_oferta_laboral) : card(row, fields.id_oferta_laboral, dash), 'Sin candidatos para esta selección.');
  }

  async function recalcular(fields) {
    const list = $('.tm-matching-list');
    const header = $('.tm-matching-header');
    list.inert = header.inert = true;
    list.setAttribute('aria-busy', 'true');
    try {
      await api('matching/evaluar', fields, 'POST');
      await actualizar();
    } finally {
      list.inert = header.inert = false;
      list.removeAttribute('aria-busy');
    }
  }

  function opcionesOfertas(rows, preferida) {
    const select = $('#ofertaSelect');
    select.replaceChildren(...rows.map(r => new Option(r.titulo_puesto + ' · ' + r.codigo_oferta, r.id_oferta_laboral)));
    if (rows.some(r => String(r.id_oferta_laboral) === preferida)) select.value = preferida;
  }

  async function iniciar() {
    const ofertas = await api('ofertas');
    if (page === 'ofertas') { mostrarOfertas(ofertas); return; }
    const seleccion = params.get('oferta');
    if (seleccion && !ofertas.some(r => String(r.id_oferta_laboral) === seleccion)) throw new Error('Esta oferta no está asignada a tu cuenta.');
    opcionesOfertas(ofertas, seleccion);
    if ($('#ambito') && params.get('ambito') === 'postulados') $('#ambito').value = 'postulados';
    if ($('#area')) {
      const areas = new Map(ofertas.filter(o => o.id_area).map(o => [o.id_area, o.area]));
      $('#area').replaceChildren(new Option('Todas las áreas',''), ...Array.from(areas, ([id,nombre]) => new Option(nombre,id)));
      $('#area').onchange = () => {
        opcionesOfertas(ofertas.filter(o => !$('#area').value || String(o.id_area) === $('#area').value), $('#ofertaSelect').value);
        accion(actualizar);
      };
      $('main form').onsubmit = e => { e.preventDefault(); accion(actualizar); };
    }
    if ($('#metricas')) {
      const m = await api('dashboard');
      $('#metricas').textContent = [m.ofertas_activas + ' ofertas activas', m.entrevistas_proximas + ' entrevistas próximas',
        m.evaluaciones_pendientes + ' evaluaciones pendientes', ...Object.entries(m.postulaciones_por_etapa).map(([k,v]) => etiqueta(k) + ': ' + v)].join(' · ');
    }
    $('#ofertaSelect').onchange = () => accion(actualizar);
    if ($('#ambito')) $('#ambito').onchange = () => accion(actualizar);
    if ($('#evaluarTodos')) {
      $('#evaluarTodos').disabled = !ofertas.length;
      $('#evaluarTodos').onclick = e => accion(() => recalcular(contexto()), e.currentTarget);
    }
    await actualizar();
  }

  document.addEventListener('click', event => {
    const menu = $('#profileDropdownMenu');
    if ($('#profileDropdownBtn')?.contains(event.target)) menu?.classList.toggle('is-active');
    else if (menu && !menu.contains(event.target)) menu.classList.remove('is-active');
    const btn = event.target.closest('button');
    if (!btn) return;
    if (btn.matches('.tm-navbar__toggle')) $('.tm-dashboard-layout').classList.toggle('tm-sidebar-collapsed');
    if (btn.hasAttribute('data-panel')) accion(() => panel(btn.dataset.panel), btn);
    const article = btn.closest('[data-candidato]');
    if (!article) return;
    const fields = {...contexto(), id_postulante: article.dataset.candidato};
    if (btn.hasAttribute('data-recalcular')) accion(() => recalcular(fields), btn);
    if (btn.hasAttribute('data-historial')) accion(async () => {
      const box = article.querySelector('[data-versiones]');
      if (box.hidden) {
        const [row] = await api('matching', { id_oferta_laboral: fields.id_oferta_laboral, ambito: fields.ambito, id_postulante: fields.id_postulante });
        box.innerHTML = lista(row.historial, v => `<section style="margin-top:var(--space-4);"><h4 class="tm-text-h4">${esc(v.fecha_evaluacion)} UTC · ${porcentaje(v.puntaje_matching)} · ${esc(v.clasificacion)}</h4>
          <p>${esc(v.modelo_ia_utilizado || 'Registro anterior sin motor identificado')}</p><p style="white-space:pre-wrap;">${esc(v.justificacion_semantica)}</p>${trazaHtml(v.traza)}${tabla(v.detalle)}</section>`, 'Todavía no hay evaluaciones.');
      }
      box.hidden = !box.hidden;
      btn.setAttribute('aria-expanded', String(!box.hidden));
    }, btn);
  });
  if (page !== 'candidato-detalle') accion(iniciar);
  return { $, esc, params, etapas, etiqueta, iniciales, ubicacion, api, accion, aviso, valores, anillo, barras, tags, lista, link };
})();
