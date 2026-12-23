<?php
/**
 * Correo del sitio (solo webmaster): cómo está configurado y los últimos envíos
 * y fallos del formulario de contacto, de datos/registro/correo.log.
 * Un formulario que deja de enviar tiene que notarse sin entrar por FTP.
 */

declare(strict_types=1);

/** Últimas líneas del registro, la más reciente primero: [fecha, bien(bool), texto]. */
function mx_correo_registro(int $max = 100): array
{
    $archivo = MX_DATOS . '/registro/correo.log';
    if (!is_file($archivo)) {
        return [];
    }
    $tam = filesize($archivo);
    $f = fopen($archivo, 'rb');
    fseek($f, max(0, $tam - 65536));   // basta el final del archivo
    $lineas = explode("\n", (string)stream_get_contents($f));
    fclose($f);
    if ($tam > 65536) {
        array_shift($lineas);           // la primera puede venir cortada
    }
    $res = [];
    foreach (array_reverse($lineas) as $l) {
        if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] (.+)$/', $l, $m)) {
            $res[] = [$m[1], !str_starts_with($m[2], 'FALLO'), $m[2]];
            if (count($res) >= $max) {
                break;
            }
        }
    }
    return $res;
}

/** Cómo está configurado el envío, sin la clave: [modo, desviar_a, usuario]. */
function mx_correo_config(): array
{
    $archivo = MX_DATOS . '/correo.php';
    $cfg = is_file($archivo) ? (array)(require $archivo) : [];
    return [($cfg['modo'] ?? 'log') === 'smtp' ? 'smtp' : 'log', (string)($cfg['desviar_a'] ?? ''), (string)($cfg['usuario'] ?? '')];
}

function mx_pagina_correo(array $yo): never
{
    if ($yo['rol'] !== 'webmaster') {
        mx_vista('404', ['yo' => $yo], 'No encontrado', 404);
    }
    [$modo, $desvio, $usuario] = mx_correo_config();
    mx_vista('correo', ['yo' => $yo, 'modo' => $modo, 'desvio' => $desvio, 'usuario' => $usuario,
        'registro' => mx_correo_registro()], 'Correo del sitio');
}
