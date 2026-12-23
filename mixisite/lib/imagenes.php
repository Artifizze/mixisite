<?php
/**
 * MixiSite: procesamiento de imágenes.
 *
 * Toda foto que entra al sitio pasa por aquí, la suba el editor o un script
 * de migración. Se vuelve a codificar desde cero con GD: así se descarta lo
 * que viniera escondido en el archivo y se borran los metadatos (incluida la
 * ubicación GPS).
 *
 * Resultado: {destino}.webp (máximo 2000 px de lado) y {destino}-m.webp
 * (miniatura de 600 px, para los listados).
 */

declare(strict_types=1);

const MX_IMG_FORMATOS  = ['image/jpeg', 'image/png', 'image/webp'];
const MX_IMG_PESO_MAX  = 10 * 1024 * 1024;   // 10 MB
const MX_IMG_PIXELES   = 25_000_000;         // 25 megapíxeles: evita agotar la memoria del hospedaje
const MX_IMG_LADO      = 2000;
const MX_IMG_LADO_MINI = 600;
const MX_IMG_CALIDAD   = 82;

final class MxErrorImagen extends RuntimeException {}

/**
 * @param string $origen  archivo temporal subido (o descargado)
 * @param string $destino ruta absoluta SIN extensión, p. ej. …/medios/productos/voluson-a3f9
 * @param int $max_pixeles límite de tamaño. En el editor rige el valor por omisión
 *        (el navegador reduce la foto antes de subirla); los scripts de migración,
 *        que corren sin límite de memoria, pueden pasar uno mayor.
 * @return array{ancho:int, alto:int}
 */
function mx_procesar_imagen(string $origen, string $destino, int $max_pixeles = MX_IMG_PIXELES): array
{
    if (!is_file($origen) || filesize($origen) === 0) {
        throw new MxErrorImagen('El archivo llegó vacío.');
    }
    if (filesize($origen) > MX_IMG_PESO_MAX) {
        throw new MxErrorImagen('La foto pesa más de 10 MB.');
    }
    // El tipo se decide por el contenido, nunca por la extensión ni por lo que diga el navegador.
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($origen);
    if (!in_array($tipo, MX_IMG_FORMATOS, true)) {
        throw new MxErrorImagen('Solo se aceptan fotos JPG, PNG o WebP.');
    }
    $info = @getimagesize($origen);
    if ($info === false || $info[0] < 1 || $info[1] < 1) {
        throw new MxErrorImagen('El archivo no es una imagen válida.');
    }
    if ($info[0] * $info[1] > $max_pixeles) {
        throw new MxErrorImagen(sprintf('La foto es demasiado grande (más de %d megapíxeles).', $max_pixeles / 1e6));
    }

    $img = match ($tipo) {
        'image/jpeg' => @imagecreatefromjpeg($origen),
        'image/png'  => @imagecreatefrompng($origen),
        'image/webp' => @imagecreatefromwebp($origen),
    };
    if (!$img) {
        throw new MxErrorImagen('No se pudo leer la foto; puede estar dañada.');
    }
    if (!imageistruecolor($img)) {
        imagepalettetotruecolor($img);
    }
    if ($tipo === 'image/jpeg') {
        $img = mx_enderezar($img, $origen);
    }

    $grande = mx_reducir($img, MX_IMG_LADO);
    mx_guardar_webp($grande, $destino . '.webp');
    $res = ['ancho' => imagesx($grande), 'alto' => imagesy($grande)];

    $mini = mx_reducir($grande, MX_IMG_LADO_MINI);
    mx_guardar_webp($mini, $destino . '-m.webp');
    return $res;
}

/** Aplica la orientación EXIF de las fotos de celular (antes de borrar los metadatos). */
function mx_enderezar(GdImage $img, string $archivo): GdImage
{
    if (!function_exists('exif_read_data')) {
        return $img;
    }
    $exif = @exif_read_data($archivo);
    $giro = match ((int)($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
    return $giro ? (imagerotate($img, $giro, 0) ?: $img) : $img;
}

function mx_reducir(GdImage $img, int $lado): GdImage
{
    [$a, $h] = [imagesx($img), imagesy($img)];
    if (max($a, $h) <= $lado) {
        return $img;
    }
    $f = $lado / max($a, $h);
    $nueva = imagecreatetruecolor(max(1, (int)round($a * $f)), max(1, (int)round($h * $f)));
    imagealphablending($nueva, false);
    imagesavealpha($nueva, true);
    imagecopyresampled($nueva, $img, 0, 0, 0, 0, imagesx($nueva), imagesy($nueva), $a, $h);
    return $nueva;
}

/** Escribe en un temporal y lo renombra: nunca queda una imagen a medio escribir. */
function mx_guardar_webp(GdImage $img, string $archivo): void
{
    $dir = dirname($archivo);
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new MxErrorImagen('No se pudo crear la carpeta de medios.');
    }
    imagesavealpha($img, true);
    $tmp = $archivo . '.tmp' . bin2hex(random_bytes(4));
    if (!imagewebp($img, $tmp, MX_IMG_CALIDAD) || !rename($tmp, $archivo)) {
        @unlink($tmp);
        throw new MxErrorImagen('No se pudo guardar la foto.');
    }
}
