<?php
/**
 * Plantilla Vitrina de MixiSite: arranque y enrutador.
 *
 * Un catálogo de productos por categorías, para un comercio sin tienda en
 * línea: cada producto tiene su ficha y su botón de consulta por WhatsApp.
 *
 * public_html/index.php solo carga este archivo. Todo el código vive aquí,
 * fuera de la web.
 *
 * Direcciones:
 *   /                      inicio
 *   /catalogo/             todas las categorías; ?q= busca
 *   /catalogo/{categoría}/ los productos de una categoría
 *   /productos/{id}/       la ficha de un producto (/productos/ lleva al catálogo)
 *   /nosotros/             quiénes somos (404 si está vacía)
 *   /contacto/             contacto y formulario; ?producto={id} prepara la consulta
 *   /robots.txt   /sitemap.xml
 */

declare(strict_types=1);

define('MX_DATOS', dirname(__DIR__) . '/datos');
define('MX_SITIO', __DIR__);

require MX_SITIO . '/lector.php';

ini_set('display_errors', '0');
date_default_timezone_set('America/La_Paz');
set_exception_handler(function (Throwable $ex): void {
    error_log('[vitrina] ' . $ex);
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

// Para los buscadores (sin barra final: son archivos).
if ($ruta === '/robots.txt') {
    robots();
}
if ($ruta === '/sitemap.xml') {
    mapa_del_sitio();
}

// Forma única de cada dirección: con barra final.
if (!str_ends_with($ruta, '/')) {
    redirigir($ruta . '/' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), 301);
}
$partes = array_values(array_filter(explode('/', $ruta), 'strlen'));
foreach ($partes as $p) {
    if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $p)) {
        no_encontrado();
    }
}

match (true) {
    $partes === []                                     => inicio(),
    $partes === ['catalogo']                           => catalogo(),
    count($partes) === 2 && $partes[0] === 'catalogo'  => categoria($partes[1]),
    $partes === ['productos']                          => redirigir('/catalogo/', 301),
    count($partes) === 2 && $partes[0] === 'productos' => producto($partes[1]),
    $partes === ['nosotros']                           => nosotros(),
    $partes === ['contacto']                           => contacto(),
    default                                            => no_encontrado(),
};

// ---------- páginas ----------
function inicio(): never
{
    $productos = productos();
    vista('inicio', [
        'inicio'     => mx_documento('inicio'),
        'categorias' => categorias_con_productos($productos),
        'destacados' => array_filter($productos, fn($p) => !empty($p['destacado'])),
    ]);
}

function catalogo(): never
{
    $cat = mx_documento('catalogo');
    $productos = productos();
    $q = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 60));
    $encontrados = $q === '' ? null : buscar($productos, $q);
    vista('catalogo', [
        'catalogo'    => $cat,
        'categorias'  => categorias_con_productos($productos),
        'productos'   => $productos,
        'q'           => $q,
        'encontrados' => $encontrados,
        'titulo'      => $q !== '' ? "Buscar «{$q}»" : ($cat['titulo'] ?: 'Catálogo'),
        'descripcion' => mx_resumen($cat['texto'] ?? ''),
        'noindex'     => $q !== '',   // los resultados de búsqueda no se indexan
    ]);
}

function categoria(string $id): never
{
    $c = mx_elemento('categorias', $id) ?? no_encontrado();
    $productos = array_filter(productos(), fn($p) => $p['categoria'] === $id);
    vista('categoria', [
        'categoria'   => $c,
        'categorias'  => categorias_con_productos(productos()),
        'productos'   => $productos,
        'titulo'      => $c['nombre'],
        'descripcion' => mx_resumen($c['texto'] ?? '') ?: $c['nombre'] . ': ' . count($productos) . ' productos.',
        'imagen'      => $c['imagen'] ?? null,
    ]);
}

function producto(string $id): never
{
    $p = productos()[$id] ?? no_encontrado();
    $c = mx_elemento('categorias', $p['categoria']);
    $relacionados = array_slice(array_filter(productos(), fn($o) => $o['categoria'] === $p['categoria'] && $o['id'] !== $id), 0, 4, true);
    vista('producto', [
        'p'            => $p,
        'categoria'    => $c,
        'relacionados' => $relacionados,
        'catalogo'     => mx_documento('catalogo'),
        'titulo'       => $p['nombre'],
        'descripcion'  => mx_resumen(($p['frase'] ?? '') ?: ($p['descripcion'] ?? '')),
        'imagen'       => $p['imagenes'][0] ?? null,
    ]);
}

function nosotros(): never
{
    $n = mx_documento('nosotros');
    hay($n['texto'] ?? '') || no_encontrado();
    vista('nosotros', ['n' => $n, 'titulo' => $n['titulo'] ?: 'Nosotros', 'descripcion' => mx_resumen($n['texto']), 'imagen' => $n['imagen'] ?? null]);
}

function contacto(): never
{
    require MX_SITIO . '/formulario.php';
    $co = mx_documento('contacto');
    // Desde un producto sin WhatsApp: el mensaje ya dice por cuál pregunta.
    $sobre = productos()[(string)($_GET['producto'] ?? '')] ?? null;
    $f = !empty($co['formulario']) ? formulario_contacto($sobre ? "Hola, quiero consultar por «{$sobre['nombre']}»." : '') : null;
    vista('contacto', ['co' => $co, 'f' => $f, 'titulo' => $co['titulo'] ?: 'Contacto']);
}

function no_encontrado(): never
{
    vista('404', ['titulo' => 'Página no encontrada', 'noindex' => true], 404);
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

/** sitemap.xml: todas las páginas públicas, con las categorías y los productos publicados. */
function mapa_del_sitio(): never
{
    $productos = productos();
    $rutas = ['/', '/catalogo/'];
    foreach (categorias_con_productos($productos) as $id => $_) {
        $rutas[] = "/catalogo/$id/";
    }
    foreach ($productos as $id => $_) {
        $rutas[] = "/productos/$id/";
    }
    if (hay(mx_documento('nosotros')['texto'] ?? '')) {
        $rutas[] = '/nosotros/';
    }
    $rutas[] = '/contacto/';
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
       . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($rutas as $r) {
        echo '  <url><loc>' . e(url_absoluta($r)) . "</loc></url>\n";
    }
    echo "</urlset>\n";
    exit;
}

// ---------- catálogo ----------
/**
 * Productos publicados cuya categoría también está publicada, en el orden del
 * editor. Un producto de una categoría despublicada no aparece en ningún lado.
 * @return array<string, array>
 */
function productos(): array
{
    static $res = null;
    if ($res === null) {
        $cats = mx_coleccion('categorias');
        $res = array_filter(mx_coleccion('productos'), fn($p) => isset($cats[$p['categoria'] ?? '']));
    }
    return $res;
}

/**
 * Categorías publicadas que tienen al menos un producto, con su cantidad en
 * 'cantidad' y su primer producto en 'primero' (para la foto si no tiene).
 */
function categorias_con_productos(array $productos): array
{
    $res = [];
    foreach (mx_coleccion('categorias') as $id => $c) {
        $suyos = array_filter($productos, fn($p) => $p['categoria'] === $id);
        if ($suyos) {
            $res[$id] = $c + ['cantidad' => count($suyos), 'primero' => reset($suyos)];
        }
    }
    return $res;
}

/** Productos que contienen todas las palabras buscadas, sin importar tildes ni mayúsculas. */
function buscar(array $productos, string $q): array
{
    $cats = mx_coleccion('categorias');
    $palabras = array_filter(preg_split('/\s+/', sin_tildes($q)), fn($w) => mb_strlen($w) >= 2);
    if (!$palabras) {
        return [];
    }
    return array_filter($productos, function ($p) use ($palabras, $cats) {
        $texto = sin_tildes(implode(' ', [$p['nombre'], $p['frase'] ?? '', $p['descripcion'] ?? '', $cats[$p['categoria']]['nombre'] ?? '',
            implode(' ', array_column($p['ficha'] ?? [], 'valor'))]));
        foreach ($palabras as $w) {
            if (!str_contains($texto, $w)) {
                return false;
            }
        }
        return true;
    });
}

function sin_tildes(string $t): string
{
    return strtr(mb_strtolower($t), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
}

/** Mensaje de WhatsApp para consultar por un producto, con su dirección. */
function consulta_whatsapp(array $p): string
{
    return enlace_whatsapp(mx_documento('sitio')['whatsapp'] ?? '',
        "Hola, quiero consultar por «{$p['nombre']}»: " . url_absoluta("/productos/{$p['id']}/"));
}

// ---------- utilidades ----------
/**
 * Arma la página con una plantilla. Siempre lleva los datos del negocio en
 * $sitio. $vars puede traer titulo, descripcion, imagen y noindex para la cabecera.
 */
function vista(string $plantilla, array $vars = [], int $codigo = 200): never
{
    $sitio = mx_documento('sitio');
    $vars += ['titulo' => '', 'descripcion' => '', 'imagen' => null, 'noindex' => false];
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

/** Texto en una línea y de largo para la descripción de los buscadores. */
function mx_resumen(?string $texto): string
{
    return mb_strimwidth(trim(preg_replace('/\s+/', ' ', (string)$texto)), 0, 158, '…');
}

/**
 * Enlace de WhatsApp a partir de un número escrito libremente. Un número de
 * 8 cifras se toma como boliviano (591); con otro país, escribirlo con su
 * código, por ejemplo +54 9 11 1234 5678.
 */
function enlace_whatsapp(string $numero, string $mensaje = ''): string
{
    $n = preg_replace('/\D/', '', $numero);
    if ($n === '') {
        return '';
    }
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
