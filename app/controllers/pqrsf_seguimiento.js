var link = '../models/pqrsf_seguimiento.php';
let CTX = null;
let estadoSel = '';

const money = (v) => formatNum(Math.round(parseFloat(v) || 0), '$');
const esc = (s) => $('<div>').text(s ?? '').html();
const fmtFecha = (f) => (f || '').substring(0, 16);

const badgeEstado = (e) => {
  const m = { A: ['danger', 'Abierta'], P: ['warning text-dark', 'En proceso'], F: ['success', 'Finalizada'] }[e] || ['secondary', e];
  return `<span class="badge bg-${m[0]}">${m[1]}</span>`;
};

const adjuntoLink = (id, param, label) =>
  `<a class="btn btn-sm btn-outline-secondary me-1" target="_blank" rel="noopener" href="${link}?op=descargar&id=${id}&${param}"><i class="fa-regular fa-file-pdf me-1"></i>${label}</a>`;

/* ------------------------------------------------------------ listado */
const consultar = async () => {
  $('#lista').html('<div class="alert alert-warning"><i class="fa-solid fa-spinner fa-spin-pulse m-1"></i> Cargando información</div>');
  const r = await enviarPeticion({
    link, op: 'listar',
    fecha_ini: $('#fecha_ini').val(), fecha_fin: $('#fecha_fin').val(),
    area: $('#f-area').val(), tipo: $('#f-tipo').val(), estado: estadoSel,
    filtro: $.trim($('#f-filtro').val()), asignadas: $('#f-asignadas').is(':checked') ? '1' : '0'
  });
  if (!r.ok) {
    $('#lista').html(`<div class="alert alert-danger">${esc(r.mensaje)}</div>`);
    return;
  }
  // Los contadores reflejan el filtro de estado vigente
  $('#c-A').text(r.conteo.A); $('#c-P').text(r.conteo.P); $('#c-F').text(r.conteo.F);
  if (r.data.length == 0) {
    $('#lista').html('<div class="alert alert-info">No se encontraron solicitudes</div>');
    return;
  }
  let t = `<table class="table table-sm table-striped table-hover"><thead class="table-primary"><tr>
    <th>Radicado</th><th>Fecha</th><th>Tipo</th><th>Novedad</th><th>Área</th><th>Cliente</th><th>Asunto</th><th>Asignado</th><th>Días</th><th>Estado</th><th></th></tr></thead><tbody>`;
  r.data.forEach(p => {
    const vencida = p.estado !== 'F' && parseInt(p.dias) > 8; // alerta visual: mas de 8 dias sin cerrar
    t += `<tr class="${vencida ? 'fila-vencida' : ''}"><td><b>${esc(p.radicado)}</b></td><td>${fmtFecha(p.fecha_creacion)}</td>
      <td>${esc(CTX.tipos[p.tipo])}</td><td>${esc(CTX.novedades[p.novedad])}</td><td>${esc(p.area_desc)}</td>
      <td>${esc(p.nit)}<br><small class="text-primary fw-bold">${esc(p.cliente_nombre)}</small></td><td>${esc(p.asunto)}</td>
      <td>${esc(p.asignado_nombre || '—')}</td><td>${esc(p.dias)}</td><td>${badgeEstado(p.estado)}</td>
      <td><button class="btn btn-sm btn-light" onclick="abrirGestion(${p.id})"><i class="fa-solid fa-folder-open"></i></button></td></tr>`;
  });
  $('#lista').html(t + '</tbody></table>');
};

/* ------------------------------------------------------------ gestion */
const abrirGestion = async (id) => {
  const r = await enviarPeticion({ link, op: 'detalle', id });
  if (!r.ok) {
    Swal.fire('Error', r.mensaje, 'error');
    return;
  }
  const p = r.data;
  $('#pq_id_detalle').val(p.id);
  $('#g-titulo').html(`${esc(p.radicado)} ${badgeEstado(p.estado)}`);

  const campo = (k, v, col = 'col-6') => `<div class="${col}"><div class="g-k">${k}</div><div class="g-v">${v || '<span class="text-muted">—</span>'}</div></div>`;
  const seccion = (icono, titulo, cuerpo) => `<div class="g-sec"><div class="g-sec-t"><i class="fa-solid ${icono}"></i>${titulo}</div><div class="row g-2">${cuerpo}</div></div>`;
  const fac = p.factura_numero;

  let info = seccion('fa-file-lines', 'Solicitud',
    campo('Tipo', esc(CTX.tipos[p.tipo]), 'col-4') + campo('Novedad', esc(CTX.novedades[p.novedad]), 'col-8') +
    campo('Área', esc(p.area_desc), 'col-4') + campo('Oficina', esc(p.bodega_desc), 'col-8') +
    campo('Radicada', fmtFecha(p.fecha_creacion), 'col-4') + campo('Asignada a', esc(p.asignado_nombre), 'col-8'));

  info += seccion('fa-user', 'Cliente',
    campo('Cliente', esc(p.nit) + ' · ' + esc(p.cliente_nombre), 'col-12') +
    campo('Teléfono', esc(p.telefono), 'col-4') + campo('Correo', esc(p.email), 'col-8') +
    campo('Vendedor', esc(p.vendedor_nombre), 'col-12'));

  info += seccion('fa-file-invoice-dollar', 'Factura', fac
    ? campo('Documento', esc(p.factura_tipo) + ' ' + esc(p.factura_numero), 'col-4') + campo('Fecha', esc((p.factura_fecha || '').substring(0, 10)), 'col-4') +
      campo('Total', money(p.factura_valor), 'col-4') + campo('IVA', money(p.factura_iva), 'col-4') + campo('Descuento', money(p.factura_descuento), 'col-4')
    : '<div class="col-12 text-muted small">Sin factura relacionada</div>');

  let adj = '';
  if (p.adjunto_1) adj += adjuntoLink(p.id, 'n=1', 'Adjunto I');
  if (p.adjunto_2) adj += adjuntoLink(p.id, 'n=2', 'Adjunto II');
  info += seccion('fa-envelope-open-text', 'Mensaje del cliente',
    campo('Asunto', esc(p.asunto), 'col-12') +
    `<div class="col-12"><div class="g-k">Mensaje</div><div class="g-msg">${esc(p.mensaje)}</div></div>` +
    (adj ? `<div class="col-12">${adj}</div>` : ''));
  $('#g-info').html(info);

  let h = '';
  r.hilo.forEach(x => {
    const titulo = { R: 'Respuesta', C: 'Comentario del cliente', E: 'Estado', N: 'Nota interna' }[x.clase] || '';
    h += `<div class="hilo-item ${esc(x.clase)}"><small><b>${esc(x.autor)}</b> · ${titulo} · ${fmtFecha(x.fecha)}</small>
          <div class="msg">${esc(x.mensaje)}</div>${x.adjunto == 1 ? adjuntoLink(p.id, 'seg=' + x.id, 'Adjunto') : ''}</div>`;
  });
  $('#g-hilo').html(h || '<div class="text-muted small">Sin movimientos</div>');

  const cerrada = p.estado === 'F';
  $('#g-acciones').toggle(!cerrada || CTX.es_admin);
  $('#g-asignar-box').toggle(!cerrada && parseInt(p.usuario_asignado_id) !== CTX.usuario_id);
  $('#g-mensaje, #btn-responder, #g-extra-R, #g-clase-group').toggle(!cerrada);
  $('#btn-reabrir').toggleClass('d-none', !(cerrada && CTX.es_admin));
  $('#g-mensaje').val('');
  $('#g-adjunto').val('');
  $('#g-finalizar').prop('checked', false);
  $('#g-clase-R').prop('checked', true).trigger('change');
  bootstrap.Modal.getOrCreateInstance('#modalGestion').show();
};

const responder = async () => {
  const id = $('#pq_id_detalle').val();
  const clase = $('[name=g-clase]:checked').val();
  const msg = $.trim($('#g-mensaje').val());
  const finalizar = clase === 'R' && $('#g-finalizar').is(':checked');
  if (msg.length < 5) {
    Swal.fire('Validación', 'Escriba el mensaje (mínimo 5 caracteres)', 'warning');
    return;
  }
  if (finalizar) {
    const c = await Swal.fire({
      title: '¿Finalizar la solicitud?', text: 'Se enviará la respuesta al cliente por correo y no podrá responder más.',
      icon: 'question', showCancelButton: true, confirmButtonText: 'Sí, finalizar', cancelButtonText: 'Cancelar'
    });
    if (!c.isConfirmed) return;
  }
  const fd = new FormData();
  fd.append('op', 'responder');
  fd.append('id', id);
  fd.append('clase', clase);
  fd.append('mensaje', msg);
  fd.append('finalizar', finalizar ? '1' : '0');
  const f = $('#g-adjunto')[0].files[0];
  if (clase === 'R' && f) fd.append('adjunto', f);

  $('#btn-responder').prop('disabled', true);
  try {
    const r = await $.ajax({ url: link, method: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' });
    if (r.ok) {
      if (r.finalizada) {
        Swal.fire('Finalizada', r.correo_enviado ? 'Se notificó al cliente por correo.' : 'Solicitud finalizada, pero no se pudo enviar el correo: ' + (r.correo_error || 'error desconocido'), r.correo_enviado ? 'success' : 'warning');
      }
      await abrirGestion(id);
      consultar();
    } else {
      Swal.fire('Atención', r.mensaje, 'error');
    }
  } catch (e) {
    const rj = e.responseJSON || {};
    Swal.fire({ title: 'Error', icon: 'error', html: esc(rj.mensaje || 'Error interno de la aplicación') + (rj.detalle ? `<br><small class="text-danger">${esc(rj.detalle)}</small>` : '') });
  } finally {
    $('#btn-responder').prop('disabled', false);
  }
};

/* ------------------------------------------------------------ reporte */
let REP = [];

/* minutos -> "2 d 3 h" / "5 h 10 min" / "12 min" */
const fmtEspera = (min) => {
  min = Math.max(0, parseInt(min) || 0);
  const d = Math.floor(min / 1440), h = Math.floor((min % 1440) / 60), m = min % 60;
  if (d > 0) return `${d} d ${h} h`;
  if (h > 0) return `${h} h ${m} min`;
  return `${m} min`;
};

const consultarReporte = async () => {
  $('#r-detalle').html('<div class="alert alert-warning"><i class="fa-solid fa-spinner fa-spin-pulse m-1"></i> Cargando información</div>');
  const r = await enviarPeticion({
    link, op: 'reporte', fecha_ini: $('#r-ini').val(), fecha_fin: $('#r-fin').val(),
    area: $('#r-area').val(), tipo: $('#r-tipo').val(), resp: $('#r-resp').val()
  });
  if (!r.ok) {
    $('#r-detalle').html(`<div class="alert alert-danger">${esc(r.mensaje)}</div>`);
    return;
  }
  REP = r.data;
  $('#btn-r-excel').prop('disabled', REP.length == 0);
  if (REP.length == 0) {
    $('#r-cards,#r-tipos').html('');
    $('#r-detalle').html('<div class="alert alert-info">No se encontraron solicitudes</div>');
    return;
  }

  const prom = (a) => a.length ? fmtEspera(a.reduce((t, x) => t + parseInt(x.minutos_espera), 0) / a.length) : '—';
  const resp = REP.filter(x => x.respondida == 1), pend = REP.filter(x => x.respondida != 1);
  const card = (t, n, c) => `<div class="col-6 col-md-3"><div class="border rounded p-2 text-center bg-white"><div class="fs-4 fw-bold text-${c}">${n}</div><div class="g-k">${t}</div></div></div>`;
  $('#r-cards').html(card('Total', REP.length, 'primary') + card('Respondidas', resp.length, 'success') + card('Pendientes', pend.length, 'danger') +
    card('Espera promedio pendientes', prom(pend), 'warning') + '');

  // Resumen por tipo
  let t = `<table class="table table-sm table-bordered align-middle"><thead class="table-light"><tr>
    <th>Tipo</th><th class="text-center">Total</th><th class="text-center">Respondidas</th><th class="text-center">Pendientes</th>
    <th>Respuesta promedio</th><th>Espera promedio pendientes</th></tr></thead><tbody>`;
  Object.entries(CTX.tipos).forEach(([k, nom]) => {
    const x = REP.filter(y => y.tipo === k);
    if (!x.length) return;
    const xr = x.filter(y => y.respondida == 1), xp = x.filter(y => y.respondida != 1);
    t += `<tr><td><b>${esc(nom)}</b></td><td class="text-center">${x.length}</td><td class="text-center text-success">${xr.length}</td>
      <td class="text-center text-danger">${xp.length}</td><td>${prom(xr)}</td><td>${prom(xp)}</td></tr>`;
  });
  $('#r-tipos').html(t + '</tbody></table>');

  // Detalle
  let d = `<table class="table table-sm table-striped table-hover align-middle" style="font-size:.82rem"><thead class="table-primary"><tr>
    <th>Radicado</th><th>Tipo</th><th>Fecha</th><th>Cliente</th><th>Vendedor</th><th>Factura</th><th>Área responsable</th>
    <th>Tomó el caso</th><th>Estado</th><th>Respuesta</th><th>Tiempo de espera</th></tr></thead><tbody>`;
  REP.forEach(p => {
    const pendiente = p.respondida != 1;
    d += `<tr><td><b>${esc(p.radicado)}</b></td><td>${esc(CTX.tipos[p.tipo])}</td><td>${fmtFecha(p.fecha_creacion)}</td>
      <td>${esc(p.nit)}<br><small class="text-primary fw-bold">${esc(p.cliente_nombre)}</small></td><td>${esc(p.vendedor_nombre || '—')}</td>
      <td>${p.factura_numero ? esc(p.factura_tipo) + ' ' + esc(p.factura_numero) : '—'}</td><td>${esc(p.area_desc)}</td>
      <td>${esc(p.asignado_nombre || 'Sin tomar')}</td><td>${badgeEstado(p.estado)}</td>
      <td>${pendiente ? '<span class="badge bg-danger">Pendiente</span>' : '<span class="badge bg-success">Respondida</span>'}</td>
      <td class="${pendiente ? 'text-danger fw-bold' : ''}">${fmtEspera(p.minutos_espera)}${pendiente ? ' <small>(sin respuesta)</small>' : ''}</td></tr>`;
  });
  $('#r-detalle').html(d + '</tbody></table>');
};

/* Excel: CSV con ; y BOM UTF-8 para que Excel (configuracion regional en español) lo abra bien */
const exportarReporte = () => {
  const cab = ['Radicado', 'Tipo', 'Novedad', 'Fecha', 'Nit', 'Cliente', 'Vendedor', 'Factura', 'Valor factura', 'Área responsable',
    'Tomó el caso', 'Estado', 'Respuesta', 'Fecha primera respuesta', 'Fecha cierre', 'Tiempo de espera', 'Minutos de espera'];
  const cel = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
  const filas = REP.map(p => [p.radicado, CTX.tipos[p.tipo], CTX.novedades[p.novedad], p.fecha_creacion, p.nit, p.cliente_nombre, p.vendedor_nombre,
    p.factura_numero ? p.factura_tipo + ' ' + p.factura_numero : '', p.factura_valor ? Math.round(parseFloat(p.factura_valor)) : '', p.area_desc,
    p.asignado_nombre || 'Sin tomar', { A: 'Abierta', P: 'En proceso', F: 'Finalizada' }[p.estado], p.respondida == 1 ? 'Respondida' : 'Pendiente',
    p.fecha_primera_resp || '', p.fecha_cierre || '', fmtEspera(p.minutos_espera), p.minutos_espera]);
  const csv = '﻿' + [cab, ...filas].map(f => f.map(cel).join(';')).join('\r\n');
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
  a.download = 'reporte_pqrsf_' + new Date().toISOString().substring(0, 10) + '.csv';
  document.body.appendChild(a);
  a.click();
  a.remove();
};

/* ------------------------------------------------------------ config (admin) */
const cargarConfig = async () => {
  const r = await enviarPeticion({ link, op: 'areas_config' });
  if (!r.ok) return;
  let h = '';
  r.areas.forEach(a => {
    const us = r.usuarios.filter(u => u.area === a.codigo);
    h += `<div class="border rounded p-3 mb-3" data-area="${esc(a.codigo)}">
      <h6 class="fw-bold">${esc(a.codigo)} - ${esc(a.descripcion)}</h6>
      <label class="small fw-bold">Correos de notificación (separados por ;)</label>
      <div class="input-group input-group-sm mb-2">
        <input type="text" class="form-control cfg-email" value="${esc(a.email_notificacion)}">
        <button class="btn btn-outline-primary cfg-save-email">Guardar</button>
      </div>
      <label class="small fw-bold">Usuarios responsables</label>
      <div class="mb-2">${us.map(u => `<span class="badge bg-secondary me-1">${esc(u.nombre)} <a href="#" class="text-white ms-1 cfg-del" data-id="${u.id}">&times;</a></span>`).join('') || '<small class="text-muted">Ninguno</small>'}</div>
      <input type="text" class="form-control form-control-sm cfg-buscar" placeholder="Buscar usuario para agregar...">
    </div>`;
  });
  $('#config-body').html(h);
  $('.cfg-buscar').autocomplete({
    minLength: 2, delay: 400, appendTo: '#modalConfig',
    source: function (req, resp) {
      $.post(link, { op: 'usuarios_buscar', q: req.term }, d => resp(d.ok ? d.data.map(u => ({ label: u.nombre + ' (' + u.usuario + ')', value: '', id: u.id })) : []), 'json');
    },
    select: async function (e, ui) {
      const area = $(this).closest('[data-area]').data('area');
      await enviarPeticion({ link, op: 'area_usuario_add', area, usuario_id: ui.item.id });
      cargarConfig();
    }
  });
};

$(async function () {
  CTX = await $.ajax({ url: link, method: 'POST', data: { op: 'contexto' }, dataType: 'json' })
    .catch(e => e.responseJSON || { ok: false, mensaje: 'Error de comunicación con el servidor (' + e.status + ')' });
  if (!CTX.ok) {
    $('body').html(`<div class="alert alert-warning m-3">${esc(CTX.mensaje || 'No tiene acceso a este módulo')}${CTX.detalle ? '<br><small class="text-danger">' + esc(CTX.detalle) + '</small>' : ''}</div>`);
    return;
  }
  $('#f-area').html('<option value="">Todas</option>' + CTX.areas.map(a => `<option value="${esc(a.codigo)}">${esc(a.codigo)} - ${esc(a.descripcion)}</option>`).join(''));
  $('#f-tipo').html('<option value="">Todos</option>' + Object.entries(CTX.tipos).map(([k, v]) => `<option value="${esc(k)}">${esc(v)}</option>`).join(''));
  if (CTX.es_admin) $('#btn-config').removeClass('d-none');

  const hoy = new Date();
  $('#fecha_ini,#fecha_fin').datepicker({ dateFormat: 'yy-mm-dd' });
  $('#fecha_fin').datepicker('setDate', hoy);
  $('#fecha_ini').datepicker('setDate', new Date(hoy.getFullYear(), hoy.getMonth() - 1, hoy.getDate()));

  $('#btn-consultar').on('click', consultar);
  $('#f-filtro').on('keyup', e => { if (e.which == 13) consultar(); });
  $('#f-asignadas').on('change', consultar);
  $('.btn-filtros-estado .btn').on('click', function () {
    $('.btn-filtros-estado .btn').removeClass('active');
    $(this).addClass('active');
    estadoSel = $(this).data('estado');
    consultar();
  });

  $('[name=g-clase]').on('change', function () {
    const esR = $('[name=g-clase]:checked').val() === 'R';
    $('#g-extra-R').toggle(esR);
    if (!esR) $('#g-finalizar').prop('checked', false);
  });
  $('#btn-responder').on('click', responder);
  $('#btn-tomar').on('click', async function () {
    const id = $('#pq_id_detalle').val();
    const r = await enviarPeticion({ link, op: 'asignar', id });
    if (r.ok) { await abrirGestion(id); consultar(); } else Swal.fire('Error', r.mensaje, 'error');
  });
  $('#btn-reabrir').on('click', async function () {
    const id = $('#pq_id_detalle').val();
    const r = await enviarPeticion({ link, op: 'reabrir', id });
    if (r.ok) { await abrirGestion(id); consultar(); } else Swal.fire('Error', r.mensaje, 'error');
  });

  $('#r-area').html($('#f-area').html());
  $('#r-tipo').html($('#f-tipo').html());
  $('#r-ini,#r-fin').datepicker({ dateFormat: 'yy-mm-dd', beforeShow: () => setTimeout(() => $('#ui-datepicker-div').css('z-index', 2000), 0) });
  $('#r-fin').datepicker('setDate', hoy);
  $('#r-ini').datepicker('setDate', new Date(hoy.getFullYear(), hoy.getMonth() - 1, hoy.getDate()));
  $('#btn-reporte').on('click', () => { bootstrap.Modal.getOrCreateInstance('#modalReporte').show(); consultarReporte(); });
  $('#btn-r-consultar').on('click', consultarReporte);
  $('#btn-r-excel').on('click', exportarReporte);

  $('#btn-config').on('click', () => { cargarConfig(); bootstrap.Modal.getOrCreateInstance('#modalConfig').show(); });
  $('#config-body').on('click', '.cfg-save-email', async function () {
    const box = $(this).closest('[data-area]');
    const r = await enviarPeticion({ link, op: 'area_guardar', area: box.data('area'), email: box.find('.cfg-email').val() });
    Swal.fire(r.ok ? 'Guardado' : 'Error', r.ok ? '' : r.mensaje, r.ok ? 'success' : 'error');
  }).on('click', '.cfg-del', async function (e) {
    e.preventDefault();
    const area = $(this).closest('[data-area]').data('area');
    await enviarPeticion({ link, op: 'area_usuario_del', area, usuario_id: $(this).data('id') });
    cargarConfig();
  });

  consultar();
});
