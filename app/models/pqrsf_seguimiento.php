<?php
session_start();
require_once( 'config.php' );
require_once( 'bd.php' );
require_once( '../shared/funciones.php' );
require_once( 'sesion.php' );
require_once( '../shared/pqrsf_helpers.php' );
$conn = conectar();

if ( !validarSessionEmpresa() ) {
  pqrsf_json( array( 'ok' => false, 'mensaje' => 'No se encontro la empresa' ) );
}
if ( !validarSessionDb() ) {
  pqrsf_json( array( 'ok' => false, 'mensaje' => 'No se encontro la base de datos' ) );
}

$db_dms = $_SESSION[ 'Ses_db_dms' ];
$usuario_id = ( int )$_SESSION[ 'Ses_id' ];
$rol_id = ( int )$_SESSION[ 'Ses_rol_id' ];
session_write_close();

$op = $_REQUEST[ 'op' ] ?? '';
$es_admin = ( $rol_id === PQRSF_ROL_ADMIN );

try {
  // Solo empleados: el cliente (rol 5) nunca entra al seguimiento
  $areas_ok = pqrsf_areas_gestion( $conn, $usuario_id, $rol_id );
  if ( count( $areas_ok ) == 0 ) {
    pqrsf_json( array( 'ok' => false, 'mensaje' => 'No tiene áreas asignadas para gestionar PQRSF' ), 403 );
  }

  /* Carga una PQRSF validando que sea de un area del usuario */
  $cargar = function ( $id ) use ( $conn, $db_dms, $areas_ok ) {
    $r = pqrsf_rows( $conn, "select p.*, a.descripcion as area_desc, b.descripcion as bodega_desc,
                               isnull(ua.nombres + ' ' + isnull(ua.apellidos,''), ua.usuario) as asignado_nombre
                             from pqrsf p inner join pqrsf_areas a on a.codigo = p.area
                             left join $db_dms.dbo.bodegas b on b.bodega = p.bodega_id
                             left join usuarios ua on ua.id = p.usuario_asignado_id
                             where p.id = ?", array( $id ) );
    if ( count( $r ) == 0 || !in_array( $r[ 0 ][ 'area' ], $areas_ok, true ) ) {
      pqrsf_json( array( 'ok' => false, 'mensaje' => 'Solicitud no encontrada' ), 404 );
    }
    return $r[ 0 ];
  };

  switch ( $op ) {

    case 'contexto':
      $ph = implode( ',', array_fill( 0, count( $areas_ok ), '?' ) );
      pqrsf_json( array(
        'ok' => true,
        'es_admin' => $es_admin,
        'usuario_id' => $usuario_id,
        'areas' => pqrsf_rows( $conn, "select codigo, descripcion from pqrsf_areas where codigo in ($ph) order by descripcion", $areas_ok ),
        'tipos' => pqrsf_tipos(),
        'novedades' => pqrsf_novedades(),
        'estados' => pqrsf_estados()
      ) );
      break;

    /* -------------------------------------------------------------- listado */
    case 'listar':
      $where = array();
      $params = array();
      $ph = implode( ',', array_fill( 0, count( $areas_ok ), '?' ) );
      $where[] = "p.area in ($ph)";
      $params = array_merge( $params, $areas_ok );

      if ( !empty( $_POST[ 'area' ] ) ) {
        $where[] = 'p.area = ?';
        $params[] = $_POST[ 'area' ];
      }
      if ( !empty( $_POST[ 'tipo' ] ) ) {
        $where[] = 'p.tipo = ?';
        $params[] = $_POST[ 'tipo' ];
      }
      if ( ( $_POST[ 'asignadas' ] ?? '' ) === '1' ) {
        $where[] = 'p.usuario_asignado_id = ?';
        $params[] = $usuario_id;
      }
      if ( !empty( $_POST[ 'fecha_ini' ] ) && !empty( $_POST[ 'fecha_fin' ] ) ) {
        $where[] = 'cast(p.fecha_creacion as date) between cast(? as date) and cast(? as date)';
        $params[] = $_POST[ 'fecha_ini' ];
        $params[] = $_POST[ 'fecha_fin' ];
      }
      $f = trim( $_POST[ 'filtro' ] ?? '' );
      if ( $f !== '' ) {
        $where[] = "(p.radicado like ? or p.nit like ? or upper(p.cliente_nombre) like ? or upper(p.asunto) like ?)";
        $like = '%' . mb_strtoupper( $f ) . '%';
        array_push( $params, $like, $like, $like, $like );
      }
      // Los contadores ignoran el filtro de estado para que los tres botones siempre muestren su total
      $cont = array( 'A' => 0, 'P' => 0, 'F' => 0 );
      foreach ( pqrsf_rows( $conn, "select p.estado, count(*) as n from pqrsf p where " . implode( ' and ', $where ) . " group by p.estado", $params ) as $c ) {
        $cont[ $c[ 'estado' ] ] = ( int )$c[ 'n' ];
      }
      if ( !empty( $_POST[ 'estado' ] ) ) {
        $where[] = 'p.estado = ?';
        $params[] = $_POST[ 'estado' ];
      }
      $rows = pqrsf_rows( $conn, "select top 500 p.id, p.radicado, p.tipo, p.novedad, p.area, a.descripcion as area_desc, p.nit, p.cliente_nombre,
                                    p.asunto, p.estado, p.fecha_creacion, p.fecha_cierre, p.usuario_asignado_id,
                                    isnull(ua.nombres + ' ' + isnull(ua.apellidos,''), ua.usuario) as asignado_nombre,
                                    datediff(day, p.fecha_creacion, isnull(p.fecha_cierre, getdate())) as dias
                                  from pqrsf p inner join pqrsf_areas a on a.codigo = p.area
                                  left join usuarios ua on ua.id = p.usuario_asignado_id
                                  where " . implode( ' and ', $where ) . " order by p.id desc", $params );
      pqrsf_json( array( 'ok' => true, 'data' => $rows, 'conteo' => $cont ) );
      break;

    /* -------------------------------------------------------------- reporte */
    case 'reporte':
      $ph = implode( ',', array_fill( 0, count( $areas_ok ), '?' ) );
      $where = array( "p.area in ($ph)" );
      $params = $areas_ok;
      if ( !empty( $_POST[ 'area' ] ) ) {
        $where[] = 'p.area = ?';
        $params[] = $_POST[ 'area' ];
      }
      if ( !empty( $_POST[ 'tipo' ] ) ) {
        $where[] = 'p.tipo = ?';
        $params[] = $_POST[ 'tipo' ];
      }
      if ( !empty( $_POST[ 'fecha_ini' ] ) && !empty( $_POST[ 'fecha_fin' ] ) ) {
        $where[] = 'cast(p.fecha_creacion as date) between cast(? as date) and cast(? as date)';
        $params[] = $_POST[ 'fecha_ini' ];
        $params[] = $_POST[ 'fecha_fin' ];
      }
      // Respondida = ya tiene una primera respuesta al cliente (o fue finalizada). Pendiente = aun sin respuesta.
      $resp = "case when p.fecha_primera_resp is not null or p.estado = 'F' then 1 else 0 end";
      if ( ( $_POST[ 'resp' ] ?? '' ) === 'R' ) {
        $where[] = "$resp = 1";
      } elseif ( ( $_POST[ 'resp' ] ?? '' ) === 'P' ) {
        $where[] = "$resp = 0";
      }
      $rows = pqrsf_rows( $conn, "select top 3000 p.id, p.radicado, p.tipo, p.novedad, p.fecha_creacion, p.nit, p.cliente_nombre,
                                    p.vendedor_nombre, p.factura_tipo, p.factura_numero, p.factura_valor,
                                    p.area, a.descripcion as area_desc, p.estado, p.fecha_primera_resp, p.fecha_cierre,
                                    isnull(ua.nombres + ' ' + isnull(ua.apellidos,''), ua.usuario) as asignado_nombre,
                                    $resp as respondida,
                                    datediff(minute, p.fecha_creacion,
                                      case when $resp = 1 then isnull(p.fecha_primera_resp, p.fecha_cierre) else getdate() end) as minutos_espera
                                  from pqrsf p inner join pqrsf_areas a on a.codigo = p.area
                                  left join usuarios ua on ua.id = p.usuario_asignado_id
                                  where " . implode( ' and ', $where ) . " order by p.fecha_creacion desc", $params );
      pqrsf_json( array( 'ok' => true, 'data' => $rows ) );
      break;

    /* -------------------------------------------------------------- detalle */
    case 'detalle':
      $p = $cargar( ( int )( $_POST[ 'id' ] ?? 0 ) );
      $hilo = pqrsf_rows( $conn, "select s.id, s.clase, s.mensaje, s.estado_resultante, s.adjunto, s.fecha,
                                    case when s.clase = 'C' then 'Cliente' else isnull(u.nombres + ' ' + isnull(u.apellidos,''), u.usuario) end as autor
                                  from pqrsf_seguimiento s left join usuarios u on u.id = s.usuario_id
                                  where s.pqrsf_id = ? order by s.id", array( $p[ 'id' ] ) );
      foreach ( $hilo as &$h ) {
        $h[ 'adjunto' ] = $h[ 'adjunto' ] ? 1 : 0;
      }
      $p[ 'adjunto_1' ] = $p[ 'adjunto_1' ] ? 1 : 0;
      $p[ 'adjunto_2' ] = $p[ 'adjunto_2' ] ? 1 : 0;
      pqrsf_json( array( 'ok' => true, 'data' => $p, 'hilo' => $hilo ) );
      break;

    /* Tomar la solicitud (o asignarla a otro responsable del area) */
    case 'asignar':
      $p = $cargar( ( int )( $_POST[ 'id' ] ?? 0 ) );
      if ( $p[ 'estado' ] === 'F' ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'La solicitud ya está finalizada' ) );
      }
      $destino = ( int )( $_POST[ 'usuario_id' ] ?? $usuario_id );
      if ( $destino !== $usuario_id ) {
        $ok = pqrsf_rows( $conn, "select 1 as x from pqrsf_areas_usuarios where area = ? and usuario_id = ?", array( $p[ 'area' ], $destino ) );
        if ( count( $ok ) == 0 ) {
          pqrsf_json( array( 'ok' => false, 'mensaje' => 'El usuario no es responsable de esta área' ) );
        }
      }
      pqrsf_exec( $conn, "update pqrsf set usuario_asignado_id = ?, estado = case when estado = 'A' then 'P' else estado end where id = ?", array( $destino, $p[ 'id' ] ) );
      pqrsf_insert( $conn, "insert into pqrsf_seguimiento (pqrsf_id, usuario_id, clase, mensaje, estado_resultante) values (?,?,?,?,?)",
        array( $p[ 'id' ], $usuario_id, 'E', $destino === $usuario_id ? 'Tomó la solicitud' : 'Asignó la solicitud', 'P' ) );
      pqrsf_json( array( 'ok' => true ) );
      break;

    /* -------------------------------- respuesta, nota interna o finalizacion */
    case 'responder':
      $p = $cargar( ( int )( $_POST[ 'id' ] ?? 0 ) );
      $clase = $_POST[ 'clase' ] ?? 'R';          // R respuesta al cliente | N nota interna
      $finalizar = ( ( $_POST[ 'finalizar' ] ?? '0' ) === '1' ) && $clase === 'R';
      $msg = trim( $_POST[ 'mensaje' ] ?? '' );

      if ( !in_array( $clase, array( 'R', 'N' ), true ) ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'Clase inválida' ) );
      }
      if ( $p[ 'estado' ] === 'F' ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'La solicitud ya está finalizada' ) );
      }
      if ( mb_strlen( $msg ) < 5 || mb_strlen( $msg ) > 4000 ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'Escriba el mensaje (entre 5 y 4000 caracteres)' ) );
      }
      $adj = $clase === 'R' ? pqrsf_guardar_adjunto( $_FILES[ 'adjunto' ] ?? null ) : null;
      $nuevo = $finalizar ? 'F' : ( $p[ 'estado' ] === 'A' ? 'P' : $p[ 'estado' ] );

      pqrsf_insert( $conn, "insert into pqrsf_seguimiento (pqrsf_id, usuario_id, clase, mensaje, estado_resultante, adjunto) values (?,?,?,?,?,?)",
        array( $p[ 'id' ], $usuario_id, $clase, $msg, $nuevo, $adj ) );

      $sets = array( "estado = ?", "usuario_asignado_id = isnull(usuario_asignado_id, ?)" );
      $par = array( $nuevo, $usuario_id );
      if ( $clase === 'R' ) {
        $sets[] = "fecha_primera_resp = isnull(fecha_primera_resp, getdate())";
      }
      if ( $finalizar ) {
        $sets[] = "fecha_cierre = getdate()";
        $sets[] = "usuario_cierre_id = ?";
        $par[] = $usuario_id;
      }
      $par[] = $p[ 'id' ];
      pqrsf_exec( $conn, "update pqrsf set " . implode( ', ', $sets ) . " where id = ?", $par );

      // Al finalizar se notifica al cliente con la respuesta
      $correo = false;
      if ( $finalizar ) {
        $p[ 'estado' ] = 'F';
        $correo = pqrsf_enviar_correo( $p[ 'email' ], 'Su solicitud ' . $p[ 'radicado' ] . ' ha sido finalizada',
          pqrsf_plantilla( 'Solicitud finalizada', 'Su solicitud fue atendida por nuestro equipo. Esta es la respuesta:', pqrsf_datos_correo( $p ), $msg ) );
      }
      pqrsf_json( array( 'ok' => true, 'finalizada' => $finalizar, 'correo_enviado' => $correo, 'correo_error' => $correo ? '' : pqrsf_correo_error() ) );
      break;

    /* Reabrir una finalizada (solo admin) */
    case 'reabrir':
      if ( !$es_admin ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'Solo un administrador puede reabrir' ), 403 );
      }
      $p = $cargar( ( int )( $_POST[ 'id' ] ?? 0 ) );
      pqrsf_exec( $conn, "update pqrsf set estado = 'P', fecha_cierre = null, usuario_cierre_id = null where id = ? and estado = 'F'", array( $p[ 'id' ] ) );
      pqrsf_insert( $conn, "insert into pqrsf_seguimiento (pqrsf_id, usuario_id, clase, mensaje, estado_resultante) values (?,?,?,?,?)",
        array( $p[ 'id' ], $usuario_id, 'E', 'Reabrió la solicitud', 'P' ) );
      pqrsf_json( array( 'ok' => true ) );
      break;

    case 'descargar':
      $p = $cargar( ( int )( $_REQUEST[ 'id' ] ?? 0 ) );
      $archivo = null;
      if ( ( $_REQUEST[ 'n' ] ?? '' ) === '1' ) {
        $archivo = $p[ 'adjunto_1' ];
      } elseif ( ( $_REQUEST[ 'n' ] ?? '' ) === '2' ) {
        $archivo = $p[ 'adjunto_2' ];
      } elseif ( ctype_digit( ( string )( $_REQUEST[ 'seg' ] ?? '' ) ) ) {
        $s = pqrsf_rows( $conn, "select adjunto from pqrsf_seguimiento where id = ? and pqrsf_id = ?", array( ( int )$_REQUEST[ 'seg' ], $p[ 'id' ] ) );
        $archivo = $s[ 0 ][ 'adjunto' ] ?? null;
      }
      $ruta = $archivo ? pqrsf_dir_uploads() . '/' . basename( $archivo ) : null;
      if ( !$ruta || !is_file( $ruta ) ) {
        http_response_code( 404 );
        exit( 'Archivo no encontrado' );
      }
      header( 'Content-Type: application/pdf' );
      header( 'Content-Disposition: inline; filename="' . $p[ 'radicado' ] . '.pdf"' );
      header( 'X-Content-Type-Options: nosniff' );
      readfile( $ruta );
      exit;

    /* ---------------------------------- configuracion de responsables (admin) */
    case 'areas_config':
      if ( !$es_admin ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'No autorizado' ), 403 );
      }
      $areas = pqrsf_rows( $conn, "select codigo, descripcion, email_notificacion, activo from pqrsf_areas order by descripcion" );
      $usu = pqrsf_rows( $conn, "select au.area, u.id, isnull(u.nombres + ' ' + isnull(u.apellidos,''), u.usuario) as nombre
                                 from pqrsf_areas_usuarios au inner join usuarios u on u.id = au.usuario_id order by nombre" );
      pqrsf_json( array( 'ok' => true, 'areas' => $areas, 'usuarios' => $usu ) );
      break;

    case 'area_guardar':
      if ( !$es_admin ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'No autorizado' ), 403 );
      }
      $emails = trim( $_POST[ 'email' ] ?? '' );
      foreach ( preg_split( '/[;,]+/', $emails, -1, PREG_SPLIT_NO_EMPTY ) as $m ) {
        if ( !filter_var( trim( $m ), FILTER_VALIDATE_EMAIL ) ) {
          pqrsf_json( array( 'ok' => false, 'mensaje' => 'Correo inválido: ' . $m ) );
        }
      }
      pqrsf_exec( $conn, "update pqrsf_areas set email_notificacion = ? where codigo = ?", array( $emails !== '' ? $emails : null, $_POST[ 'area' ] ?? '' ) );
      pqrsf_json( array( 'ok' => true ) );
      break;

    case 'usuarios_buscar':
      if ( !$es_admin ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'No autorizado' ), 403 );
      }
      $q = '%' . mb_strtoupper( trim( $_POST[ 'q' ] ?? '' ) ) . '%';
      $rows = pqrsf_rows( $conn, "select top 15 id, usuario, isnull(nombres + ' ' + isnull(apellidos,''), usuario) as nombre
                                  from usuarios where estado = 1 and rol_id <> ? and
                                  (upper(usuario) like ? or upper(isnull(nombres,'') + ' ' + isnull(apellidos,'')) like ?) order by nombre",
        array( PQRSF_ROL_CLIENTE, $q, $q ) );
      pqrsf_json( array( 'ok' => true, 'data' => $rows ) );
      break;

    case 'area_usuario_add':
    case 'area_usuario_del':
      if ( !$es_admin ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'No autorizado' ), 403 );
      }
      $area = $_POST[ 'area' ] ?? '';
      $uid = ( int )( $_POST[ 'usuario_id' ] ?? 0 );
      if ( $op === 'area_usuario_add' ) {
        pqrsf_exec( $conn, "if not exists (select 1 from pqrsf_areas_usuarios where area = ? and usuario_id = ?)
                              insert into pqrsf_areas_usuarios (area, usuario_id) values (?, ?)", array( $area, $uid, $area, $uid ) );
      } else {
        pqrsf_exec( $conn, "delete from pqrsf_areas_usuarios where area = ? and usuario_id = ?", array( $area, $uid ) );
      }
      pqrsf_json( array( 'ok' => true ) );
      break;

    case 'usuarios_area':
      $area = $_POST[ 'area' ] ?? '';
      if ( !in_array( $area, $areas_ok, true ) ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'No autorizado' ), 403 );
      }
      $rows = pqrsf_rows( $conn, "select u.id, isnull(u.nombres + ' ' + isnull(u.apellidos,''), u.usuario) as nombre
                                  from pqrsf_areas_usuarios au inner join usuarios u on u.id = au.usuario_id
                                  where au.area = ? order by nombre", array( $area ) );
      pqrsf_json( array( 'ok' => true, 'data' => $rows ) );
      break;

    default:
      pqrsf_json( array( 'ok' => false, 'mensaje' => 'Operación no válida' ), 400 );
  }
} catch ( Throwable $e ) {
  error_log( 'PQRSF seguimiento: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() );
  // Las excepciones propias (validaciones) son seguras; SQL/errores de PHP solo se detallan al administrador
  $seguro = !( $e instanceof PqrsfDbException ) && ( $e instanceof Exception );
  $out = array( 'ok' => false, 'mensaje' => $seguro ? $e->getMessage() : 'Error interno de la aplicación' );
  if ( !$seguro && $rol_id === PQRSF_ROL_ADMIN ) {
    $out[ 'detalle' ] = $e->getMessage() . ' @ ' . basename( $e->getFile() ) . ':' . $e->getLine();
  }
  pqrsf_json( $out, 500 );
}
