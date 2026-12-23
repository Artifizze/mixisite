<?php
/**
 * MixiSite: editor. Punto de entrada único.
 *
 * public_html/editor/index.php define MX_CUENTA (la carpeta de la cuenta) y
 * carga este archivo. Esta carpeta (mixisite/) es idéntica en todos los
 * sitios: nada propio de un sitio vive aquí.
 */

declare(strict_types=1);

const MX_VERSION = '0.6.0';
define('MX_EDITOR', __DIR__);
if (!defined('MX_CUENTA')) {
    http_response_code(500);
    exit('Falta MX_CUENTA en public_html/editor/index.php');
}
define('MX_DATOS', MX_CUENTA . '/datos');
defined('MX_PUBLICO') || define('MX_PUBLICO', MX_CUENTA . '/public_html');
// Carpeta del sitio dentro del dominio ('' en la raíz, '/pruebas/mi-sitio' en una subcarpeta),
// a partir de dónde está public_html/editor/index.php.
defined('MX_BASE') || define('MX_BASE', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/', 2)), '/'));
define('MX_URL', MX_BASE . '/editor/');

require MX_EDITOR . '/lib/archivos.php';
require MX_EDITOR . '/lib/usuarios.php';
require MX_EDITOR . '/lib/limite.php';
require MX_EDITOR . '/lib/sesion.php';

ini_set('display_errors', '0');
date_default_timezone_set('America/La_Paz');
set_exception_handler(function (Throwable $ex): void {
    error_log('[mixisite] ' . $ex);
    try { mx_anotar('editor.log', 'ERROR ' . $ex::class . ': ' . $ex->getMessage() . ' en ' . basename($ex->getFile()) . ':' . $ex->getLine()); } catch (Throwable) {}
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><p style="font:1rem system-ui;margin:3rem auto;max-width:30rem">'
       . 'Ocurrió un error y no se guardó nada. Vuelva a intentarlo; si se repite, avise a su webmaster.</p>';
});

// Cabeceras de todo el editor: no se muestra dentro de otra página, no se guarda en caché ni se indexa,
// y solo carga recursos propios.
// El editor solo por HTTPS (la clave y la sesión no deben viajar sin cifrar), salvo en la
// máquina local de desarrollo. No depende del .htaccess: las reglas de una carpeta
// reemplazan a las de la de arriba y es fácil perderlas.
if (!mx_es_https() && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    $host = preg_replace('/[^a-z0-9.:-]/i', '', $_SERVER['HTTP_HOST'] ?? '');
    header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? MX_URL), true, $_SERVER['REQUEST_METHOD'] === 'GET' ? 301 : 307);
    header('Cache-Control: no-store');
    exit;
}

header("Content-Security-Policy: default-src 'none'; style-src 'self'; font-src 'self'; script-src 'self'; connect-src 'self'; img-src 'self' data: blob:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

// ---------- ruta pedida ----------
$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (!str_starts_with($ruta, MX_URL)) {
    mx_redirigir('');
}
$ruta = trim(substr($ruta, strlen(MX_URL)), '/');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Recursos del editor (CSS, JS, la marca y su letra): salen de mixisite/recursos/, fuera de la web.
if (preg_match('~^recursos/([a-z0-9-]+\.(css|js|svg|woff2))$~', $ruta, $m)) {
    mx_recurso($m[1], $m[2]);
}

mx_sesion_iniciar();
if ($metodo === 'POST') {
    mx_exigir_csrf();
}

// ---------- instalar y recuperar, con la llave por FTP (lib/llave.php) ----------
// Mientras no haya usuarios, todo el editor lleva a la instalación.
if (!is_file(mx_archivo_usuarios())) {
    require MX_EDITOR . '/paginas/instalar.php';
    $ruta === 'instalar' ? mx_pagina_instalar($metodo) : mx_redirigir('instalar/');
}
if ($ruta === 'instalar') {
    mx_redirigir('');
}
if ($ruta === 'recuperar') {
    require MX_EDITOR . '/paginas/instalar.php';
    mx_pagina_recuperar($metodo);
}

// ---------- rutas sin sesión ----------
if ($ruta === 'entrar') {
    mx_pagina_entrar($metodo);
}
if ($ruta === 'salir' && $metodo === 'POST') {
    mx_salir();
    mx_redirigir('entrar/?salio=1');
}

// ---------- de aquí en adelante, con sesión ----------
$yo = mx_usuario_actual();
if ($yo === null) {
    mx_redirigir('entrar/' . ($ruta !== '' ? '?volver=' . rawurlencode($ruta) : ''));
}
if ($yo['cambiar_clave'] && $ruta !== 'clave') {
    mx_redirigir('clave/');
}

if (preg_match('~^usuarios(?:/([a-z0-9._-]{1,32}))?$~', $ruta, $m)) {
    require MX_EDITOR . '/paginas/usuarios.php';
    isset($m[1]) ? mx_pagina_usuario($yo, $m[1], $metodo) : mx_pagina_usuarios($yo, $metodo);
}

if ($ruta === 'correo') {
    require MX_EDITOR . '/paginas/correo.php';
    mx_pagina_correo($yo);
}
if (preg_match('~^historial(?:/([a-z0-9_]+)/([0-9]{8}-[0-9]{6}-[a-z0-9._-]+-[0-9a-f]{4,8}))?$~', $ruta, $m)) {
    require MX_EDITOR . '/paginas/historial.php';
    isset($m[1]) ? mx_pagina_cambio($yo, $m[1], $m[2], $metodo) : mx_pagina_historial($yo);
}
if ($ruta === 'subir' && $metodo === 'POST') {
    require MX_EDITOR . '/paginas/contenido.php';
    mx_pagina_subir($yo);
}
// {documento}/, {coleccion}/, {coleccion}/nuevo/, {coleccion}/{id}/ (los nombres los da el esquema)
if (preg_match('~^([a-z0-9_]+)(?:/([a-z0-9]+(?:-[a-z0-9]+)*))?$~', $ruta, $m)) {
    require MX_EDITOR . '/paginas/contenido.php';
    $sub = $m[2] ?? null;
    $def = mx_def_documento($m[1]) ?? mx_def_coleccion($m[1]);
    if ($def && !mx_puede($yo, $def)) {
        mx_anotar('accesos.log', "DENEGADO {$yo['usuario']} ({$yo['rol']}) en " . ($_SERVER['REQUEST_URI'] ?? ''));
        mx_vista('404', ['yo' => $yo], 'No encontrado', 404);
    }
    if ($sub === null && mx_def_documento($m[1])) {
        mx_pagina_documento($yo, $m[1], $metodo);
    }
    if (mx_def_coleccion($m[1])) {
        match ($sub) {
            null    => mx_pagina_coleccion($yo, $m[1], $metodo),
            'nuevo' => mx_pagina_elemento($yo, $m[1], null, $metodo),
            default => mx_pagina_elemento($yo, $m[1], $sub, $metodo),
        };
    }
}

match ($ruta) {
    ''      => mx_vista('panel', ['yo' => $yo, 'esquema' => mx_json_leer(MX_DATOS . '/esquema.json')], 'Inicio'),
    'clave' => mx_pagina_clave($yo, $metodo),
    default => mx_vista('404', ['yo' => $yo], 'No encontrado', 404),
};

// ---------- páginas ----------
function mx_pagina_entrar(string $metodo): never
{
    if (mx_usuario_actual()) {
        mx_redirigir('');
    }
    $error = null;
    $usuario = '';
    if ($metodo === 'POST') {
        $usuario = (string)($_POST['usuario'] ?? '');
        $r = mx_entrar($usuario, (string)($_POST['clave'] ?? ''));
        if (is_array($r)) {
            $volver = (string)($_GET['volver'] ?? '');
            mx_redirigir(preg_match('~^[a-z0-9/-]{1,80}$~', $volver) ? $volver . '/' : '');
        }
        $error = $r;
    }
    mx_vista('entrar', ['error' => $error, 'usuario' => $usuario, 'salio' => isset($_GET['salio'])], 'Entrar', $error ? 422 : 200);
}

function mx_pagina_clave(array $yo, string $metodo): never
{
    $error = null;
    if ($metodo === 'POST') {
        $actual = (string)($_POST['actual'] ?? '');
        $nueva  = (string)($_POST['nueva'] ?? '');
        if (!password_verify($actual, $yo['clave'])) {
            $error = 'La clave actual no es correcta.';
        } elseif ($nueva !== (string)($_POST['repetir'] ?? '')) {
            $error = 'Las dos claves nuevas no coinciden.';
        } elseif (hash_equals($actual, $nueva)) {
            $error = 'La clave nueva tiene que ser distinta de la actual.';
        } else {
            $error = mx_error_clave($nueva, $yo['usuario']);
        }
        if ($error === null) {
            mx_usuarios_actualizar(function (array $lista) use ($yo, $nueva): array {
                $lista[$yo['usuario']]['clave'] = mx_hash($nueva);
                $lista[$yo['usuario']]['cambiar_clave'] = false;
                $lista[$yo['usuario']]['clave_cambiada'] = date('c');
                return $lista;
            });
            mx_abrir_sesion(mx_usuario($yo['usuario']));   // las demás sesiones de este usuario quedan cerradas
            mx_anotar('accesos.log', "CLAVE cambiada por {$yo['usuario']}");
            mx_redirigir('?clave=1');
        }
    }
    mx_vista('clave', ['yo' => $yo, 'error' => $error, 'obligatoria' => (bool)$yo['cambiar_clave']], 'Cambiar mi clave', $error ? 422 : 200);
}

// ---------- utilidades ----------
function mx_vista(string $vista, array $vars, string $titulo, int $codigo = 200): never
{
    http_response_code($codigo);
    header('Content-Type: text/html; charset=utf-8');
    extract($vars, EXTR_SKIP);
    $sitio = mx_json_leer(MX_DATOS . '/contenido/sitio.json', ['nombre' => 'Sitio']);
    require MX_EDITOR . '/vistas/base-inicio.php';
    require MX_EDITOR . "/vistas/$vista.php";
    require MX_EDITOR . '/vistas/base-fin.php';
    exit;
}

function mx_redirigir(string $destino): never
{
    header('Location: ' . MX_URL . $destino, true, 303);
    exit;
}

function mx_recurso(string $archivo, string $tipo): never
{
    $ruta = MX_EDITOR . "/recursos/$archivo";
    if (!is_file($ruta)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . ['css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8',
        'svg' => 'image/svg+xml', 'woff2' => 'font/woff2'][$tipo]);
    // Las fuentes no cambian nunca; lo demás lleva ?v=versión en la dirección.
    header('Cache-Control: public, max-age=' . ($tipo === 'woff2' ? 31536000 : 86400));
    readfile($ruta);
    exit;
}

function mx_e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function mx_url(string $ruta = ''): string
{
    return mx_e(MX_URL . $ruta);
}

/** Dirección pública de algo del sitio (una página, una foto de medios/), sin escapar. */
function mx_sitio(string $ruta = ''): string
{
    return MX_BASE . '/' . ltrim($ruta, '/');
}
