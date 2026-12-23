<?php
/**
 * MixiSite: lectura y escritura de los archivos JSON de datos/.
 *
 * Toda escritura es atómica (temporal + renombrado: nunca queda un archivo a
 * medio escribir) y se hace con un bloqueo, para que dos guardados a la vez no
 * se pisen. mx_json_actualizar() mantiene el bloqueo entre la lectura y la
 * escritura.
 */

declare(strict_types=1);

function mx_json_leer(string $archivo, mixed $si_falta = null): mixed
{
    $texto = @file_get_contents($archivo);
    if ($texto === false) {
        if ($si_falta !== null) {
            return $si_falta;
        }
        throw new RuntimeException('No se pudo leer ' . basename($archivo));
    }
    return json_decode($texto, true, 64, JSON_THROW_ON_ERROR);
}

/**
 * Lee, modifica y escribe un JSON con el bloqueo tomado de principio a fin.
 * $cambio recibe los datos actuales y devuelve los nuevos.
 */
function mx_json_actualizar(string $archivo, callable $cambio, mixed $si_falta = []): mixed
{
    $cerrojo = fopen($archivo . '.lock', 'c');
    if ($cerrojo === false || !flock($cerrojo, LOCK_EX)) {
        throw new RuntimeException('No se pudo bloquear ' . basename($archivo));
    }
    try {
        $actual = mx_json_leer($archivo, $si_falta);
        $nuevo = $cambio($actual);
        if ($nuevo !== $actual || !is_file($archivo)) {   // si nada cambió, no se reescribe
            mx_json_escribir_sin_bloqueo($archivo, $nuevo);
        }
        return $nuevo;
    } finally {
        flock($cerrojo, LOCK_UN);
        fclose($cerrojo);
    }
}

function mx_json_escribir_sin_bloqueo(string $archivo, mixed $datos): void
{
    $texto = json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    $tmp = $archivo . '.tmp' . bin2hex(random_bytes(4));
    if (file_put_contents($tmp, $texto) !== strlen($texto)) {
        @unlink($tmp);
        throw new RuntimeException('No se pudo escribir ' . basename($archivo) . ' (¿disco lleno?)');
    }
    @chmod($tmp, 0640);
    if (!rename($tmp, $archivo)) {
        @unlink($tmp);
        throw new RuntimeException('No se pudo guardar ' . basename($archivo));
    }
}

/** Crea una carpeta privada de datos/ si no existe (sesiones, registro…). */
function mx_carpeta(string $ruta): string
{
    if (!is_dir($ruta) && !mkdir($ruta, 0700, true) && !is_dir($ruta)) {
        throw new RuntimeException('No se pudo crear ' . basename($ruta));
    }
    return $ruta;
}

/** Agrega una línea fechada a un registro de datos/registro/. */
function mx_anotar(string $registro, string $texto): void
{
    $dir = mx_carpeta(MX_DATOS . '/registro');
    @file_put_contents("$dir/$registro", '[' . date('Y-m-d H:i:s') . "] $texto\n", FILE_APPEND | LOCK_EX);
}
