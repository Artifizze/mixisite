<?php
/**
 * Formulario de contacto de la plantilla Vitrina (página /contacto/).
 *
 * Lo envía el sitio (no el editor). Destinatario: sitio.json →
 * destinatario_formulario. Remitente y servidor de correo: datos/correo.php
 * (ver correo.php). Responder a: quien escribió, si dejó su correo.
 *
 * Contra robots, sin captcha: un campo trampa invisible y un tiempo mínimo
 * entre que se abre la página y se envía.
 */

declare(strict_types=1);

/**
 * @param string $mensaje texto con que empieza el mensaje (la consulta por un producto)
 * @return array{valores: array, errores: array, enviado: bool, fallo: bool}
 */
function formulario_contacto(string $mensaje = ''): array
{
    $v = ['nombre' => '', 'correo' => '', 'telefono' => '', 'mensaje' => $mensaje];
    $f = ['valores' => $v, 'errores' => [], 'enviado' => isset($_GET['enviado']), 'fallo' => false];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return $f;
    }

    foreach ($v as $k => $_) {
        $f['valores'][$k] = trim((string)($_POST[$k] ?? ''));
    }
    $x = $f['valores'];
    $err = &$f['errores'];

    // Robots: campo trampa lleno o envío en menos de 3 segundos → se finge éxito y no se envía nada.
    $abierto = (int)($_POST['t'] ?? 0);
    if (($_POST['web'] ?? '') !== '' || $abierto === 0 || time() - $abierto < 3) {
        redirigir('/contacto/?enviado=1', 303);
    }

    if ($x['nombre'] === '' || mb_strlen($x['nombre']) > 100) {
        $err['nombre'] = 'Escribe tu nombre.';
    }
    if ($x['correo'] !== '' && (!filter_var($x['correo'], FILTER_VALIDATE_EMAIL) || mb_strlen($x['correo']) > 150)) {
        $err['correo'] = 'Revisa tu correo.';
    }
    if (mb_strlen($x['telefono']) > 30 || preg_match('/[^0-9 +()\-]/', $x['telefono'])) {
        $err['telefono'] = 'Revisa el teléfono.';
    }
    if ($x['correo'] === '' && $x['telefono'] === '' && !isset($err['correo'], $err['telefono'])) {
        $err['correo'] = 'Déjanos un correo o un teléfono para responderte.';
    }
    if ($x['mensaje'] === '') {
        $err['mensaje'] = 'Cuéntanos en qué te podemos ayudar.';
    } elseif (mb_strlen($x['mensaje']) > 5000) {
        $err['mensaje'] = 'El mensaje es demasiado largo.';
    }
    if ($err) {
        return $f;
    }

    require_once MX_SITIO . '/correo.php';
    $sitio = mx_documento('sitio');
    $cuerpo = "Mensaje recibido desde el formulario de {$sitio['nombre']}:\n\n"
            . "Nombre:   {$x['nombre']}\n"
            . "Correo:   " . ($x['correo'] ?: '-') . "\n"
            . "Teléfono: " . ($x['telefono'] ?: '-') . "\n\n"
            . $x['mensaje'] . "\n\n"
            . ($x['correo'] !== ''
                ? "--\nPara responder, usa «Responder»: la respuesta le llegará a {$x['correo']}.\n"
                : "--\nNo dejó correo: responde por teléfono.\n");
    try {
        mx_enviar_correo($sitio['destinatario_formulario'], 'Mensaje de ' . mx_una_linea($x['nombre']),
            $cuerpo, $x['correo'] !== '' ? mx_una_linea($x['correo']) : null);
    } catch (RuntimeException) {
        $f['fallo'] = true;   // el detalle ya quedó en datos/registro/correo.log
        return $f;
    }
    redirigir('/contacto/?enviado=1', 303);
}
