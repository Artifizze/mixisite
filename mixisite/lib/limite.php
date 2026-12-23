<?php
/**
 * MixiSite: límite de intentos de inicio de sesión.
 *
 * 5 fallos de un mismo usuario, o 20 desde una misma IP, dentro de 15
 * minutos, bloquean 15 minutos. El estado vive en datos/registro/limite.json.
 */

declare(strict_types=1);

const MX_LIMITE_VENTANA = 900;   // segundos
const MX_LIMITE_USUARIO = 5;
const MX_LIMITE_IP      = 20;

function mx_limite_claves(string $usuario, string $ip): array
{
    return ['u:' . $usuario => MX_LIMITE_USUARIO, 'ip:' . $ip => MX_LIMITE_IP];
}

/** Segundos que faltan para poder intentar de nuevo (0 = puede intentar). */
function mx_limite_espera(string $usuario, string $ip): int
{
    $estado = mx_json_leer(mx_archivo_limite(), []);
    $espera = 0;
    foreach (mx_limite_claves($usuario, $ip) as $clave => $_) {
        $hasta = (int)($estado[$clave]['bloqueado_hasta'] ?? 0);
        $espera = max($espera, $hasta - time());
    }
    return $espera;
}

/** Anota un fallo. Devuelve true si este fallo provocó un bloqueo. */
function mx_limite_fallo(string $usuario, string $ip): bool
{
    $bloqueo = false;
    mx_json_actualizar(mx_archivo_limite(), function (array $estado) use ($usuario, $ip, &$bloqueo): array {
        $ahora = time();
        foreach ($estado as $k => $e) {   // limpia lo vencido
            if (($e['desde'] ?? 0) + MX_LIMITE_VENTANA < $ahora && ($e['bloqueado_hasta'] ?? 0) < $ahora) {
                unset($estado[$k]);
            }
        }
        foreach (mx_limite_claves($usuario, $ip) as $clave => $maximo) {
            $e = $estado[$clave] ?? ['fallos' => 0, 'desde' => $ahora, 'bloqueado_hasta' => 0];
            $e['fallos']++;
            if ($e['fallos'] >= $maximo && $e['bloqueado_hasta'] < $ahora) {
                $e['bloqueado_hasta'] = $ahora + MX_LIMITE_VENTANA;
                $bloqueo = true;
            }
            $estado[$clave] = $e;
        }
        return $estado;
    });
    return $bloqueo;
}

/** Una entrada correcta borra los fallos de ese usuario (no los de la IP). */
function mx_limite_exito(string $usuario): void
{
    mx_json_actualizar(mx_archivo_limite(), function (array $estado) use ($usuario): array {
        unset($estado['u:' . $usuario]);
        return $estado;
    });
}

function mx_archivo_limite(): string
{
    return mx_carpeta(MX_DATOS . '/registro') . '/limite.json';
}
