(() => {
  const { $, all, esc, query, estados, clases, nombreEstado, initials, fecha, hora, score, ofertaUrl, solicitudUrl, salario,
    data, text, notice, action, modal, progress, select, safeLink } = PostulanteUI;
  const page = location.pathname.split('/').filter(Boolean).at(-1)?.replace(/\.html$/, '') || '';
  const terminal = ['contratado', 'descartado', 'retirada'];
  let offer;
  let application;
  let catalog = [];
  let offers = [];

  function badge(state) {
    return `<span class="tm-badge tm-badge--${clases[state] || 'neutral'}">${esc(nombreEstado(state))}</span>`;
  }

  function bookmark(button, saved) {
    button.setAttribute('aria-pressed', String(Boolean(saved)));
    button.title = saved ? 'Quitar de favoritas' : 'Guardar oferta';
    button.classList.toggle('tm-btn-bookmark--active', Boolean(saved));
    const svg = button.querySelector('svg');
    if (svg) svg.setAttribute('fill', saved ? 'currentColor' : 'none');
    const label = button.querySelector('span');
    if (label) label.textContent = saved ? 'Guardada' : 'Guardar';
  }

  async function toggleFavorite(item, button) {
    await action(async () => {
      const result = await data(ApiClient.postulanteSave('favoritas', item.guardada ? 'DELETE' : 'POST', { id_oferta_laboral:item.id_oferta_laboral }));
      item.guardada = result.guardada;
      bookmark(button, item.guardada);
      if (page === 'ofertas-disponibles' && activePill === 'favoritas') await refreshOffers();
    }, button);
  }

  function jobCard(item, quickApply) {
    const matchClass = item.puntaje_matching >= 85 ? 'high' : 'mid';
    return `<article class="tm-job-card" data-oferta="${esc(item.id_oferta_laboral)}">
      <div class="tm-job-card__header">
        <div class="tm-job-card__company-box">
          <div class="tm-job-card__logo" style="background:var(--color-primary-700);color:var(--color-white);">${esc(initials(item.empresa))}</div>
          <div><p class="tm-job-card__company-name">${esc(item.empresa)}</p><p class="tm-job-card__location">${esc(item.ubicacion || item.ubicacion_sede)}</p></div>
        </div>
        ${item.puntaje_matching == null ? '' : `<span class="tm-job-card__match-badge tm-job-card__match-badge--${matchClass}">${esc(score(item))} de afinidad</span>`}
      </div>
      <h2 class="tm-job-card__title">${item.disponible ? `<a href="${ofertaUrl(item)}">${esc(item.titulo_puesto)}</a>` : esc(item.titulo_puesto)}</h2>
      <div class="tm-job-card__badges"><span class="tm-badge tm-badge--info">${esc(item.modalidad || 'Modalidad por definir')}</span>
        ${item.area ? `<span class="tm-badge tm-badge--neutral">${esc(item.area)}</span>` : ''}
        ${!item.disponible ? '<span class="tm-badge tm-badge--neutral">No disponible</span>' : ''}
      </div>
      <p class="tm-job-card__desc">${esc(item.descripcion)}</p>
      <div class="tm-job-card__footer"><div class="tm-job-card__salary">${esc(salario(item))}</div>
        <div class="tm-job-card__actions">
          <button type="button" class="tm-btn-bookmark" data-guardar aria-label="Cambiar favorita" aria-pressed="false">
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
          </button>
          ${item.postulada ? `<a href="${solicitudUrl(item)}" class="tm-btn tm-btn--secondary tm-btn--sm">Ver postulación</a>` :
            item.disponible && quickApply ? '<button type="button" data-postular class="tm-btn tm-btn--primary tm-btn--sm">Aplicar</button>' :
            item.disponible ? `<a href="${ofertaUrl(item)}" class="tm-btn tm-btn--primary tm-btn--sm">Ver Oferta</a>` : ''}
        </div></div></article>`;
  }

  function showOffers(items, quickApply) {
    offers = items;
    $('#jobsGrid').innerHTML = items.map(item => jobCard(item, quickApply)).join('');
    for (const article of all('#jobsGrid [data-oferta]')) {
      const item = items.find(row => String(row.id_oferta_laboral) === article.dataset.oferta);
      bookmark(article.querySelector('[data-guardar]'), item.guardada);
    }
  }

  function appRow(item, full) {
    return `<tr>
      <td><div class="tm-app-role-cell"><div class="tm-app-logo">${esc(initials(item.empresa))}</div>
      <div><strong>${esc(item.titulo_puesto)}</strong><p>${esc(item.empresa)}</p></div></div></td>
      <td>${esc(fecha(item.fecha_postulacion))}</td>
      <td>${esc(score(item))}</td>
      ${full ? `<td>${item.pretension_salarial === null ? '—' : esc(item.moneda_pretension + ' ' + item.pretension_salarial)}</td>` : ''}
      <td>${badge(item.estado)}</td>
      <td style="text-align:right;">${full ?
        `<button type="button" class="tm-btn tm-btn--secondary tm-btn--sm" data-aplicacion="${esc(item.id_postulacion)}">Ver seguimiento</button>` :
        `<a class="tm-btn tm-btn--secondary tm-btn--sm" href="${solicitudUrl(item)}">Ver seguimiento</a>`}</td></tr>`;
  }

  async function dashboard() {
    const item = await data(ApiClient.postulanteGet('dashboard'));
    progress(item);
    text('#dashboardSaludo', item.nombre_completo ? '¡Hola, ' + item.nombre_completo + '!' : 'Mi panel');
    text('#dashboardExperiencia', item.anos_experiencia + ' años de experiencia registrados.');
    const criteria = ['datos','formacion','experiencia','cv','extras'];
    all('.tm-completeness-item').forEach((el, index) => {
      const completed = item.criterios_completitud[criteria[index]];
      el.classList.toggle('tm-completeness-item--complete', completed);
      el.querySelector('svg').style.visibility = completed ? 'visible' : 'hidden';
      el.setAttribute('aria-label', (completed ? 'Completo: ' : 'Pendiente: ') + el.textContent.trim());
    });
    all('.tm-metric-card__value').forEach((el, index) => {
      el.textContent = [item.activas, item.en_revision, item.entrevistas, item.favoritas][index];
    });
    showOffers(item.ofertas, false);
    if (!item.ofertas.length) text('#jobsGrid', 'No hay vacantes disponibles.');
    $('#appsRows').innerHTML = item.postulaciones.map(row => appRow(row, false)).join('') ||
      '<tr><td colspan="5">Aún no hay postulaciones.</td></tr>';
  }

  let activePill = query.get('lista') === 'favoritas' ? 'favoritas' : 'all';
  let requestNumber = 0;
  async function refreshOffers() {
    const request = ++requestNumber;
    const keys = { q:'searchInput', area:'filterArea', modalidad:'filterModalidad', match:'filterMatch', orden:'sortSelect' };
    const params = Object.fromEntries(Object.entries(keys).map(([key, control]) => [key, $('#' + control).value.trim()]));
    const rows = await data(ApiClient.postulanteGet(activePill === 'favoritas' ? 'favoritas' : 'ofertas', params));
    if (request !== requestNumber) return;
    text('#resultsCount', rows.length);
    $('#emptyState').style.display = rows.length ? 'none' : 'block';
    showOffers(rows, true);
  }

  function activatePill(value) {
    activePill = value;
    all('.tm-pill-btn').forEach(button => {
      const selected = button.dataset.pill === value;
      button.classList.toggle('tm-pill-btn--active', selected);
      button.setAttribute('aria-pressed', String(selected));
    });
  }

  function resetFilters(refresh = true) {
    for (const control of ['searchInput','filterArea','filterModalidad','filterMatch']) $('#' + control).value = '';
    $('#sortSelect').value = 'fecha';
    activatePill('all');
    if (refresh) action(refreshOffers);
  }
  window.resetAllFilters = resetFilters;

  async function availableOffers() {
    catalog = await data(ApiClient.catalogosActivos());
    select($('#filterArea'), catalog.filter(item => item.categoria === 'area').map(item => [item.id_catalogo_item,item.nombre]), 'Todas las Áreas');
    activatePill(activePill);
    let timer;
    $('#searchInput').addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => action(refreshOffers), 180);
    });
    for (const key of ['filterArea','filterModalidad','filterMatch','sortSelect']) {
      $('#' + key).addEventListener('change', () => action(refreshOffers));
    }
    $('#btnClearFilters').addEventListener('click', () => resetFilters());
    for (const pill of all('[data-pill]')) pill.addEventListener('click', () => {
      resetFilters(false);
      activatePill(pill.dataset.pill);
      const filter = { 'match-high':['filterMatch','88'], remoto:['filterModalidad','Remoto'],
        hibrido:['filterModalidad','Hibrido'], 'stack-react':['searchInput','React'], 'stack-node':['searchInput','Node'] }[activePill];
      if (filter) $('#' + filter[0]).value = filter[1];
      action(refreshOffers);
    });
    connectApply();
    await refreshOffers();
  }

  const quick = page === 'ofertas-disponibles';
  const applyId = quick ? 'modalPostulacion' : 'modalAplicar';
  const formId = quick ? '#formPostulacionRapida' : '#formPostulacion';
  const successId = quick ? '#modalExitoState' : '#postulacionExitosa';
  let applying;
  let expectedCv;
  let sending = false;

  async function openApply(item) {
    if (!item || item.postulada) {
      if (item?.id_postulacion) location.assign(solicitudUrl(item));
      return;
    }
    applying = item;
    expectedCv = null;
    const form = $(formId);
    const button = form.querySelector('[type=submit]');
    const formError = form.querySelector('[data-modal-error]');
    form.reset();
    form.style.display = '';
    $(successId).style.display = 'none';
    if (quick) {
      text('#modalOfertaTitle', item.titulo_puesto);
      text('#modalOfertaSubtitle', item.empresa);
      text('#modalOfertaMatch', score(item));
      text('#modalRangoSalarial', salario(item));
    }
    text('#modalCvNombre','Consultando CV…');
    text('#modalCvEstado','');
    text('#modalCvBadge','');
    button.disabled = true;
    notice('', formError);
    modal(applyId, true);
    await action(async () => {
      const versions = await data(ApiClient.postulanteGet('cv'));
      if (applying !== item) return;
      const cv = versions.find(row => row.es_actual && row.disponible);
      expectedCv = cv?.id_curriculum ?? null;
      text('#modalCvNombre', cv?.nombre_archivo || 'Sin CV disponible');
      text('#modalCvEstado', cv ? 'Se conservará esta versión al enviar la postulación.' : 'Carga tu PDF desde Mi Perfil.');
      if (!cv) {
        const link = document.createElement('a');
        link.className = 'tm-btn tm-btn--ghost tm-btn--sm';
        link.href = ApiClient.appUrl('postulante/perfil#tabCV');
        link.textContent = 'Cargar CV';
        $('#modalCvEstado').append(' ', link);
      }
      text('#modalCvBadge', cv ? 'Listo para enviar' : '');
      button.disabled = !cv;
    }, null, formError);
  }

  function closeApply() {
    if (sending) return;
    modal(applyId, false);
    applying = null;
  }
  window.cerrarModalPostulacion = closeApply;
  window.cerrarModalAplicar = closeApply;
  window.abrirModalAplicar = () => openApply(offer);

  function connectApply() {
    const form = $(formId);
    form.removeAttribute('onsubmit');
    form.addEventListener('submit', event => {
      event.preventDefault();
      if (!applying || sending) return;
      sending = true;
      action(async () => {
        const result = await data(ApiClient.postulanteSave('postulaciones', 'POST', {
          id_oferta_laboral: applying.id_oferta_laboral,
          id_curriculum_esperado: expectedCv,
          pretension_salarial: $(quick ? '#salarioPretension' : '#pretensionSalarial').value,
          moneda_pretension: $('#moneda_pretension').value,
          disponibilidad: $('#disponibilidad').value,
          mensaje: $(quick ? '#mensajePostulacion' : '#mensajePostulante').value
        }));
        Object.assign(applying, { postulada:true, id_postulacion:result.id_postulacion });
        form.style.display = 'none';
        $(successId).style.display = 'block';
        $(successId).querySelector('a').href = solicitudUrl(result);
        if (quick) await refreshOffers();
        else updateApplyButtons();
      }, event.submitter, form.querySelector('[data-modal-error]')).finally(() => { sending = false; });
    });
  }

  document.addEventListener('click', event => {
    const button = event.target.closest('[data-guardar], [data-postular]');
    const row = button?.closest('[data-oferta]');
    if (!row) return;
    const item = offers.find(entry => String(entry.id_oferta_laboral) === row.dataset.oferta);
    if (button.hasAttribute('data-guardar')) toggleFavorite(item, button);
    else openApply(item);
  });

  function updateApplyButtons() {
    if (!offer.postulada) return;
    for (const button of all('button[onclick="abrirModalAplicar()"]')) {
      if (button.querySelector('span')) button.querySelector('span').textContent = 'Ver mi postulación';
      else button.textContent = 'Ver mi postulación';
    }
  }

  async function offerDetails() {
    const id = query.get('id');
    if (!id) throw new Error('Selecciona una oferta desde el listado.');
    offer = await data(ApiClient.postulanteGet('ofertas', { id }));
    const range = [offer.anos_experiencia_minima,offer.anos_experiencia_maxima].filter(value => value != null).join(' – ');
    const fields = {
      offerTitle:offer.titulo_puesto, offerLogo:initials(offer.empresa), offerMatch:score(offer), offerCompany:offer.empresa,
      offerUbicacion:[offer.ubicacion,offer.modalidad].filter(Boolean).join(' · '), offerNivel:range ? range + ' años de experiencia' : offer.area,
      offerFecha:offer.fecha_publicacion ? 'Publicada el ' + fecha(offer.fecha_publicacion) : '', offerSalario:salario(offer),
      offerAnalisis:offer.explicacion || (offer.puntaje_matching == null ? 'Aún no hay una evaluación vigente para esta oferta.' : score(offer) + ' de afinidad'),
      offerDesc:offer.descripcion || 'Sin descripción indicada.', offerBeneficios:offer.beneficios || 'Sin beneficios indicados.',
      resumenSalario:salario(offer), resumenModalidad:offer.modalidad || 'Por definir', resumenArea:offer.area || 'Sin área',
      resumenVencimiento:offer.fecha_vencimiento ? hora(offer.fecha_vencimiento) : 'Sin fecha indicada',
      resumenPostulantes:offer.total_postulantes, empresaNombre:offer.empresa, empresaSector:offer.sector_industrial,
      empresaWeb:offer.sitio_web, empresaSede:offer.ubicacion_sede, empresaVerificacion:offer.verificada ? 'Empresa verificada' : 'Verificación pendiente'
    };
    for (const [key,value] of Object.entries(fields)) text('#' + key, value);
    const functions = (offer.funciones || '').split(/\r?\n/).map(line => line.trim()).filter(Boolean);
    $('#offerFunciones').innerHTML = functions.map(line => `<li>${esc(line)}</li>`).join('') || '<li>Sin responsabilidades indicadas.</li>';
    const essential = offer.requisitos.filter(req => req.obligatorio).map(req => [req.nombre, req.nivel_requerido].filter(Boolean).join(' · '));
    if (offer.formacion) essential.unshift('Formación: ' + offer.formacion);
    const optional = offer.requisitos.filter(req => !req.obligatorio).map(req => [req.nombre, req.nivel_requerido].filter(Boolean).join(' · '));
    for (const [key,list] of [['#offerObligatorios',essential],['#offerOpcionales',optional]]) {
      $(key).innerHTML = list.map(entry => `<li>${esc(entry)}</li>`).join('') || '<li>Sin requisitos indicados.</li>';
    }
    bookmark($('#btnGuardarOferta'), offer.guardada);
    window.toggleGuardarOferta = button => toggleFavorite(offer, button);
    connectApply();
    updateApplyButtons();

    const link = new URL(ofertaUrl(offer), location.href).href;
    $('#shareUrlInput').value = link;
    const subtitle = offer.titulo_puesto + ' · ' + offer.empresa;
    for (const id of ['#applySubtitle','#shareSubtitle']) text(id, subtitle);
    const [whatsapp, linkedin, email] = all('.tm-share-option');
    whatsapp.href = 'https://api.whatsapp.com/send?text=' + encodeURIComponent(subtitle + ' ' + link);
    linkedin.href = 'https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(link);
    email.href = 'mailto:?subject=' + encodeURIComponent(subtitle) + '&body=' + encodeURIComponent(link);
    window.abrirModalCompartir = () => modal('modalCompartir', true);
    window.cerrarModalCompartir = () => modal('modalCompartir', false);
    window.copiarEnlaceCompartir = async () => {
      try {
        await navigator.clipboard.writeText(link);
        text('#btnCopiarEnlace span', 'Copiado');
      } catch {
        $('#shareUrlInput').select();
        text('#btnCopiarEnlace span', 'Seleccionado');
      }
    };
  }

  let applications = [];
  function filteredApps() {
    const term = $('#inputBuscarApp').value.trim().toLocaleLowerCase('es');
    const stage = $('#selectEstadoApp').value;
    const entries = applications.filter(item => (!stage || item.estado === stage)
      && [item.titulo_puesto,item.empresa,item.codigo_postulacion].some(value => value.toLocaleLowerCase('es').includes(term)));
    $('#appsRows').innerHTML = entries.map(item => appRow(item, true)).join('') || '<tr><td colspan="6">Sin postulaciones para mostrar.</td></tr>';
    text('#appCountText', entries.length + ' postulaciones');
  }

  async function refreshApps() {
    applications = await data(ApiClient.postulanteGet('postulaciones'));
    const summary = [applications.length, ...['en_revision','preseleccionado','entrevista'].map(stage => applications.filter(row => row.estado === stage).length)];
    all('.tm-metric-card__value').forEach((el,index) => { el.textContent = summary[index]; });
    filteredApps();
  }

  async function showApplication(id) {
    application = await data(ApiClient.postulanteGet('postulaciones', { id }));
    const item = application;
    text('#pipelineJobTitle', item.titulo_puesto);
    text('#pipelineCompany', item.empresa + ' · ' + item.codigo_postulacion);
    text('#pipelineMatchBadge', score(item));
    text('#pipelineCvNombre', (item.nombre_cv || 'Sin CV asociado') + (item.nombre_cv && !item.cv_disponible ? ' · Archivo no disponible' : ''));
    const cv = $('#pipelineCvLink');
    cv.hidden = !item.cv_disponible;
    if (item.cv_disponible) cv.href = ApiClient.cvUrl(item.id_curriculum);
    else cv.removeAttribute('href');
    const stage = ['enviada','en_revision','preseleccionado','entrevista','contratado'].indexOf(item.estado);
    const seen = new Set(item.historial.map(event => event.estado_nuevo));
    seen.add(item.estado);
    const stages = ['enviada','en_revision','preseleccionado','entrevista','contratado'];
    all('.tm-pipeline-step').forEach((node,index) => {
      node.classList.toggle('tm-pipeline-step--completed', index < stage || (index !== stage && seen.has(stages[index])));
      node.classList.toggle('tm-pipeline-step--active', index === stage || (index === 4 && stage === -1));
      node.querySelector('.tm-pipeline-step__circle').textContent = String(index + 1);
    });
    $('#pipelineNotes').innerHTML =
      `<p>Estado actual: ${esc(nombreEstado(item.estado))}</p>`
      + item.historial.map(event => `<p>${esc(hora(event.fecha_evento))} · <strong>${esc(nombreEstado(event.estado_nuevo))}</strong>${event.nota ? ' · ' + esc(event.nota) : ''}</p>`).join('')
      + item.entrevistas.map(interview => {
        const url = safeLink(interview.enlace);
        return `<p><strong>Entrevista ${esc(interview.estado)}</strong> · ${esc(hora(interview.fecha_hora))} ${esc(interview.mensaje)}
          ${url ? `<a href="${esc(url)}" target="_blank" rel="noopener">Abrir enlace</a>` : ''}</p>`;
      }).join('')
      + item.mensajes.map(item => `<p><strong>${esc(item.asunto)}</strong> · ${esc(hora(item.fecha_envio))}</p><p style="white-space:pre-wrap;">${esc(item.contenido)}</p>`).join('');
    const withdraw = $('[onclick="confirmarRetirarPostulacion()"]');
    withdraw.hidden = terminal.includes(item.estado);
    notice('', $('#pipelineStatus'));
    modal('modalPipeline', true);
  }

  window.cerrarPipelineModal = () => modal('modalPipeline', false);
  window.confirmarRetirarPostulacion = () => {
    if (!application || !confirm('¿Retirar esta postulación? No podrás volver a postular a esta oferta.')) return;
    const button = $('[onclick="confirmarRetirarPostulacion()"]');
    action(async () => {
      const id = application.id_postulacion;
      await data(ApiClient.postulanteSave('postulaciones', 'PATCH', { id_postulacion:id }));
      await refreshApps();
      await showApplication(id);
      notice('Postulación retirada.', $('#pipelineStatus'));
    }, button, $('#pipelineStatus'));
  };
  window.filtrarPorMetrica = stage => {
    $('#selectEstadoApp').value = stage === 'todas' ? '' : stage === 'revision' ? 'en_revision' : stage;
    filteredApps();
  };

  async function applicationsPage() {
    select($('#selectEstadoApp'), Object.entries(estados), 'Todos los estados');
    const status = document.createElement('p');
    status.id = 'pipelineStatus';
    status.setAttribute('role','status');
    status.hidden = true;
    $('#pipelineNotes').after(status);
    $('#inputBuscarApp').addEventListener('input', filteredApps);
    $('#selectEstadoApp').addEventListener('change', filteredApps);
    $('#appsRows').addEventListener('click', event => {
      const button = event.target.closest('[data-aplicacion]');
      if (button) action(() => showApplication(button.dataset.aplicacion), button);
    });
    for (const metric of all('.tm-metric-card[onclick]')) {
      metric.setAttribute('role','button');
      metric.tabIndex = 0;
      metric.addEventListener('keydown', event => {
        if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); metric.click(); }
      });
    }
    await refreshApps();
    if (query.has('id')) await showApplication(query.get('id'));
  }

  const handlers = { dashboard, 'ofertas-disponibles':availableOffers,
    'oferta-detalle':offerDetails, aplicaciones:applicationsPage };
  action(handlers[page]);
})();
