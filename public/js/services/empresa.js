(() => {
  const page = location.pathname.split('/').filter(Boolean).pop().replace('.html', '');
  const query = new URLSearchParams(location.search);
  const id = query.get('id');
  const $ = selector => document.querySelector(selector);
  const esc = escapeHtml;
  const labels = { borrador: 'Borrador', en_revision: 'En revisión', activa: 'Activa', pausada: 'Pausada', cerrada: 'Cerrada' };
  const states = { borrador: ['activa', 'en_revision', 'cerrada'], en_revision: ['activa', 'borrador', 'cerrada'],
    activa: ['pausada', 'cerrada'], pausada: ['activa', 'cerrada'], cerrada: [] };

  async function data(request) {
    const response = await request;
    if (!response.success) throw new Error(response.message);
    return response.data;
  }

  function message(text) {
    const notice = $('#empresaAviso');
    notice.textContent = text;
    notice.hidden = !text;
  }

  async function doAction(button, task) {
    if (button) button.disabled = true;
    message('');
    try {
      await task();
    } catch (error) {
      message(error.message);
    } finally {
      if (button) button.disabled = false;
    }
  }

  const initials = name => String(name || '').trim().split(/\s+/).slice(0, 2).map(word => word.charAt(0)).join('').toUpperCase();
  const label = value => labels[value] || String(value || '').replaceAll('_', ' ');
  const badge = state => `<span class="tm-badge tm-badge--${({activa:'success', en_revision:'warning', pausada:'warning'})[state] || 'neutral'}">${esc(label(state))}</span>`;
  const detailUrl = item => ApiClient.appUrl('empresa/oferta-detalle?id=' + encodeURIComponent(item.id_oferta_laboral));
  const editUrl = id => ApiClient.appUrl('empresa/oferta-formulario?id=' + encodeURIComponent(id));
  const recUrl = item => ApiClient.appUrl('empresa/reclutador-detalle?id=' + encodeURIComponent(item.id_reclutador));

  function offerCard(item, extra = '') {
    return `<div class="tm-card tm-oferta-card">
      <div class="tm-oferta-card__header"><h3 class="tm-oferta-card__title">${esc(item.titulo_puesto)}</h3>${badge(item.estado)}</div>
      <div class="tm-oferta-card__meta">
        <span class="tm-oferta-card__area">${esc(item.area)}</span>
        <span class="tm-oferta-card__modality">${esc(item.modalidad)}</span>
        <span class="tm-oferta-card__location">${esc(item.ubicacion)}</span>
      </div>
      <div class="tm-oferta-card__stats">
        <div class="tm-oferta-card__stat"><span class="tm-oferta-card__stat-value">${esc(item.postulaciones)}</span><span class="tm-oferta-card__stat-label">Postulaciones</span></div>
        ${item.en_revision == null ? '' : `<div class="tm-oferta-card__stat"><span class="tm-oferta-card__stat-value">${esc(item.en_revision)}</span><span class="tm-oferta-card__stat-label">En revisión</span></div>
        <div class="tm-oferta-card__stat"><span class="tm-oferta-card__stat-value">${esc(item.preseleccionados)}</span><span class="tm-oferta-card__stat-label">Preseleccionados</span></div>`}
      </div>
      <div class="tm-oferta-card__footer">
        <a class="tm-btn tm-btn--secondary tm-btn--sm" href="${detailUrl(item)}">Ver detalle</a>
        <a class="tm-btn tm-btn--ghost tm-btn--sm" href="${editUrl(item.id_oferta_laboral)}">Editar</a>${extra}
      </div></div>`;
  }

  function displayCards(offers) {
    $('#ofertasContainer').innerHTML = offers.map(item => offerCard(item)).join('') || '<p>No hay ofertas para mostrar.</p>';
  }

  async function dashboard() {
    const [stats, team] = await Promise.all([data(ApiClient.empresaDashboard()), data(ApiClient.getReclutadores())]);
    const counts = [stats.estados.activa || 0, stats.postulaciones.total, stats.postulaciones.en_revision, stats.postulaciones.contratados];
    document.querySelectorAll('.tm-metric-card__value').forEach((el, index) => { el.textContent = counts[index]; });
    displayCards(stats.recientes);
    $('#equipo').innerHTML = team.slice(0, 6).map(rec => `<tr style="border-bottom: 1px solid var(--color-neutral-100);">
      <td style="padding: var(--space-3) var(--space-4);"><div style="display:flex;align-items:center;gap:var(--space-3);">
      <span class="tm-avatar tm-avatar--sm">${esc(initials(rec.nombre_completo))}</span><div><strong>${esc(rec.nombre_completo)}</strong><p>${esc(rec.email)}</p></div></div></td>
      <td style="padding: var(--space-3) var(--space-4);"><span class="tm-badge tm-badge--primary">${esc(rec.ofertas_activas)} activas</span></td>
      <td style="padding: var(--space-3) var(--space-4);">${esc(rec.en_proceso)}</td>
      <td style="padding: var(--space-3) var(--space-4);text-align:right;"><a class="tm-btn tm-btn--ghost tm-btn--sm" href="${recUrl(rec)}">Gestionar</a></td></tr>`).join('')
      || '<tr><td colspan="4">Aún no hay reclutadores.</td></tr>';
    $('#actividad').innerHTML = stats.actividad.map(event => `<div><strong>${esc(event.nombre_completo)}</strong>
      <p>${esc(event.titulo_puesto)} · ${esc(label(event.estado))}</p>
      <p class="tm-text-sm">${esc(event.fecha)} UTC</p></div>`).join('') || '<p>Aún no hay postulaciones.</p>';
    if ($('#reclutadoresActivos')) $('#reclutadoresActivos').textContent = 'Reclutadores activos: ' + stats.reclutadores;
  }

  async function offers() {
    const rows = await data(ApiClient.getOfertas());
    const search = $('#buscarOferta');
    const filter = $('#filtroOferta');
    Object.entries(labels).forEach(([key, name]) => filter.add(new Option(name, key)));
    function render() {
      const term = search.value.trim().toLocaleLowerCase('es');
      displayCards(rows.filter(item => (!filter.value || item.estado === filter.value)
        && [item.titulo_puesto, item.codigo_oferta, item.area].some(value => String(value || '').toLocaleLowerCase('es').includes(term))));
    }
    search.addEventListener('input', render);
    filter.addEventListener('change', render);
    render();
  }

  function fillSelect(select, items, selected) {
    for (const [value, text] of items) select.add(new Option(text, value));
    if (selected != null) select.value = selected;
  }

  async function offerForm() {
    const form = $('#crearOfertaForm');
    const [catalog, team, item] = await Promise.all([data(ApiClient.catalogosActivos()), data(ApiClient.getReclutadores()),
      id ? data(ApiClient.oferta(id)) : null]);
    const choices = (category, current) => {
      const matches = catalog.filter(entry => entry.categoria === category);
      if (current && !matches.some(entry => entry.id_catalogo_item === current.id_catalogo_item)) matches.push(current);
      return matches.map(entry => [entry.id_catalogo_item, entry.nombre]);
    };
    fillSelect($('#area'), [...choices('area', item?.id_area ? { id_catalogo_item: item.id_area, nombre: item.area } : null), ['otra', 'Otra área']], item?.id_area);
    fillSelect($('#formacion'), choices('formacion', item?.id_nivel_formacion ?
      { id_catalogo_item: item.id_nivel_formacion, nombre: item.formacion } : null), item?.id_nivel_formacion);
    const areaSuggestion = $('#otraAreaInput');
    function areaVisibility() {
      areaSuggestion.style.display = $('#area').value === 'otra' ? '' : 'none';
      areaSuggestion.required = $('#area').value === 'otra';
    }
    $('#area').addEventListener('change', areaVisibility);
    areaVisibility();
    const assigned = item ? item.reclutadores.map(entry => String(entry.id_reclutador)) : [query.get('reclutador')];
    for (const rec of team) {
      const selected = assigned.includes(String(rec.id_reclutador));
      if (rec.estado === 'activo' || selected) $('#asignados').add(new Option(rec.nombre_completo, rec.id_reclutador, false, selected));
    }
    const levels = document.createElement('div');
    levels.className = 'tm-form__group tm-form__group--full';
    levels.innerHTML = '<label class="tm-form__label">Formación adicional</label><div data-requisitos="formacion"></div>';
    $('[data-requisitos="certificacion"]').parentElement.after(levels);
    for (const group of document.querySelectorAll('[data-requisitos]')) {
      const category = group.dataset.requisitos;
      function addRequirement(existing) {
        const row = document.createElement('div');
        row.className = 'tm-form__group';
        row.innerHTML = '<select class="tm-form__input" aria-label="Requisito" required></select>'
          + '<input class="tm-form__input" aria-label="Sugerencia" placeholder="Nombre para revisión" maxlength="150" hidden>'
          + '<input class="tm-form__input" aria-label="Nivel requerido" placeholder="Nivel (opcional)" maxlength="50">'
          + '<label><input type="checkbox"> Obligatorio</label>'
          + '<button type="button" class="tm-btn tm-btn--ghost tm-btn--sm">Quitar requisito</button>';
        row.dataset.requisito = category;
        const [name, level, required] = row.querySelectorAll('input');
        const select = row.querySelector('select');
        fillSelect(select, [['', 'Selecciona un requisito'], ...choices(category, existing), ['otro', 'Sugerir nuevo requisito']], existing?.id_catalogo_item);
        level.value = existing?.nivel_requerido || '';
        required.checked = existing ? Boolean(existing.obligatorio) : true;
        select.addEventListener('change', () => {
          name.hidden = select.value !== 'otro';
          name.required = !name.hidden;
        });
        row.querySelector('button').addEventListener('click', () => row.remove());
        group.insertBefore(row, group.lastElementChild);
      }
      const add = document.createElement('button');
      add.type = 'button';
      add.className = 'tm-btn tm-btn--secondary tm-btn--sm';
      add.textContent = 'Añadir requisito';
      group.append(add);
      add.addEventListener('click', () => addRequirement());
      (item?.requisitos || []).filter(req => req.categoria === category).forEach(addRequirement);
    }

    const fields = { puesto:'titulo_puesto', descripcion:'descripcion', funciones:'funciones', modalidad:'modalidad',
      ubicacion:'ubicacion', experiencia:'anos_experiencia_minima', experiencia_max:'anos_experiencia_maxima',
      salario_minimo:'salario_minimo', salario_maximo:'salario_maximo', moneda_salario:'moneda_salario',
      fecha_vencimiento:'fecha_vencimiento', beneficios:'beneficios' };
    if (item) {
      $('.tm-navbar__title').textContent = 'Editar Oferta';
      for (const [control, key] of Object.entries(fields)) {
        const value = item[key] ?? '';
        $('#' + control).value = control === 'fecha_vencimiento' ? value.slice(0, 10) : value;
      }
      $('#salario_visible').checked = Boolean(item.salario_visible);
      $('#borrador').hidden = item.estado !== 'borrador';
      $('#publicar').textContent = item.estado === 'borrador' ? 'Publicar Oferta' : 'Guardar Cambios';
    }

    form.addEventListener('submit', event => {
      event.preventDefault();
      const button = event.submitter || $('#publicar');
      doAction(button, async () => {
        const values = Object.fromEntries(Object.entries(fields).map(([control, key]) => [key, $('#' + control).value]));
        if ($('#fecha_vencimiento').value === item?.fecha_vencimiento?.slice(0, 10)) delete values.fecha_vencimiento;
        const estado = button.id === 'borrador' ? 'borrador' : (!item || item.estado === 'borrador' ? 'activa' : item.estado);
        values.estado = estado;
        values.id_area = $('#area').value === 'otra' ? { nombre: areaSuggestion.value } : $('#area').value;
        values.id_nivel_formacion = $('#formacion').value;
        values.salario_visible = Number($('#salario_visible').checked);
        values.reclutadores = Array.from($('#asignados').selectedOptions, option => option.value);
        values.requisitos = Array.from(form.querySelectorAll('[data-requisito]'), row => {
          const selected = row.querySelector('select').value;
          const [name, level, required] = row.querySelectorAll('input');
          return { id_catalogo_item: selected === 'otro' ? { nombre: name.value, categoria: row.dataset.requisito } : selected,
            nivel_requerido: level.value, obligatorio: Number(required.checked) };
        });
        if (!values.titulo_puesto.trim()) throw new Error('Ingresa el nombre del puesto.');
        if (estado === 'activa' && !item?.fecha_publicacion &&
          (!values.id_area || !values.descripcion.trim() || !values.modalidad || !values.ubicacion.trim())) {
          throw new Error('Completa el área, la descripción, la modalidad y la ubicación para publicar.');
        }
        const saved = await data(id ? ApiClient.actualizarOferta(id, values) : ApiClient.crearOferta(values));
        location.assign(detailUrl(saved));
      });
    });
  }

  async function offerDetail() {
    if (!id) throw new Error('Selecciona una oferta desde Mis Ofertas.');
    const item = await data(ApiClient.oferta(id));
    $('.tm-empresa-dashboard h2').textContent = item.titulo_puesto;
    const salary = [item.salario_minimo, item.salario_maximo].filter(value => value !== null).join(' – ');
    $('#metaOferta').innerHTML = `<span>${esc(item.codigo_oferta)}</span><span>${esc(item.ubicacion)} · ${esc(item.modalidad)}</span>
      <span>${salary ? esc((item.moneda_salario || '') + ' ' + salary) : ''}</span>${badge(item.estado)}`;
    $('#editarOferta').href = editUrl(id);
    const pairs = [['Área', item.area], ['Formación', item.formacion], ['Descripción', item.descripcion], ['Funciones', item.funciones],
      ['Experiencia', [item.anos_experiencia_minima, item.anos_experiencia_maxima].filter(v => v !== null).join(' – ')],
      ['Beneficios', item.beneficios], ['Vencimiento (UTC)', item.fecha_vencimiento],
      ['Reclutadores asignados', item.reclutadores.map(rec => rec.nombre_completo).join(', ')]];
    $('#resumenDatos').innerHTML = pairs.filter(([, value]) => value != null && value !== '').map(([title, value]) =>
      `<div class="tm-form__group"><strong>${title}</strong><p style="white-space:pre-wrap;">${esc(value)}</p></div>`).join('')
      + item.requisitos.map(req => `<span class="tm-badge tm-badge--neutral">${esc(req.nombre)}${req.nivel_requerido ? ' · ' + esc(req.nivel_requerido) : ''} · ${req.obligatorio ? 'Obligatorio' : 'Deseable'}</span>`).join(' ');
    const status = $('#estadoOferta');
    const apply = $('#aplicarEstado');
    fillSelect(status, [[item.estado, label(item.estado)], ...states[item.estado].map(key => [key, label(key)])], item.estado);
    apply.disabled = true;
    status.addEventListener('change', () => { apply.disabled = status.value === item.estado; });
    apply.addEventListener('click', async () => {
      if (status.value === 'cerrada' && !confirm('¿Cerrar esta oferta de forma definitiva?')) return;
      await doAction(apply, async () => { await data(ApiClient.actualizarOferta(id, { estado: status.value })); location.reload(); });
    });

    const container = $('#candidatos');
    const count = $('.tm-detail-grid > .tm-card:last-child h3');
    const order = $('#ordenCandidatos');
    const more = $('#masCandidatos');
    const filter = document.createElement('select');
    filter.className = 'tm-form__input';
    filter.setAttribute('aria-label', 'Estado de postulación');
    filter.hidden = true;
    fillSelect(filter, [['', 'Todos los estados'], ...[...new Set(item.candidatos.map(entry => entry.estado))].map(key => [key, label(key)])]);
    $('#filtroCandidatos').after(filter);
    $('#filtroCandidatos').addEventListener('click', () => { filter.hidden = !filter.hidden; if (!filter.hidden) filter.focus(); });
    let limit = 6;
    function render() {
      const candidates = item.candidatos.filter(entry => !filter.value || entry.estado === filter.value);
      if (order.value === 'nombre') candidates.sort((a, b) => (a.nombre_completo || '').localeCompare(b.nombre_completo || '', 'es'));
      count.textContent = 'Candidatos (' + candidates.length + ')';
      container.innerHTML = candidates.slice(0, limit).map(entry => `<div class="tm-candidate-item">
        <div class="tm-candidate-info"><div class="tm-avatar">${esc(initials(entry.nombre_completo))}</div>
        <div><h4>${esc(entry.nombre_completo)}</h4><p>${esc(entry.titular_profesional)}</p></div></div>
        <span class="tm-badge tm-badge--neutral">${esc(label(entry.estado))}</span>
        <span>${esc(entry.fecha_postulacion.slice(0, 10))}</span></div>`).join('') || '<p>No hay postulaciones para mostrar.</p>';
      more.hidden = candidates.length <= limit;
    }
    for (const control of [order, filter]) control.addEventListener('change', () => { limit = 6; render(); });
    more.addEventListener('click', () => { limit += 6; render(); });
    render();
  }

  async function recruiterDetail() {
    if (!id) throw new Error('Selecciona un reclutador desde el equipo.');
    const [rec, allOffers] = await Promise.all([data(ApiClient.getReclutadores(id)), data(ApiClient.getOfertas())]);
    const heading = $('.tm-main h1');
    heading.textContent = rec.nombre_completo;
    $('.tm-main .tm-avatar--lg').textContent = initials(rec.nombre_completo);
    heading.nextElementSibling.textContent = label(rec.estado);
    const info = heading.parentElement.parentElement.querySelectorAll('p');
    info[0].textContent = [rec.cargo_empresa, rec.area_departamento].filter(Boolean).join(' · ');
    info[1].textContent = rec.email;
    document.querySelectorAll('.tm-metric-card__value').forEach((el, index) => {
      el.textContent = [rec.ofertas.length, rec.en_proceso, rec.entrevistas][index];
    });
    const access = $('#estadoRec');
    const next = rec.estado === 'inactivo' ? 'activo' : 'inactivo';
    access.textContent = rec.estado === 'pendiente' ? 'Cancelar invitación' : (next === 'activo' ? 'Reactivar' : 'Suspender');
    access.hidden = next === 'activo' && !rec.numero_documento;
    access.addEventListener('click', () => doAction(access, async () => {
      await data(ApiClient.toggleEstadoReclutador(rec.id_usuario, next)); location.reload();
    }));
    const edit = $('#editarRec');
    edit.addEventListener('click', () => {
      openForm('Editar perfil', [
        { key:'cargo_empresa', label:'Cargo', value:rec.cargo_empresa, required:true },
        { key:'area_departamento', label:'Área o departamento', value:rec.area_departamento }
      ], async payload => { await data(ApiClient.guardarReclutador(id, payload)); location.reload(); });
    });
    async function assign(offerId, add) {
      await data(ApiClient.actualizarOferta(offerId, { asignacion: { id_reclutador: id, agregar: add } }));
      location.reload();
    }
    const assignBtn = $('#asignarOferta');
    assignBtn.disabled = rec.estado !== 'activo';
    assignBtn.addEventListener('click', () => {
      const available = allOffers.filter(offer => offer.estado !== 'cerrada' &&
        !rec.ofertas.some(entry => entry.id_oferta_laboral === offer.id_oferta_laboral));
      if (!available.length) { message('No hay ofertas disponibles para asignar.'); return; }
      openForm('Asignar oferta', [{ key:'oferta', label:'Oferta', options: available.map(offer => [offer.id_oferta_laboral, offer.titulo_puesto]) }],
        payload => assign(payload.oferta, true));
    });
    $('#ofertasContainer').innerHTML = rec.ofertas.map(item =>
      offerCard(item, `<button type="button" class="tm-btn tm-btn--ghost tm-btn--sm" data-quitar="${esc(item.id_oferta_laboral)}">Quitar asignación</button>`)).join('')
      || '<p>Este reclutador aún no tiene ofertas asignadas.</p>';
    for (const button of document.querySelectorAll('[data-quitar]')) {
      button.addEventListener('click', () => doAction(button, () => assign(button.dataset.quitar, false)));
    }
  }

  function openForm(title, fields, save) {
    const dialog = document.createElement('dialog');
    dialog.className = 'tm-card';
    dialog.innerHTML = `<h2 class="tm-text-h3">${esc(title)}</h2><form class="tm-modal__form">
      <p role="status"></p><div class="tm-modal__actions"><button type="button" class="tm-btn tm-btn--ghost">Cancelar</button>
      <button type="submit" class="tm-btn tm-btn--primary">Guardar</button></div></form>`;
    const form = dialog.querySelector('form');
    for (const field of fields) {
      const label = document.createElement('label');
      label.className = 'tm-form__group tm-form__label';
      label.textContent = field.label;
      const input = document.createElement(field.options ? 'select' : 'input');
      input.name = field.key;
      input.className = 'tm-form__input';
      if (field.options) fillSelect(input, field.options);
      else { input.value = field.value || ''; input.maxLength = 100; input.required = field.required; }
      label.append(input);
      form.insertBefore(label, form.querySelector('p'));
    }
    form.querySelector('[type="button"]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => dialog.remove());
    form.addEventListener('submit', async event => {
      event.preventDefault();
      const button = form.querySelector('[type="submit"]');
      button.disabled = true;
      try { await save(Object.fromEntries(new FormData(form))); dialog.close(); }
      catch (error) { form.querySelector('[role="status"]').textContent = error.message; }
      finally { button.disabled = false; }
    });
    document.body.append(dialog);
    dialog.showModal();
  }

  async function profile() {
    const item = await data(ApiClient.empresaPerfil());
    const form = $('main form');
    const config = page === 'configuracion';
    function populate(values) {
      for (const [key, value] of Object.entries(values)) {
        const field = form.elements.namedItem(key);
        if (field) {
          if (field.tagName === 'SELECT' && value && !Array.from(field.options).some(option => option.value === value)) {
            field.add(new Option(value, value));
          }
          field.value = value ?? '';
        }
      }
      if (config) return;
      $('.tm-profile-avatar').textContent = initials(values.razon_social);
      $('.tm-profile-avatar-wrapper h3').textContent = values.razon_social;
      $('.tm-profile-avatar-wrapper p').textContent = values.sector_industrial || '';
    }
    populate(item);
    form.addEventListener('submit', event => {
      event.preventDefault();
      doAction(event.submitter, async () => {
        const payload = Object.fromEntries(new FormData(form));
        if (config && payload.password !== payload.confirmacion) throw new Error('Las contraseñas deben coincidir.');
        const result = await ApiClient.guardarEmpresaPerfil(payload);
        if (!result.success) throw new Error(result.message);
        if (config) form.reset();
        populate(await data(ApiClient.empresaPerfil()));
        if (!config) $('.tm-navbar__username').textContent = payload.razon_social;
        message(result.message);
      });
    });
  }

  $('.tm-navbar__toggle')?.addEventListener('click', () => $('.tm-dashboard-layout').classList.toggle('tm-sidebar-collapsed'));
  const trigger = $('#profileDropdownBtn');
  const menu = $('#profileDropdownMenu');
  trigger?.addEventListener('click', () => menu.classList.toggle('is-active'));
  document.addEventListener('click', event => {
    if (trigger && menu && !trigger.contains(event.target) && !menu.contains(event.target)) menu.classList.remove('is-active');
  });

  const handlers = { dashboard, ofertas: offers, 'oferta-formulario': offerForm, 'oferta-detalle': offerDetail,
    'reclutador-detalle': recruiterDetail, perfil: profile, configuracion: profile };
  doAction(null, handlers[page]);
})();
