<?php
/**
 * MixiSite: usuarios del editor (datos/usuarios.json).
 *
 * Dos roles (docs/diseno-v1.md §7):
 *   webmaster: quien hizo o administra el sitio. Exactamente uno por sitio. Maneja los usuarios.
 *   siteman:   el cliente ("Editor del sitio"). Uno o varios, uno por persona.
 */

declare(strict_types=1);

const MX_ROLES = ['webmaster' => 'Webmaster', 'siteman' => 'Editor del sitio'];
const MX_CLAVE_MIN = 10;
const MX_CLAVE_MAX = 72;   // límite de bcrypt, en bytes

function mx_archivo_usuarios(): string
{
    return MX_DATOS . '/usuarios.json';
}

/** @return array<string, array> usuarios indexados por nombre de usuario */
function mx_usuarios(): array
{
    $datos = mx_json_leer(mx_archivo_usuarios(), ['usuarios' => []]);
    $res = [];
    foreach ($datos['usuarios'] as $u) {
        $res[$u['usuario']] = $u;
    }
    return $res;
}

function mx_usuario(string $usuario): ?array
{
    return mx_usuarios()[$usuario] ?? null;
}

/** Modifica la lista de usuarios con el archivo bloqueado y comprueba las reglas antes de guardar. */
function mx_usuarios_actualizar(callable $cambio): void
{
    mx_json_actualizar(mx_archivo_usuarios(), function (array $datos) use ($cambio): array {
        $lista = [];
        foreach ($datos['usuarios'] ?? [] as $u) {
            $lista[$u['usuario']] = $u;
        }
        $lista = $cambio($lista);
        mx_usuarios_validar($lista);
        return ['usuarios' => array_values($lista)];
    }, ['usuarios' => []]);
}

/** Reglas que nunca se pueden romper, se guarde desde donde se guarde. */
function mx_usuarios_validar(array $lista): void
{
    $webmasters = array_filter($lista, fn($u) => $u['rol'] === 'webmaster');
    if (count($webmasters) !== 1) {
        throw new DomainException('Tiene que haber exactamente un webmaster.');
    }
    foreach ($lista as $nombre => $u) {
        if ($nombre !== $u['usuario'] || mx_error_nombre_usuario($u['usuario']) !== null || !isset(MX_ROLES[$u['rol']])) {
            throw new DomainException("Usuario inválido: $nombre");
        }
    }
}

function mx_error_nombre_usuario(string $u): ?string
{
    return preg_match('/^[a-z0-9][a-z0-9._-]{2,31}$/', $u)
        ? null
        : 'El nombre de usuario debe tener de 3 a 32 caracteres: letras minúsculas, números, punto, guion o guion bajo.';
}

function mx_error_clave(string $clave, string $usuario): ?string
{
    if (mb_strlen($clave) < MX_CLAVE_MIN) {
        return 'La clave debe tener al menos ' . MX_CLAVE_MIN . ' caracteres.';
    }
    if (strlen($clave) > MX_CLAVE_MAX) {
        return 'La clave es demasiado larga (máximo ' . MX_CLAVE_MAX . ' caracteres).';
    }
    if ($usuario !== '' && str_contains(mb_strtolower($clave), $usuario)) {
        return 'La clave no puede contener el nombre de usuario.';
    }
    return null;
}

/** Clave aleatoria fácil de dictar: 4 grupos de 4, sin caracteres que se confunden (0/O, 1/l). */
function mx_clave_aleatoria(): string
{
    $abc = 'abcdefghjkmnpqrstuvwxyz23456789';
    $grupos = [];
    for ($g = 0; $g < 4; $g++) {
        $s = '';
        for ($i = 0; $i < 4; $i++) {
            $s .= $abc[random_int(0, strlen($abc) - 1)];
        }
        $grupos[] = $s;
    }
    return implode('-', $grupos);
}

function mx_hash(string $clave): string
{
    return password_hash($clave, PASSWORD_DEFAULT);
}

/**
 * Sello de la clave actual: va en la sesión. Si la clave cambia, o el usuario
 * desaparece, el sello deja de coincidir y la sesión se cierra.
 */
function mx_sello(array $u): string
{
    return substr(hash('sha256', $u['clave']), 0, 20);
}

function mx_nuevo_usuario(string $usuario, string $rol, string $nombre, string $clave, bool $cambiar_clave): array
{
    return [
        'usuario'       => $usuario,
        'rol'           => $rol,
        'nombre'        => $nombre,
        'clave'         => mx_hash($clave),
        'cambiar_clave' => $cambiar_clave,
        'creado'        => date('c'),
        'clave_cambiada' => date('c'),
        'ultimo_ingreso' => null,
    ];
}
