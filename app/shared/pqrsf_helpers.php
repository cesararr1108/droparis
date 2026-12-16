<?php
/*
 * Funciones compartidas del modulo PQRSF.
 * Usado por models/pqrsf.php (crear) y models/pqrsf_seguimiento.php (gestionar).
 */

const PQRSF_LOGO_URL = 'https://app.drogueriasparis.com/assets/img/logo.png';
const PQRSF_MAX_BYTES = 5242880; // 5 MB por adjunto
const PQRSF_ROL_CLIENTE = 5;
const PQRSF_ROL_ADMIN = 1;

class PqrsfDbException extends Exception {}

function pqrsf_dir_uploads() {
  $dir = realpath(__DIR__ . '/..') . '/uploads/pqrsf';
  if (!is_dir($dir)) {
    mkdir($dir, 0750, true);
  }
  // Los adjuntos nunca se sirven directo: solo por el modelo con validacion de permisos
  $ht = $dir . '/.htaccess';
  if (!file_exists($ht)) {
    file_put_contents($ht, "Require all denied\nDeny from all\n");
  }
  return $dir;
}

function pqrsf_tipos() {
  return array('P' => 'Petición', 'Q' => 'Queja', 'R' => 'Reclamo', 'S' => 'Sugerencia', 'F' => 'Felicitación');
}

function pqrsf_novedades() {
  return array(
    'NA'  => 'No aplica',
    'FAL' => 'Faltante en entrega',
    'SOB' => 'Sobrante en entrega',
    'AVE' => 'Producto averiado',
    'VEN' => 'Producto vencido / próximo a vencer',
    'ERF' => 'Error en facturación',
    'ERP' => 'Error en precio',
    'DEV' => 'Devolución',
    'DEM' => 'Demora en la entrega',
    'ATC' => 'Atención al cliente'
  );
}

function pqrsf_estados() {
  return array('A' => 'Abierta', 'P' => 'En proceso', 'F' => 'Finalizada');
}

/* Strings que vienen de SQL Server -> UTF-8 (mismo criterio que el resto de modelos) */
function pqrsf_utf8($v) {
  return is_string($v) ? mb_convert_encoding($v, 'UTF-8') : $v;
}

function pqrsf_fecha($v) {
  return ($v instanceof DateTime) ? $v->format('Y-m-d H:i:s') : $v;
}

/* Ejecuta un SELECT parametrizado y devuelve arreglo de filas (fechas como texto, strings UTF-8) */
function pqrsf_rows($conn, $sql, $params = array()) {
  $stmt = sqlsrv_query($conn, $sql, $params);
  if ($stmt === false) {
    throw new PqrsfDbException(json_encode(sqlsrv_errors()));
  }
  $rows = array();
  while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    foreach ($r as $k => $v) {
      $r[$k] = pqrsf_utf8(pqrsf_fecha($v));
    }
    $rows[] = $r;
  }
  sqlsrv_free_stmt($stmt);
  return $rows;
}

/* Ejecuta INSERT/UPDATE/DELETE parametrizado */
function pqrsf_exec($conn, $sql, $params = array()) {
  $stmt = sqlsrv_query($conn, $sql, $params);
  if ($stmt === false) {
    throw new PqrsfDbException(json_encode(sqlsrv_errors()));
  }
  sqlsrv_free_stmt($stmt);
  return true;
}

/* INSERT que devuelve el id generado. $sql debe ser solo el INSERT. */
function pqrsf_insert($conn, $sql, $params = array()) {
  $rows = pqrsf_rows($conn, "SET NOCOUNT ON; $sql; SELECT CAST(SCOPE_IDENTITY() AS int) AS id;", $params);
  return (int)($rows[0]['id'] ?? 0);
}

function pqrsf_json($arr, $code = 200) {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($arr, JSON_INVALID_UTF8_SUBSTITUTE);
  exit;
}

/* ---------------------------------------------------------------
 * Permisos
 * ------------------------------------------------------------- */

/* Areas que puede gestionar el usuario. Admin -> todas. Cliente -> ninguna. */
function pqrsf_areas_gestion($conn, $usuario_id, $rol_id) {
  if ($rol_id == PQRSF_ROL_CLIENTE) {
    return array();
  }
  if ($rol_id == PQRSF_ROL_ADMIN) {
    $r = pqrsf_rows($conn, "select codigo from pqrsf_areas where activo = 1");
  } else {
    $r = pqrsf_rows($conn, "select a.codigo from pqrsf_areas a
                            inner join pqrsf_areas_usuarios u on u.area = a.codigo
                            where a.activo = 1 and u.usuario_id = ?", array((int)$usuario_id));
  }
  return array_column($r, 'codigo');
}

/* ---------------------------------------------------------------
 * Adjuntos (PDF, o imagen que se convierte a PDF con TCPDF)
 * ------------------------------------------------------------- */

/*
 * Procesa un archivo subido ($_FILES[x]). Devuelve el nombre guardado o null si no se subio nada.
 * Lanza Exception con mensaje para el usuario si es invalido.
 */
function pqrsf_guardar_adjunto($file) {
  if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
    return null;
  }
  if ($file['error'] !== UPLOAD_ERR_OK) {
    $causas = array(
      UPLOAD_ERR_INI_SIZE => 'El archivo supera el límite del servidor (upload_max_filesize = ' . ini_get('upload_max_filesize') . ')',
      UPLOAD_ERR_FORM_SIZE => 'El archivo supera el tamaño permitido',
      UPLOAD_ERR_PARTIAL => 'El archivo se cargó de forma incompleta, intente de nuevo',
      UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene carpeta temporal para subir archivos (upload_tmp_dir)',
      UPLOAD_ERR_CANT_WRITE => 'El servidor no pudo escribir el archivo en disco',
      UPLOAD_ERR_EXTENSION => 'Una extensión de PHP bloqueó la carga del archivo'
    );
    error_log('PQRSF adjunto, código de error de carga: ' . $file['error']);
    throw new Exception($causas[$file['error']] ?? 'No fue posible cargar el archivo adjunto');
  }
  if ($file['size'] > PQRSF_MAX_BYTES) {
    throw new Exception('Cada adjunto debe pesar máximo 5 MB');
  }

  $finfo = new finfo(FILEINFO_MIME_TYPE);
  $mime = $finfo->file($file['tmp_name']);
  $dir = pqrsf_dir_uploads();
  $nombre = bin2hex(random_bytes(16)) . '.pdf';
  $destino = $dir . '/' . $nombre;

  if ($mime === 'application/pdf') {
    if (!move_uploaded_file($file['tmp_name'], $destino)) {
      throw new Exception('No fue posible guardar el adjunto');
    }
    return $nombre;
  }

  if (in_array($mime, array('image/png', 'image/jpeg'), true)) {
    // Imagen pegada con Ctrl+V -> se convierte a PDF
    $info = getimagesize($file['tmp_name']);
    if (!$info) {
      throw new Exception('La imagen adjunta no es válida');
    }
    require_once __DIR__ . '/../tcpdf/tcpdf.php';
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('Droguerías París');
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(10, 10, 10);
    $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();
    $maxW = 190;
    $maxH = 277;
    $ratio = min($maxW / $info[0], $maxH / $info[1]);
    $w = $info[0] * $ratio;
    $h = $info[1] * $ratio;
    $pdf->Image($file['tmp_name'], 10, 10, $w, $h, ($mime === 'image/png' ? 'PNG' : 'JPG'));
    $pdf->Output($destino, 'F');
    return $nombre;
  }

  throw new Exception('Solo se permiten archivos PDF (o imágenes pegadas, que se convierten a PDF)');
}

/* ---------------------------------------------------------------
 * Correo
 * ------------------------------------------------------------- */

function pqrsf_h($s) {
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/* Plantilla HTML con logo. $filas: arreglo etiqueta => valor */
function pqrsf_plantilla($titulo, $intro, $filas = array(), $mensaje = '') {
  $tabla = '';
  foreach ($filas as $k => $v) {
    $tabla .= '<tr><td style="padding:6px 10px;background:#f3f6fb;color:#555;font-weight:bold;width:35%;border-bottom:1px solid #e3e8f0">' . pqrsf_h($k) . '</td>'
      . '<td style="padding:6px 10px;border-bottom:1px solid #e3e8f0">' . pqrsf_h($v) . '</td></tr>';
  }
  $bloque = $mensaje !== ''
    ? '<div style="margin-top:16px;padding:12px 14px;background:#f8f9fa;border-left:4px solid #1c4e9d;white-space:pre-wrap">' . pqrsf_h($mensaje) . '</div>'
    : '';
  return '<!DOCTYPE html><html><body style="margin:0;background:#eef1f6;font-family:Arial,Helvetica,sans-serif;color:#222">'
    . '<div style="max-width:620px;margin:20px auto;background:#fff;border-radius:8px;overflow:hidden;border:1px solid #dde3ec">'
    . '<div style="padding:18px;text-align:center;border-bottom:3px solid #1c4e9d"><img src="' . PQRSF_LOGO_URL . '" alt="Droguerías París" style="max-height:70px"></div>'
    . '<div style="padding:22px">'
    . '<h2 style="margin:0 0 10px;color:#1c4e9d;font-size:19px">' . pqrsf_h($titulo) . '</h2>'
    . '<p style="margin:0 0 16px;line-height:1.5">' . $intro . '</p>'
    . '<table style="width:100%;border-collapse:collapse;font-size:14px">' . $tabla . '</table>'
    . $bloque
    . '</div>'
    . '<div style="padding:12px;text-align:center;font-size:12px;color:#888;background:#f7f8fa">Este es un mensaje automático, por favor no responda a este correo.</div>'
    . '</div></body></html>';
}

/*
 * Envia correo HTML. Usa PHPMailer (composer) con SMTP si esta disponible y configurado
 * en el .env (SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_FROM, SMTP_SECURE),
 * si no, usa mail() de PHP. Nunca lanza excepcion: un fallo de correo no debe
 * tumbar el registro de la PQRSF. Devuelve true/false.
 */
/* Lee una variable de configuracion: entorno del servidor o, si no esta, el archivo app/.env */
function pqrsf_env($clave, $defecto = null) {
  $v = getenv($clave);
  if ($v === false || $v === '') {
    $v = $_ENV[$clave] ?? $_SERVER[$clave] ?? null;
  }
  if ($v === null || $v === '') {
    static $env = null;
    if ($env === null) {
      $env = array();
      $f = __DIR__ . '/../.env';
      if (is_readable($f)) {
        foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
          if ($l[0] !== '#' && strpos($l, '=') !== false) {
            list($k, $val) = explode('=', $l, 2);
            $env[trim($k)] = trim($val, " \t\"'");
          }
        }
      }
    }
    $v = $env[$clave] ?? null;
  }
  return ($v === null || $v === '') ? $defecto : $v;
}

/* Motivo del ultimo fallo de envio (para mostrarlo al administrador y dejarlo en un log propio) */
function pqrsf_correo_error($nuevo = null) {
  static $e = '';
  if ($nuevo !== null) {
    $e = $nuevo;
    if ($nuevo !== '') {
      error_log('PQRSF correo: ' . $nuevo);
      @file_put_contents(pqrsf_dir_uploads() . '/correo.log', date('Y-m-d H:i:s') . ' ' . $nuevo . "\n", FILE_APPEND);
    }
  }
  return $e;
}

function pqrsf_enviar_correo($destinatarios, $asunto, $html) {
  pqrsf_correo_error('');
  $lista = array();
  foreach ((array)$destinatarios as $d) {
    foreach (preg_split('/[;,]+/', (string)$d) as $mail) {
      $mail = trim($mail);
      if ($mail !== '' && filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        $lista[strtolower($mail)] = $mail;
      }
    }
  }
  if (count($lista) == 0) {
    pqrsf_correo_error('Sin destinatarios válidos para "' . $asunto . '" (revise el correo del cliente o los correos/responsables del área)');
    return false;
  }
  $from = pqrsf_env('SMTP_FROM', 'no-reply@drogueriasparis.com');

  try {
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (file_exists($autoload)) {
      require_once $autoload;
    }
    if (class_exists('PHPMailer\\PHPMailer\\PHPMailer') && pqrsf_env('SMTP_HOST')) {
      $m = new PHPMailer\PHPMailer\PHPMailer(true);
      $m->isSMTP();
      $m->Host = pqrsf_env('SMTP_HOST');
      $m->Port = (int)pqrsf_env('SMTP_PORT', 587);
      $m->SMTPAuth = pqrsf_env('SMTP_USER') !== null;
      $m->Username = pqrsf_env('SMTP_USER', '');
      $m->Password = pqrsf_env('SMTP_PASS', '');
      $secure = pqrsf_env('SMTP_SECURE');
      if ($secure) {
        $m->SMTPSecure = $secure; // tls | ssl
      }
      $m->Timeout = 15;
      $m->CharSet = 'UTF-8';
      $m->setFrom($from, 'Droguerías París');
      foreach ($lista as $mail) {
        $m->addAddress($mail);
      }
      $m->isHTML(true);
      $m->Subject = $asunto;
      $m->Body = $html;
      $m->AltBody = trim(strip_tags($html));
      $m->send();
      return true;
    }

    $motivo = !class_exists('PHPMailer\\PHPMailer\\PHPMailer') ? 'PHPMailer no está instalado' : 'SMTP_HOST no está configurado en app/.env';
    $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: Droguerias Paris <$from>\r\n";
    $ok = mail(implode(',', $lista), '=?UTF-8?B?' . base64_encode($asunto) . '?=', $html, $headers);
    if (!$ok) {
      pqrsf_correo_error($motivo . '; mail() de PHP también falló');
    }
    return $ok;
  } catch (Throwable $e) {
    pqrsf_correo_error('Error SMTP: ' . $e->getMessage());
    return false;
  }
}

/* Correos de los responsables de un area (email del area + email de usuarios asignados) */
function pqrsf_correos_area($conn, $area) {
  $mails = array();
  $a = pqrsf_rows($conn, "select email_notificacion from pqrsf_areas where codigo = ?", array($area));
  if (count($a) > 0 && $a[0]['email_notificacion']) {
    $mails[] = $a[0]['email_notificacion'];
  }
  $u = pqrsf_rows($conn, "select us.email from pqrsf_areas_usuarios au
                          inner join usuarios us on us.id = au.usuario_id
                          where au.area = ? and us.estado = 1 and us.email is not null", array($area));
  foreach ($u as $r) {
    $mails[] = $r['email'];
  }
  return $mails;
}

function pqrsf_datos_correo($p) {
  $tipos = pqrsf_tipos();
  $nov = pqrsf_novedades();
  $est = pqrsf_estados();
  $filas = array(
    'Radicado' => $p['radicado'],
    'Tipo' => $tipos[$p['tipo']] ?? $p['tipo'],
    'Novedad' => $nov[$p['novedad']] ?? $p['novedad'],
    'Cliente' => $p['nit'] . ' - ' . $p['cliente_nombre'],
    'Asunto' => $p['asunto'],
    'Estado' => $est[$p['estado']] ?? $p['estado']
  );
  if (!empty($p['factura_numero'])) {
    $filas['Factura'] = $p['factura_tipo'] . ' ' . $p['factura_numero'];
  }
  return $filas;
}
