<?php
/**
 * MixiSite: el esquema del sitio y los archivos de datos/contenido/.
 *
 * Un documento (sitio, inicio…) es un objeto con los campos del esquema.
 * Una colección (productos, marcas…) es {"elementos": [...]}, cada elemento
 * con "id" (no cambia nunca) y "publicado". El orden del arreglo es el orden
 * en que se muestra. Ver docs/diseno-v1.md §3 y §4.
 *
 * Todo guardado pasa por mx_contenido_actualizar(): bloqueo, copia previa en
 * datos/historial/ y una línea en datos/registro/cambios.log con quién fue.
 *
 * Historial: datos/historial/{nombre}/AAAAMMDD-HHMMSS-{usuario}-{8 hex}.json guarda el estado ANTERIOR a cada cambio
 * (un archivo de contenido tal cual, restaurable a mano por FTP) y un índice,
 * indice.jsonl, con una línea por copia: {archivo, fecha, usuario, accion, id}.
 * El estado POSTERIOR a un cambio es la copia siguiente, o el archivo actual.
 */

declare(strict_types=1);

const MX_HISTORIAL_MAX = 200;          // copias que se guardan por archivo; las más viejas se borran
const MX_RUTAS_EDITOR = ['entrar', 'salir', 'clave', 'usuarios', 'recursos', 'subir', 'historial', 'correo'];

function mx_esquema(): array
{
    static $esquema = null;
    if ($esquema === null) {
        $esquema = mx_json_leer(MX_DATOS . '/esquema.json');
        foreach (array_merge(array_keys($esquema['documentos'] ?? []), array_keys($esquema['colecciones'] ?? [])) as $n) {
            if (!preg_match('/^[a-z0-9_]+$/', $n) || in_array($n, MX_RUTAS_EDITOR, true)) {
                throw new DomainException("esquema.json: «{$n}» no sirve como nombre de documento o colección.");
            }
        }
    }
    return $esquema;
}

/**
 * ¿Puede este usuario ver y editar este documento o colección? Lo marcado en el
 * esquema con "rol": "webmaster" (contenidos especiales: piezas de la maqueta
 * que se ajustan sin tocar código) es solo para el webmaster.
 */
function mx_puede(array $yo, array $def): bool
{
    return ($def['rol'] ?? null) === null || $yo['rol'] === 'webmaster';
}

function mx_def_documento(string $nombre): ?array
{
    return mx_esquema()['documentos'][$nombre] ?? null;
}

function mx_def_coleccion(string $nombre): ?array
{
    return mx_esquema()['colecciones'][$nombre] ?? null;
}

function mx_archivo_contenido(string $nombre): string
{
    return MX_DATOS . "/contenido/$nombre.json";
}

function mx_leer_documento(string $nombre): array
{
    return mx_json_leer(mx_archivo_contenido($nombre), []);
}

/** @return array<int, array> los elementos, en su orden (publicados o no) */
function mx_leer_elementos(string $coleccion): array
{
    return mx_json_leer(mx_archivo_contenido($coleccion), ['elementos' => []])['elementos'];
}

function mx_buscar_elemento(array $elementos, string $id): ?int
{
    foreach ($elementos as $i => $el) {
        if ($el['id'] === $id) {
            return $i;
        }
    }
    return null;
}

/** Versión de un documento o elemento: si cambia entre abrir y guardar, alguien más guardó. */
function mx_version(mixed $datos): string
{
    return substr(hash('sha256', json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), 0, 16);
}

/** El primer campo de texto obligatorio: nombre, título… Con él se nombra el elemento y se arma su id. */
function mx_campo_titulo(array $def): string
{
    foreach ($def['campos'] as $k => $c) {
        if ($c['tipo'] === 'texto' && !empty($c['requerido'])) {
            return $k;
        }
    }
    return array_key_first($def['campos']);
}

function mx_titulo_elemento(array $def, array $el): string
{
    $t = trim((string)($el[mx_campo_titulo($def)] ?? ''));
    return $t !== '' ? $t : $el['id'];
}

/** @return array<string, string> id => nombre, de todos los elementos de una colección */
function mx_nombres(string $coleccion): array
{
    static $memo = [];
    if (!isset($memo[$coleccion])) {
        $def = mx_def_coleccion($coleccion);
        $memo[$coleccion] = [];
        foreach (mx_leer_elementos($coleccion) as $el) {
            $memo[$coleccion][$el['id']] = mx_titulo_elemento($def, $el) . (empty($el['publicado']) ? ' (no publicado)' : '');
        }
    }
    return $memo[$coleccion];
}

/** "Cama Pediátrica KB-600" → "cama-pediatrica-kb-600" */
function mx_slug(string $texto): string
{
    $t = mb_strtolower($texto);
    $t = strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', 'à' => 'a',
                    'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u', 'â' => 'a', 'ê' => 'e', 'î' => 'i', 'ô' => 'o',
                    'û' => 'u', 'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o', 'ç' => 'c', '₂' => '2', '²' => '2', '³' => '3']);
    $t = trim(preg_replace('/[^a-z0-9]+/', '-', $t) ?? '', '-');
    $t = trim(substr($t, 0, 60), '-');
    return $t !== '' ? $t : 'elemento';
}

/** Id nuevo, único en la colección y que no choque con las direcciones fijas del sitio ("reservados" del esquema). */
function mx_nuevo_id(array $def, array $elementos, string $titulo): string
{
    $usados = array_flip(array_merge(array_column($elementos, 'id'), $def['reservados'] ?? [], ['nuevo']));
    $base = mx_slug($titulo);
    $id = $base;
    for ($n = 2; isset($usados[$id]); $n++) {
        $id = "$base-$n";
    }
    return $id;
}

/**
 * Dirección pública de un documento o elemento, según la "ruta" del esquema
 * ("{id}", "noticias/{id}", "" para la portada). null si no tiene página propia.
 */
function mx_url_publica(array $def, ?string $id = null): ?string
{
    if (!array_key_exists('ruta', $def)) {
        return null;
    }
    $r = str_replace('{id}', (string)$id, $def['ruta']);
    return mx_sitio($r !== '' ? trim($r, '/') . '/' : '');
}

/**
 * Lee, cambia y escribe un archivo de contenido con el bloqueo tomado.
 * $cambio recibe los datos actuales y devuelve los nuevos (o los mismos, si
 * decide no cambiar nada). Si hubo cambio, el estado anterior queda en el
 * historial. Devuelve true si se guardó algo.
 */
/**
 * @param string $accion verbo para el historial y el registro: editó, agregó, quitó, movió, restauró
 * @param string|Closure|null $id elemento afectado (null en un documento). Puede ser una función:
 *        se evalúa después del cambio, cuando ya se conoce el id de un elemento nuevo.
 */
function mx_contenido_actualizar(string $nombre, array $yo, string $accion, string|Closure|null $id, callable $cambio): bool
{
    $guardado = false;
    $vacio = mx_def_coleccion($nombre) ? ['elementos' => []] : [];
    mx_json_actualizar(mx_archivo_contenido($nombre), function (array $datos) use ($nombre, $yo, $accion, &$id, $cambio, &$guardado): array {
        $nuevo = $cambio($datos);
        if ($nuevo !== $datos) {
            $id = $id instanceof Closure ? $id() : $id;
            mx_historial_guardar($nombre, $datos, $yo['usuario'], $accion, $id);
            $guardado = true;
        }
        return $nuevo;
    }, $vacio);
    if ($guardado) {
        mx_anotar('cambios.log', "{$yo['usuario']} $accion $nombre" . ($id !== null ? "/$id" : ''));
    }
    return $guardado;
}

/** Copia del estado anterior: datos/historial/{nombre}/AAAAMMDD-HHMMSS-{usuario}-xxxx.json */
/** Se llama con el archivo de contenido bloqueado, así que el índice no necesita otro bloqueo. */
function mx_historial_guardar(string $nombre, array $datos, string $usuario, string $accion, ?string $id): void
{
    $dir = mx_carpeta(MX_DATOS . "/historial/$nombre");
    do {   // nombre único: con el archivo bloqueado, nadie más puede crear el mismo entre la prueba y la escritura
        $archivo = sprintf('%s-%s-%s', date('Ymd-His'), $usuario, bin2hex(random_bytes(4)));
    } while (is_file("$dir/$archivo.json"));
    mx_json_escribir_sin_bloqueo("$dir/$archivo.json", $datos);
    $linea = ['archivo' => $archivo, 'fecha' => (new DateTimeImmutable())->format('Y-m-d\\TH:i:s.uP'), 'usuario' => $usuario, 'accion' => $accion, 'id' => $id];
    file_put_contents("$dir/indice.jsonl", json_encode($linea, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND);

    $indice = mx_historial_indice($nombre);
    if (count($indice) > MX_HISTORIAL_MAX) {
        $sobran = array_slice($indice, 0, count($indice) - MX_HISTORIAL_MAX);
        foreach ($sobran as $e) {
            @unlink("$dir/{$e['archivo']}.json");
        }
        $quedan = array_slice($indice, count($sobran));
        $texto = implode('', array_map(fn($e) => json_encode($e, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", $quedan));
        $tmp = "$dir/indice.jsonl.tmp";
        file_put_contents($tmp, $texto);
        rename($tmp, "$dir/indice.jsonl");
    }
}

/** @return list<array> las copias de un archivo, de la más vieja a la más nueva */
function mx_historial_indice(string $nombre): array
{
    $lineas = @file(MX_DATOS . "/historial/$nombre/indice.jsonl", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $res = [];
    foreach ($lineas as $l) {
        $e = json_decode($l, true);
        if (is_array($e) && isset($e['archivo']) && preg_match('/^[0-9]{8}-[0-9]{6}-[a-z0-9._-]+-[0-9a-f]{4,8}$/', $e['archivo'])) {
            $res[] = $e + ['nombre' => $nombre];
        }
    }
    return $res;
}

/**
 * Dónde se usa un elemento: campos referencia/referencias de otras colecciones
 * que apuntan a él. @return array<string, string[]> colección => títulos
 */
function mx_usos(string $coleccion, string $id): array
{
    $usos = [];
    foreach (mx_esquema()['colecciones'] as $otra => $def) {
        $campos = array_filter($def['campos'], fn($c) => in_array($c['tipo'], ['referencia', 'referencias'], true)
                                                         && ($c['coleccion'] ?? '') === $coleccion);
        if (!$campos) {
            continue;
        }
        foreach (mx_leer_elementos($otra) as $el) {
            foreach ($campos as $k => $c) {
                if (in_array($id, (array)($el[$k] ?? []), true)) {
                    $usos[$otra][] = mx_titulo_elemento($def, $el);
                    break;
                }
            }
        }
    }
    return $usos;
}
