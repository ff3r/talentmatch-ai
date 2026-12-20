(() => {
  const { $, esc, params, etapas, etiqueta, iniciales, ubicacion, api, accion, valores, anillo, barras, tags, lista, link } = ReclutadorUI;
  const oferta = params.get('oferta');
  const id = params.get('id');
  let app;
  let cerrada;
  const form = $('#etapaForm');
  const fechaLocal = valor => new Date(valor.replace(' ', 'T') + 'Z').toLocaleString();

  function trayectoria(registros, tipo) {
    return lista(registros, row => {
      const laboral = tipo === 'experiencia';
      const periodo = laboral ? [row.fecha_inicio, row.fecha_fin || (row.fecha_inicio ? 'Actualidad' : '')] : [row.anio_inicio, row.anio_egreso];
      return `<div style="position:relative"><div style="position:absolute;left:-31px;top:0;width:14px;height:14px;border-radius:50%;background:var(--color-primary-600)"></div>
        <h3 class="tm-text-h4">${esc(laboral ? row.empresa : row.institucion)}</h3><p>${esc(laboral ? row.cargo : row.grado_obtenido)}</p>
        <p class="tm-text-body-sm">${esc(periodo.filter(Boolean).join(' – '))}</p><p>${esc(laboral ? row.funciones_desempenadas : row.descripcion)}</p></div>`;
    });
  }

  function enlace(url) {
    try {
      const parsed = new URL(url);
      if (['https:','http:'].includes(parsed.protocol)) return `<a href="${esc(parsed.href)}" target="_blank" rel="noopener noreferrer">Abrir enlace</a>`;
    } catch { /* enlace ausente */ }
    return '';
  }

  async function seguimiento() {
    const fields = { id_postulacion: app };
    const [p, entrevistas, mensajes] = await Promise.all([api('postulaciones', fields), api('entrevistas', fields), api('mensajes', fields)]);
    cerrada = ['contratado','descartado','retirada'].includes(p.estado);
    form.hidden = cerrada;
    const estados = Object.entries(etapas).filter(([k]) => k !== p.estado && k !== 'retirada');
    form.elements.estado.replaceChildren(new Option('Seleccionar etapa',''), ...estados.map(([k,v]) => new Option(v,k)));
    $('[data-valor="estado"]').textContent = etiqueta(p.estado);
    $('[data-abrir="modalAgendar"]').disabled = cerrada;
    $('#eventos').innerHTML = lista(p.historial, h => `<p><strong>${esc(etiqueta(h.estado_nuevo))}</strong> · ${esc(fechaLocal(h.fecha_evento))}
      · ${h.visible_postulante ? 'Visible para el postulante' : 'Nota interna'}<br>${esc(h.nota)}</p>`);
    $('#entrevistas').innerHTML = lista(entrevistas, i => `<div><p><strong>${esc(fechaLocal(i.fecha_hora))}</strong> · ${esc(i.estado)}</p>
      <p>${esc(i.mensaje)} ${enlace(i.enlace)}</p>
      ${i.estado === 'programada' ? `<button class="tm-btn tm-btn--secondary tm-btn--sm" data-entrevista="${Number(i.id_entrevista)}" data-estado="realizada">Marcar realizada</button>
      <button class="tm-btn tm-btn--ghost tm-btn--sm" data-entrevista="${Number(i.id_entrevista)}" data-estado="cancelada">Cancelar entrevista</button>` : ''}</div>`);
    $('#mensajes').innerHTML = lista(mensajes, m => `<div><strong>${esc(m.asunto)}</strong> · ${esc(m.estado)}<p>${esc(m.contenido)}</p></div>`);
    $('#seguimiento').hidden = false;
  }

  async function cargar() {
    if (!oferta || !id) throw new Error('Selecciona un perfil desde el directorio de candidatos.');
    const p = await api('candidatos', { id_oferta_laboral:oferta, id });
    app = p.id_postulacion;
    valores(document, {...p, iniciales: iniciales(p.nombre_completo), estado: etiqueta(p.estado), ubicacion: ubicacion(p),
      experiencia: Number(p.anos_experiencia) + ' años de experiencia', salario:p.salario_minimo == null ? 'Pretensión sin registrar' : [p.moneda_salario,p.salario_minimo].join(' '),
      cvEstado:p.url_cv ? 'PDF de la postulación' : 'Archivo no disponible'});
    const backLink = $('main a[href$="/reclutador/candidatos"]') || $('main a[href="candidatos.html"]');
    if (backLink) backLink.href = link('candidatos', oferta);
    $('#puntaje').innerHTML = anillo(p);
    $('#explicacion').textContent = p.justificacion_semantica || 'Pendiente de evaluación.';
    $('#experiencias').innerHTML = trayectoria(p.experiencia, 'experiencia');
    $('#estudios').innerHTML = trayectoria(p.formacion, 'formacion');
    $('#extras').innerHTML = lista([...p.certificacion_postulante, ...p.curso_postulante, ...p.proyecto_postulante],
      r => `<p><strong>${esc(r.nombre)}</strong> ${esc([r.emisor || r.institucion,r.anio || r.fecha_inicio,r.descripcion].filter(Boolean).join(' · '))} ${enlace(r.enlace)}</p>`);
    $('#barras').innerHTML = barras(p.detalle);
    $('#habilidades').innerHTML = tags(p.postulante_competencia) || 'Sin competencias registradas.';
    $('#descargar').disabled = !p.url_cv;
    $('#descargar').onclick = () => location.assign(ApiClient.cvUrl(p.id_curriculum));
    document.querySelectorAll('[data-abrir]').forEach(button => { button.disabled = !app; });
    if (app) await seguimiento();
    $('.tm-candidato-detalle').hidden = false;
  }

  function modal(id, abrir) {
    const overlay = document.getElementById(id);
    overlay.classList.toggle('tm-modal-overlay--open', abrir);
    overlay.querySelector('[role="status"]').textContent = '';
    if (abrir) overlay.querySelector('input').focus();
    else document.querySelector('[data-abrir="' + id + '"]').focus();
  }

  document.addEventListener('click', event => {
    const btn = event.target.closest('button');
    if (btn?.dataset.abrir) modal(btn.dataset.abrir,true);
    if (btn?.dataset.cerrar) modal(btn.dataset.cerrar,false);
    if (event.target.classList.contains('tm-modal-overlay')) modal(event.target.id,false);
    if (btn?.dataset.entrevista) accion(async () => {
      await api('entrevistas',{ id_entrevista:btn.dataset.entrevista, id_postulacion:app, estado:btn.dataset.estado },'PATCH');
      await seguimiento();
    }, btn);
  });
  document.addEventListener('keydown', e => {
    const open = $('.tm-modal-overlay--open');
    if (open && e.key === 'Escape') modal(open.id,false);
  });
  form.onsubmit = e => {
    e.preventDefault();
    accion(async () => {
      await api('postulaciones', { id_postulacion:app, estado:form.elements.estado.value,
        nota:form.elements.nota.value, visible_postulante:form.elements.visible_postulante.checked }, 'PATCH');
      form.reset();
      await seguimiento();
    }, e.submitter);
  };
  document.querySelectorAll('.tm-modal form').forEach(f => {
    f.onsubmit = e => {
      e.preventDefault();
      const overlay = f.closest('.tm-modal-overlay');
      accion(async () => {
        const fields = Object.fromEntries(new FormData(f));
        fields.id_postulacion = app;
        if (overlay.id === 'modalAgendar') {
          const date = new Date(fields.fecha + 'T' + fields.hora);
          fields.fecha_hora = date.toISOString().slice(0,19).replace('T',' ');
          await api('entrevistas', fields, 'POST');
        } else {
          await api('mensajes', fields, 'POST');
        }
        f.reset();
        modal(overlay.id,false);
        await seguimiento();
      }, e.submitter, overlay.querySelector('[role="status"]'));
    };
  });
  accion(cargar);
})();
