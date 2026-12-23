<?php
/**
 * MixiSite: historial de cambios, solo para el webmaster (docs/diseno-v1.md §7).
 *
 *   historial/                        últimos cambios de todo el contenido (?de=productos o ?de=productos/{id})
 *   historial/{nombre}/{copia}/       qué cambió (antes y después) y "restaurar como estaba antes"
 *
 * Restaurar es un guardado más: deja su propia copia, así que también se puede
 * deshacer. En una colección se restaura solo el elemento de ese cambio; en un
 * documento, el documento entero.
 */

declare(strict_types=1);

require_once MX_EDITOR . '/lib/contenido.php';
require_once MX_EDITOR . '/lib/campos.php';

const MX_HISTORIAL_LISTA = 150;

/** Definición de un documento o colección, y si es colección. */
function mx_def_contenido(string $nombre): ?array
{
    if ($d = mx_def_coleccion($nombre)) return [$d, true];
    if ($d = mx_def_documento($nombre)) return [$d, false];
    return null;
}

/** "CAMA PEDIÁTRICA" a partir del id, con el nombre actual (o el id, si ya no existe). */
function mx_historial_titulo(array $e): string
{
    [$def, $es_col] = mx_def_contenido($e['nombre']);
    if (!$es_col || $e['id'] === null) {
        return $def['titulo'];
    }
    $nombre = mx_nombres($e['nombre'])[$e['id']] ?? $e['id'];
    return $def['titulo'] . ' › ' . preg_replace('/ \(no publicado\)$/', '', $nombre);
}

function mx_pagina_historial(array $yo): never
{
    if ($yo['rol'] !== 'webmaster') {
        mx_vista('404', ['yo' => $yo], 'No encontrado', 404);
    }
    $de = (string)($_GET['de'] ?? '');
    [$filtro_nombre, $filtro_id] = array_pad(explode('/', $de, 2), 2, null);
    $nombres = array_merge(array_keys(mx_esquema()['documentos']), array_keys(mx_esquema()['colecciones']));
    if ($de !== '' && !in_array($filtro_nombre, $nombres, true)) {
        mx_vista('404', ['yo' => $yo], 'No encontrado', 404);
    }
    $todo = [];
    foreach ($filtro_nombre ? [$filtro_nombre] : $nombres as $n) {
        foreach (mx_historial_indice($n) as $e) {
            if ($filtro_id === null || $e['id'] === $filtro_id) {
                $todo[] = $e;
            }
        }
    }
    usort($todo, fn($a, $b) => strcmp($b['fecha'], $a['fecha']));   // con microsegundos: dos cambios del mismo segundo no se mezclan
    $total = count($todo);
    $titulo_filtro = null;
    if ($filtro_nombre) {
        $titulo_filtro = mx_historial_titulo(['nombre' => $filtro_nombre, 'id' => $filtro_id]);
    }
    mx_vista('historial', [
        'yo' => $yo, 'cambios' => array_slice($todo, 0, MX_HISTORIAL_LISTA), 'total' => $total,
        'de' => $de, 'titulo_filtro' => $titulo_filtro,
        'aviso' => isset($_GET['restaurado']) ? 'Restaurado. Si no era lo que buscaba, ese cambio también quedó en el historial y se puede deshacer.' : null,
    ], 'Historial');
}

function mx_pagina_cambio(array $yo, string $nombre, string $archivo, string $metodo): never
{
    if ($yo['rol'] !== 'webmaster' || !($dc = mx_def_contenido($nombre))) {
        mx_vista('404', ['yo' => $yo], 'No encontrado', 404);
    }
    [$def, $es_col] = $dc;
    $indice = mx_historial_indice($nombre);
    $pos = null;
    foreach ($indice as $i => $e) {
        if ($e['archivo'] === $archivo) { $pos = $i; break; }
    }
    if ($pos === null) {
        mx_vista('404', ['yo' => $yo], 'No encontrado', 404);
    }
    $e = $indice[$pos];
    $dir = MX_DATOS . "/historial/$nombre";
    $antes = mx_json_leer("$dir/$archivo.json");
    $despues = isset($indice[$pos + 1]) ? mx_json_leer("$dir/{$indice[$pos + 1]['archivo']}.json") : mx_leer_documento($nombre);
    // Cambios posteriores que restaurar también deshace (un cambio de orden no: el elemento queda en su lugar actual).
    $posteriores = array_filter(array_slice($indice, $pos + 1), fn($x) => !$es_col || ($x['id'] === $e['id'] && $x['accion'] !== 'movió'));

    // Qué se compara: el elemento del cambio (colección) o el documento entero.
    $campos = $def['campos'];
    $pos_antes = $pos_despues = null;
    if ($es_col) {
        $campos = ['publicado' => ['tipo' => 'interruptor', 'etiqueta' => 'Publicado']] + $campos;
        $pos_antes = $e['id'] !== null ? mx_buscar_elemento($antes['elementos'], $e['id']) : null;
        $pos_despues = $e['id'] !== null ? mx_buscar_elemento($despues['elementos'], $e['id']) : null;
        $v_antes = $pos_antes !== null ? $antes['elementos'][$pos_antes] : null;
        $v_despues = $pos_despues !== null ? $despues['elementos'][$pos_despues] : null;
    } else {
        $v_antes = $antes;
        $v_despues = $despues;
    }
    $se_puede = $e['accion'] !== 'movió' && ($es_col ? $e['id'] !== null : true);
    $error = null;

    if ($metodo === 'POST' && ($_POST['accion'] ?? '') === 'restaurar' && $se_puede) {
        if (($_POST['confirmar'] ?? '') !== '1') {
            $error = 'Para restaurar, marque la casilla de confirmación.';
        } else {
            mx_contenido_actualizar($nombre, $yo, 'restauró', $e['id'], function (array $datos) use ($es_col, $e, $antes, $v_antes, $pos_antes): array {
                if (!$es_col) {
                    return $antes;
                }
                $lista = $datos['elementos'];
                $p = mx_buscar_elemento($lista, $e['id']);
                if ($v_antes === null) {               // el cambio lo agregó: estaba "antes" sin existir
                    if ($p !== null) array_splice($lista, $p, 1);
                } elseif ($p !== null) {               // existe: vuelve su contenido de entonces, en su lugar actual
                    $lista[$p] = $v_antes;
                } else {                               // lo habían quitado: vuelve a su posición de entonces
                    array_splice($lista, min($pos_antes, count($lista)), 0, [$v_antes]);
                }
                $datos['elementos'] = $lista;
                return $datos;
            });
            mx_redirigir('historial/?de=' . rawurlencode($nombre . ($es_col && $e['id'] !== null ? '/' . $e['id'] : '')) . '&restaurado=1');
        }
    }

    // Campos que cambiaron (y, en un documento, también lo que no está en el esquema).
    $filas = [];
    foreach ($campos as $k => $c) {
        $a = $v_antes[$k] ?? null;
        $d = $v_despues[$k] ?? null;
        if (json_encode($a) !== json_encode($d)) {
            $filas[] = ['clave' => $k, 'def' => $c, 'antes' => $a, 'despues' => $d];
        }
    }
    mx_vista('cambio', [
        'yo' => $yo, 'e' => $e, 'def' => $def, 'es_col' => $es_col, 'titulo_cambio' => mx_historial_titulo($e),
        'filas' => $filas, 'v_antes' => $v_antes, 'v_despues' => $v_despues, 'pos_antes' => $pos_antes, 'pos_despues' => $pos_despues,
        'posteriores' => count($posteriores), 'se_puede' => $se_puede, 'error' => $error,
    ], 'Cambio del ' . date('d/m/Y H:i', strtotime($e['fecha'])), $error ? 422 : 200);
}

/** Un valor guardado, en HTML legible: textos, fotos, listas. */
function mx_html_valor(array $def, mixed $v): string
{
    if ($v === null || $v === '' || $v === []) {
        return '<span class="vacio">(vacío)</span>';
    }
    switch ($def['tipo']) {
        case 'parrafos':
            return '<div class="texto-largo">' . mx_e($v) . '</div>';
        case 'imagen':
            return mx_html_mini($v);
        case 'galeria':
            return '<div class="minis">' . implode('', array_map('mx_html_mini', (array)$v)) . '</div>';
        case 'lista':
            $items = '';
            foreach ((array)$v as $fila) {
                $partes = [];
                foreach ($def['campos'] as $k => $c) {
                    $html = mx_html_valor($c, $fila[$k] ?? null);
                    $partes[] = count($def['campos']) > 1 ? '<span class="ayuda">' . mx_e(mx_etiqueta($k, $c)) . ':</span> ' . $html : $html;
                }
                $items .= '<li>' . implode('<br>', $partes) . '</li>';
            }
            return "<ol class=\"valor-lista\">$items</ol>";
        case 'grupo':
            $dl = '';
            foreach ($def['campos'] as $k => $c) {
                $dl .= '<dt>' . mx_e(mx_etiqueta($k, $c)) . '</dt><dd>' . mx_html_valor($c, $v[$k] ?? null) . '</dd>';
            }
            return "<dl class=\"valor-grupo\">$dl</dl>";
        default:
            return mx_e(mx_mostrar($def, $v));
    }
}

function mx_html_mini(?array $img): string
{
    if (!$img || ($img['ruta'] ?? '') === '') {
        return '<span class="vacio">(sin foto)</span>';
    }
    $src = mx_sitio(preg_replace('/\.webp$/', '-m.webp', $img['ruta']));
    $existe = is_file(MX_PUBLICO . '/' . $img['ruta']);
    return '<figure class="mini">' . ($existe ? '<img src="' . mx_e($src) . '" alt="">' : '<span class="vacio">(ya no está)</span>')
         . '<figcaption>' . mx_e($img['alt'] ?? '') . '</figcaption></figure>';
}
