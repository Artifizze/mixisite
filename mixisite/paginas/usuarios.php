<?php
/**
 * MixiSite: pantallas de usuarios, solo para el webmaster (docs/diseno-v1.md §7).
 *
 *   usuarios/          lista y alta de editores del sitio (siteman)
 *   usuarios/{usuario}/ nombre, nombre de usuario, restablecer clave, quitar
 *
 * Las reglas que no se pueden romper (un solo webmaster, nombres válidos) las
 * vuelve a comprobar mx_usuarios_validar() en cada guardado.
 */

declare(strict_types=1);

const MX_NOMBRE_MAX = 60;

function mx_exigir_webmaster(array $yo): void
{
    if ($yo['rol'] !== 'webmaster') {
        mx_anotar('accesos.log', "DENEGADO {$yo['usuario']} ({$yo['rol']}) en " . ($_SERVER['REQUEST_URI'] ?? ''));
        mx_vista('404', ['yo' => $yo], 'No encontrado', 404);
    }
}

/** Nombre para mostrar: una línea, sin caracteres de control, recortado. */
function mx_limpiar_nombre(string $s): string
{
    $s = preg_replace('/[\p{C}]+/u', ' ', $s) ?? '';
    return trim(preg_replace('/\s+/u', ' ', $s) ?? '');
}

function mx_error_nombre(string $nombre): ?string
{
    return mb_strlen($nombre) > MX_NOMBRE_MAX ? 'El nombre puede tener hasta ' . MX_NOMBRE_MAX . ' caracteres.' : null;
}

function mx_pagina_usuarios(array $yo, string $metodo): never
{
    mx_exigir_webmaster($yo);
    $error = null;
    $nueva = null;                 // clave temporal recién creada: se muestra solo en esta respuesta
    $form = ['usuario' => '', 'nombre' => ''];

    if ($metodo === 'POST' && ($_POST['accion'] ?? '') === 'agregar') {
        $form['usuario'] = mb_strtolower(trim((string)($_POST['usuario'] ?? '')));
        $form['nombre'] = mx_limpiar_nombre((string)($_POST['nombre'] ?? ''));
        $error = mx_error_nombre_usuario($form['usuario']) ?? mx_error_nombre($form['nombre']);
        if ($error === null) {
            $temporal = mx_clave_aleatoria();
            mx_usuarios_actualizar(function (array $lista) use ($form, $temporal, &$error): array {
                if (isset($lista[$form['usuario']])) {
                    $error = "Ya existe el usuario «{$form['usuario']}».";
                    return $lista;
                }
                $lista[$form['usuario']] = mx_nuevo_usuario($form['usuario'], 'siteman', $form['nombre'], $temporal, true);
                return $lista;
            });
            if ($error === null) {
                mx_anotar('accesos.log', "USUARIO {$form['usuario']} creado por {$yo['usuario']}");
                $nueva = ['usuario' => $form['usuario'], 'clave' => $temporal, 'motivo' => 'creado'];
                $form = ['usuario' => '', 'nombre' => ''];
            }
        }
    }

    mx_vista('usuarios', [
        'yo' => $yo, 'usuarios' => mx_usuarios(), 'error' => $error, 'form' => $form, 'nueva' => $nueva,
        'aviso' => mx_aviso_usuarios(),
    ], 'Usuarios', $error ? 422 : 200);
}

function mx_aviso_usuarios(): ?string
{
    if (isset($_GET['quitado'])) {
        return 'Se quitó al usuario «' . $_GET['quitado'] . '». Sus sesiones abiertas quedaron cerradas.';
    }
    if (isset($_GET['guardado'])) {
        return 'Se guardaron los cambios de «' . $_GET['guardado'] . '».';
    }
    return null;
}

function mx_pagina_usuario(array $yo, string $usuario, string $metodo): never
{
    mx_exigir_webmaster($yo);
    $u = mx_usuario($usuario);
    if ($u === null) {
        mx_vista('404', ['yo' => $yo], 'No encontrado', 404);
    }
    $es_cliente = $u['rol'] === 'siteman';
    $error = null;
    $nueva = null;
    $form = ['usuario' => $u['usuario'], 'nombre' => $u['nombre']];
    $accion = $metodo === 'POST' ? (string)($_POST['accion'] ?? '') : '';

    if ($accion === 'guardar') {
        $form['usuario'] = mb_strtolower(trim((string)($_POST['usuario'] ?? '')));
        $form['nombre'] = mx_limpiar_nombre((string)($_POST['nombre'] ?? ''));
        $error = mx_error_nombre_usuario($form['usuario']) ?? mx_error_nombre($form['nombre']);
        if ($error === null) {
            mx_usuarios_actualizar(function (array $lista) use ($usuario, $form, &$error): array {
                if (!isset($lista[$usuario])) {
                    $error = 'Ese usuario ya no existe.';
                    return $lista;
                }
                if ($form['usuario'] !== $usuario && isset($lista[$form['usuario']])) {
                    $error = "Ya existe el usuario «{$form['usuario']}».";
                    return $lista;
                }
                // Se rehace la lista para que el usuario renombrado conserve su lugar.
                $nueva_lista = [];
                foreach ($lista as $clave => $dato) {
                    if ($clave === $usuario) {
                        $dato['usuario'] = $form['usuario'];
                        $dato['nombre'] = $form['nombre'];
                        $clave = $form['usuario'];
                    }
                    $nueva_lista[$clave] = $dato;
                }
                return $nueva_lista;
            });
            if ($error === null) {
                if ($form['usuario'] !== $usuario) {
                    mx_anotar('accesos.log', "USUARIO $usuario renombrado a {$form['usuario']} por {$yo['usuario']}");
                    if ($usuario === $yo['usuario']) {
                        mx_abrir_sesion(mx_usuario($form['usuario']));   // el webmaster se renombró: sigue dentro
                    }
                }
                mx_redirigir('usuarios/?guardado=' . rawurlencode($form['usuario']));
            }
        }
    } elseif ($accion === 'restablecer' && $es_cliente) {
        $temporal = mx_clave_aleatoria();
        mx_usuarios_actualizar(function (array $lista) use ($usuario, $temporal): array {
            if (isset($lista[$usuario])) {
                $lista[$usuario]['clave'] = mx_hash($temporal);
                $lista[$usuario]['cambiar_clave'] = true;
                $lista[$usuario]['clave_cambiada'] = date('c');
            }
            return $lista;
        });
        mx_limite_exito($usuario);   // si estaba bloqueado por intentos fallidos, puede volver a intentar
        mx_anotar('accesos.log', "CLAVE de $usuario restablecida por {$yo['usuario']}");
        $nueva = ['usuario' => $usuario, 'clave' => $temporal, 'motivo' => 'restablecida'];
        $u = mx_usuario($usuario);
    } elseif ($accion === 'quitar' && $es_cliente) {
        if (($_POST['confirmar'] ?? '') !== $usuario) {
            $error = "Para quitarlo, marque la casilla de confirmación.";
        } else {
            mx_usuarios_actualizar(function (array $lista) use ($usuario): array {
                if (($lista[$usuario]['rol'] ?? '') === 'siteman') {
                    unset($lista[$usuario]);
                }
                return $lista;
            });
            mx_anotar('accesos.log', "USUARIO $usuario quitado por {$yo['usuario']}");
            mx_redirigir('usuarios/?quitado=' . rawurlencode($usuario));
        }
    } elseif ($accion !== '') {
        $error = 'Esa acción no se puede hacer con este usuario.';
    }

    mx_vista('usuario', [
        'yo' => $yo, 'u' => $u, 'es_cliente' => $es_cliente, 'form' => $form, 'error' => $error, 'nueva' => $nueva,
    ], $u['nombre'] ?: $u['usuario'], $error ? 422 : 200);
}
