<?php
/**
 * Plantilla Oficio de MixiSite: arranque y enrutador.
 *
 * Un sitio de una sola página para un autónomo o un negocio chico. Cada
 * sección es un documento del editor; si una sección queda vacía, no se
 * muestra.
 *
 * public_html/index.php solo carga este archivo. Todo el código vive aquí,
 * fuera de la web.
 *
 * Direcciones:
 *   /             la página (GET) y el formulario de contacto (POST)
 *   /robots.txt   /sitemap.xml
 *   lo demás      404
 */

declare(strict_types=1);

define('MX_DATOS', dirname(__DIR__) . '/datos');
define('MX_SITIO', __DIR__);

require MX_SITIO . '/lector.php';

ini_set('display_errors', '0');
date_default_timezone_set('America/La_Paz');
set_exception_handler(function (Throwable $ex): void {
    error_log('[oficio] ' . $ex);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><meta charset="utf-8"><title>Sitio en mantenimiento</title>'
       . '<p style="font:1.1rem system-ui;margin:3rem auto;max-width:32rem">'
       . 'El sitio tiene un problema momentáneo. Por favor, vuelve a intentarlo en unos minutos.</p>';
});

// ---------- dirección pedida ----------
$ruta = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (MX_BASE !== '') {   // el sitio está en una subcarpeta: las rutas de abajo son relativas a ella
    $ruta = $ruta === MX_BASE ? '/' : (str_starts_with($ruta, MX_BASE . '/') ? substr($ruta, strlen(MX_BASE)) : $ruta);
}

match ($ruta) {
    '/'           => pagina(),
    '/robots.txt' => robots(),
    '/sitemap.xml' => mapa_del_sitio(),
    default       => no_encontrado(),
};

// ---------- páginas ----------
function pagina(): never
{
    require MX_SITIO . '/formulario.php';
    $c = [];
    foreach (['sitio', 'portada', 'servicios', 'sobre', 'trabajos', 'opiniones', 'preguntas', 'contacto'] as $d) {
        $c[$d] = mx_documento($d);
    }
    $f = !empty($c['contacto']['formulario']) ? formulario_contacto() : null;   // procesa el envío si lo hay
    vista('pagina', ['c' => $c, 'f' => $f]);
}

function no_encontrado(): never
{
    vista('404', [], 404);
}

/**
 * robots.txt. Una publicación de prueba lo pide con MX_NOINDEX en su .htaccess
 * (SetEnv): entonces se aleja a los buscadores de todo el sitio.
 */
function robots(): never
{
    header('Content-Type: text/plain; charset=utf-8');
    echo no_indexar()
        ? "User-agent: *\nDisallow: /\n"
        : "User-agent: *\nDisallow: " . MX_BASE . "/editor/\n\nSitemap: " . url_absoluta('/sitemap.xml') . "\n";
    exit;
}

function mapa_del_sitio(): never
{
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
       . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
       . '  <url><loc>' . e(url_absoluta('/')) . "</loc></url>\n</urlset>\n";
    exit;
}

// ---------- utilidades ----------
/** Arma la página con una plantilla. Siempre lleva los datos del negocio en $sitio. */
function vista(string $plantilla, array $vars = [], int $codigo = 200): never
{
    $sitio = $vars['c']['sitio'] ?? mx_documento('sitio');
    extract($vars, EXTR_SKIP);
    http_response_code($codigo);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    require MX_SITIO . "/plantillas/$plantilla.php";
    exit;
}

function redirigir(string $a, int $codigo = 302): never
{
    header('Location: ' . (str_starts_with($a, '/') ? MX_BASE : '') . $a, true, $codigo);
    exit;
}

function no_indexar(): bool
{
    return (getenv('MX_NOINDEX') ?: ($_SERVER['MX_NOINDEX'] ?? $_SERVER['REDIRECT_MX_NOINDEX'] ?? '')) !== '';
}

/** Dirección completa (con https y dominio) de una ruta del sitio. */
function url_absoluta(string $ruta): string
{
    $host = preg_replace('/[^a-z0-9.:-]/i', '', $_SERVER['HTTP_HOST'] ?? '');
    $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) ? 'https' : 'http';
    return "$esquema://$host" . MX_BASE . $ruta;
}

/**
 * Enlace de WhatsApp a partir de un número escrito libremente. Un número de
 * 8 cifras se toma como boliviano (591); con otro país, escribirlo con su
 * código, por ejemplo +54 9 11 1234 5678.
 */
function enlace_whatsapp(string $numero, string $mensaje = ''): string
{
    $n = preg_replace('/\D/', '', $numero);
    if (strlen($n) === 8) {
        $n = '591' . $n;
    }
    return "https://wa.me/$n" . ($mensaje !== '' ? '?text=' . rawurlencode($mensaje) : '');
}

/** Enlace tel: a partir de un número escrito libremente. */
function enlace_telefono(string $numero): string
{
    return 'tel:' . preg_replace('/[^0-9+]/', '', $numero);
}

/** ¿Tiene algo para mostrar? Un texto, una lista o una foto. */
function hay(mixed ...$valores): bool
{
    foreach ($valores as $v) {
        if ($v !== null && $v !== '' && $v !== [] && $v !== false && !(is_array($v) && ($v['ruta'] ?? null) === '')) {
            return true;
        }
    }
    return false;
}
