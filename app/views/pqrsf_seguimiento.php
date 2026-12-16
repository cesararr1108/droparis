<!DOCTYPE html>
<html lang="es" translate="no">
<head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Seguimiento PQRSF</title>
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
.pq-card-body { padding: 16px 18px; }
.pq-card label { font-size: .78rem; font-weight: 700; color: #5b6575; margin-bottom: 3px; }
.hilo-item { border-left: 3px solid #cfd8e6; padding: 6px 12px; margin-bottom: 10px; background: #f8f9fc; border-radius: 0 8px 8px 0; }
.hilo-item.R { border-color: #198754; } .hilo-item.C { border-color: #0d6efd; } .hilo-item.E { border-color: #ffc107; } .hilo-item.N { border-color: #6c757d; background: #fff8e1; }
.hilo-item small { color: #6b7280; } .hilo-item .msg { white-space: pre-wrap; }
.btn-filtros-estado .btn { font-size: .8rem; }
.g-sec { border: 1px solid #e3e8f0; border-radius: 8px; padding: 10px 12px; margin-bottom: 10px; background: #fff; }
.g-sec-t { font-size: .72rem; font-weight: 700; text-transform: uppercase; color: #1f3c6b; margin-bottom: 8px; padding-bottom: 5px; border-bottom: 1px solid #eef1f6; }
.g-sec-t i { margin-right: 6px; color: #1c4e9d; }
.g-k { font-size: .68rem; font-weight: 700; text-transform: uppercase; color: #8a94a6; letter-spacing: .02em; }
.g-v { font-size: .88rem; color: #1f2937; word-break: break-word; }
.g-msg { font-size: .88rem; white-space: pre-wrap; background: #f8f9fc; border: 1px solid #e3e8f0; border-radius: 6px; padding: 8px 10px; max-height: 160px; overflow-y: auto; }
.fila-vencida { background: #fff3f3 !important; }
</style>
</head>
<body>

<input type="hidden" id="pq_id_detalle" value="0">

<div class="container-fluid py-2">

  <div class="d-flex justify-content-between align-items-center mb-2">
    <h5 class="m-0"><i class="fa-solid fa-headset text-primary me-1"></i>Seguimiento de PQRSF</h5>
    <div>
    <button class="btn btn-sm btn-outline-primary" id="btn-reporte"><i class="fa-solid fa-chart-column me-1"></i>Reporte</button>
    <button class="btn btn-sm btn-outline-secondary d-none" id="btn-config"><i class="fa-solid fa-gear me-1"></i>Responsables por área</button>
    </div>
  </div>

  <div class="pq-card mb-3">
    <div class="pq-card-body">
      <div class="row g-2 align-items-end">
        <div class="col-md-2"><label>Desde</label><input type="text" id="fecha_ini" class="form-control form-control-sm bg-light" readonly></div>
        <div class="col-md-2"><label>Hasta</label><input type="text" id="fecha_fin" class="form-control form-control-sm bg-light" readonly></div>
        <div class="col-md-2"><label>Área</label><select id="f-area" class="form-select form-select-sm"></select></div>
        <div class="col-md-2"><label>Tipo</label><select id="f-tipo" class="form-select form-select-sm"></select></div>
        <div class="col-md-3"><label>Buscar</label><input type="text" id="f-filtro" class="form-control form-control-sm" placeholder="Radicado, nit, cliente, asunto"></div>
        <div class="col-md-1"><button class="btn btn-sm btn-outline-primary w-100" id="btn-consultar"><i class="fa fa-search"></i></button></div>
      </div>
      <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
        <div class="btn-group btn-filtros-estado" role="group">
          <button type="button" class="btn btn-outline-secondary active" data-estado="">Todas</button>
          <button type="button" class="btn btn-outline-danger" data-estado="A">Abiertas <span class="badge bg-danger" id="c-A">0</span></button>
          <button type="button" class="btn btn-outline-warning" data-estado="P">En proceso <span class="badge bg-warning text-dark" id="c-P">0</span></button>
          <button type="button" class="btn btn-outline-success" data-estado="F">Finalizadas <span class="badge bg-success" id="c-F">0</span></button>
        </div>
        <div class="form-check ms-2"><input class="form-check-input" type="checkbox" id="f-asignadas"><label class="form-check-label small" for="f-asignadas">Solo asignadas a mí</label></div>
      </div>
    </div>
  </div>

  <div class="table-responsive" id="lista"></div>
</div>

<!-- Detalle / gestion -->
<div class="modal fade" id="modalGestion" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="g-titulo"></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-lg-6">
            <div id="g-info"></div>
          </div>
          <div class="col-lg-6">
            <h6 class="fw-bold">Seguimiento</h6>
            <div id="g-hilo" style="max-height:320px;overflow-y:auto"></div>
            <hr>
            <div id="g-acciones">
              <div class="mb-2" id="g-asignar-box">
                <button class="btn btn-sm btn-outline-primary" id="btn-tomar"><i class="fa-solid fa-hand me-1"></i>Tomar solicitud</button>
              </div>
              <div class="btn-group btn-group-sm mb-2" role="group" id="g-clase-group">
                <input type="radio" class="btn-check" name="g-clase" id="g-clase-R" value="R" checked>
                <label class="btn btn-outline-success" for="g-clase-R">Respuesta al cliente</label>
                <input type="radio" class="btn-check" name="g-clase" id="g-clase-N" value="N">
                <label class="btn btn-outline-secondary" for="g-clase-N">Nota interna</label>
              </div>
              <textarea id="g-mensaje" class="form-control mb-2" rows="4" maxlength="4000" placeholder="Escriba la respuesta o nota"></textarea>
              <div id="g-extra-R">
                <input type="file" id="g-adjunto" class="form-control form-control-sm mb-2" accept="application/pdf,image/png,image/jpeg">
                <div class="form-check mb-2">
                  <input class="form-check-input" type="checkbox" id="g-finalizar">
                  <label class="form-check-label small" for="g-finalizar">Finalizar la solicitud con esta respuesta (se notificará al cliente por correo)</label>
                </div>
              </div>
              <button class="btn btn-primary btn-sm" id="btn-responder"><i class="fa-solid fa-paper-plane me-1"></i>Guardar</button>
              <button class="btn btn-outline-warning btn-sm d-none" id="btn-reabrir"><i class="fa-solid fa-rotate-left me-1"></i>Reabrir</button>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button></div>
    </div>
  </div>
</div>

<!-- Reporte -->
<div class="modal fade" id="modalReporte" tabindex="-1">
  <div class="modal-dialog modal-fullscreen">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa-solid fa-chart-column text-primary me-1"></i>Reporte de PQRSF</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-2 align-items-end mb-3">
          <div class="col-6 col-md-2"><label class="g-k">Desde</label><input type="text" id="r-ini" class="form-control form-control-sm bg-light" readonly></div>
          <div class="col-6 col-md-2"><label class="g-k">Hasta</label><input type="text" id="r-fin" class="form-control form-control-sm bg-light" readonly></div>
          <div class="col-6 col-md-2"><label class="g-k">Área</label><select id="r-area" class="form-select form-select-sm"></select></div>
          <div class="col-6 col-md-2"><label class="g-k">Tipo</label><select id="r-tipo" class="form-select form-select-sm"></select></div>
          <div class="col-6 col-md-2"><label class="g-k">Respuesta</label>
            <select id="r-resp" class="form-select form-select-sm"><option value="">Todas</option><option value="R">Respondidas</option><option value="P">Pendientes</option></select></div>
          <div class="col-6 col-md-2 d-flex gap-1">
            <button class="btn btn-sm btn-primary flex-fill" id="btn-r-consultar"><i class="fa fa-search me-1"></i>Consultar</button>
            <button class="btn btn-sm btn-success" id="btn-r-excel" title="Exportar a Excel" disabled><i class="fa-solid fa-file-excel"></i></button>
          </div>
        </div>
        <div class="row g-2 mb-3" id="r-cards"></div>
        <div class="table-responsive mb-4" id="r-tipos"></div>
        <div class="table-responsive" id="r-detalle"></div>
      </div>
      <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button></div>
    </div>
  </div>
</div>

<!-- Configuracion de responsables (admin) -->
<div class="modal fade" id="modalConfig" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Responsables por área</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body" id="config-body"></div>
      <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button></div>
    </div>
  </div>
</div>

<script src="../lib/js/jquery.js"></script>
<script src="../resources/jquery/jquery-ui-1.13.2.custom/jquery-ui.js"></script>
<script src="../../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../shared/shared.js"></script>
<script src="../resources/SweetAlert2/SweetAlert2.js"></script>
<script src="../controllers/pqrsf_seguimiento.js?<?php echo filemtime(__DIR__ . '/../controllers/pqrsf_seguimiento.js'); ?>"></script>
<script src="../../assets/js/main.js"></script>
</body>
</html>
