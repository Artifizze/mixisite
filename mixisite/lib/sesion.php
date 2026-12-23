<?php
/**
 * MixiSite: sesión del editor, token CSRF y entrada/salida.
 *
 * Las sesiones se guardan en datos/sesiones/ (no en /tmp, que en un hospedaje
 * compartido puede ser común a varias cuentas). La cookie vale solo para
 * /editor/.
 */

declare(strict_types=1);

const MX_SESION_INACTIVA = 2 * 3600;    // se cierra tras 2 h sin uso
const MX_SESION_MAXIMA   = 12 * 3600;   // o 12 h después de entrar

function mx_es_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function mx_sesion_iniciar(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string)MX_SESION_MAXIMA);
    session_save_path(mx_carpeta(MX_DATOS . '/sesiones'));
    session_name('mixisite');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => MX_URL,
        'secure'   => mx_es_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
}

function mx_csrf(): string
{
    return $_SESSION['csrf'];
}

function mx_campo_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . mx_e(mx_csrf()) . '">';
}

/** Todo POST debe traer el token de la sesión; si no, se corta aquí. */
function mx_exigir_csrf(): void
{
    if (!hash_equals(mx_csrf(), (string)($_POST['csrf'] ?? ''))) {
        mx_anotar('accesos.log', 'CSRF inválido desde ' . mx_ip() . ' en ' . ($_SERVER['REQUEST_URI'] ?? ''));
        http_response_code(400);
        exit('La página venció. Vuelva atrás, recárguela e inténtelo de nuevo.');
    }
}

/**
 * Usuario con sesión abierta, o null. Comprueba en cada visita que siga
 * existiendo, que su clave no haya cambiado y que la sesión no haya vencido.
 */
function mx_usuario_actual(): ?array
{
    static $memo = false;
    if ($memo !== false) {
        return $memo;
    }
    $memo = null;
    $s = $_SESSION['acceso'] ?? null;
    if (!$s) {
        return null;
    }
    $u = mx_usuario($s['usuario']);
    $ahora = time();
    if (!$u || !hash_equals(mx_sello($u), $s['sello'])
        || $ahora - $s['ultimo'] > MX_SESION_INACTIVA || $ahora - $s['inicio'] > MX_SESION_MAXIMA) {
        unset($_SESSION['acceso']);
        return null;
    }
    $_SESSION['acceso']['ultimo'] = $ahora;
    return $memo = $u;
}

/**
 * Intenta entrar. Devuelve el usuario o un mensaje de error.
 * El mensaje es el mismo si el usuario no existe o si la clave está mal.
 */
function mx_entrar(string $usuario, string $clave): array|string
{
    $usuario = mb_strtolower(trim($usuario));
    $ip = mx_ip();
    $espera = mx_limite_espera($usuario, $ip);
    if ($espera > 0) {
        mx_anotar('accesos.log', "BLOQUEADO $usuario desde $ip");
        return 'Demasiados intentos fallidos. Espere ' . max(1, (int)ceil($espera / 60)) . ' minutos y vuelva a intentarlo.';
    }

    $u = $usuario !== '' && strlen($clave) <= 4096 ? mx_usuario($usuario) : null;
    if ($u === null) {
        // Usuario inexistente: se gasta el mismo tiempo que en verificar una clave, para no delatarlo.
        password_hash($clave, PASSWORD_DEFAULT);
        $ok = false;
    } else {
        $ok = password_verify($clave, $u['clave']);
    }

    if (!$ok) {
        $bloqueo = mx_limite_fallo($usuario, $ip);
        mx_anotar('accesos.log', "FALLO $usuario desde $ip" . ($bloqueo ? ' → bloqueo de 15 min' : ''));
        return 'Usuario o clave incorrectos.';
    }

    mx_limite_exito($usuario);
    mx_usuarios_actualizar(function (array $lista) use ($usuario, $clave): array {
        if (password_needs_rehash($lista[$usuario]['clave'], PASSWORD_DEFAULT)) {
            $lista[$usuario]['clave'] = mx_hash($clave);
        }
        $lista[$usuario]['ultimo_ingreso'] = date('c');
        return $lista;
    });
    $u = mx_usuario($usuario);
    mx_abrir_sesion($u);
    mx_anotar('accesos.log', "ENTRA $usuario ({$u['rol']}) desde $ip");
    return $u;
}

/** Sesión nueva (otro identificador) para el usuario: tras entrar o cambiar la clave. */
function mx_abrir_sesion(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['acceso'] = ['usuario' => $u['usuario'], 'sello' => mx_sello($u), 'inicio' => time(), 'ultimo' => time()];
}

function mx_salir(): void
{
    if ($u = mx_usuario_actual()) {
        mx_anotar('accesos.log', "SALE {$u['usuario']}");
    }
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function mx_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '?');
}
