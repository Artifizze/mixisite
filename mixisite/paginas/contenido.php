<?php
/**
 * MixiSite: pantallas de contenido, generadas a partir del esquema.
 *
 *   {coleccion}/          lista de elementos: buscar, ordenar
 *   {coleccion}/nuevo/    formulario vacío
 *   {coleccion}/{id}/     formulario lleno; guardar, quitar
 *   {documento}/          formulario de una página (Inicio, Nosotros…)
 *   subir/                recibe una foto, la procesa y devuelve su ruta (JSON)
 *
 * Flujo de guardado: docs/diseno-v1.md §5.
 */

declare(strict_types=1);

require_once MX_EDITOR . '/lib/contenido.php';
require_once MX_EDITOR . '/lib/campos.php';
require_once MX_EDITOR . '/lib/imagenes.php';

/** Un formulario alterado no se guarda ni a medias: se anota y se corta. */
function mx_formulario_invalido(array $yo, MxFormularioInvalido $e): never
{
    mx_anotar('editor.log', "FORMULARIO INVÁLIDO de {$yo['usuario']} en " . ($_SERVER['REQUEST_URI'] ?? '') . ': ' . $e->getMessage());
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    exit("No se guardó nada: el formulario llegó con datos que el sitio no acepta.\n" . $e->getMessage());
}

// ===================================================================== colección

function mx_pagina_coleccion(array $yo, string $col, string $metodo): never
{
    $def = mx_def_coleccion($col);
    $ordenable = !isset($def['orden']);

    if ($metodo === 'POST' && ($_POST['accion'] ?? '') === 'mover' && $ordenable) {
        $id = (string)($_POST['id'] ?? '');
        $a = (string)($_POST['a'] ?? '');
        mx_contenido_actualizar($col, $yo, 'movió', $id, function (array $datos) use ($id, $a): array {
            $lista = $datos['elementos'];
            $p = mx_buscar_elemento($lista, $id);
            if ($p === null) return $datos;
            $destino = match ($a) {
                'arriba' => max(0, $p - 1), 'abajo' => min(count($lista) - 1, $p + 1),
                'principio' => 0, 'final' => count($lista) - 1, default => $p,
            };
            [$el] = array_splice($lista, $p, 1);
            array_splice($lista, $destino, 0, [$el]);
            $datos['elementos'] = $lista;
            return $datos;
        });
        mx_redirigir("$col/#el-" . rawurlencode($id));
    }

    $elementos = mx_leer_elementos($col);
    if (!$ordenable) {
        [$campo, $desc] = str_starts_with($def['orden'], '-') ? [substr($def['orden'], 1), true] : [$def['orden'], false];
        usort($elementos, fn($x, $y) => ($desc ? -1 : 1) * strcmp((string)($x[$campo] ?? ''), (string)($y[$campo] ?? '')));
    }
    mx_vista('coleccion', [
        'yo' => $yo, 'col' => $col, 'def' => $def, 'elementos' => $elementos, 'ordenable' => $ordenable,
        'aviso' => isset($_GET['quitado']) ? 'Se quitó «' . $_GET['quitado'] . '». Queda una copia en el historial.' : null,
    ], $def['titulo']);
}

// ===================================================================== elemento

function mx_pagina_elemento(array $yo, string $col, ?string $id, string $metodo): never
{
    $def = mx_def_coleccion($col);
    $elementos = mx_leer_elementos($col);
    $pos = $id === null ? null : mx_buscar_elemento($elementos, $id);
    if ($id !== null && $pos === null) {
        mx_vista('404', ['yo' => $yo], 'No encontrado', 404);
    }
    $el = $pos === null ? ['id' => '', 'publicado' => false] + array_map('mx_vacio', $def['campos']) : $elementos[$pos];
    $version = $pos === null ? '' : mx_version($el);
    $errores = [];
    $aviso = null;
    $accion = $metodo === 'POST' ? (string)($_POST['accion'] ?? '') : '';
    $nombre_el = $def['elemento'] ?? 'elemento';

    if ($accion === 'guardar') {
        $publicado = ($_POST['publicado'] ?? '0') === '1';
        $lectura = new MxLectura(estricto: $publicado);
        try {
            $campos = mx_leer_campos($def['campos'], $_POST['c'] ?? [], $el, '', $lectura);
        } catch (MxFormularioInvalido $e) {
            mx_formulario_invalido($yo, $e);
        }
        $anterior = $el;
        $el = ['id' => $el['id'], 'publicado' => $publicado] + $campos + $anterior;   // se conserva lo que el esquema no declara
        $errores = $lectura->errores;

        if (!$errores) {
            $resultado = 'ok';
            $actual = null;
            $nuevo_id = $id;
            $guardado = mx_contenido_actualizar($col, $yo, $id === null ? 'agregó' : 'editó', function () use (&$nuevo_id) { return $nuevo_id; },
                function (array $datos) use ($def, $id, $el, &$resultado, &$actual, &$nuevo_id): array {
                    $lista = $datos['elementos'];
                    if ($id === null) {
                        $el['id'] = $nuevo_id = mx_nuevo_id($def, $lista, mx_titulo_elemento($def, $el));
                        array_unshift($lista, $el);   // los nuevos aparecen primero
                    } else {
                        $p = mx_buscar_elemento($lista, $id);
                        if ($p === null) {
                            $resultado = 'borrado';
                            return $datos;
                        }
                        if (!hash_equals(mx_version($lista[$p]), (string)($_POST['version'] ?? ''))) {
                            $resultado = 'conflicto';
                            $actual = $lista[$p];
                            return $datos;
                        }
                        $lista[$p] = $el;
                    }
                    $datos['elementos'] = $lista;
                    return $datos;
                });
            if ($resultado === 'ok') {
                mx_redirigir("$col/" . rawurlencode($nuevo_id) . '/?guardado=' . ($guardado ? '1' : '0'));
            }
            if ($resultado === 'borrado') {
                $errores['_'] = "Otra persona quitó este $nombre_el mientras usted lo editaba. Lo que escribió no se guardó.";
            } else {
                $version = mx_version($actual);
                $errores['_'] = "Otra persona guardó este $nombre_el mientras usted lo editaba, y sus cambios no se guardaron "
                              . 'para no borrar los de ella. Abajo sigue lo que usted escribió. Ábralo en otra pestaña para comparar; '
                              . 'si vuelve a guardar, lo suyo reemplazará lo de la otra persona.';
            }
        } else {
            $errores['_'] = 'No se guardó: revise los campos marcados.';
        }
    } elseif ($accion === 'quitar' && $id !== null) {
        $usos = mx_usos($col, $id);
        if (($_POST['confirmar'] ?? '') !== $id) {
            $errores['_quitar'] = 'Para quitarlo, marque la casilla de confirmación.';
        } elseif ($usos) {
            $errores['_quitar'] = 'No se puede quitar porque lo usan: ' . mx_describir_usos($usos)
                                . '. Cámbielos primero, o despublíquelo en lugar de quitarlo.';
        } else {
            mx_contenido_actualizar($col, $yo, 'quitó', $id, function (array $datos) use ($id): array {
                $datos['elementos'] = array_values(array_filter($datos['elementos'], fn($e) => $e['id'] !== $id));
                return $datos;
            });
            mx_redirigir("$col/?quitado=" . rawurlencode(mx_titulo_elemento($def, $el)));
        }
    } elseif ($accion !== '') {
        http_response_code(400);
        exit('Acción desconocida.');
    }

    if (isset($_GET['guardado'])) {
        $aviso = $_GET['guardado'] === '1' ? 'Guardado.' : 'No había cambios que guardar.';
    }
    $titulo = $id === null ? 'Agregar ' . $nombre_el : mx_titulo_elemento($def, $el);
    mx_vista('elemento', [
        'yo' => $yo, 'col' => $col, 'def' => $def, 'el' => $el, 'id' => $id, 'version' => $version,
        'errores' => $errores, 'aviso' => $aviso, 'nombre_el' => $nombre_el,
    ], $titulo, $errores ? 422 : 200);
}

function mx_describir_usos(array $usos): string
{
    $partes = [];
    foreach ($usos as $col => $titulos) {
        $n = count($titulos);
        $partes[] = $n . ' ' . mb_strtolower(mx_def_coleccion($col)['titulo']) . ' (' . implode(', ', array_slice($titulos, 0, 3)) . ($n > 3 ? '…' : '') . ')';
    }
    return implode('; ', $partes);
}

// ===================================================================== documento

function mx_pagina_documento(array $yo, string $nombre, string $metodo): never
{
    $def = mx_def_documento($nombre);
    $doc = mx_leer_documento($nombre);
    $version = mx_version($doc);
    $errores = [];

    if ($metodo === 'POST' && ($_POST['accion'] ?? '') === 'guardar') {
        $lectura = new MxLectura();
        try {
            $campos = mx_leer_campos($def['campos'], $_POST['c'] ?? [], $doc, '', $lectura);
        } catch (MxFormularioInvalido $e) {
            mx_formulario_invalido($yo, $e);
        }
        $nuevo = $campos + $doc;
        $errores = $lectura->errores;
        if (!$errores) {
            $conflicto = false;
            $guardado = mx_contenido_actualizar($nombre, $yo, 'editó', null, function (array $datos) use ($nuevo, &$conflicto): array {
                if (!hash_equals(mx_version($datos), (string)($_POST['version'] ?? ''))) {
                    $conflicto = true;
                    return $datos;
                }
                return $nuevo;
            });
            if (!$conflicto) {
                mx_redirigir("$nombre/?guardado=" . ($guardado ? '1' : '0'));
            }
            $version = mx_version(mx_leer_documento($nombre));
            $errores['_'] = 'Otra persona guardó esta página mientras usted la editaba, y sus cambios no se guardaron para no borrar '
                          . 'los de ella. Abajo sigue lo que usted escribió; si vuelve a guardar, lo suyo reemplazará lo de la otra persona.';
        } else {
            $errores['_'] = 'No se guardó: revise los campos marcados.';
        }
        $doc = $nuevo;
    }

    $aviso = isset($_GET['guardado']) ? ($_GET['guardado'] === '1' ? 'Guardado.' : 'No había cambios que guardar.') : null;
    mx_vista('documento', [
        'yo' => $yo, 'nombre' => $nombre, 'def' => $def, 'doc' => $doc, 'version' => $version, 'errores' => $errores, 'aviso' => $aviso,
    ], $def['titulo'], $errores ? 422 : 200);
}

// ===================================================================== fotos

/**
 * Recibe una foto (ya reducida por el navegador), la vuelve a codificar con GD
 * en medios/{carpeta}/ y responde {ruta, mini} o {error}. La foto queda en el
 * servidor aunque después no se guarde el formulario (ver §6: "limpiar medios
 * sin uso").
 */
function mx_pagina_subir(array $yo): never
{
    header('Content-Type: application/json; charset=utf-8');
    $responder = function (int $codigo, array $datos): never {
        http_response_code($codigo);
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    };
    $carpeta = (string)($_POST['carpeta'] ?? '');
    $def = mx_def_coleccion($carpeta) ?? mx_def_documento($carpeta);
    if (!$def || !mx_puede($yo, $def)) {
        $responder(400, ['error' => 'Destino inválido.']);
    }
    $f = $_FILES['foto'] ?? null;
    if (!is_array($f) || is_array($f['error'])) {
        $responder(400, ['error' => 'No llegó ninguna foto.']);
    }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        $responder(413, ['error' => 'La foto pesa demasiado para el servidor.']);
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        $responder(400, ['error' => 'La foto no llegó completa. Vuelva a intentarlo.']);
    }
    $base = mx_slug((string)($_POST['id'] ?? '') ?: $carpeta);
    $dir = MX_PUBLICO . "/medios/$carpeta";
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException("No se pudo crear medios/$carpeta");
    }
    $nombre = $base . '-' . bin2hex(random_bytes(4));
    try {
        mx_procesar_imagen($f['tmp_name'], "$dir/$nombre");
    } catch (MxErrorImagen $e) {
        $responder(422, ['error' => $e->getMessage()]);
    }
    mx_anotar('cambios.log', "{$yo['usuario']} subió medios/$carpeta/$nombre.webp");
    $responder(200, ['ruta' => "medios/$carpeta/$nombre.webp", 'mini' => mx_sitio("medios/$carpeta/$nombre-m.webp")]);
}

/** Lo más que acepta PHP en una subida (upload_max_filesize y post_max_size), en bytes. El navegador no manda más. */
function mx_limite_subida(): int
{
    $bytes = function (string $v): int {
        $v = trim($v);
        $n = (int)$v;
        return match (strtolower(substr($v, -1))) { 'g' => $n << 30, 'm' => $n << 20, 'k' => $n << 10, default => $n };
    };
    $max = min($bytes((string)ini_get('upload_max_filesize')), $bytes((string)ini_get('post_max_size')) - 64 * 1024);
    return max(256 * 1024, min($max, MX_IMG_PESO_MAX));
}
