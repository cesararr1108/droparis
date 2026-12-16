<?php
session_start();
if ( !empty( $_SERVER[ 'HTTPS' ] ) && ( 'on' == $_SERVER[ 'HTTPS' ] ) ) {
  $uri = 'https://';
} else {
  $uri = 'http://';
}
$uri .= $_SERVER[ 'HTTP_HOST' ];
if ( empty( $_SESSION[ "Ses_id" ] ) || empty( $_SESSION[ "Ses_empresa" ] ) ) {
  header( 'Location: ' . $uri . '/ws/app/views/login.php' );
}
?>
<!DOCTYPE html>
<html lang="es"  translate="no">
<head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Droguerias Paris</title>
<meta content="" name="description">
<meta content="" name="keywords">

<!-- Favicons -->
<link href="../../assets/img/apple-touch-icon.png" rel="icon">
<link href="../../assets/img/apple-touch-icon.png" rel="apple-touch-icon">
<!-- Google Fonts -->
<link href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i" rel="stylesheet">
<link href="../resources/fontawesome-free-6.4.2-web/css/all.css" rel="stylesheet" >
<!-- Vendor CSS Files -->
<link href="../../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="../../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
<link href="../../assets/vendor/boxicons/css/boxicons.min.css" rel="stylesheet">
<link href="../../assets/vendor/quill/quill.snow.css" rel="stylesheet">
<link href="../../assets/vendor/quill/quill.bubble.css" rel="stylesheet">
<link href="../../assets/vendor/remixicon/remixicon.css" rel="stylesheet">
<link href="../../assets/vendor/simple-datatables/style.css" rel="stylesheet">
<link href="../resources/SweetAlert2/SweetAlert2.css" rel="stylesheet">
<link href="../resources/select2/css/select2.min.css" rel="stylesheet">
<link href="../resources/fontawesome-free-6.4.2-web/css/all.css" rel="stylesheet" >
<!-- Template Main CSS File -->
<link href="../../assets/css/style.css" rel="stylesheet">
<!-- =======================================================
  * Template Name: NiceAdmin
  * Updated: Jul 27 2023 with Bootstrap v5.3.1
  * Template URL: https://bootstrapmade.com/nice-admin-bootstrap-admin-html-template/
  * Author: BootstrapMade.com
  * License: https://bootstrapmade.com/license/
  ======================================================== -->
</head>

<body style="overflow: auto">

<!-- Basic Modal -->
<div class="modal fade" id="ModalSelectBodega"
data-bs-keyboard="false"
data-bs-backdrop="static"
tabindex="-1"
role="dialog"
aria-hidden="true"
>
  <div class="modal-dialog" role="dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Selección de bodega</h5>
      </div>
      <div class="modal-body">
        <div class="input-group mb-3"> <span class="input-group-text" id="basic-addon1"> <i class="bi bi-geo-alt text-primary"></i> </span>
          <select class="form-select" id="bodegas_select" >
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-primary" onClick="selecionarBodegaTrabajoSelect()">Seleccionar</button>
      </div>
    </div>
  </div>
</div>
<!-- End Basic Modal-->
<!-- -->
<header id="header" class="header fixed-top d-flex align-items-center" >
  <div class="d-flex align-items-center justify-content-between"> <a href="#dashboard.php" class=" d-flex align-items-center" >
    <input id="empresa_default" type="hidden" value="<?php
	     if(isset($_SESSION["Ses_empresa"]))
		 { echo  $_SESSION["Ses_empresa"]; }
	      else{  echo 0;}
	   ?>"  />
    <input id="bodega_default" type="hidden" value="<?php
	     if(isset($_SESSION["Ses_bodega_default"]))
		 { echo  $_SESSION["Ses_bodega_default"]; }
	      else{  echo 0;}
	   ?>"  />
    <span class="d-none d-lg-block m-1"> <img src="../../assets/img/logo.png" class="nav-icon" alt="" width="50" height="50">&nbsp;&nbsp;<b>Droguerias Paris&nbsp;&nbsp;&nbsp;</b></span> </a> <i class="bi bi-list toggle-sidebar-btn"></i> </div>
  <!-- End Logo -->
  <!--
    <div class="search-bar">
      <form class="search-form d-flex align-items-center" method="POST" action="#">
        <input type="text" name="query" placeholder="Search" title="Enter search keyword">
        <button type="submit" title="Search"><i class="bi bi-search"></i></button>
      </form>
    </div>End Search Bar -->

  <nav class="header-nav ms-auto">
    <ul class="d-flex align-items-center">
      <!--
        <li class="nav-item d-block d-lg-none">
          <a class="nav-link nav-icon search-bar-toggle " href="#">
            <i class="bi bi-search"></i>
          </a>
        </li>-->
      <!-- End Search Icon-->

      <li class="nav-item dropdown pe-3 mr-1"> <a class="nav-link nav-profile d-flex align-items-center pe-0" href="#" data-bs-toggle="dropdown"> <i class="fa-solid fa-database fa-1x rounded-circle m-1" ></i> <span id="nombre_empresa">
        <?php  echo (strtoupper($_SESSION["Ses_nombre_empresa"]));  ?>
        </span> <span class="d-none d-md-block dropdown-toggle ps-2"></span> </a>
        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow profile" id="list_empresas">
        </ul>
      </li>
      <li class="nav-item dropdown pe-3 mr-1"> <a class="nav-link nav-profile d-flex align-items-center pe-0" href="#" data-bs-toggle="dropdown" data-bs-auto-close="outside"> <i class="fa-solid fa-map-location m-1"></i> <span id="des_bodega_selected"><?php echo isset( $_SESSION[ "Ses_des_bodega_default" ] ) ? htmlspecialchars( $_SESSION[ "Ses_des_bodega_default" ], ENT_QUOTES, 'UTF-8' ) : ''; ?></span> <span class="d-none d-md-block dropdown-toggle ps-2"></span> </a>
        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow profile" id="menu_bodegas">
          <li class="px-3 py-2">
            <input type="search" id="buscar_bodega" class="form-control form-control-sm" autocomplete="off" placeholder="Escriba para buscar..." aria-label="Buscar bodega">
          </li>
          <li><div id="list_bodegas"></div></li>
          <li id="sin_resultados_bodega" class="dropdown-item text-muted" style="display: none;">No se encontraron bodegas</li>
        </ul>
      </li>
      <li class="nav-item dropdown pe-3"> <a class="nav-link nav-profile d-flex align-items-center pe-0" href="#" data-bs-toggle="dropdown"> <i class="ri ri-user-follow-line fa-1x rounded-circle m-1" ></i> <span class="d-none d-md-block dropdown-toggle ps-2">
        <?php  echo  ucfirst(strtoupper($_SESSION["Ses_nombres"]));  ?>
        </span> </a><!-- End Profile Iamge Icon -->

        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow profile">
          <li class="dropdown-header">
            <h6><?php echo ucfirst(strtolower($_SESSION["Ses_nombres"]));  ?></h6>
            <span>
            <?php  echo ucfirst(strtolower($_SESSION["Ses_rol"]));  ?>
            </span> </li>
          <li>
            <hr class="dropdown-divider">
          </li>
          <li> <a class="dropdown-item d-flex align-items-center a_link_module" id="a_infoUser" href="#profile.php" > <i class="bi bi-person"></i> <span>Mi perfil</span> </a> </li>
          <li>
            <hr class="dropdown-divider">
          </li>
          <li> <a class="dropdown-item d-flex align-items-center" href="logout.php"> <i class="bi bi-box-arrow-right"></i> <span>Cerrar sesión</span> </a> </li>
        </ul>
        <!-- End Profile Dropdown Items -->
      </li>
      <!-- End Profile Nav -->

    </ul>
  </nav>
  <!-- End Icons Navigation -->

</header>
<!-- End Header -->

<!-- MODAL INFO DEL USUARIO -->
<!-- Modal -->
<div class="modal fade" id="modalInfoUsuario" tabindex="-1" aria-labelledby="modalInfoUsuario" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h1 class="modal-title fs-5" id="modalInfoUsuario">Información de usuario</h1>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered">
          <tbody>
            <tr>
              <td><b>Usuario</b></td>
              <td id="infoUsuario"></td>
            </tr>
            <tr>
              <td><b>Nombres</b></td>
              <td id="infoNombres"></td>
            </tr>
            <tr>
              <td><b>Identificacion</b></td>
              <td id="infoNit"></td>
            </tr>
            <tr id="row_proveedor" style="display: none">
              <td><b>Proveedor</b></td>
              <td id="infoProveedor"></td>
            </tr>
            <tr>
              <td><b>Tipo de usuario</b></td>
              <td id="infoTipo"></td>
            </tr>
            <tr>
              <td><b>Fecha creación</b></td>
              <td id="infoFecha"></td>
            </tr>
            <tr>
              <td><b>Usuario creación</b></td>
              <td id="infoUsuarioCreacion"></td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-danger" data-bs-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- ======= Sidebar ======= -->
<aside id="sidebar" class="sidebar" >
  <ul class="sidebar-nav" id="sidebar-nav">
    <li class="nav-item" id="0000"> <a class="a_link_module nav-link collapsed" title="Inicio" href="#dashboard.php"> <i class="bi bi-grid-3x3-gap"></i> <span>Inicio</span> </a> </li>
    <!-- End Dashboard Nav -->

    <li class="nav-item" id="01"  style="display: none"> <a class="nav-link collapsed" data-bs-target="#icons-nav" data-bs-toggle="collapse" href="#" > <i class="bi bi-shop-window"></i><span>01 - Compras</span><i class="bi bi-chevron-down ms-auto"></i> </a>
      <ul id="icons-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
        <li class="nav-item"  > <a  title="consulta de items" id="0101" style="display:none " href="#consulta_items.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i><span>0101-Consulta de items</span> </a> </li>
      </ul>
      <ul id="icons-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
        <li class="nav-item"  > <a  title="Ordenes de compras" id="0102" style="display:none " href="#OrdenesCompras.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i><span>0102-Ordenes de compras</span> </a> </li>
      </ul>
    </li>
    <!-- End Icons Nav -->
    <li class="nav-item" id="02"  style="display: none"> <a class="nav-link collapsed" data-bs-target="#finanzas-nav" data-bs-toggle="collapse" href="#"> <i class="bi bi-cash-coin"></i><span>02 - Finanzas</span><i class="bi bi-chevron-down ms-auto"></i> </a>
      <ul id="finanzas-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
        <li id="0201" style="display:none " > <a href="#crm.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0201-C.R.M</span> </a> </li>
        <li id="0202" style="display:none " > <a href="#factura_electronica_hka.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0202-Fact electronica</span> </a> </li>
        <li id="0203" style="display:none" > <a href="#recibos_pago.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0203-Recibos de Pago</span> </a> </li>
      </ul>
    </li>
    <!-- End Charts Nav -->
    <li class="nav-item " id="03"  style="display: none"> <a class="nav-link collapsed" data-bs-target="#icons-nav-pedidos" data-bs-toggle="collapse" href="#"> <i class="bi bi-cart-plus fa-2x"></i><span>03 - Comercial</span><i class="bi bi-chevron-down ms-auto"></i> </a>
      <ul id="icons-nav-pedidos" class="nav-content collapse " data-bs-parent="#sidebar-nav">
        <li class="nav-item"  id="0301" style="display: none"> <a title="Pedidos" href="#pedidos.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i> <span>0301-Pedidos</span> </a> </li>
        <li class="nav-item" id="0302" style="display: none"> <a title="Gestion de pedidos" href="#gestion_pedidos.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i> <span>0302-Gestión de pedidos</span> </a> </li>
        <li class="nav-item" id="0303" style="display: none"> <a title="Autorización de pedidos" href="#autorizacion_pedidos.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i> <span>0303-Autorización de pedidos</span> </a> </li>
        <li class="nav-item" id="0304" style="display: none"> <a title="Programacion clientes" href="#programacion_clientes.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i> <span>0304-Programacion clientes</span> </a> </li>
        <li class="nav-item" id="0305" style="display: none"> <a title="Seguimiento de programacion" href="#seguimiento_programacion.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i> <span>0305-Segto. de programación</span> </a> </li>
        <li class="nav-item" id="0306" style="display: none"> <a title="Liquidacion de comisiones" href="#liquidacionComisiones.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i> <span>0306-Liq. de comisiones</span> </a> </li>
        <li class="nav-item" id="0307" style="display: none"> <a title="Ingreso presupuesto" href="#ingresoPresupuesto.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i> <span>0307-Ingreso presupuesto</span> </a> </li>
        <li class="nav-item" id="0308" style="display: none"> <a title="Seguimiento de presupuesto por cliente" href="#seguimientoCliente.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i> <span>0308-Seg.presupuesto cliente</span> </a> </li>
        <li class="nav-item" id="0309" style="display: none"> <a title="Seguimiento de presupuesto por zona" href="#seguimientoZona.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i> <span>0309-Seg.presupuesto zona</span> </a> </li>
      </ul>
    </li>
    <!-- End Icons Nav -->
    <li class="nav-item" id="04"  style="display: none"> <a class="nav-link collapsed" data-bs-target="#icons-nav-logistica" data-bs-toggle="collapse" href="#"> <i class="ri-truck-line fa-3x"></i><span>04 - Logística</span><i class="bi bi-chevron-down ms-auto"></i> </a>
      <ul id="icons-nav-logistica" class="nav-content collapse " data-bs-parent="#sidebar-nav">
        <li> <a title="Separación web" id="0401" style="display:none " href="#separacion_Web.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i><span>0401-Separación web</span> </a> </li>
        <li> <a title="Separación web" id="0402" style="display:none " href="#registro_despacho.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i><span>0402-Registro de despacho</span> </a> </li>
        <li> <a title="Separación web" id="0403" style="display:none " href="#transportadores.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i><span>0403-Transportadores</span> </a> </li>
        <li> <a title="PQRSF - Radicar solicitud" id="0405" style="display:none " href="#pqrsf.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i><span>0405-PQRSF Radicación</span> </a> </li>
        <li> <a title="PQRSF - Seguimiento y respuesta" id="0406" style="display:none " href="#pqrsf_seguimiento.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i><span>0406-PQRSF Seguimiento</span> </a> </li>
        <?php
          if($_SESSION["Ses_usuario"]=='ADMIN'){
            echo  '<li> <a title="Separación web" id="0404" style="display:none " href="#Inventario.php" class="a_link_module nav-link collapsed"> <i class="bi bi-circle"></i><span>0404 - Inventarios</span> </a> </li>';
          }
        ?>
        </ul>
    </li>
    <!-- End Icons Nav -->
    <!-- End Dashboard Nav -->
    <li class="nav-item" id="05" style="display:none" > <a class="nav-link collapsed"  data-bs-target="#tables-nav" data-bs-toggle="collapse" href="#"> <i class="bi bi-gear fa-2x"></i><span>05 - Administración</span><i class="bi bi-chevron-down ms-auto"></i> </a>
      <ul id="tables-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
        <li id="0501" style="display:none "> <a href="#roles.php" class="a_link_module" title="Roles de usuarios"> <i class="bi bi-circle"></i><span>0501-Roles</span> </a> </li>
        <li id="0502" style="display: none"> <a href="#permisos.php" class="a_link_module" title="Permisos de modulos"> <i class="bi bi-circle"></i><span>0502-Permisos</span> </a> </li>
        <li id="0503" style="display:none " > <a href="#modulos_permisos.php" class="a_link_module" title="Asignación de permisos a modulos"> <i class="bi bi-circle"></i><span>0503-Modulos/permisos</span> </a> </li>
        <li id="0504" style="display:none "> <a href="#permisos_roles.php"  class="a_link_module" title="Asignación permisos a roles"> <i class="bi bi-circle"></i><span>0504-Permisos/roles</span> </a> </li>
        <li id="0505" style="display: none"> <a href="#usuarios.php"  class="a_link_module" title="Creación y modificación de usuarios"> <i class="bi bi-circle"></i><span>0505-Usuarios</span> </a> </li>
        <li id="0506" style="display: none"> <a href="#empresas_roles.php"  class="a_link_module" title="Asignar empresas a roles"> <i class="bi bi-circle"></i><span>0506-Empresas/roles</span> </a> </li>
        <li id="0507" style="display:none "> <a href="#roles_bodegas.php"  class="a_link_module" title="Asignar bodegas a roles"> <i class="bi bi-circle"></i><span>0507-Roles/bodegas</span> </a> </li>
      </ul>
    </li>
    <li class="nav-item" id="06"  style="display: none"> <a class="nav-link collapsed" data-bs-target="#charts-nav" data-bs-toggle="collapse" href="#"> <i class="bi bi-bar-chart fa-2x "></i><span>06 - Reportes</span><i class="bi bi-chevron-down ms-auto"></i> </a>
      <ul id="charts-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
        <li id="0601" style="display:none " > <a href="#rpt/ventas-generales.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0601-Ventas por zona</span> </a> </li>
        <li id="0602" style="display:none " > <a href="#rpt/listados-precios.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0602-Listados de precios</span> </a> </li>
        <li id="0603" style="display:none " > <a href="#rpt/rotacion-productos.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0603-Rotación de productos</span> </a> </li>
        <li id="0604" style="display:none " > <a href="#rpt/cuadres-caja.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0604-Cuadres de caja</span> </a> </li>
        <li id="0605" style="display:none " > <a href="#rpt/cartera-edades.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0605-Cartera Edades</span> </a> </li>
        <li id="0606" style="display:none " > <a href="#rpt/matriz-ventas.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0606-Matriz Venta General</span> </a> </li>
        <li id="0607" style="display:none " > <a href="#rpt/reporte-vencimientos.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0607-Reporte Vencimientos</span> </a> </li>
        <li id="0608" style="display:none " > <a href="#rpt/productos-sin-rotacion.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0608-Productos Sin Rotación</span> </a> </li>
        <li id="0609" style="display:none " > <a href="#rpt/detalle-ventas.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0609-Detalle de Ventas</span> </a> </li>
        <li id="0610" style="display:none " > <a href="#rpt/informes-ims.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0610-Informes IMS IQVIA</span> </a> </li>
      </ul>
    </li>
    <!-- End Charts Nav -->
    <li class="nav-item" id="07"  style="display: none"> <a class="nav-link collapsed" data-bs-target="#mercadeo-nav" data-bs-toggle="collapse" href="#"> <i class="bi bi-megaphone"></i><span>07 - Mercadeo</span><i class="bi bi-chevron-down ms-auto"></i> </a>
      <ul id="mercadeo-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
        <li id="0701" style="display:none " > <a href="#bonificaciones.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0701-Bonificaciones</span> </a> </li>
        <li id="0702" style="display:none " > <a href="#descuentos.php" class="a_link_module"> <i class="bi bi-circle"></i><span>0702-Descuentos</span> </a> </li>
      </ul>
    </li>
    <!-- End Charts Nav -->
    <li class="nav-item" id="08" style="display: none"> <a class="nav-link collapsed" data-bs-target="#sistemas-integrados-nav" data-bs-toggle="collapse" href="#"> <i class="fa-solid fa-folder-tree"></i><span>08 - Sistemas Integrados</span><i class="bi bi-chevron-down ms-auto"></i> </a>
      <ul id="sistemas-integrados-nav" class="nav-content collapse " data-bs-parent="#sidebar-nav">
        <li id="0801" style="display:none"> <a href="#sistemas-integrados/documentacion.php" class="a_link_module" title="Gestión de Documentación"> <i class="bi bi-circle"></i><span>0801-Gestión Documentación</span> </a> </li>
        <li id="0802" style="display:none"> <a href="#sistemas-integrados/autorizaciones.php" class="a_link_module" title="Autorizaciones de Documentos"> <i class="bi bi-circle"></i><span>0802-Autorizaciones</span> </a> </li>
        <li id="0803" style="display:none"> <a href="#sistemas-integrados/maestro-documentos.php" class="a_link_module" title="Maestro de Documentos"> <i class="bi bi-circle"></i><span>0803-Maestro Documentos</span> </a> </li>
      </ul>
    </li>
    <!-- End Sistemas Integrados Nav -->

  </ul>
</aside>
<!-- End Sidebar-->

<main id="main" class="main"  >

  <!-- <div class="pagetitle">
    <h1>Dashboard</h1>
      <nav>
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="index.html">Home</a></li>
          <li class="breadcrumb-item active">Dashboard</li>
        </ol>
      </nav>
    </div> --> <!-- End Page Title -->

  <section class="section dashboard" style=" width:100%; " >
    <iframe class="" src="dashboard.php" id="iframe" style="height: 100vh; width: 100%;overflow: auto; "></iframe>
  </section>
</main>
<!-- End #main -->

<!-- ======= Footer ======= -->
<!-- <footer id="footer" class="footer">
    <div class="copyright">

    </div>
    <div class="credits">
      Diseñado por <a href="https://bootstrapmade.com/">C&C Tenology</a>
    </div>
  </footer> --> <!-- End Footer -->

<a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
<script src="../lib/js/jquery.js"></script>
<!-- Vendor JS Files -->
<script src="../../assets/vendor/apexcharts/apexcharts.min.js"></script>
<script src="../../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../../assets/vendor/chart.js/chart.umd.js"></script>
<script src="../../assets/vendor/echarts/echarts.min.js"></script>
<script src="../../assets/vendor/quill/quill.min.js"></script>
<script src="../../assets/vendor/simple-datatables/simple-datatables.js"></script>
<script src="../../assets/vendor/tinymce/tinymce.min.js"></script>
<script src="../../assets/vendor/php-email-form/validate.js"></script>
<script src="../shared/shared.js?<?php echo  rand(); ?>"></script>
<script src="../resources/SweetAlert2/SweetAlert2.js"></script>
<script src="../resources/select2/js/select2.min.js"></script>
<script src="../controllers/home.js?<?php echo  rand(); ?>"></script>
<script src="../../app/resources/fontawesome-free-6.4.2-web/js/all.js"></script>
<!-- Template Main JS File -->
<script src="../../assets/js/main.js"></script>
</body>
</html>
