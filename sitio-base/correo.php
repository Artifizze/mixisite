<?php
/**
 * MixiSite: envío de correo del sitio público (formulario de contacto).
 *
 * PHPMailer por SMTP con una casilla de servicio (la del hospedaje, Gmail,
 * Zoho…; ver datos/correo.ejemplo.php). Hay dos modos:
 *   'smtp' → envío real;
 *   'log'  → escribe en datos/registro/correo-prueba.log, sin mandar nada.
 *
 * Regla de remitente:
 *   From:     la casilla de servicio, que es la que se autentica en el SMTP;
 *   Reply-To: quien escribió en el formulario, para que "Responder" le llegue.
 *
 * La configuración (con la clave) vive en datos/correo.php, fuera de la web.
 * Con 'desviar_a' (publicación de prueba) todo va a esa casilla y no al cliente.
 *
 * Todo envío y todo fallo queda en datos/registro/correo.log: un formulario que no envía
 * tiene que notarse (en un WordPress con el formulario roto pueden pasar meses sin
 * que nadie lo vea).
 */

declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

/** Lanza RuntimeException si no se pudo enviar (el detalle va al registro, no al visitante). */
function mx_enviar_correo(string $para, string $asunto, string $cuerpo, ?string $responder_a = null): void
{
    $cfg = mx_config_correo();
    $asunto = mx_una_linea($asunto);
    // Publicación de prueba: todo va a la casilla del webmaster (desviar_a), nunca al cliente.
    if ($cfg['desviar_a'] !== '') {
        $cuerpo = "[Prueba: este mensaje iba dirigido a $para]\n\n" . $cuerpo;
        $asunto = "[Prueba] $asunto";
        $para = $cfg['desviar_a'];
    }

    if ($cfg['modo'] === 'log') {
        mx_registrar('correo-prueba.log', sprintf("Para: %s | Responder a: %s | Asunto: %s\n%s\n%s\n",
            $para, $responder_a ?? '-', $asunto, str_repeat('-', 60), $cuerpo));
        return;
    }

    $m = new PHPMailer(true);
    try {
        $m->isSMTP();
        $m->Host       = $cfg['servidor'];
        $m->Port       = (int)$cfg['puerto'];
        $m->SMTPAuth   = true;
        $m->Username   = $cfg['usuario'];
        $m->Password   = $cfg['clave'];
        $m->SMTPSecure = $cfg['cifrado'];
        $m->Timeout    = 15;
        $m->CharSet    = 'UTF-8';
        $m->setFrom($cfg['remitente'], $cfg['nombre_remitente']);
        $m->addAddress($para);
        if ($responder_a) {
            $m->addReplyTo($responder_a);
        }
        $m->Subject = $asunto;
        $m->isHTML(false);
        $m->Body = $cuerpo;
        $m->send();
        mx_registrar('correo.log', "enviado a $para: $asunto\n");
    } catch (PHPMailerException $ex) {
        mx_registrar('correo.log', "FALLO al enviar a $para: {$m->ErrorInfo}\n");
        throw new RuntimeException('No se pudo enviar el correo.', 0, $ex);
    }
}

function mx_config_correo(): array
{
    $archivo = MX_DATOS . '/correo.php';
    $cfg = is_file($archivo) ? require $archivo : ['modo' => 'log'];
    $cfg += ['modo' => 'log', 'servidor' => '', 'puerto' => 587, 'cifrado' => 'tls',
             'usuario' => '', 'clave' => '', 'remitente' => '',
             'nombre_remitente' => 'Sitio web', 'desviar_a' => ''];
    if ($cfg['remitente'] === '') {
        $cfg['remitente'] = $cfg['usuario'];   // lo normal: se envía desde la misma casilla que se autentica
    }
    if (!in_array($cfg['modo'], ['smtp', 'log'], true)) {
        throw new RuntimeException('datos/correo.php: modo debe ser smtp o log.');
    }
    return $cfg;
}

/** Quita saltos de línea: impide inyectar cabeceras de correo desde el formulario. */
function mx_una_linea(string $s): string
{
    return trim(preg_replace('/[\r\n\t]+/', ' ', $s));
}

function mx_registrar(string $archivo, string $texto): void
{
    $dir = MX_DATOS . '/registro';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    @file_put_contents("$dir/$archivo", '[' . date('Y-m-d H:i:s') . "] $texto\n", FILE_APPEND | LOCK_EX);
}
