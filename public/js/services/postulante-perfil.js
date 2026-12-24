(() => {
  const { $, all, esc, data, text, notice, action, modal, progress, select, initials, fecha } = PostulanteUI;
  let current;
  let catalog = [];
  let editing = null;
  let uploading = false;
  const details = {
    experiencia: { target:'timelineExperiencia', pk:'id_experiencia', title:'cargo', sub:'empresa', desc:'funciones_desempenadas' },
    formacion: { target:'timelineFormacion', pk:'id_formacion', title:'grado_obtenido', sub:'institucion', desc:'descripcion' },
    certificacion_postulante: { target:'listaCertificaciones', pk:'id_certificacion', title:'nombre', sub:'emisor' },
    curso_postulante: { target:'cursoLista', pk:'id_curso', title:'nombre', sub:'institucion', desc:'descripcion' },
    proyecto_postulante: { target:'proyectoLista', pk:'id_proyecto', title:'nombre', desc:'descripcion' },
  };
  const competencias = {
    habilidad: ['#inputCompetencia', '#chipsCompetencias'],
    tecnologia: ['#inputTecnologia', '#chipsTecnologias'],
    idioma: ['#selectIdioma', '#listaIdiomas'],
  };
  const val = selector => $(selector).value.trim();
  const cv = () => current.curriculos.find(item => item.es_actual && item.disponible);

  const changeTab = (button, pane) => {
    all('.tm-tab-btn').forEach(item => {
      item.classList.toggle('tm-tab-btn--active', item === button);
      item.setAttribute('aria-selected', String(item === button));
    });
    all('.tm-tab-pane').forEach(item => item.classList.toggle('tm-tab-pane--active', item.id === pane));
  };
  window.cambiarTab = changeTab;
  window.cerrarModal = id => modal(id, false);
  window.toggleExpActual = box => toggleFin(box, '#expFin');
  window.toggleEduActual = box => toggleFin(box, '#eduFin');
  function toggleFin(box, end) {
    $(end).disabled = box.checked;
    if (box.checked) $(end).value = '';
  }

  function fillGeneral() {
    const form = $('#formPerfil');
    const names = String(current.nombre_completo || '').trim().split(/\s+/);
    if (current.nombres == null && names.length > 1) {
      form.elements.apellidos.value = current.apellidos ?? names.pop();
      form.elements.nombres.value = names.join(' ');
    }
    for (const [key, value] of Object.entries(current)) {
      const input = form.elements.namedItem(key);
      if (!input || value === null) continue;
      if (input.tagName === 'SELECT' && ![...input.options].some(option => option.value === value)) input.add(new Option(value, value));
      input.value = value;
    }
  }

  function setCatalog(selector, category, placeholder, previous = null) {
    const options = catalog.filter(item => item.categoria === category).map(item => [item.id_catalogo_item, item.nombre]);
    if (previous && !options.some(([key]) => key === previous)) options.push([previous, 'Elemento registrado']);
    select($(selector), options, placeholder);
    if (previous) $(selector).value = previous;
  }

  function render() {
    progress(current);
    text('.tm-perfil__name', current.nombre_completo || current.email);
    text('.tm-perfil__avatar', initials(current.nombre_completo || current.email));
    text('.tm-perfil__headline', current.titular_profesional || 'Añade tu titular profesional');
    text('#perfilUbicacion', [current.ciudad, current.pais].filter(Boolean).join(', '));
    const anos = Number(current.anos_experiencia || 0);
    const anosTexto = Number.isInteger(anos) ? String(anos) : anos.toFixed(1);
    text('#perfilExperiencia', anosTexto + ' años de experiencia');
    text('#perfilCv', cv() ? 'CV vigente' : 'Sin CV disponible');
    const estadoBadge = $('#perfilEstado');
    if (estadoBadge) {
      const hasDisp = Boolean(current.disponibilidad);
      estadoBadge.textContent = hasDisp ? 'Disponibilidad registrada' : 'Disponibilidad pendiente';
      estadoBadge.classList.toggle('tm-badge--success', hasDisp);
      estadoBadge.classList.toggle('tm-badge--warning', !hasDisp);
    }
    text('#cvNameDisplay', cv()?.nombre_archivo || 'Sin CV actual disponible');
    const extractionLabel = {
      procesado: 'PDF procesado y listo para análisis IA',
      sin_texto: 'Sin capa de texto seleccionable',
      error: 'Error al leer el PDF',
      pendiente: 'Pendiente de lectura'
    };
    const extractionBadge = item => {
      const estado = item.estado_extraccion || 'pendiente';
      const variant = estado === 'procesado' ? 'success' : (estado === 'error' ? 'warning' : 'neutral');
      const label = extractionLabel[estado] || 'Pendiente de lectura';
      return `<span class="tm-badge tm-badge--${variant}">${esc(label)}</span>`;
    };
    if (cv()) {
      $('#cvInfo').innerHTML = `Cargado el ${esc(fecha(cv().fecha_carga))} · ${extractionBadge(cv())}`;
    } else {
      text('#cvInfo', 'Sube un PDF para postular.');
    }
    const anteriores = current.curriculos.filter(item => !item.es_actual);
    const cvActualHtml = cv()
      ? `<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:10px;">
          <span style="font-size:0.85rem;color:var(--color-neutral-600);">Versión vigente guardada en servidor.</span>
          <a class="tm-btn tm-btn--secondary tm-btn--sm" style="width:auto;flex-shrink:0;" href="${esc(ApiClient.cvUrl(cv().id_curriculum))}">Descargar CV actual</a>
        </div>`
      : '';
    const historialHtml = anteriores.length
      ? `<details style="margin-top:12px;border-top:1px solid var(--color-neutral-200);padding-top:10px;">
          <summary style="cursor:pointer;font-size:0.85rem;font-weight:600;color:var(--color-neutral-600);">Ver versiones anteriores (${anteriores.length})</summary>
          <div style="margin-top:8px;">
            ${anteriores.map(item => `<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:8px 0;border-bottom:1px solid var(--color-neutral-100);">
              <span style="font-size:0.85rem;color:var(--color-neutral-700);display:flex;align-items:center;gap:8px;flex-wrap:wrap;">${esc(item.nombre_archivo)} · ${esc(fecha(item.fecha_carga))} · ${item.disponible ? extractionBadge(item) : 'Archivo no disponible'}</span>
              ${item.disponible ? `<a class="tm-btn tm-btn--ghost tm-btn--sm" style="width:auto;flex-shrink:0;" href="${esc(ApiClient.cvUrl(item.id_curriculum))}">Descargar</a>` : ''}
            </div>`).join('')}
          </div>
        </details>`
      : '';
    $('#cvVersiones').innerHTML = cvActualHtml + historialHtml;
    for (const [section, cfg] of Object.entries(details)) {
      $('#' + cfg.target).innerHTML = current[section].map(row => {
        const detail = row.fecha_inicio ? fecha(row.fecha_inicio) + ' – ' + (row.fecha_fin ? fecha(row.fecha_fin) : 'Actualidad') :
          [row.anio_inicio, row.anio_egreso].filter(Boolean).join(' – ') || row.anio || row.periodo_original || '';
        const link = PostulanteUI.safeLink(row.enlace);
        return `<div class="tm-timeline-item"><div class="tm-timeline-marker"></div>
          <div class="tm-timeline-header"><div><h4 class="tm-timeline-title">${esc(row[cfg.title])}</h4><p class="tm-timeline-subtitle">${esc(row[cfg.sub])}</p></div>
          <div>${rowButtons(section, row[cfg.pk])}</div></div>
          <div class="tm-timeline-meta">${esc(detail)} ${esc(row.modalidad_ubicacion)}</div>
          <div class="tm-timeline-body" style="white-space:pre-wrap;">${esc(row[cfg.desc])}${link ? `<a href="${esc(link)}" target="_blank" rel="noopener">Ver proyecto</a>` : ''}</div></div>`;
      }).join('') || '<p>Aún no hay registros.</p>';
    }
    for (const [category, [, target]] of Object.entries(competencias)) {
      $(target).innerHTML = current.postulante_competencia.filter(row => row.categoria === category)
        .map(row => `<span class="tm-chip">${esc(row.nombre)}${row.nivel ? ' · ' + esc(row.nivel) : ''}
          <button type="button" class="tm-chip__delete" data-eliminar="postulante_competencia"
            data-id="${esc(row.id_catalogo_item)}" aria-label="Quitar competencia">×</button></span>`).join('') || '<p>Aún no hay registros.</p>';
    }
  }

  function rowButtons(section, id) {
    return `<button type="button" class="tm-btn tm-btn--ghost tm-btn--sm" data-editar="${section}" data-id="${esc(id)}">Editar</button>
      <button type="button" class="tm-btn tm-btn--ghost tm-btn--sm" data-eliminar="${section}" data-id="${esc(id)}">Eliminar</button>`;
  }

  async function save(section, fields, id = null, method = 'POST') {
    current = await data(ApiClient.postulanteSave('perfil', method, { seccion:section, id, datos:fields }));
    render();
    notice('Perfil actualizado.');
  }

  function openWork(row = null) {
    editing = row;
    const map = { expEmpresa:'empresa', expCargo:'cargo', expInicio:'fecha_inicio', expFin:'fecha_fin',
      expUbicacion:'modalidad_ubicacion', expDescripcion:'funciones_desempenadas' };
    for (const [control, field] of Object.entries(map)) {
      const value = row?.[field] || '';
      $('#' + control).value = control === 'expInicio' || control === 'expFin' ? value.slice(0, 7) : value;
    }
    $('#expActual').checked = Boolean(row?.fecha_inicio && !row.fecha_fin);
    toggleFin($('#expActual'), '#expFin');
    modal('modalExperiencia', true);
  }

  function openStudy(row = null) {
    editing = row;
    const map = { eduInstitucion:'institucion', eduTitulo:'grado_obtenido', eduInicio:'anio_inicio', eduFin:'anio_egreso', eduDescripcion:'descripcion' };
    for (const [control, field] of Object.entries(map)) $('#' + control).value = row?.[field] || '';
    setCatalog('#eduNivel', 'formacion', 'Sin nivel seleccionado', row?.id_nivel_formacion);
    $('#eduActual').checked = Boolean(row?.anio_inicio && !row.anio_egreso);
    toggleFin($('#eduActual'), '#eduFin');
    modal('modalFormacion', true);
  }

  window.abrirModalExperiencia = () => openWork();
  window.abrirModalFormacion = () => openStudy();
  function dateFromMonth(key, value, end = false) {
    const original = editing?.[key];
    if (!value) return '';
    if (original?.slice(0, 7) === value) return original;
    const [year, month] = value.split('-').map(Number);
    return value + '-' + (end ? new Date(Date.UTC(year, month, 0)).getUTCDate() : '01');
  }

  function connectModal(formId, modalId, submit) {
    const form = $('#' + formId);
    form.removeAttribute('onsubmit');
    const error = document.createElement('p');
    error.setAttribute('role','status');
    form.prepend(error);
    form.addEventListener('submit', event => {
      event.preventDefault();
      action(async () => { await submit(); modal(modalId, false); }, event.submitter, error);
    });
  }

  function extraEditor(section, row = null) {
    const configs = {
      curso_postulante: [['nombre','Nombre','text',true], ['institucion','Institución','text'], ['fecha_inicio','Inicio','date'], ['fecha_fin','Fin','date'], ['descripcion','Descripción','textarea']],
      proyecto_postulante: [['nombre','Nombre','text',true], ['enlace','Enlace','url'], ['fecha_inicio','Inicio','date'], ['fecha_fin','Fin','date'], ['descripcion','Descripción','textarea']],
      certificacion_postulante: [['nombre','Nombre','text',true], ['emisor','Emisor','text'], ['anio','Año','number'], ['id_catalogo_item','Entrada del catálogo','select']],
    };
    const dialog = document.createElement('dialog');
    dialog.className = 'tm-modal';
    dialog.style.display = 'none';
    dialog.innerHTML = '<div class="tm-modal__header"><h3 class="tm-modal__title">Editar registro</h3></div>'
      + '<form method="post" class="tm-modal__body"><p role="status"></p><div class="tm-modal__footer">'
      + '<button type="button" class="tm-btn tm-btn--secondary">Cancelar</button>'
      + '<button type="submit" class="tm-btn tm-btn--primary">Guardar</button></div></form>';
    const form = dialog.querySelector('form');
    for (const [key, name, type, required] of configs[section]) {
      const label = document.createElement('label');
      label.className = 'tm-form__group tm-form__label';
      label.textContent = name;
      const input = document.createElement(type === 'textarea' || type === 'select' ? type : 'input');
      if (input.tagName === 'INPUT') input.type = type;
      input.name = key;
      input.className = 'tm-form__input';
      if (required) input.required = true;
      if (input.tagName === 'SELECT') {
        const options = catalog.filter(item => item.categoria === 'certificacion').map(item => [item.id_catalogo_item, item.nombre]);
        if (row?.id_catalogo_item && !options.some(([id]) => id === row.id_catalogo_item)) options.push([row.id_catalogo_item, row.nombre]);
        select(input, options, 'Sin elemento asociado');
      }
      input.value = row?.[key] ?? '';
      label.append(input);
      form.insertBefore(label, form.querySelector('.tm-modal__footer'));
    }
    form.querySelector('[type=button]').addEventListener('click', () => dialog.close());
    form.addEventListener('submit', event => {
      event.preventDefault();
      action(async () => {
        await save(section, Object.fromEntries(new FormData(form)), row?.[details[section].pk] ?? null, row ? 'PUT' : 'POST');
        dialog.close();
      }, event.submitter, form.querySelector('[role=status]'));
    });
    dialog.addEventListener('close', () => dialog.remove());
    document.body.append(dialog);
    dialog.style.display = '';
    dialog.showModal();
  }

  async function addSkill(category) {
    const key = val(competencias[category][0]);
    if (!key) throw new Error('Selecciona un elemento del catálogo.');
    await save('postulante_competencia', { id_catalogo_item:key, nivel:category === 'idioma' ? val('#selectNivelIdioma') : '' });
    $(competencias[category][0]).value = '';
  }
  window.agregarCompetencia = () => action(() => addSkill('habilidad'));
  window.agregarTecnologia = () => action(() => addSkill('tecnologia'));
  window.agregarIdioma = () => action(() => addSkill('idioma'));
  window.agregarCertificacion = () => action(async () => {
    const key = val('#inputCertCatalogo');
    const item = catalog.find(row => String(row.id_catalogo_item) === key);
    await save('certificacion_postulante', { nombre:val('#inputCertNombre') || item?.nombre || '', emisor:val('#inputCertEmisor'),
      anio:val('#inputCertAnio'), id_catalogo_item:key });
    for (const control of ['#inputCertNombre','#inputCertEmisor','#inputCertAnio','#inputCertCatalogo']) $(control).value = '';
  });

  async function upload(file) {
    if (!file || uploading) return;
    uploading = true;
    await action(async () => {
      const uploaded = await data(ApiClient.subirCv(file));
      current = await data(ApiClient.postulanteGet('perfil'));
      render();
      const statusMsg = uploaded.estado_extraccion === 'procesado'
        ? 'CV cargado. PDF procesado y listo para análisis IA.'
        : (uploaded.estado_extraccion === 'sin_texto'
          ? 'CV cargado, pero el PDF no contiene texto seleccionable.'
          : 'CV cargado.');
      notice(statusMsg);
    });
    uploading = false;
  }
  window.actualizarCVArchivo = input => { upload(input.files[0]); input.value = ''; };
  const zone = $('.tm-upload-zone');
  zone.addEventListener('dragover', event => event.preventDefault());
  zone.addEventListener('drop', event => { event.preventDefault(); upload(event.dataTransfer.files[0]); });
  zone.addEventListener('keydown', event => {
    if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); $('#cvFileInput').click(); }
  });

  action(async () => {
    [current, catalog] = await Promise.all([data(ApiClient.postulanteGet('perfil')), data(ApiClient.catalogosActivos())]);
    for (const [category, [selector]] of Object.entries(competencias)) setCatalog(selector, category, 'Selecciona del catálogo');
    setCatalog('#inputCertCatalogo', 'certificacion', 'Sin elemento asociado');
    fillGeneral();
    render();
    const anchor = location.hash.slice(1) === 'tab-habilidades' ? 'tabHabilidades' : location.hash.slice(1);
    const button = all('.tm-tab-btn').find(item => item.getAttribute('onclick').includes("'" + anchor + "'"));
    if (button && anchor) changeTab(button, anchor);
    window.addEventListener('hashchange', () => {
      const pane = location.hash.slice(1);
      const target = all('.tm-tab-btn').find(item => item.getAttribute('onclick').endsWith("'" + pane + "')"));
      if (pane && target) changeTab(target, pane);
    });
    const form = $('#formPerfil');
    form.removeAttribute('onsubmit');
    form.addEventListener('invalid', event => {
      const pane = event.target.closest('.tm-tab-pane');
      if (!pane || pane.classList.contains('tm-tab-pane--active')) return;
      const target = all('.tm-tab-btn').find(item => item.getAttribute('onclick').endsWith("'" + pane.id + "')"));
      if (target) changeTab(target, pane.id);
    }, true);
    form.addEventListener('submit', event => {
      event.preventDefault();
      const saveStatus = $('#perfilSaveStatus');
      const showStatus = (msg, ok) => {
        if (!saveStatus) return;
        saveStatus.textContent = msg;
        saveStatus.style.display = 'inline-block';
        saveStatus.style.background = ok ? '#dcfce7' : '#fee2e2';
        saveStatus.style.color = ok ? '#166534' : '#991b1b';
        saveStatus.style.border = ok ? '1px solid #86efac' : '1px solid #fca5a5';
        clearTimeout(saveStatus._timer);
        saveStatus._timer = setTimeout(() => { saveStatus.style.display = 'none'; }, 6000);
      };
      action(async () => {
        try {
          const values = Object.fromEntries(new FormData(form));
          delete values.email;
          delete values.inputCertAnio;
          current = await data(ApiClient.postulanteSave('perfil', 'PUT', values));
          render();
          text('.tm-navbar__username', current.nombre_completo);
          const toast = $('#perfilToast');
          if (toast) {
            toast.style.display = 'flex';
            clearTimeout(toast._timer);
            toast._timer = setTimeout(() => { toast.style.display = 'none'; }, 5000);
          }
          showStatus('Cambios guardados correctamente.', true);
          notice('Perfil actualizado correctamente.');
        } catch (err) {
          showStatus(err.message || 'No se pudieron guardar los cambios.', false);
          throw err;
        }
      }, event.submitter);
    });
    connectModal('formNuevaExperiencia', 'modalExperiencia', () => save('experiencia', {
      empresa:val('#expEmpresa'), cargo:val('#expCargo'), fecha_inicio:dateFromMonth('fecha_inicio', val('#expInicio')),
      fecha_fin:dateFromMonth('fecha_fin', val('#expFin'), true), modalidad_ubicacion:val('#expUbicacion'),
      funciones_desempenadas:val('#expDescripcion')
    }, editing?.id_experiencia, editing ? 'PUT' : 'POST'));
    connectModal('formNuevaFormacion', 'modalFormacion', () => save('formacion', {
      institucion:val('#eduInstitucion'), grado_obtenido:val('#eduTitulo'), anio_inicio:val('#eduInicio'), anio_egreso:val('#eduFin'),
      id_nivel_formacion:val('#eduNivel'), descripcion:val('#eduDescripcion')
    }, editing?.id_formacion, editing ? 'PUT' : 'POST'));
    form.addEventListener('click', event => {
      const button = event.target.closest('[data-editar], [data-eliminar], [data-extra]');
      if (!button) return;
      const { editar, eliminar, extra, id } = button.dataset;
      if (extra) return extraEditor(extra + '_postulante');
      if (eliminar) {
        if (confirm('¿Eliminar este registro del perfil?')) action(() => save(eliminar, null, id, 'DELETE'), button);
        return;
      }
      const row = current[editar].find(item => String(item[details[editar].pk]) === id);
      if (editar === 'experiencia') openWork(row);
      else if (editar === 'formacion') openStudy(row);
      else extraEditor(editar, row);
    });
  });
})();
