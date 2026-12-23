<?php
/**
 * MixiSite: los tipos de campo del esquema (docs/diseno-v1.md §3).
 *
 * Para cada tipo hay dos cosas: cómo se lee y valida lo que llega del
 * formulario (mx_leer_*) y cómo se dibuja (mx_html_*). Los nombres de los
 * campos del formulario siguen la forma de los datos:
 *   c[nombre]   c[caracteristicas][0][texto]   c[imagenes][2][alt]   c[mision][imagen][ruta]
 *
 * Lo que llega con una forma que el esquema no declara (un campo de más, una
 * lista donde va un texto) no es un error de quien escribe sino un formulario
 * alterado: se rechaza el guardado entero (MxFormularioInvalido).
 */

declare(strict_types=1);

final class MxFormularioInvalido extends RuntimeException {}

const MX_TIPOS = ['texto', 'parrafos', 'correo', 'telefono', 'enlace', 'video', 'fecha', 'numero', 'interruptor',
                  'imagen', 'galeria', 'lista', 'grupo', 'referencia', 'referencias'];

/**
 * Contexto de una lectura: $estricto pide que se cumplan "requerido" y "min".
 * Un elemento no publicado se puede guardar incompleto (borrador); el formato y
 * los largos máximos se exigen siempre.
 */
final class MxLectura
{
    /** @var array<string, string> ruta del campo (caracteristicas.0.texto) => mensaje */
    public array $errores = [];
    public function __construct(public bool $estricto = true) {}
    public function error(string $ruta, string $mensaje): void { $this->errores[$ruta] ??= $mensaje; }
}

// ===================================================================== lectura

/** Lee los campos declarados; todo lo demás que venga es un formulario alterado. */
function mx_leer_campos(array $campos, mixed $entrada, array $anterior, string $ruta, MxLectura $l): array
{
    $entrada ??= [];
    if (!is_array($entrada)) {
        throw new MxFormularioInvalido("Se esperaban campos en «{$ruta}».");
    }
    foreach (array_keys($entrada) as $k) {
        if (!isset($campos[$k])) {
            throw new MxFormularioInvalido("Campo no declarado en el esquema: «{$ruta}{$k}».");
        }
    }
    $res = [];
    foreach ($campos as $k => $def) {
        $res[$k] = mx_leer_campo($def, $entrada[$k] ?? null, $anterior[$k] ?? null, $ruta . $k, $l);
    }
    return $res;
}

function mx_leer_campo(array $def, mixed $v, mixed $anterior, string $ruta, MxLectura $l): mixed
{
    if (!empty($def['solo_lectura'])) {
        return $anterior ?? mx_vacio($def);
    }
    $requerido = !empty($def['requerido']) && $l->estricto;
    switch ($def['tipo']) {
        case 'texto':
        case 'correo':
        case 'telefono':
        case 'enlace':
        case 'video':
        case 'fecha':
            $s = mx_texto_una_linea(mx_cadena($v, $ruta));
            if ($s === '') {
                if ($requerido) $l->error($ruta, 'Este dato es obligatorio.');
                return '';
            }
            if (isset($def['max']) && mb_strlen($s) > $def['max']) {
                $l->error($ruta, "Tiene " . mb_strlen($s) . " caracteres; el máximo es {$def['max']}.");
            }
            if ($e = mx_error_formato($def['tipo'], $s)) {
                $l->error($ruta, $e);
            }
            return $s;

        case 'parrafos':
            $s = mx_texto_parrafos(mx_cadena($v, $ruta));
            if ($s === '' && $requerido) $l->error($ruta, 'Este texto es obligatorio.');
            if (isset($def['max']) && mb_strlen($s) > $def['max']) {
                $l->error($ruta, "Tiene " . mb_strlen($s) . " caracteres; el máximo es {$def['max']}.");
            }
            return $s;

        case 'interruptor':
            return mx_cadena($v, $ruta) === '1';

        case 'numero':   // entero; vacío = null
            $s = trim(mx_cadena($v, $ruta));
            if ($s === '') {
                if ($requerido) $l->error($ruta, 'Este dato es obligatorio.');
                return null;
            }
            if (!preg_match('/^-?\d{1,9}$/', $s)) {
                $l->error($ruta, 'Escriba un número entero, sin puntos ni comas.');
                return null;
            }
            $n = (int)$s;
            if (isset($def['min']) && $n < $def['min']) $l->error($ruta, "El mínimo es {$def['min']}.");
            if (isset($def['max']) && $n > $def['max']) $l->error($ruta, "El máximo es {$def['max']}.");
            return $n;

        case 'imagen':
            $img = mx_leer_imagen($v, $ruta, $l);
            if ($img === null && $requerido) $l->error($ruta, 'Falta la foto.');
            return $img;

        case 'galeria':
            $fotos = [];
            foreach (mx_filas($v, $ruta) as $fila) {
                if ($img = mx_leer_imagen($fila, "$ruta." . count($fotos), $l)) {
                    $fotos[] = $img;
                }
            }
            mx_revisar_cantidad($def, count($fotos), $ruta, $l, 'fotos');
            return $fotos;

        case 'lista':
            $anteriores = is_array($anterior) ? array_values($anterior) : [];
            $filas = [];
            foreach (mx_filas($v, $ruta) as $i => $fila) {
                // Cada fila se lee aparte: si queda en blanco se descarta con sus errores, y los de las
                // siguientes se anotan con el número que tendrán al volver a mostrar el formulario.
                $sub = new MxLectura($l->estricto);
                $leida = mx_leer_campos($def['campos'], $fila, $anteriores[$i] ?? [], "$ruta." . count($filas) . '.', $sub);
                if (empty($def['fija']) && mx_fila_vacia($def['campos'], $leida)) {
                    continue;   // fila agregada y dejada en blanco: no cuenta
                }
                $l->errores += $sub->errores;
                $filas[] = $leida;
            }
            if (!empty($def['fija']) && count($filas) !== count($anteriores)) {
                throw new MxFormularioInvalido("La lista «{$ruta}» es fija: no se pueden agregar ni quitar filas.");
            }
            mx_revisar_cantidad($def, count($filas), $ruta, $l, 'filas');
            return $filas;

        case 'grupo':
            return mx_leer_campos($def['campos'], $v, is_array($anterior) ? $anterior : [], "$ruta.", $l);

        case 'referencia':
            $s = mx_cadena($v, $ruta);
            if ($s === '') {
                if ($requerido) $l->error($ruta, 'Elija una opción.');
                return '';
            }
            if (!isset(mx_nombres($def['coleccion'])[$s])) {
                $l->error($ruta, 'Esa opción ya no existe.');
            }
            return $s;

        case 'referencias':
            $ids = [];
            foreach (mx_filas($v, $ruta) as $s) {
                $s = mx_cadena($s, $ruta);
                if ($s !== '' && !in_array($s, $ids, true)) {
                    if (!isset(mx_nombres($def['coleccion'])[$s])) {
                        $l->error($ruta, 'Una de las opciones ya no existe.');
                        continue;
                    }
                    $ids[] = $s;
                }
            }
            mx_revisar_cantidad($def, count($ids), $ruta, $l, 'opciones');
            return $ids;
    }
    throw new DomainException("esquema.json: tipo de campo desconocido «{$def['tipo']}» en «{$ruta}».");
}

function mx_cadena(mixed $v, string $ruta): string
{
    if ($v === null) return '';
    if (!is_string($v)) throw new MxFormularioInvalido("Se esperaba un texto en «{$ruta}».");
    if (!mb_check_encoding($v, 'UTF-8')) throw new MxFormularioInvalido("Texto con codificación inválida en «{$ruta}».");
    return $v;
}

/** Filas de una lista: índices numéricos, en orden. */
function mx_filas(mixed $v, string $ruta): array
{
    if ($v === null || $v === '') return [];
    if (!is_array($v)) throw new MxFormularioInvalido("Se esperaba una lista en «{$ruta}».");
    foreach (array_keys($v) as $k) {
        if (!is_int($k)) throw new MxFormularioInvalido("Fila inválida en «{$ruta}».");
    }
    ksort($v);
    return array_values($v);
}

function mx_fila_vacia(array $campos, array $fila): bool
{
    foreach ($campos as $k => $def) {
        $v = $fila[$k] ?? null;
        if ($def['tipo'] === 'interruptor' ? $v === true : ($v !== '' && $v !== null && $v !== [])) {
            return false;
        }
    }
    return true;
}

function mx_revisar_cantidad(array $def, int $n, string $ruta, MxLectura $l, string $que): void
{
    if (isset($def['max']) && $n > $def['max']) {
        $l->error($ruta, "Hay $n $que; el máximo es {$def['max']}.");
    } elseif ($l->estricto && $n < ($def['min'] ?? (!empty($def['requerido']) ? 1 : 0))) {
        $min = $def['min'] ?? 1;
        $l->error($ruta, $min === 1 ? 'Hace falta al menos una.' : "Hacen falta al menos $min.");
    }
}

/** {ruta, alt} o null. La ruta solo puede ser un archivo de medios/ que exista (lo subió el editor). */
function mx_leer_imagen(mixed $v, string $ruta, MxLectura $l): ?array
{
    if ($v === null || $v === '') return null;
    if (!is_array($v) || array_diff(array_keys($v), ['ruta', 'alt'])) {
        throw new MxFormularioInvalido("Foto inválida en «{$ruta}».");
    }
    $r = mx_cadena($v['ruta'] ?? null, $ruta);
    if ($r === '') return null;
    if (!preg_match('~^medios/[a-z0-9_-]+/[a-z0-9_-]+\.webp$~', $r)) {
        throw new MxFormularioInvalido("Ruta de foto inválida en «{$ruta}».");
    }
    if (!is_file(MX_PUBLICO . '/' . $r)) {
        $l->error($ruta, 'Esta foto ya no está en el servidor. Vuelva a subirla.');
    }
    $alt = mx_texto_una_linea(mx_cadena($v['alt'] ?? null, $ruta));
    if (mb_strlen($alt) > 200) {
        $l->error("$ruta.alt", 'La descripción de la foto puede tener hasta 200 caracteres.');
    }
    return ['ruta' => $r, 'alt' => $alt];
}

function mx_texto_una_linea(string $s): string
{
    $s = preg_replace('/[\x00-\x1F\x7F\x{2028}\x{2029}]+/u', ' ', $s) ?? '';
    return trim(preg_replace('/ {2,}/', ' ', $s) ?? '');
}

/** Párrafos: saltos de línea normalizados, una línea en blanco entre párrafos, sin caracteres de control. */
function mx_texto_parrafos(string $s): string
{
    $s = str_replace(["\r\n", "\r"], "\n", $s);
    $s = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]+/u', '', $s) ?? '';
    $s = preg_replace('/[ \t]+$/m', '', $s) ?? '';
    $s = preg_replace('/\n{3,}/', "\n\n", $s) ?? '';
    return trim($s);
}

function mx_error_formato(string $tipo, string $s): ?string
{
    return match ($tipo) {
        'correo'   => filter_var($s, FILTER_VALIDATE_EMAIL) ? null : 'No parece una dirección de correo.',
        'telefono' => preg_match('/^\+?[0-9][0-9 ()\-.]{4,24}$/', $s) ? null : 'Use solo números, espacios, guiones y + al comienzo.',
        'enlace'   => preg_match('~^https?://[^\s/$.?#][^\s]*$~i', $s) && filter_var($s, FILTER_VALIDATE_URL) ? null
                      : 'Pegue la dirección completa, empezando por https://',
        'video'    => preg_match('~^https://(www\.|m\.)?(youtube\.com/(watch\?(.*&)?v=|shorts/|embed/)|youtu\.be/)[\w-]{6,}~', $s) ? null
                      : 'Pegue el enlace de YouTube del video (https://youtu.be/… o https://www.youtube.com/watch?v=…).',
        'fecha'    => (($f = DateTime::createFromFormat('!Y-m-d', $s)) && $f->format('Y-m-d') === $s) ? null : 'Fecha inválida.',
        default    => null,
    };
}

function mx_vacio(array $def): mixed
{
    return match ($def['tipo']) {
        'interruptor' => false,
        'imagen', 'numero' => null,
        'galeria', 'lista', 'referencias' => [],
        'grupo' => array_map('mx_vacio', $def['campos']),
        default => '',
    };
}

// ===================================================================== dibujo

/** Etiqueta de un campo: la del esquema, o su clave con las tildes que el código no lleva. */
function mx_etiqueta(string $clave, array $def): string
{
    if (isset($def['etiqueta'])) {
        return $def['etiqueta'];
    }
    static $tildes = ['descripcion' => 'descripción', 'caracteristicas' => 'características', 'imagenes' => 'imágenes',
        'areas' => 'áreas', 'area' => 'área', 'mision' => 'misión', 'vision' => 'visión', 'razon' => 'razón',
        'telefono' => 'teléfono', 'direccion' => 'dirección', 'titulo' => 'título', 'subtitulo' => 'subtítulo',
        'presentacion' => 'presentación', 'boton' => 'botón', 'pagina' => 'página', 'numero' => 'número',
        'ubicacion' => 'ubicación', 'informacion' => 'información', 'categoria' => 'categoría',
        'categorias' => 'categorías', 'galeria' => 'galería', 'whatsapp' => 'WhatsApp', 'codigo' => 'código'];
    $palabras = array_map(fn($p) => $tildes[$p] ?? $p, explode('_', $clave));
    $t = implode(' ', $palabras);
    return mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1);
}

/** @param string $nombre nombre en el formulario sin el campo (c, c[mision], c[lista][3]) @param string $ruta ruta de errores (mision.) */
function mx_html_campos(array $campos, array $valores, string $nombre, string $ruta, array $errores, int $prof = 0): string
{
    $html = '';
    foreach ($campos as $k => $def) {
        $html .= mx_html_campo($k, $def, $valores[$k] ?? mx_vacio($def), "{$nombre}[{$k}]", $ruta . $k, $errores, $prof);
    }
    return $html;
}

function mx_html_campo(string $clave, array $def, mixed $v, string $nombre, string $ruta, array $errores, int $prof): string
{
    $etiqueta = mx_e(mx_etiqueta($clave, $def));
    $err = isset($errores[$ruta]) ? '<span class="campo__error">' . mx_e($errores[$ruta]) . '</span>' : '';
    $ayuda = isset($def['ayuda']) ? '<span class="ayuda">' . mx_e($def['ayuda']) . '</span>' : '';
    $marca = !empty($def['requerido']) || ($def['tipo'] !== 'numero' && ($def['min'] ?? 0) > 0) ? ' <span class="obligatorio" title="obligatorio">*</span>' : '';
    $clase = 'campo campo--' . $def['tipo'] . ($err ? ' campo--error' : '');
    $n = mx_e($nombre);

    if (!empty($def['solo_lectura'])) {
        return "<div class=\"$clase campo--fijo\"><span class=\"campo__etiqueta\">$etiqueta</span><span class=\"campo__fijo\">"
             . mx_e(is_scalar($v) ? (string)$v : '') . "</span></div>";
    }

    switch ($def['tipo']) {
        case 'texto':
        case 'correo':
        case 'telefono':
        case 'enlace':
        case 'video':
        case 'fecha':
            $tipo = ['correo' => 'email', 'telefono' => 'tel', 'enlace' => 'url', 'video' => 'url', 'fecha' => 'date'][$def['tipo']] ?? 'text';
            $max = isset($def['max']) ? ' maxlength="' . (int)$def['max'] . '" data-contador' : '';
            $extra = $def['tipo'] === 'video' ? ' placeholder="https://youtu.be/…"' : '';
            return "<label class=\"$clase\"><span class=\"campo__etiqueta\">$etiqueta$marca</span>"
                 . "<input type=\"$tipo\" name=\"$n\" value=\"" . mx_e($v) . "\"$max$extra>$ayuda$err</label>";

        case 'parrafos':
            $max = isset($def['max']) ? ' maxlength="' . (int)$def['max'] . '" data-contador' : '';
            $filas = max(3, min(14, (int)ceil(($def['max'] ?? 600) / 160)));
            return "<label class=\"$clase\"><span class=\"campo__etiqueta\">$etiqueta$marca</span>"
                 . "<textarea name=\"$n\" rows=\"$filas\"$max>" . mx_e($v) . "</textarea>"
                 . ($ayuda ?: '<span class="ayuda">Deje una línea en blanco para empezar otro párrafo.</span>') . "$err</label>";

        case 'numero':
            $lim = (isset($def['min']) ? ' min="' . (int)$def['min'] . '"' : '') . (isset($def['max']) ? ' max="' . (int)$def['max'] . '"' : '');
            return "<label class=\"$clase\"><span class=\"campo__etiqueta\">$etiqueta$marca</span>"
                 . "<input type=\"number\" step=\"1\" inputmode=\"numeric\" name=\"$n\" value=\"" . mx_e($v ?? '') . "\"$lim>$ayuda$err</label>";

        case 'interruptor':
            return "<div class=\"$clase\"><input type=\"hidden\" name=\"$n\" value=\"0\">"
                 . "<label class=\"casilla\"><input type=\"checkbox\" name=\"$n\" value=\"1\"" . ($v ? ' checked' : '') . "> $etiqueta</label>$ayuda$err</div>";

        case 'referencia':
            $ops = '<option value="">— Elija —</option>';
            foreach (mx_nombres($def['coleccion']) as $id => $t) {
                $ops .= '<option value="' . mx_e($id) . '"' . ($id === $v ? ' selected' : '') . '>' . mx_e($t) . '</option>';
            }
            return "<label class=\"$clase\"><span class=\"campo__etiqueta\">$etiqueta$marca</span><select name=\"$n\">$ops</select>$ayuda$err</label>";

        case 'referencias':
            $cajas = '';
            foreach (mx_nombres($def['coleccion']) as $id => $t) {
                $cajas .= '<label class="casilla"><input type="checkbox" name="' . $n . '[]" value="' . mx_e($id) . '"'
                        . (in_array($id, (array)$v, true) ? ' checked' : '') . '> ' . mx_e($t) . '</label>';
            }
            return "<fieldset class=\"$clase\"><legend class=\"campo__etiqueta\">$etiqueta$marca</legend><div class=\"casillas\">$cajas</div>$ayuda$err</fieldset>";

        case 'grupo':
            return "<fieldset class=\"$clase\"><legend class=\"campo__etiqueta\">$etiqueta</legend>$ayuda"
                 . mx_html_campos($def['campos'], is_array($v) ? $v : [], $nombre, "$ruta.", $errores, $prof) . "</fieldset>";

        case 'imagen':
            return "<fieldset class=\"$clase\" data-foto data-nombre=\"$n\"><legend class=\"campo__etiqueta\">$etiqueta$marca</legend>"
                 . mx_html_foto($nombre, is_array($v) ? $v : null, $ruta, $errores, false)
                 . "<div class=\"foto__acciones\"><label class=\"boton boton--secundario\">Elegir foto"
                 . "<input type=\"file\" accept=\"image/jpeg,image/png,image/webp\" data-subir hidden></label>"
                 . "<button type=\"button\" class=\"enlace\" data-accion=\"quitar-foto\">Quitar la foto</button></div>"
                 . "$ayuda$err</fieldset>";

        case 'galeria':
            $filas = '';
            foreach (array_values((array)$v) as $i => $img) {
                $filas .= mx_html_fila_galeria("{$nombre}[$i]", $img, "$ruta.$i", $errores);
            }
            $plantilla = mx_html_fila_galeria("{$nombre}[__{$prof}__]", null, '', []);
            $max = isset($def['max']) ? ' data-max="' . (int)$def['max'] . '"' : '';
            return "<fieldset class=\"$clase\" data-lista data-nombre=\"$n\" data-prof=\"$prof\"$max>"
                 . "<legend class=\"campo__etiqueta\">$etiqueta$marca</legend>$ayuda"
                 . "<ol class=\"galeria\" data-filas>$filas</ol><template>$plantilla</template>"
                 . "<label class=\"boton boton--secundario\" data-agregar>Agregar fotos"
                 . "<input type=\"file\" accept=\"image/jpeg,image/png,image/webp\" multiple data-subir hidden></label>"
                 . "<span class=\"ayuda\">La primera foto es la principal. Se reducen en su equipo antes de subirlas.</span>$err</fieldset>";

        case 'lista':
            $fija = !empty($def['fija']);
            $filas = '';
            foreach (array_values((array)$v) as $i => $fila) {
                $filas .= mx_html_fila_lista($def, "{$nombre}[$i]", $fila, "$ruta.$i.", $errores, $prof + 1, $fija);
            }
            $plantilla = $fija ? '' : '<template>' . mx_html_fila_lista($def, "{$nombre}[__{$prof}__]", [], '', [], $prof + 1, false) . '</template>';
            $max = isset($def['max']) ? ' data-max="' . (int)$def['max'] . '"' : '';
            $boton = $fija ? '' : '<button type="button" class="boton boton--secundario" data-accion="agregar">Agregar</button>';
            return "<fieldset class=\"$clase\" data-lista data-nombre=\"$n\" data-prof=\"$prof\"$max>"
                 . "<legend class=\"campo__etiqueta\">$etiqueta$marca</legend>$ayuda$err"
                 . "<ol class=\"lista\" data-filas>$filas</ol>$plantilla$boton</fieldset>";
    }
    throw new DomainException("esquema.json: tipo de campo desconocido «{$def['tipo']}».");
}

function mx_html_botones_fila(bool $quitar = true): string
{
    return '<div class="fila__botones">'
         . '<button type="button" class="boton-icono" data-accion="subir" title="Subir" aria-label="Subir">↑</button>'
         . '<button type="button" class="boton-icono" data-accion="bajar" title="Bajar" aria-label="Bajar">↓</button>'
         . ($quitar ? '<button type="button" class="boton-icono boton-icono--quitar" data-accion="quitar" title="Quitar" aria-label="Quitar">✕</button>' : '')
         . '</div>';
}

function mx_html_fila_lista(array $def, string $nombre, array $fila, string $ruta, array $errores, int $prof, bool $fija): string
{
    $uno = count($def['campos']) === 1 ? ' fila__campos--uno' : '';
    return '<li class="fila" data-fila><div class="fila__campos' . $uno . '">'
         . mx_html_campos($def['campos'], $fila, $nombre, $ruta, $errores, $prof)
         . '</div>' . ($fija ? '' : mx_html_botones_fila()) . '</li>';
}

function mx_html_fila_galeria(string $nombre, ?array $img, string $ruta, array $errores): string
{
    return '<li class="fila fila--foto" data-fila data-foto>' . mx_html_foto($nombre, $img, $ruta, $errores, true)
         . mx_html_botones_fila() . '</li>';
}

/** Miniatura, ruta (oculta) y texto alternativo de una foto. */
function mx_html_foto(string $nombre, ?array $img, string $ruta, array $errores, bool $en_galeria): string
{
    $r = (string)($img['ruta'] ?? '');
    $mini = $r !== '' ? mx_sitio(preg_replace('/\.webp$/', '-m.webp', $r)) : '';
    $n = mx_e($nombre);
    $err = '';
    foreach ([$ruta, "$ruta.alt"] as $k) {
        if ($ruta !== '' && isset($errores[$k])) $err .= '<span class="campo__error">' . mx_e($errores[$k]) . '</span>';
    }
    return '<div class="foto' . ($r === '' ? ' foto--vacia' : '') . '">'
         . '<img class="foto__mini" src="' . mx_e($mini) . '" alt=""' . ($r === '' ? ' hidden' : '') . '>'
         . ($en_galeria ? '' : '<span class="foto__nada"' . ($r === '' ? '' : ' hidden') . '>Sin foto</span>')
         . '<input type="hidden" name="' . $n . '[ruta]" value="' . mx_e($r) . '" data-ruta>'
         . '<label class="foto__alt">Qué se ve en la foto <span class="ayuda">(para buscadores y lectores de pantalla)</span>'
         . '<input name="' . $n . '[alt]" value="' . mx_e($img['alt'] ?? '') . '" maxlength="200"></label>'
         . $err . '</div>';
}

/** Valor de un campo como texto corto, para las columnas de una tabla. */
function mx_mostrar(array $def, mixed $v): string
{
    return match ($def['tipo']) {
        'interruptor' => $v ? 'Sí' : 'No',
        'referencia'  => mx_nombres($def['coleccion'])[$v] ?? (string)$v,
        'referencias' => implode(', ', array_map(fn($id) => mx_nombres($def['coleccion'])[$id] ?? $id, (array)$v)),
        'fecha'       => $v ? date('d/m/Y', strtotime($v)) : '',
        'imagen'      => $v ? 'Sí' : '',
        'galeria', 'lista' => (string)count((array)$v),
        'numero'      => $v === null ? '' : (string)$v,
        default       => is_scalar($v) ? (string)$v : '',
    };
}
