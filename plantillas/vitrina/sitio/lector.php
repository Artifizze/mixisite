<?php
/**
 * MixiSite: lector de contenido para el sitio público.
 *
 * Se copia tal cual dentro de cada sitio (cuenta/sitio/lector.php). No depende
 * del editor: si la carpeta mixisite/ desaparece, el sitio sigue funcionando.
 *
 * Requiere la constante MX_DATOS (ruta absoluta a cuenta/datos).
 */

declare(strict_types=1);

/** Escapa para HTML. Todo lo que sale del contenido pasa por aquí. */
function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/*
 * Carpeta del sitio dentro del dominio: '' si está en la raíz (ejemplo.com/),
 * '/pruebas/mi-sitio' si está en una subcarpeta. Sale de dónde está
 * index.php; todas las direcciones del sitio se arman con base().
 */
defined('MX_BASE') || define('MX_BASE', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'));

/** Prefijo de las direcciones del sitio, ya escapado: href="<?= base() ?>/productos/" */
function base(): string
{
    return e(MX_BASE);
}

/** Lee un archivo de contenido una sola vez por visita. */
function mx_leer(string $nombre): array
{
    static $cache = [];
    if (!isset($cache[$nombre])) {
        if (!preg_match('/^[a-z0-9_-]+$/', $nombre)) {
            throw new InvalidArgumentException("Nombre de contenido inválido: $nombre");
        }
        $archivo = MX_DATOS . "/contenido/$nombre.json";
        $texto = @file_get_contents($archivo);
        if ($texto === false) {
            throw new RuntimeException("Falta el contenido: $nombre.json");
        }
        $cache[$nombre] = json_decode($texto, true, 64, JSON_THROW_ON_ERROR);
    }
    return $cache[$nombre];
}

/** Página fija o datos globales: sitio, inicio, nosotros… */
function mx_documento(string $nombre): array
{
    return mx_leer($nombre);
}

/**
 * Elementos publicados de una colección, en su orden, indexados por id.
 * @return array<string, array>
 */
function mx_coleccion(string $nombre): array
{
    $res = [];
    foreach (mx_leer($nombre)['elementos'] as $el) {
        if (!empty($el['publicado'])) {
            $res[$el['id']] = $el;
        }
    }
    return $res;
}

/** Un elemento publicado, o null si no existe o está despublicado. */
function mx_elemento(string $coleccion, string $id): ?array
{
    return mx_coleccion($coleccion)[$id] ?? null;
}

/** Texto con párrafos (separados por una línea en blanco) → <p>…</p>, escapado. */
function mx_parrafos(?string $texto, string $clase = ''): string
{
    $html = '';
    $attr = $clase !== '' ? ' class="' . e($clase) . '"' : '';
    foreach (preg_split('/\n\s*\n/', trim((string)$texto)) as $p) {
        if ($p !== '') {
            $html .= "<p$attr>" . nl2br(e($p), false) . "</p>\n";
        }
    }
    return $html;
}

/** Ruta de una imagen del contenido; con $mini, la miniatura de 600 px. */
function mx_img(?array $imagen, bool $mini = false): string
{
    $ruta = (string)($imagen['ruta'] ?? '');
    if ($ruta === '') {
        return '';
    }
    return MX_BASE . '/' . ($mini ? preg_replace('/\.webp$/', '-m.webp', $ruta) : $ruta);
}

/** Etiqueta <img> completa y escapada, o nada si no hay imagen. */
function mx_etiqueta_img(?array $imagen, bool $mini = false, string $clase = '', bool $diferida = true): string
{
    $src = mx_img($imagen, $mini);
    if ($src === '') {
        return '';
    }
    return '<img src="' . e($src) . '" alt="' . e($imagen['alt'] ?? '') . '"'
        . ($clase !== '' ? ' class="' . e($clase) . '"' : '')
        . ($diferida ? ' loading="lazy"' : '') . ' decoding="async">';
}

/** Identificador de YouTube de un enlace (watch, youtu.be o shorts), o ''. */
function mx_youtube(?string $url): string
{
    return preg_match('~(?:v=|youtu\.be/|shorts/)([\w-]{6,})~', (string)$url, $m) ? $m[1] : '';
}
