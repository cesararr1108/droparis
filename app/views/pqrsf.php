<!DOCTYPE html>
<html lang="es" translate="no">
<head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>PQRSF</title>
<link href="../../assets/img/favicon.png" rel="icon">
<link href="https://fonts.googleapis.com/css?family=Open+Sans:300,400,600,700|Nunito:300,400,600,700|Poppins:300,400,500,600,700" rel="stylesheet">
<link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
<link href="../../assets/vendor/remixicon/remixicon.css" rel="stylesheet">
<link href="../../app/resources/jquery/jquery-ui-1.13.2.custom/jquery-ui.min.css" rel="stylesheet">
<link href="../resources/fontawesome-free-6.4.2-web/css/all.css" rel="stylesheet">
<link href="../resources/SweetAlert2/SweetAlert2.css" rel="stylesheet">
<link href="../../assets/css/style.css" rel="stylesheet">
<style>
.pq-card { border: 1px solid #dfe5ef; border-radius: 10px; background: #fff; }
.pq-card-head { background: #f1f4f9; border-bottom: 1px solid #dfe5ef; padding: 10px 16px; font-weight: 700; font-size: .85rem; color: #1f3c6b; text-transform: uppercase; border-radius: 10px 10px 0 0; }
.pq-card-head i { margin-right: 6px; color: #1c4e9d; }
.pq-card-body { padding: 18px 20px; }
.pq-card label { font-size: .78rem; font-weight: 700; color: #5b6575; margin-bottom: 3px; }
.pq-card .form-control, .pq-card .form-select { background: #f8f9fc; border-radius: 8px; }
.req::before { content: "* "; color: #dc3545; font-weight: 700; }
.pq-pills .nav-link { border-radius: 30px; border: 1px solid #dfe5ef; margin-right: 8px; color: #2b3a55; background: #fff; font-weight: 600; font-size: .9rem; }
.pq-pills .nav-link.active { background: #1c4e9d; color: #fff; border-color: #1c4e9d; }
.captcha-box { display: flex; align-items: center; gap: 10px; }
.captcha-box img { border: 1px solid #ccd3de; border-radius: 6px; height: 58px; }
.hilo-item { border-left: 3px solid #cfd8e6; padding: 6px 12px; margin-bottom: 10px; background: #f8f9fc; border-radius: 0 8px 8px 0; }
.hilo-item.R { border-color: #198754; } .hilo-item.C { border-color: #0d6efd; } .hilo-item.E { border-color: #ffc107; }
.hilo-item small { color: #6b7280; }
.hilo-item .msg { white-space: pre-wrap; }
.paste-hint { font-size: .75rem; color: #6b7280; }
.resumen-box { text-align: center; padding: 18px; border-radius: 10px; border: 1px solid #dfe5ef; background: #fff; }
.resumen-box .n { font-size: 2rem; font-weight: 700; }
</style>
</head>
<body>

<input type="hidden" id="tercero_id" value="0">
<input type="hidden" id="pq_id_detalle" value="0">

<div class="container-fluid py-2">

  <ul class="nav nav-pills pq-pills mb-3" id="pqTabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-solicitud" type="button"><i class="fa-solid fa-file-circle-plus me-1"></i>Solicitud</button></li>
    <li class="nav-item"><button class="nav-link" id="btn-tab-historial" data-bs-toggle="pill" data-bs-target="#tab-historial" type="button"><i class="fa-solid fa-clock-rotate-left me-1"></i>Historial</button></li>
    <li class="nav-item"><button class="nav-link" id="btn-tab-resumen" data-bs-toggle="pill" data-bs-target="#tab-resumen" type="button"><i class="fa-solid fa-chart-column me-1"></i>Resumen</button></li>
  </ul>

  <div class="tab-content">

    <!-- ===================== SOLICITUD ===================== -->
    <div class="tab-pane fade show active" id="tab-solicitud">
      <form id="form-pqrsf" novalidate autocomplete="off" onsubmit="return false;">
        <div class="row g-3">

          <div class="col-lg-6">
            <div class="pq-card h-100">
              <div class="pq-card-head"><i class="fa-solid fa-user"></i>Datos de cliente</div>
              <div class="pq-card-body">
                <div class="row g-3">
                  <div class="col-md-6">
                    <label>Organización</label>
                    <select id="organizacion" class="form-select" disabled></select>
                  </div>
                  <div class="col-md-6">
                    <label>Oficina (Bodega)</label>
                    <select id="bodega_id" class="form-select"></select>
                  </div>
                  <div class="col-12">
                    <label class="req">Cliente</label>
                    <input type="text" id="busqueda" class="form-control" placeholder="Búsqueda código, nit, nombres, razón comercial" autocomplete="off">
                  </div>
                  <div class="col-md-6">
                    <label>Código Cliente</label>
                    <input type="text" id="nit" class="form-control" readonly>
                  </div>
                  <div class="col-md-6">
                    <label>Vendedor</label>
                    <input type="text" id="vendedor" class="form-control" readonly>
                  </div>
                  <div class="col-md-6">
                    <label>Dirección</label>
                    <input type="text" id="direccion" class="form-control" readonly>
                  </div>
                  <div class="col-md-6">
                    <label>Teléfono(s) del cliente</label>
                    <input type="text" id="tel_cliente" class="form-control" readonly>
                  </div>
                  <div class="col-12 text-center">
                    <a id="lnk-politica" class="btn btn-sm btn-outline-primary" href="../resources/politica_devolucion.pdf" target="_blank" rel="noopener">
                      <i class="fa-solid fa-folder-open me-1"></i>Consulte aquí la política de devolución
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-6">
            <div class="pq-card h-100">
              <div class="pq-card-head"><i class="fa-solid fa-comments"></i>Datos de la PQRSF</div>
              <div class="pq-card-body">
                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="req">Tipo</label>
                    <select id="tipo" class="form-select"></select>
                  </div>
                  <div class="col-md-6">
                    <label class="req">Novedad</label>
                    <select id="novedad" class="form-select"></select>
                  </div>
                  <div class="col-md-6">
                    <label class="req">Área</label>
                    <select id="area" class="form-select"></select>
                  </div>
                  <div class="col-md-6">
                    <label class="req">Teléfono</label>
                    <input type="tel" id="telefono" class="form-control" placeholder="Teléfono" maxlength="15" inputmode="numeric">
                  </div>
                  <div class="col-md-6">
                    <label>Correo (para notificaciones)</label>
                    <input type="email" id="email" class="form-control" placeholder="correo@ejemplo.com" maxlength="100">
                  </div>
                  <div class="col-md-6">
                    <label id="lbl-factura">Factura (tipo y número)</label>
                    <input type="text" id="factura_numero" class="form-control" placeholder="Ej: FV12345 (prefijo y número juntos)" maxlength="16" style="text-transform:uppercase" disabled>
                    <input type="hidden" id="factura_tipo" value="">
                    <div id="factura-msg" class="small mt-1"></div>
                  </div>
                  <div class="col-12 d-none" id="factura-detalle">
                    <div class="border rounded p-2 bg-light small">
                      <div class="row g-1">
                        <div class="col-6 col-md-3"><b>Tipo:</b> <span id="fd-tipo"></span></div>
                        <div class="col-6 col-md-3"><b>Número:</b> <span id="fd-numero"></span></div>
                        <div class="col-6 col-md-3"><b>Fecha:</b> <span id="fd-fecha"></span></div>
                        <div class="col-6 col-md-3"><b>Total:</b> <span id="fd-total"></span></div>
                        <div class="col-6 col-md-3"><b>IVA:</b> <span id="fd-iva"></span></div>
                        <div class="col-6 col-md-3"><b>Descuento:</b> <span id="fd-dcto"></span></div>
                      </div>
                    </div>
                  </div>
                  <div class="col-12">
                    <label class="req">Asunto</label>
                    <input type="text" id="asunto" class="form-control" placeholder="Asunto" maxlength="150">
                  </div>
                  <div class="col-12">
                    <label class="req">Mensaje</label>
                    <textarea id="mensaje" class="form-control" rows="5" maxlength="4000"></textarea>
                  </div>
                  <div class="col-md-6">
                    <label>Adjunto I (PDF)</label>
                    <input type="file" id="adjunto_1" class="form-control" accept="application/pdf">
                  </div>
                  <div class="col-md-6">
                    <label>Adjunto II (PDF)</label>
                    <div class="paste-hint mb-1"><i class="fa-solid fa-paste"></i> Puede pegar una imagen con Ctrl+V (se convierte a PDF).</div>
                    <input type="file" id="adjunto_2" class="form-control" accept="application/pdf,image/png,image/jpeg">
                  </div>
                  <div class="col-12">
                    <label class="req">CAPTCHA</label>
                    <div class="captcha-box mb-2">
                      <img id="captcha-img" alt="captcha" src="">
                      <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-captcha" title="Nuevo código"><i class="fa-solid fa-rotate"></i></button>
                    </div>
                    <input type="text" id="captcha" class="form-control" placeholder="Escribe el código de la imagen" maxlength="5" inputmode="numeric">
                  </div>
                  <div class="col-12">
                    <button type="button" id="btn-enviar" class="btn btn-primary"><i class="fa-solid fa-paper-plane me-1"></i>Enviar</button>
                    <button type="button" id="btn-nuevo" class="btn btn-outline-dark ms-1"><i class="fa-solid fa-eraser me-1"></i>Nuevo</button>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </div>
      </form>
    </div>

    <!-- ===================== HISTORIAL ===================== -->
    <div class="tab-pane fade" id="tab-historial">
      <div class="pq-card">
        <div class="pq-card-head"><i class="fa-solid fa-list"></i>Mis solicitudes</div>
        <div class="pq-card-body">
          <div class="row g-2 mb-3">
            <div class="col-md-3">
              <select id="h-estado" class="form-select form-select-sm">
                <option value="">Todos los estados</option>
                <option value="A">Abierta</option><option value="P">En proceso</option><option value="F">Finalizada</option>
              </select>
            </div>
            <div class="col-md-2"><button class="btn btn-sm btn-outline-primary" id="btn-h-buscar"><i class="fa fa-search me-1"></i>Consultar</button></div>
          </div>
          <div class="table-responsive" id="lista-historial"></div>
        </div>
      </div>
    </div>

    <!-- ===================== RESUMEN ===================== -->
    <div class="tab-pane fade" id="tab-resumen">
      <div class="row g-3" id="resumen-cards"></div>
      <div class="pq-card mt-3">
        <div class="pq-card-head"><i class="fa-solid fa-chart-pie"></i>Por tipo</div>
        <div class="pq-card-body table-responsive" id="resumen-tipos"></div>
      </div>
    </div>

  </div>
</div>

<!-- Detalle de una solicitud -->
<div class="modal fade" id="modalDetalle" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="det-titulo"></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="det-info" class="mb-3"></div>
        <h6 class="fw-bold">Seguimiento</h6>
        <div id="det-hilo"></div>
        <div id="det-comentar" class="mt-3 d-none">
          <label class="form-label small fw-bold">Agregar un comentario</label>
          <textarea id="det-comentario" class="form-control" rows="3" maxlength="2000"></textarea>
          <button class="btn btn-sm btn-primary mt-2" id="btn-comentar"><i class="fa-solid fa-paper-plane me-1"></i>Enviar comentario</button>
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button></div>
    </div>
  </div>
</div>

<script src="../lib/js/jquery.js"></script>
<script src="../resources/jquery/jquery-ui-1.13.2.custom/jquery-ui.js"></script>
<script src="../../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../shared/shared.js"></script>
<script src="../resources/SweetAlert2/SweetAlert2.js"></script>
<script src="../controllers/pqrsf.js?<?php echo filemtime(__DIR__ . '/../controllers/pqrsf.js'); ?>"></script>
<script src="../../assets/js/main.js"></script>
</body>
</html>
