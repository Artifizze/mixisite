<?php
/**
 * MixiSite: instalar y recuperar sin terminal, con la llave por FTP (lib/llave.php).
 *
 *   instalar/    mientras no exista datos/usuarios.json, todo el editor lleva aquí:
 *                comprueba el hospedaje y crea la cuenta del webmaster.
 *   recuperar/   el webmaster olvidó su clave: le pone una nueva.
 *
 * Los editores del sitio (siteman) se crean después, desde Usuarios.
 */

declare(strict_types=1);

require_once MX_EDITOR . '/lib/llave.php';

function mx_pagina_instalar(string $metodo): never
{
    $puntos = mx_comprobaciones();
    $bloqueado = in_array('mal', array_column($puntos, 'estado'), true);
    $hay_llave = mx_llave_frase() !== null;
    $error = null;
    $form = ['usuario' => '', 'nombre' => ''];

    if ($metodo === 'POST' && !$bloqueado) {
        $form = ['usuario' => mb_strtolower(trim((string)($_POST['usuario'] ?? ''))),
                 'nombre'  => trim(preg_replace('/\s+/u', ' ', (string)($_POST['nombre'] ?? '')))];
        $clave = (string)($_POST['clave'] ?? '');
        $error = mx_llave_error((string)($_POST['frase'] ?? ''))
              ?? mx_error_nombre_usuario($form['usuario'])
              ?? (mb_strlen($form['nombre']) > 60 ? 'El nombre es demasiado largo (máximo 60 caracteres).' : null)
              ?? ($clave !== (string)($_POST['repetir'] ?? '') ? 'Las dos claves no coinciden.' : null)
              ?? mx_error_clave($clave, $form['usuario']);
        if ($error === null) {
            $ya = false;
            mx_usuarios_actualizar(function (array $lista) use ($form, $clave, &$ya): array {
                if ($lista) {          // otro llegó primero entre la comprobación y el guardado
                    $ya = true;
                    return $lista;
                }
                return [$form['usuario'] => mx_nuevo_usuario($form['usuario'], 'webmaster', $form['nombre'], $clave, false)];
            });
            if ($ya) {
                mx_redirigir('entrar/');
            }
            $borrada = mx_llave_borrar();
            mx_anotar('accesos.log', "INSTALADO webmaster {$form['usuario']} desde " . mx_ip());
            mx_abrir_sesion(mx_usuario($form['usuario']));
            mx_redirigir('?instalado=1' . ($borrada ? '' : '&llave=1'));
        }
    }
    mx_vista('instalar', ['puntos' => $puntos, 'bloqueado' => $bloqueado, 'hay_llave' => $hay_llave,
        'error' => $error, 'form' => $form], 'Instalar', $error ? 422 : 200);
}

function mx_pagina_recuperar(string $metodo): never
{
    $hay_llave = mx_llave_frase() !== null;
    $error = null;
    if ($metodo === 'POST') {
        $clave = (string)($_POST['clave'] ?? '');
        $web = array_values(array_filter(mx_usuarios(), fn($u) => $u['rol'] === 'webmaster'))[0];
        $error = mx_llave_error((string)($_POST['frase'] ?? ''))
              ?? ($clave !== (string)($_POST['repetir'] ?? '') ? 'Las dos claves no coinciden.' : null)
              ?? mx_error_clave($clave, $web['usuario']);
        if ($error === null) {
            mx_usuarios_actualizar(function (array $lista) use ($web, $clave): array {
                $lista[$web['usuario']]['clave'] = mx_hash($clave);
                $lista[$web['usuario']]['cambiar_clave'] = false;
                $lista[$web['usuario']]['clave_cambiada'] = date('c');
                return $lista;
            });
            mx_limite_exito($web['usuario']);
            $borrada = mx_llave_borrar();
            mx_anotar('accesos.log', "RECUPERADA la clave del webmaster {$web['usuario']} desde " . mx_ip());
            mx_abrir_sesion(mx_usuario($web['usuario']));   // y sus otras sesiones quedan cerradas
            mx_redirigir('?recuperado=1' . ($borrada ? '' : '&llave=1'));
        }
    }
    mx_vista('recuperar', ['hay_llave' => $hay_llave, 'error' => $error], 'Recuperar el acceso', $error ? 422 : 200);
}
