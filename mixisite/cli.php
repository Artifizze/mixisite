<?php
/**
 * MixiSite: herramienta de terminal (no se usa desde la web). Es opcional: sin terminal,
 * lo mismo se hace desde el editor con la llave por FTP (lib/llave.php).
 *
 *   php mixisite/cli.php instalar <carpeta datos> <usuario webmaster> <usuario cliente>
 *       Crea datos/usuarios.json. Pide la clave del webmaster (no se ve al escribir);
 *       la del cliente es aleatoria, se muestra una vez y se cambia al primer ingreso.
 *
 *   php mixisite/cli.php restablecer <carpeta datos> <usuario>
 *       Da una clave aleatoria nueva a un usuario (también al webmaster) y le pide
 *       cambiarla al entrar. Para recuperar el acceso por FTP: bajar usuarios.json,
 *       ejecutar esto y volver a subirlo.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/lib/archivos.php';
require __DIR__ . '/lib/usuarios.php';

[$_, $orden, $datos] = $argv + [null, '', ''];
if (!in_array($orden, ['instalar', 'restablecer'], true) || !is_dir($datos)) {
    fwrite(STDERR, "Uso:\n  php cli.php instalar <carpeta datos> <usuario webmaster> <usuario cliente>\n"
                 . "  php cli.php restablecer <carpeta datos> <usuario>\n");
    exit(1);
}
define('MX_DATOS', realpath($datos));
date_default_timezone_set('America/La_Paz');

function salir_con(string $mensaje): never
{
    fwrite(STDERR, "✗ $mensaje\n");
    exit(1);
}

function pedir_clave(string $pregunta): string
{
    fwrite(STDOUT, $pregunta);
    $tty = stream_isatty(STDIN);
    if ($tty) {
        shell_exec('stty -echo');
    }
    $clave = rtrim((string)fgets(STDIN), "\r\n");
    if ($tty) {
        shell_exec('stty echo');
        fwrite(STDOUT, "\n");
    }
    return $clave;
}

if ($orden === 'instalar') {
    [, , , $web, $cli] = $argv + [null, null, null, '', ''];
    if (is_file(mx_archivo_usuarios())) {
        salir_con('Ya existe usuarios.json en esa carpeta. Para recuperar un acceso use «restablecer».');
    }
    foreach ([$web, $cli] as $u) {
        if ($e = mx_error_nombre_usuario($u)) salir_con("«{$u}»: $e");
    }
    if ($web === $cli) salir_con('El webmaster y el cliente necesitan nombres de usuario distintos.');

    $clave = pedir_clave("Clave para el webmaster «{$web}»: ");
    if ($e = mx_error_clave($clave, $web)) salir_con($e);
    if (pedir_clave('Repítala: ') !== $clave) salir_con('Las claves no coinciden.');

    $temporal = mx_clave_aleatoria();
    mx_usuarios_actualizar(fn() => [
        $web => mx_nuevo_usuario($web, 'webmaster', '', $clave, false),
        $cli => mx_nuevo_usuario($cli, 'siteman', '', $temporal, true),
    ]);
    echo "✓ Creado " . mx_archivo_usuarios() . "\n";
    echo "  webmaster: $web\n";
    echo "  cliente:   $cli   clave temporal: $temporal   (se le pedirá cambiarla al entrar)\n";
    echo "Suba usuarios.json a la carpeta datos/ del sitio por FTP.\n";
    exit(0);
}

// restablecer
$u = $argv[3] ?? '';
$lista = mx_usuarios();
if (!isset($lista[$u])) {
    salir_con("No existe el usuario «{$u}». Usuarios: " . implode(', ', array_keys($lista)));
}
$temporal = mx_clave_aleatoria();
mx_usuarios_actualizar(function (array $l) use ($u, $temporal): array {
    $l[$u]['clave'] = mx_hash($temporal);
    $l[$u]['cambiar_clave'] = true;
    $l[$u]['clave_cambiada'] = date('c');
    return $l;
});
echo "✓ $u ({$lista[$u]['rol']}): clave temporal $temporal   (se le pedirá cambiarla al entrar)\n";
echo "Suba usuarios.json a la carpeta datos/ del sitio por FTP. Sus sesiones abiertas quedan cerradas.\n";
