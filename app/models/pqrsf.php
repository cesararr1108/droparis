<?php
session_start();
require_once( 'config.php' );
require_once( 'bd.php' );
require_once( '../shared/funciones.php' );
require_once( 'sesion.php' );
require_once( '../shared/pqrsf_helpers.php' );
$conn = conectar();

$op = $_REQUEST[ 'op' ] ?? '';

if ( !validarSessionEmpresa() ) {
  pqrsf_json( array( 'ok' => false, 'mensaje' => 'No se encontro la empresa' ) );
}
if ( !validarSessionDb() ) {
  pqrsf_json( array( 'ok' => false, 'mensaje' => 'No se encontro la base de datos' ) );
}

$db_dms = $_SESSION[ 'Ses_db_dms' ];
$usuario_id = ( int )$_SESSION[ 'Ses_id' ];
$rol_id = ( int )$_SESSION[ 'Ses_rol_id' ];
$empresa_id = ( int )$_SESSION[ 'Ses_empresa' ];
$id_tercero_ses = ( int )( $_SESSION[ 'Ses_id_tercero' ] ?? 0 );
$es_cliente = ( $rol_id === PQRSF_ROL_CLIENTE );
// Tercero asociado al usuario (usuarios.id_tercero): se carga por defecto y, para el rol 5, es el unico permitido.
// Se lee de la base de datos, no se confia en lo que envie el navegador.

/* ---------------- CAPTCHA (necesita la sesion abierta para escribir) ---------------- */
function pqrsf_captcha_imagen() {
  $codigo = ( string )random_int( 10000, 99999 );
  $_SESSION[ 'pqrsf_captcha' ] = array( 'h' => hash( 'sha256', $codigo . session_id() ), 't' => time() );

  $w = 200;
  $h = 58;
  $img = imagecreatetruecolor( $w, $h );
  $fondo = imagecolorallocate( $img, 232, 236, 240 );
  imagefilledrectangle( $img, 0, 0, $w, $h, $fondo );
  for ( $i = 0; $i < 350; $i++ ) {
    $c = imagecolorallocate( $img, random_int( 90, 200 ), random_int( 150, 220 ), random_int( 200, 240 ) );
    imagesetpixel( $img, random_int( 0, $w - 1 ), random_int( 0, $h - 1 ), $c );
  }
  for ( $i = 0; $i < 6; $i++ ) {
    $c = imagecolorallocate( $img, random_int( 40, 120 ), random_int( 140, 190 ), random_int( 200, 235 ) );
    imageline( $img, random_int( 0, $w ), random_int( 0, $h ), random_int( 0, $w ), random_int( 0, $h ), $c );
  }
  $texto = imagecolorallocate( $img, 30, 120, 190 );
  foreach ( str_split( $codigo ) as $i => $ch ) {
    imagestring( $img, 5, 22 + $i * 32, random_int( 14, 28 ), $ch, $texto );
  }
  header( 'Content-Type: image/png' );
  header( 'Cache-Control: no-store' );
  imagepng( $img );
  exit;
}

function pqrsf_captcha_valido( $ingresado ) {
  $c = $_SESSION[ 'pqrsf_captcha' ] ?? null;
  unset( $_SESSION[ 'pqrsf_captcha' ] ); // un solo uso
  if ( !$c || ( time() - $c[ 't' ] ) > 900 ) {
    return false;
  }
  return hash_equals( $c[ 'h' ], hash( 'sha256', trim( $ingresado ) . session_id() ) );
}

if ( $op === 'captcha' ) {
  pqrsf_captcha_imagen();
}

/* Acceso a una PQRSF: cliente -> las de su tercero; gestor -> las de sus areas; el resto -> las que radico */
function pqrsf_puede_ver( $conn, $p ) {
  global $usuario_id, $rol_id, $id_tercero_ses;
  if ( $rol_id === PQRSF_ROL_CLIENTE ) {
    return ( int )$p[ 'tercero_id' ] === $id_tercero_ses;
  }
  if ( ( int )$p[ 'usuario_id' ] === $usuario_id ) {
    return true;
  }
  return in_array( $p[ 'area' ], pqrsf_areas_gestion( $conn, $usuario_id, $rol_id ), true );
}

try {
$u = pqrsf_rows( $conn, "select id_tercero from usuarios where id = ?", array( $usuario_id ) );
$id_tercero_ses = ( int )( $u[ 0 ][ 'id_tercero' ] ?? 0 );
  switch ( $op ) {

    /* ------------------------------------------------------------ catalogos */
    case 'contexto':
      $bodegas = pqrsf_rows( $conn, "select bodega, descripcion from $db_dms.dbo.bodegas order by bodega" );
      $areas = pqrsf_rows( $conn, "select codigo, descripcion from pqrsf_areas where activo = 1 order by descripcion" );
      $tercero = null;
      if ( $id_tercero_ses > 0 ) {
        $tercero = pqrsf_tercero( $conn, $db_dms, $id_tercero_ses );
      }
      pqrsf_json( array(
        'ok' => true,
        'es_cliente' => $es_cliente,
        'organizacion' => pqrsf_empresa( $conn, $empresa_id ),
        'bodega_default' => ( int )( $_SESSION[ 'Ses_bodega_default' ] ?? 0 ),
        'bodegas' => $bodegas,
        'areas' => $areas,
        'tipos' => pqrsf_tipos(),
        'novedades' => pqrsf_novedades(),
        'estados' => pqrsf_estados(),
        'tercero' => $tercero,
        'contacto' => pqrsf_contacto_usuario( $conn, $db_dms, $usuario_id )
      ) );
      break;

    /* ---------------------------------------------- busqueda de clientes (empleados) */
    case 's_terceros':
      if ( $es_cliente ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'No autorizado' ), 403 );
      }
      $filtro = trim( $_POST[ 'filtro' ] ?? '' );
      if ( mb_strlen( $filtro ) < 3 ) {
        pqrsf_json( array( 'ok' => true, 'data' => array() ) );
      }
      $cond = array();
      $params = array();
      if ( is_numeric( $filtro ) ) {
        $cond[] = "(cast(t.nit as varchar(30)) = ? or t.id = ?)";
        $params[] = $filtro;
        $params[] = ( int )$filtro;
      } else {
        foreach ( preg_split( '/\s+/', mb_strtoupper( $filtro ), -1, PREG_SPLIT_NO_EMPTY ) as $pal ) {
          $cond[] = "(upper(isnull(t.nombres,'')) like ? or upper(isnull(t.razon_comercial,'')) like ?)";
          $params[] = '%' . $pal . '%';
          $params[] = '%' . $pal . '%';
        }
      }
      $rows = pqrsf_rows( $conn, "select top 10 t.id as tercero_id, cast(t.nit as varchar(30)) as nit,
                                     isnull(t.nombres,'') as nombres, isnull(t.razon_comercial,'') as razon_comercial
                                   from $db_dms.dbo.terceros t where " . implode( ' and ', $cond ) . "
                                   order by isnull(t.nombres,t.razon_comercial)", $params );
      foreach ( $rows as &$r ) {
        $r[ 'value' ] = $r[ 'nit' ] . ' ' . $r[ 'nombres' ];
      }
      pqrsf_json( array( 'ok' => true, 'data' => $rows ) );
      break;

    case 'tercero':
      $id = $es_cliente ? $id_tercero_ses : ( int )( $_POST[ 'tercero_id' ] ?? 0 );
      $t = pqrsf_tercero( $conn, $db_dms, $id );
      pqrsf_json( array( 'ok' => $t !== null, 'data' => $t, 'mensaje' => $t ? '' : 'Cliente no encontrado' ) );
      break;

    /* ------------------------------- validacion de una factura digitada (DMS) */
    case 'factura':
      $id = $es_cliente ? $id_tercero_ses : ( int )( $_POST[ 'tercero_id' ] ?? 0 );
      $t = pqrsf_tercero( $conn, $db_dms, $id );
      if ( !$t ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'Primero cargue el cliente' ) );
      }
      $pf = pqrsf_parse_factura( $_POST[ 'factura' ] ?? '' );
      if ( !$pf ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'Digite el tipo y el número juntos, por ejemplo FV12345' ) );
      }
      pqrsf_json( pqrsf_validar_factura( $conn, $db_dms, $pf[ 'numero' ], $pf[ 'tipo' ], $t[ 'nit' ], ( int )( $_POST[ 'bodega_id' ] ?? 0 ) ) );
      break;

    /* ------------------------------------------------------------------ crear */
    case 'crear':
      $tipos = pqrsf_tipos();
      $novs = pqrsf_novedades();
      $tipo = $_POST[ 'tipo' ] ?? '';
      $novedad = $_POST[ 'novedad' ] ?? 'NA';
      $area = $_POST[ 'area' ] ?? '';
      $bodega_id = ( int )( $_POST[ 'bodega_id' ] ?? 0 );
      $telefono = preg_replace( '/\D+/', '', $_POST[ 'telefono' ] ?? '' );
      $email = trim( $_POST[ 'email' ] ?? '' );
      $asunto = trim( $_POST[ 'asunto' ] ?? '' );
      $mensaje = trim( $_POST[ 'mensaje' ] ?? '' );

      if ( !pqrsf_captcha_valido( $_POST[ 'captcha' ] ?? '' ) ) {
        pqrsf_json( array( 'ok' => false, 'captcha' => false, 'mensaje' => 'El código de la imagen es incorrecto' ) );
      }
      if ( !isset( $tipos[ $tipo ] ) || !isset( $novs[ $novedad ] ) ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'Tipo o novedad inválidos' ) );
      }
      $a = pqrsf_rows( $conn, "select codigo from pqrsf_areas where codigo = ? and activo = 1", array( $area ) );
      if ( count( $a ) == 0 ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'Seleccione el área' ) );
      }
      if ( strlen( $telefono ) < 7 ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'Ingrese un teléfono válido' ) );
      }
      if ( $email !== '' && !filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'El correo no es válido' ) );
      }
      if ( $asunto === '' || mb_strlen( $asunto ) > 150 ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'El asunto es obligatorio (máx. 150 caracteres)' ) );
      }
      if ( mb_strlen( $mensaje ) < 10 || mb_strlen( $mensaje ) > 4000 ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'El mensaje debe tener entre 10 y 4000 caracteres' ) );
      }

      // El cliente (rol 5) solo puede radicar a nombre de su propio tercero
      $tercero_id = $es_cliente ? $id_tercero_ses : ( int )( $_POST[ 'tercero_id' ] ?? 0 );
      $t = pqrsf_tercero( $conn, $db_dms, $tercero_id );
      if ( !$t ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'Seleccione un cliente válido' ) );
      }
      if ( $email === '' ) {
        $email = $t[ 'mail' ];
      }

      // Factura opcional: se valida contra DMS (existe, bodega seleccionada y mismo cliente) y los valores salen de DMS
      $f = null;
      $f_num = 0;
      if ( trim( $_POST[ 'factura' ] ?? '' ) !== '' ) {
        $pf = pqrsf_parse_factura( $_POST[ 'factura' ] );
        if ( !$pf ) {
          pqrsf_json( array( 'ok' => false, 'mensaje' => 'Digite el tipo y el número de la factura juntos, por ejemplo FV12345' ) );
        }
        $v = pqrsf_validar_factura( $conn, $db_dms, $pf[ 'numero' ], $pf[ 'tipo' ], $t[ 'nit' ], $bodega_id );
        if ( !$v[ 'ok' ] ) {
          pqrsf_json( array( 'ok' => false, 'mensaje' => $v[ 'mensaje' ] ) );
        }
        $f = $v[ 'data' ][ 0 ];
        $f_num = ( int )$f[ 'numero' ];
      } elseif ( in_array( $novedad, array( 'FAL', 'SOB', 'AVE', 'VEN', 'ERF', 'ERP', 'DEV', 'DEM' ), true ) ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'Para esta novedad debe digitar la factura' ) );
      }

      $ad1 = pqrsf_guardar_adjunto( $_FILES[ 'adjunto_1' ] ?? null );
      $ad2 = pqrsf_guardar_adjunto( $_FILES[ 'adjunto_2' ] ?? null );

      $id = pqrsf_insert( $conn, "insert into pqrsf
        (tipo, novedad, area, empresa_id, bodega_id, tercero_id, nit, cliente_nombre, vendedor_nit, vendedor_nombre,
         telefono, email, factura_tipo, factura_numero, factura_valor, factura_iva, factura_descuento, factura_fecha,
         asunto, mensaje, adjunto_1, adjunto_2, usuario_id, ip)
        values (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
        array( $tipo, $novedad, $area, $empresa_id, $bodega_id > 0 ? $bodega_id : null, $t[ 'tercero_id' ], $t[ 'nit' ],
          mb_substr( $t[ 'nombres' ] !== '' ? $t[ 'nombres' ] : $t[ 'razon_comercial' ], 0, 150 ), $t[ 'vendedor_nit' ], $t[ 'vendedor_nombre' ],
          $telefono, $email !== '' ? $email : null, $f ? $f[ 'tipo' ] : null, $f ? $f_num : null, $f ? $f[ 'valor_total' ] : null,
          $f ? $f[ 'iva' ] : null, $f ? $f[ 'descuento' ] : null, $f ? str_replace( ' ', 'T', $f[ 'fecha' ] ) : null, $asunto, $mensaje, $ad1, $ad2, $usuario_id,
          $_SERVER[ 'REMOTE_ADDR' ] ?? null ) );
      if ( $id <= 0 ) {
        throw new Exception( 'No se pudo registrar' );
      }
      $radicado = 'PQ' . date( 'y' ) . str_pad( $id, 6, '0', STR_PAD_LEFT );
      pqrsf_exec( $conn, "update pqrsf set radicado = ? where id = ?", array( $radicado, $id ) );

      // Correos: confirmacion al cliente y aviso a los responsables del area
      $p = pqrsf_rows( $conn, "select * from pqrsf where id = ?", array( $id ) )[ 0 ];
      $filas = pqrsf_datos_correo( $p );
      $correos = array();
      $a_cli = $email !== '' ? pqrsf_enviar_correo( $email, "Hemos recibido su solicitud $radicado",
        pqrsf_plantilla( 'Solicitud recibida', 'Hemos radicado su solicitud. Le daremos respuesta lo antes posible y le avisaremos por este medio cuando finalice.', $filas, $mensaje ) ) : false;
      $correos[] = array( 'para' => 'Cliente', 'ok' => $a_cli, 'error' => $email === '' ? 'No hay correo del cliente' : pqrsf_correo_error() );
      $a_area = pqrsf_enviar_correo( pqrsf_correos_area( $conn, $area ), "Nueva " . $tipos[ $tipo ] . " $radicado",
        pqrsf_plantilla( 'Nueva solicitud para su área', 'Se radicó una nueva solicitud que requiere gestión.', $filas + array( 'Teléfono' => $telefono, 'Vendedor' => $t[ 'vendedor_nombre' ] ), $mensaje ) );
      $correos[] = array( 'para' => 'Área', 'ok' => $a_area, 'error' => pqrsf_correo_error() );

      pqrsf_json( array( 'ok' => true, 'id' => $id, 'radicado' => $radicado, 'mensaje' => 'Solicitud radicada', 'correos' => $correos ) );
      break;

    /* ----------------------------------------------------- historial / resumen */
    case 'mis_pqrsf':
    case 'resumen':
      $where = array();
      $params = array();
      if ( $es_cliente ) {
        $where[] = 'p.tercero_id = ?';
        $params[] = $id_tercero_ses;
      } else {
        $where[] = 'p.usuario_id = ?';
        $params[] = $usuario_id;
      }
      if ( $op === 'resumen' ) {
        $rows = pqrsf_rows( $conn, "select p.estado, p.tipo, count(*) as n,
                                      avg(cast(datediff(hour, p.fecha_creacion, isnull(p.fecha_cierre, getdate())) as float)) as horas
                                    from pqrsf p where " . implode( ' and ', $where ) . " group by p.estado, p.tipo", $params );
        pqrsf_json( array( 'ok' => true, 'data' => $rows ) );
      }
      if ( !empty( $_POST[ 'estado' ] ) && isset( pqrsf_estados()[ $_POST[ 'estado' ] ] ) ) {
        $where[] = 'p.estado = ?';
        $params[] = $_POST[ 'estado' ];
      }
      $rows = pqrsf_rows( $conn, "select top 200 p.id, p.radicado, p.tipo, p.novedad, p.area, a.descripcion as area_desc, p.asunto, p.estado,
                                    p.fecha_creacion, p.fecha_cierre, p.factura_tipo, p.factura_numero
                                  from pqrsf p inner join pqrsf_areas a on a.codigo = p.area
                                  where " . implode( ' and ', $where ) . " order by p.id desc", $params );
      pqrsf_json( array( 'ok' => true, 'data' => $rows ) );
      break;

    /* ------------------------------------------------------------------ detalle */
    case 'detalle':
      $p = pqrsf_cargar( $conn, ( int )( $_POST[ 'id' ] ?? 0 ) );
      // El cliente no ve las notas internas
      $hilo = pqrsf_rows( $conn, "select s.id, s.clase, s.mensaje, s.estado_resultante, s.adjunto, s.fecha,
                                    case when s.clase = 'C' then 'Cliente' else isnull(u.nombres + ' ' + isnull(u.apellidos,''), u.usuario) end as autor
                                  from pqrsf_seguimiento s left join usuarios u on u.id = s.usuario_id
                                  where s.pqrsf_id = ? and s.clase <> 'N' order by s.id", array( $p[ 'id' ] ) );
      foreach ( $hilo as &$h ) {
        $h[ 'adjunto' ] = $h[ 'adjunto' ] ? 1 : 0;
      }
      $p[ 'adjunto_1' ] = $p[ 'adjunto_1' ] ? 1 : 0;
      $p[ 'adjunto_2' ] = $p[ 'adjunto_2' ] ? 1 : 0;
      pqrsf_json( array( 'ok' => true, 'data' => $p, 'hilo' => $hilo ) );
      break;

    /* El cliente puede agregar un comentario mientras la solicitud no este finalizada */
    case 'comentar':
      $p = pqrsf_cargar( $conn, ( int )( $_POST[ 'id' ] ?? 0 ) );
      $msg = trim( $_POST[ 'mensaje' ] ?? '' );
      if ( $p[ 'estado' ] === 'F' ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'La solicitud ya fue finalizada' ) );
      }
      if ( mb_strlen( $msg ) < 3 || mb_strlen( $msg ) > 2000 ) {
        pqrsf_json( array( 'ok' => false, 'mensaje' => 'Escriba un comentario (máx. 2000 caracteres)' ) );
      }
      pqrsf_insert( $conn, "insert into pqrsf_seguimiento (pqrsf_id, usuario_id, clase, mensaje) values (?,?,?,?)",
        array( $p[ 'id' ], $usuario_id, 'C', $msg ) );
      pqrsf_enviar_correo( pqrsf_correos_area( $conn, $p[ 'area' ] ), "Nuevo comentario en " . $p[ 'radicado' ],
        pqrsf_plantilla( 'Comentario del cliente', 'El cliente agregó un comentario a la solicitud.', pqrsf_datos_correo( $p ), $msg ) );
      pqrsf_json( array( 'ok' => true ) );
      break;

    /* ----------------------------------------------------------------- adjuntos */
    case 'descargar':
      $p = pqrsf_cargar( $conn, ( int )( $_REQUEST[ 'id' ] ?? 0 ) );
      $archivo = null;
      if ( ( $_REQUEST[ 'n' ] ?? '' ) === '1' ) {
        $archivo = $p[ 'adjunto_1' ];
      } elseif ( ( $_REQUEST[ 'n' ] ?? '' ) === '2' ) {
        $archivo = $p[ 'adjunto_2' ];
      } elseif ( ctype_digit( ( string )( $_REQUEST[ 'seg' ] ?? '' ) ) ) {
        $s = pqrsf_rows( $conn, "select adjunto from pqrsf_seguimiento where id = ? and pqrsf_id = ? and clase <> 'N'",
          array( ( int )$_REQUEST[ 'seg' ], $p[ 'id' ] ) );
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

    default:
      pqrsf_json( array( 'ok' => false, 'mensaje' => 'Operación no válida' ), 400 );
  }
} catch ( Throwable $e ) {
  error_log( 'PQRSF: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() );
  // Las excepciones propias (validaciones) son seguras; SQL/errores de PHP solo se detallan al administrador
  $seguro = !( $e instanceof PqrsfDbException ) && ( $e instanceof Exception );
  $out = array( 'ok' => false, 'mensaje' => $seguro ? $e->getMessage() : 'Error interno de la aplicación' );
  if ( !$seguro && $rol_id === PQRSF_ROL_ADMIN ) {
    $out[ 'detalle' ] = $e->getMessage() . ' @ ' . basename( $e->getFile() ) . ':' . $e->getLine();
  }
  pqrsf_json( $out, 500 );
}

/* ------------------------------------------------------------------ utilidades */

/*
 * Telefono y correo de quien radica: primero los del usuario logueado (usuarios.telefono / usuarios.email)
 * y, si faltan, los del tercero asociado en DMS (usuarios.id_tercero).
 */
function pqrsf_contacto_usuario( $conn, $db_dms, $usuario_id ) {
  $u = pqrsf_rows( $conn, "select isnull(telefono,'') as telefono, isnull(email,'') as email, isnull(id_tercero,0) as id_tercero
                           from usuarios where id = ?", array( $usuario_id ) );
  $tel = preg_replace( '/\D+/', '', $u[ 0 ][ 'telefono' ] ?? '' );
  $mail = trim( $u[ 0 ][ 'email' ] ?? '' );
  if ( ( $tel === '' || $mail === '' ) && ( int )( $u[ 0 ][ 'id_tercero' ] ?? 0 ) > 0 ) {
    $t = pqrsf_tercero( $conn, $db_dms, ( int )$u[ 0 ][ 'id_tercero' ] );
    if ( $t ) {
      if ( $tel === '' ) {
        $tel = preg_replace( '/\D+/', '', $t[ 'telefono_1' ] !== '' ? $t[ 'telefono_1' ] : $t[ 'telefono_2' ] );
      }
      if ( $mail === '' ) {
        $mail = trim( $t[ 'mail' ] );
      }
    }
  }
  return array( 'telefono' => $tel, 'email' => $mail );
}

/* Nombre de la columna de descuento en documentos (varia segun la version de DMS) */
function pqrsf_col_descuento( $conn, $db_dms ) {
  foreach ( array( 'valor_descuento', 'descuento', 'descuento_pie' ) as $c ) {
    $r = pqrsf_rows( $conn, "select col_length('$db_dms.dbo.documentos', '$c') as l" );
    if ( $r[ 0 ][ 'l' ] !== null ) {
      return $c;
    }
  }
  return null;
}

/* Separa "FV12345", "fv-12345" o "FV 12345" en tipo (prefijo) y numero. Devuelve null si no tiene ambos. */
function pqrsf_parse_factura( $texto ) {
  if ( preg_match( '/^\s*([A-Za-z]+)[\s\-]*(\d{1,10})\s*$/', ( string )$texto, $m ) ) {
    return array( 'tipo' => strtoupper( $m[ 1 ] ), 'numero' => ( int )$m[ 2 ] );
  }
  return null;
}

/*
 * Valida una factura digitada: debe existir, ser de la bodega indicada y del cliente (nit) cargado.
 * Devuelve ok + data (facturas que cumplen; mas de una solo si el mismo numero existe con varios tipos).
 */
function pqrsf_validar_factura( $conn, $db_dms, $numero, $tipo, $nit, $bodega ) {
  if ( $numero <= 0 || $tipo === '' ) {
    return array( 'ok' => false, 'mensaje' => 'Digite el tipo y el número de la factura' );
  }
  $col = pqrsf_col_descuento( $conn, $db_dms );
  $dcto = $col ? "isnull(d.$col,0)" : "cast(0 as decimal(18,2))";
  $params = array( $numero );
  $sqlTipo = '';
  if ( $tipo !== '' ) {
    $sqlTipo = ' and d.tipo = ?';
    $params[] = $tipo;
  }
  $rows = pqrsf_rows( $conn, "select d.tipo, d.numero, cast(d.nit as varchar(30)) as nit, d.bodega, d.fecha_hora as fecha,
                                d.valor_total, isnull(d.iva,0) as iva, $dcto as descuento
                              from $db_dms.dbo.documentos d
                              where d.sw = 1 and d.anulado = 0 and d.numero = ?$sqlTipo", $params );
  if ( count( $rows ) == 0 ) {
    return array( 'ok' => false, 'mensaje' => 'La factura no existe' );
  }
  $rows = array_values( array_filter( $rows, function ( $r ) use ( $bodega ) {
    return ( int )$r[ 'bodega' ] === $bodega;
  } ) );
  if ( count( $rows ) == 0 ) {
    return array( 'ok' => false, 'mensaje' => 'La factura no pertenece a la bodega seleccionada' );
  }
  $rows = array_values( array_filter( $rows, function ( $r ) use ( $nit ) {
    return trim( $r[ 'nit' ] ) === trim( $nit );
  } ) );
  if ( count( $rows ) == 0 ) {
    return array( 'ok' => false, 'mensaje' => 'La factura pertenece a otro cliente' );
  }
  return array( 'ok' => true, 'data' => $rows );
}

/* Datos de la organizacion (tabla empresas de la base de la aplicacion) */
function pqrsf_empresa( $conn, $id ) {
  $r = pqrsf_rows( $conn, "select id, nit, nombres, razon_comercial from empresas where id = ?", array( $id ) );
  if ( count( $r ) == 0 ) {
    return array( 'id' => $id, 'nit' => '', 'nombres' => '', 'razon_comercial' => '', 'nombre' => 'Empresa ' . $id );
  }
  $e = $r[ 0 ];
  $e[ 'nombre' ] = $e[ 'razon_comercial' ] !== '' && $e[ 'razon_comercial' ] !== null ? $e[ 'razon_comercial' ] : $e[ 'nombres' ];
  return $e;
}

/* Datos del cliente desde DMS, incluido el vendedor (terceros.vendedor = nit del vendedor) */
function pqrsf_tercero( $conn, $db_dms, $id ) {
  if ( $id <= 0 ) {
    return null;
  }
  $r = pqrsf_rows( $conn, "select t.id as tercero_id, cast(t.nit as varchar(30)) as nit, isnull(t.nombres,'') as nombres,
                              isnull(t.razon_comercial,'') as razon_comercial, isnull(t.direccion,'') as direccion,
                              isnull(t.telefono_1,'') as telefono_1, isnull(t.telefono_2,'') as telefono_2, isnull(t.mail,'') as mail,
                              cast(t.vendedor as varchar(30)) as vendedor_nit,
                              isnull(v.nombres, isnull(v.razon_comercial,'')) as vendedor_nombre
                            from $db_dms.dbo.terceros t
                            left join $db_dms.dbo.terceros v on v.nit = t.vendedor
                            where t.id = ?", array( $id ) );
  return count( $r ) ? $r[ 0 ] : null;
}

/* Carga la PQRSF validando que el usuario actual tenga acceso */
function pqrsf_cargar( $conn, $id ) {
  global $db_dms;
  $r = pqrsf_rows( $conn, "select p.*, a.descripcion as area_desc, b.descripcion as bodega_desc
                           from pqrsf p inner join pqrsf_areas a on a.codigo = p.area
                           left join $db_dms.dbo.bodegas b on b.bodega = p.bodega_id
                           where p.id = ?", array( $id ) );
  if ( count( $r ) == 0 || !pqrsf_puede_ver( $conn, $r[ 0 ] ) ) {
    pqrsf_json( array( 'ok' => false, 'mensaje' => 'Solicitud no encontrada' ), 404 );
  }
  return $r[ 0 ];
}
