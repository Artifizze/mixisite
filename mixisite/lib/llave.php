<?php
/**
 * MixiSite: la llave por FTP (datos/llave.txt).
 *
 * Quien puede escribir en datos/ por FTP administra el hospedaje. Por eso, un
 * archivo llave.txt con una frase que solo él conoce le abre dos puertas que
 * de otro modo necesitarían una terminal:
 *
 *   - instalar:  si todavía no hay usuarios, crear la cuenta del webmaster;
 *   - recuperar: si el webmaster olvidó su clave, ponerle una nueva.
 *
 * La frase nunca viaja en el paquete ni tiene valor por defecto: la escribe
 * cada uno. Se pide en pantalla (no basta con que el archivo exista), cuenta
 * para el límite de intentos y el archivo se borra apenas se usa.
 */

declare(strict_types=1);

const MX_LLAVE_MIN = 12;

function mx_archivo_llave(): string
{
    return MX_DATOS . '/llave.txt';
}

/** La frase escrita en llave.txt, o null si el archivo no está. */
function mx_llave_frase(): ?string
{
    $archivo = mx_archivo_llave();
    if (!is_file($archivo)) {
        return null;
    }
    $frase = (string)@file_get_contents($archivo, false, null, 0, 4096);
    // El Bloc de notas de Windows puede agregar una marca al comienzo (BOM).
    return trim(preg_replace('/^\xEF\xBB\xBF/', '', $frase));
}

/**
 * Comprueba la frase escrita en pantalla contra la del archivo.
 * Devuelve null si coincide, o el mensaje de error.
 */
function mx_llave_error(string $intento): ?string
{
    $ip = mx_ip();
    $espera = mx_limite_espera('#llave', $ip);
    if ($espera > 0) {
        mx_anotar('accesos.log', "BLOQUEADO llave desde $ip");
        return 'Demasiados intentos fallidos. Espere ' . max(1, (int)ceil($espera / 60)) . ' minutos y vuelva a intentarlo.';
    }
    $frase = mx_llave_frase();
    if ($frase === null) {
        return 'No se encontró datos/llave.txt. Súbalo por FTP y vuelva a intentarlo.';
    }
    if (mb_strlen($frase) < MX_LLAVE_MIN) {
        return 'La frase de llave.txt es demasiado corta: escriba al menos ' . MX_LLAVE_MIN . ' caracteres y vuelva a subirlo.';
    }
    if (!hash_equals($frase, trim($intento))) {
        $bloqueo = mx_limite_fallo('#llave', $ip);
        mx_anotar('accesos.log', "FALLO llave desde $ip" . ($bloqueo ? ' → bloqueo de 15 min' : ''));
        return 'La frase no coincide con la de llave.txt.';
    }
    mx_limite_exito('#llave');
    return null;
}

/** Borra llave.txt después de usarla. Devuelve false si no se pudo (hay que borrarla por FTP). */
function mx_llave_borrar(): bool
{
    $archivo = mx_archivo_llave();
    return !is_file($archivo) || @unlink($archivo);
}

/**
 * Lo que el editor necesita del hospedaje, para mostrarlo al instalar.
 * Cada punto: ['texto', 'estado' => bien|ojo|mal, 'detalle']. Un «mal» impide instalar.
 */
function mx_comprobaciones(): array
{
    $r = [];
    $punto = function (string $texto, string $estado, string $detalle = '') use (&$r): void {
        $r[] = ['texto' => $texto, 'estado' => $estado, 'detalle' => $detalle];
    };

    $punto('PHP ' . PHP_VERSION, version_compare(PHP_VERSION, '8.1', '>=') ? 'bien' : 'mal',
        version_compare(PHP_VERSION, '8.1', '>=') ? '' : 'Hace falta PHP 8.1 o más nuevo: elíjalo en el panel del hospedaje.');

    $gd = function_exists('gd_info') ? gd_info() : [];
    $webp = !empty($gd['WebP Support']) && function_exists('imagewebp');
    $punto('Fotos (GD con WebP)', $webp ? 'bien' : 'mal',
        $webp ? '' : 'Falta la extensión GD de PHP con soporte WebP: sin ella no se pueden subir fotos.');

    $esquema = MX_DATOS . '/esquema.json';
    $ok = is_file($esquema) && is_array(json_decode((string)file_get_contents($esquema), true));
    $punto('Esquema del sitio (datos/esquema.json)', $ok ? 'bien' : 'mal',
        $ok ? '' : 'No está o no es un JSON válido. Suba la carpeta datos/ completa de la plantilla.');

    foreach ([MX_DATOS => 'datos/', MX_DATOS . '/contenido' => 'datos/contenido/', MX_PUBLICO . '/medios' => 'medios/ (en la parte pública)'] as $dir => $nombre) {
        $ok = is_dir($dir) && is_writable($dir);
        $punto("Se puede escribir en $nombre", $ok ? 'bien' : 'mal',
            $ok ? '' : (is_dir($dir) ? 'Dele permiso de escritura (por ejemplo 755) desde su programa de FTP.' : 'La carpeta no existe: súbala.'));
    }

    $privado = realpath(MX_DATOS) ?: MX_DATOS;
    $publico = realpath(MX_PUBLICO) ?: MX_PUBLICO;
    if (str_starts_with($privado . '/', rtrim($publico, '/') . '/')) {
        $punto('Datos fuera de la web', 'ojo',
            'datos/ está dentro de la carpeta pública. Solo es seguro si el servidor obedece el .htaccess que la bloquea; '
            . 'si el hospedaje lo permite, póngala junto a la carpeta pública y no dentro.');
    } else {
        $punto('Datos fuera de la web', 'bien');
    }

    $max = ini_get('upload_max_filesize') ?: '?';
    $bytes = mx_bytes_ini($max);
    // El navegador ya reduce cada foto a 2000 px y al límite de PHP; por debajo de 2 MB pierden calidad.
    $holgado = $bytes === 0 || $bytes >= 2 * 1024 * 1024;
    $punto("Subidas de hasta $max", $holgado ? 'bien' : 'ojo',
        $holgado ? '' : 'Las fotos se achicarán mucho para caber. Súbalo a 10M en el panel del hospedaje.');

    $correo = is_file(MX_DATOS . '/correo.php');
    $punto('Correo del formulario', $correo ? 'bien' : 'ojo',
        $correo ? '' : 'No hay datos/correo.php: los mensajes del formulario solo quedan anotados en datos/registro/. '
            . 'Cópielo de correo.ejemplo.php y complételo cuando quiera recibirlos.');

    return $r;
}

/** «10M» → bytes (0 si no tiene límite). */
function mx_bytes_ini(string $valor): int
{
    $n = (int)$valor;
    return match (strtoupper(substr(trim($valor), -1))) {
        'G' => $n * 1024 ** 3,
        'M' => $n * 1024 ** 2,
        'K' => $n * 1024,
        default => $n,
    };
}
