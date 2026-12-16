var link = '../models/pqrsf.php';
let CTX = null;
let solicitudBusqueda = null;
const NOV_SIN_FACTURA = ['NA', 'ATC'];

const money = (v) => formatNum(Math.round(parseFloat(v) || 0), '$');
const esc = (s) => $('<div>').text(s ?? '').html();

const fmtFecha = (f) => (f || '').substring(0, 16);

const badgeEstado = (e) => {
  const m = {
    A: ['danger', 'Abierta'],
    P: ['warning text-dark', 'En proceso'],
    F: ['success', 'Finalizada']
  }[e] || ['secondary', e];
  return `<span class="badge bg-${m[0]}">${m[1]}</span>`;
};

const llenarSelect = (sel, obj, placeholder) => {
  let h = placeholder ? `<option value="">${placeholder}</option>` : '';
  Object.entries(obj).forEach(([k, v]) => h += `<option value="${esc(k)}">${esc(v)}</option>`);
  $(sel).html(h);
};

const cargarCaptcha = () => {
  $('#captcha').val('');
  $('#captcha-img').attr('src', link + '?op=captcha&t=' + Date.now());
};

/* ------------------------------------------------------------ cliente */
const mostrarCliente = async (tercero_id) => {
  const r = await enviarPeticion({ link, op: 'tercero', tercero_id });
  if (!r.ok) {
    Swal.fire('Cliente', r.mensaje || 'No se encontró el cliente', 'error');
    return;
  }
  const t = r.data;
  limpiarFactura();
  $('#factura_numero').val('').prop('disabled', false);
  $('#tercero_id').val(t.tercero_id);
  $('#direccion').val(t.direccion);
  $('#tel_cliente').val([t.telefono_1, t.telefono_2].filter(x => x).join(' / '));
  $('#busqueda').val(t.nit + ' ' + (t.nombres || t.razon_comercial));
  $('#nit').val(t.nit);
  $('#vendedor').val(t.vendedor_nombre || '');
  // El contacto es el del usuario logueado; solo si no tiene, se usa el del cliente cargado
  if (!$('#email').val()) $('#email').val(t.mail);
  if (!$('#telefono').val()) $('#telefono').val((t.telefono_1 || t.telefono_2 || '').replace(/\D+/g, ''));
};

/* ---------------------------------------------------------- factura */
const limpiarFactura = (conMensaje = true) => {
  $('#factura_tipo').val('');
  $('#factura-detalle').addClass('d-none');
  if (conMensaje) $('#factura-msg').text('').removeClass('text-danger text-success');
};

const mostrarFactura = (f) => {
  $('#factura_tipo').val(f.tipo);
  $('#fd-tipo').text(f.tipo);
  $('#fd-numero').text(f.numero);
  $('#fd-fecha').text((f.fecha || '').substring(0, 10));
  $('#fd-total').text(money(f.valor_total));
  $('#fd-iva').text(money(f.iva));
  $('#fd-dcto').text(money(f.descuento));
  $('#factura-detalle').removeClass('d-none');
  $('#factura-msg').text('Factura válida: existe, es de la bodega seleccionada y del cliente.').removeClass('text-danger').addClass('text-success');
};

/* Valida en el servidor: existe, es de la bodega seleccionada y del cliente cargado */
const validarFactura = async () => {
  const factura = $.trim($('#factura_numero').val());
  limpiarFactura();
  if (!factura) return false;
  if (!parseInt($('#tercero_id').val())) {
    $('#factura-msg').text('Primero cargue el cliente').addClass('text-danger');
    return false;
  }
  const r = await enviarPeticion({ link, op: 'factura', factura, tercero_id: $('#tercero_id').val(), bodega_id: $('#bodega_id').val() });
  if (!r.ok) {
    $('#factura-msg').text(r.mensaje).addClass('text-danger');
    return false;
  }
  let f = r.data[0];
  if (r.data.length > 1) {
    // El mismo numero existe con varios tipos de documento: se elige uno
    const opts = {};
    r.data.forEach(x => opts[x.tipo] = `${x.tipo} ${x.numero} · ${x.fecha.substring(0, 10)} · ${money(x.valor_total)}`);
    const sel = await Swal.fire({ title: 'Seleccione el documento', input: 'select', inputOptions: opts, showCancelButton: true });
    if (!sel.isConfirmed) return false;
    f = r.data.find(x => x.tipo === sel.value);
  }
  mostrarFactura(f);
  return true;
};

const limpiarCliente = () => {
  $('#tercero_id').val(0);
  $('#nit,#vendedor,#direccion,#tel_cliente').val('');
  $('#factura_numero').val('').prop('disabled', true);
  limpiarFactura();
};

/* ------------------------------------------------------------ formulario */
const precargarContacto = () => {
  $('#telefono').val(CTX.contacto.telefono || '');
  $('#email').val(CTX.contacto.email || '');
};

const nuevoFormulario = () => {
  $('#form-pqrsf')[0].reset();
  precargarContacto();
  limpiarFactura();
  limpiarCliente();
  if (CTX.tercero) mostrarCliente(CTX.tercero.tercero_id);
  $('#bodega_id').val(CTX.bodega_default);
  $('#novedad').trigger('change');
  cargarCaptcha();
};

const validar = () => {
  if ($('#factura_numero').val() && !$('#factura_tipo').val()) return 'La factura digitada no es válida';
  if (!parseInt($('#tercero_id').val())) return 'Seleccione un cliente';
  if (!$('#tipo').val()) return 'Seleccione el tipo';
  if (!$('#area').val()) return 'Seleccione el área';
  if (($('#telefono').val() || '').replace(/\D+/g, '').length < 7) return 'Ingrese un teléfono válido';
  const nov = $('#novedad').val();
  if (!NOV_SIN_FACTURA.includes(nov) && !$('#factura_numero').val()) return 'Para esta novedad debe digitar la factura';
  if (!$.trim($('#asunto').val())) return 'Ingrese el asunto';
  if ($.trim($('#mensaje').val()).length < 10) return 'El mensaje debe tener al menos 10 caracteres';
  if (!$.trim($('#captcha').val())) return 'Escriba el código de la imagen';
  for (const id of ['adjunto_1', 'adjunto_2']) {
    const f = $('#' + id)[0].files[0];
    if (f && f.size > 5 * 1024 * 1024) return 'Cada adjunto debe pesar máximo 5 MB';
  }
  return null;
};

const enviarSolicitud = async () => {
  if ($('#factura_numero').val() && !$('#factura_tipo').val()) await validarFactura();
  const err = validar();
  if (err) {
    Swal.fire('Validación', err, 'warning');
    return;
  }
  const fd = new FormData();
  fd.append('op', 'crear');
  fd.append('factura', $.trim($('#factura_numero').val()));
  ['tipo', 'novedad', 'area', 'telefono', 'email', 'asunto', 'mensaje', 'captcha', 'bodega_id', 'tercero_id']
    .forEach(k => fd.append(k, $('#' + k).val() ?? ''));
  ['adjunto_1', 'adjunto_2'].forEach(k => {
    const f = $('#' + k)[0].files[0];
    if (f) fd.append(k, f);
  });

  $('#btn-enviar').prop('disabled', true);
  try {
    const r = await $.ajax({ url: link, method: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' });
    if (r.ok) {
      const fallos = (r.correos || []).filter(c => !c.ok);
      const aviso = fallos.length ? '<hr><small class="text-danger">No se pudo enviar el correo (' + fallos.map(c => esc(c.para) + ': ' + esc(c.error)).join(' | ') + ')</small>' : '';
      await Swal.fire({ title: 'Solicitud radicada', icon: fallos.length ? 'warning' : 'success', html: `Su número de radicado es <b>${esc(r.radicado)}</b>${aviso}` });
      nuevoFormulario();
    } else {
      Swal.fire('Atención', r.mensaje, 'error');
      cargarCaptcha();
    }
  } catch (e) {
    const rj = e.responseJSON || {};
    Swal.fire({ title: 'Error', icon: 'error', html: esc(rj.mensaje || 'Error interno de la aplicación') + (rj.detalle ? `<br><small class="text-danger">${esc(rj.detalle)}</small>` : '') });
    cargarCaptcha();
  } finally {
    $('#btn-enviar').prop('disabled', false);
  }
};

/* ------------------------------------------------------------ historial */
const cargarHistorial = async () => {
  $('#lista-historial').html('<div class="alert alert-warning"><i class="fa-solid fa-spinner fa-spin-pulse m-1"></i> Cargando información</div>');
  const r = await enviarPeticion({ link, op: 'mis_pqrsf', estado: $('#h-estado').val() });
  if (!r.ok || r.data.length == 0) {
    $('#lista-historial').html('<div class="alert alert-info">No se encontraron solicitudes</div>');
    return;
  }
  let t = `<table class="table table-sm table-striped table-hover"><thead class="table-primary"><tr>
            <th>Radicado</th><th>Fecha</th><th>Tipo</th><th>Área</th><th>Asunto</th><th>Estado</th><th></th></tr></thead><tbody>`;
  r.data.forEach(p => {
    t += `<tr><td><b>${esc(p.radicado)}</b></td><td>${fmtFecha(p.fecha_creacion)}</td><td>${esc(CTX.tipos[p.tipo])}</td>
          <td>${esc(p.area_desc)}</td><td>${esc(p.asunto)}</td><td>${badgeEstado(p.estado)}</td>
          <td><button class="btn btn-sm btn-light" onclick="verDetalle(${p.id})"><i class="fa-solid fa-eye"></i></button></td></tr>`;
  });
  $('#lista-historial').html(t + '</tbody></table>');
};

const adjuntoLink = (id, param, label) =>
  `<a class="btn btn-sm btn-outline-secondary me-1" target="_blank" rel="noopener" href="${link}?op=descargar&id=${id}&${param}"><i class="fa-regular fa-file-pdf me-1"></i>${label}</a>`;

const verDetalle = async (id) => {
  const r = await enviarPeticion({ link, op: 'detalle', id });
  if (!r.ok) {
    Swal.fire('Error', r.mensaje, 'error');
    return;
  }
  const p = r.data;
  $('#pq_id_detalle').val(p.id);
  $('#det-titulo').html(`${esc(p.radicado)} ${badgeEstado(p.estado)}`);
  let info = `<div class="row small g-2">
    <div class="col-md-4"><b>Tipo:</b> ${esc(CTX.tipos[p.tipo])}</div>
    <div class="col-md-4"><b>Novedad:</b> ${esc(CTX.novedades[p.novedad])}</div>
    <div class="col-md-4"><b>Área:</b> ${esc(p.area_desc)}</div>
    <div class="col-md-4"><b>Fecha:</b> ${fmtFecha(p.fecha_creacion)}</div>
    <div class="col-md-4"><b>Factura:</b> ${p.factura_numero ? esc(p.factura_tipo) + ' ' + esc(p.factura_numero) + ' · ' + esc((p.factura_fecha || '').substring(0, 10)) + ' · Total ' + money(p.factura_valor) : '—'}</div>
    <div class="col-md-4"><b>Teléfono:</b> ${esc(p.telefono)}</div>
    <div class="col-12"><b>Asunto:</b> ${esc(p.asunto)}</div>
    <div class="col-12"><b>Mensaje:</b><div class="border rounded p-2 bg-light" style="white-space:pre-wrap">${esc(p.mensaje)}</div></div>
    <div class="col-12">`;
  if (p.adjunto_1) info += adjuntoLink(p.id, 'n=1', 'Adjunto I');
  if (p.adjunto_2) info += adjuntoLink(p.id, 'n=2', 'Adjunto II');
  info += '</div></div>';
  $('#det-info').html(info);

  let h = '';
  r.hilo.forEach(x => {
    const titulo = {R: 'Respuesta', C: 'Comentario', E: 'Estado'}[x.clase] || '';
    h += `<div class="hilo-item ${esc(x.clase)}"><small><b>${esc(x.autor)}</b> · ${titulo} · ${fmtFecha(x.fecha)}</small>
          <div class="msg">${esc(x.mensaje)}</div>${x.adjunto == 1 ? adjuntoLink(p.id, 'seg=' + x.id, 'Adjunto') : ''}</div>`;
  });
  $('#det-hilo').html(h || '<div class="text-muted small">Aún no hay respuestas. Le avisaremos por correo cuando finalice.</div>');
  $('#det-comentar').toggleClass('d-none', p.estado === 'F');
  $('#det-comentario').val('');
  bootstrap.Modal.getOrCreateInstance('#modalDetalle').show();
};

/* ------------------------------------------------------------ resumen */
const cargarResumen = async () => {
  const r = await enviarPeticion({ link, op: 'resumen' });
  if (!r.ok) return;
  const est = { A: 0, P: 0, F: 0 };
  const tip = {};
  let horas = 0, nF = 0;
  r.data.forEach(x => {
    est[x.estado] += parseInt(x.n);
    tip[x.tipo] = tip[x.tipo] || { A: 0, P: 0, F: 0 };
    tip[x.tipo][x.estado] += parseInt(x.n);
    if (x.estado === 'F') { horas += parseFloat(x.horas) * parseInt(x.n); nF += parseInt(x.n); }
  });
  const card = (t, n, c) => `<div class="col-6 col-md-3"><div class="resumen-box"><div class="n text-${c}">${n}</div><div class="small text-muted">${t}</div></div></div>`;
  $('#resumen-cards').html(
    card('Abiertas', est.A, 'danger') + card('En proceso', est.P, 'warning') + card('Finalizadas', est.F, 'success') +
    card('Tiempo medio de cierre', nF ? Math.round(horas / nF / 24 * 10) / 10 + ' d' : '—', 'primary'));
  let t = '<table class="table table-sm"><thead><tr><th>Tipo</th><th>Abiertas</th><th>En proceso</th><th>Finalizadas</th></tr></thead><tbody>';
  Object.entries(CTX.tipos).forEach(([k, v]) => {
    const x = tip[k] || { A: 0, P: 0, F: 0 };
    t += `<tr><td>${esc(v)}</td><td>${x.A}</td><td>${x.P}</td><td>${x.F}</td></tr>`;
  });
  $('#resumen-tipos').html(t + '</tbody></table>');
};

/* ------------------------------------------------------------ init */
$(async function () {
  CTX = await $.ajax({ url: link, method: 'POST', data: { op: 'contexto' }, dataType: 'json' })
    .catch(e => e.responseJSON || { ok: false, mensaje: 'Error de comunicación con el servidor (' + e.status + ')' });
  if (!CTX.ok) {
    $('body').html(`<div class="alert alert-warning m-3">${esc(CTX.mensaje || 'No fue posible cargar el módulo')}${CTX.detalle ? '<br><small class="text-danger">' + esc(CTX.detalle) + '</small>' : ''}</div>`);
    return;
  }

  precargarContacto();
  $('#organizacion').html(`<option>${esc(CTX.organizacion.nombre)}</option>`);
  $('#bodega_id').html(CTX.bodegas.map(b => `<option value="${esc(b.bodega)}">${esc(b.bodega)} - ${esc(b.descripcion)}</option>`).join(''))
    .val(CTX.bodega_default);
  llenarSelect('#tipo', CTX.tipos);
  llenarSelect('#novedad', CTX.novedades);
  $('#area').html('<option value="">Seleccione Área</option>' + CTX.areas.map(a => `<option value="${esc(a.codigo)}">${esc(a.codigo)} - ${esc(a.descripcion)}</option>`).join(''));

  $('#novedad').on('change', function () {
    $('#lbl-factura').toggleClass('req', !NOV_SIN_FACTURA.includes($(this).val()));
  }).trigger('change');

  if (CTX.es_cliente) {
    // El cliente solo radica a nombre de su propio tercero
    $('#busqueda').prop('readonly', true);
    if (!CTX.tercero) Swal.fire('Cliente', 'Su usuario no tiene un tercero asociado. Comuníquese con el administrador.', 'warning');
  } else {
    $('#busqueda').autocomplete({
      delay: 500,
      minLength: 3,
      source: function (request, response) {
        if (solicitudBusqueda) solicitudBusqueda.abort();
        solicitudBusqueda = $.ajax({
          type: 'POST', url: link, dataType: 'json',
          data: { op: 's_terceros', filtro: $.trim(request.term) },
          success: d => response(d.ok ? d.data : []),
          complete: () => solicitudBusqueda = null
        });
      },
      select: (e, ui) => mostrarCliente(ui.item.tercero_id)
    }).on('input', function () {
      if (!$.trim($(this).val())) limpiarCliente();
    });
  }

  // Ctrl+V: una imagen del portapapeles se carga en Adjunto II (el servidor la convierte a PDF)
  document.addEventListener('paste', (e) => {
    const items = e.clipboardData ? e.clipboardData.items : [];
    for (const it of items) {
      if (it.kind === 'file' && it.type.startsWith('image/')) {
        const blob = it.getAsFile();
        const ext = it.type === 'image/jpeg' ? 'jpg' : 'png';
        const dt = new DataTransfer();
        dt.items.add(new File([blob], 'captura.' + ext, { type: it.type }));
        $('#adjunto_2')[0].files = dt.files;
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Imagen pegada en Adjunto II', showConfirmButton: false, timer: 1800 });
        e.preventDefault();
        return;
      }
    }
  });

  $('#factura_numero').on('input', function () { this.value = this.value.toUpperCase().replace(/[^A-Z0-9\- ]+/g, ''); limpiarFactura(); })
    .on('blur', validarFactura)
    .on('keydown', e => { if (e.which == 13) { e.preventDefault(); validarFactura(); } });
  // Si cambia la oficina, la factura debe volver a validarse contra la nueva bodega
  $('#bodega_id').on('change', () => { if ($('#factura_numero').val()) validarFactura(); });

  $('#btn-captcha').on('click', cargarCaptcha);
  $('#btn-enviar').on('click', enviarSolicitud);
  $('#btn-nuevo').on('click', nuevoFormulario);
  $('#btn-h-buscar').on('click', cargarHistorial);
  $('#btn-tab-historial').on('click', cargarHistorial);
  $('#btn-tab-resumen').on('click', cargarResumen);
  $('#telefono').on('input', function () { this.value = this.value.replace(/\D+/g, ''); });
  $('#captcha').on('input', function () { this.value = this.value.replace(/\D+/g, ''); });

  $('#btn-comentar').on('click', async function () {
    const msg = $.trim($('#det-comentario').val());
    if (msg.length < 3) {
      Swal.fire('Validación', 'Escriba un comentario', 'warning');
      return;
    }
    const id = $('#pq_id_detalle').val();
    const r = await enviarPeticion({ link, op: 'comentar', id, mensaje: msg });
    if (r.ok) verDetalle(id); else Swal.fire('Error', r.mensaje, 'error');
  });

  // Por defecto se carga el tercero asociado al usuario (id_tercero). El rol 5 no puede cambiarlo.
  if (CTX.tercero) mostrarCliente(CTX.tercero.tercero_id);
  cargarCaptcha();
});
