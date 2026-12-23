<?php
/** @var array $yo @var string $col @var array $def @var array $elementos @var bool $ordenable @var ?string $aviso */
$foto = null;   // primer campo de foto: su miniatura va en la primera columna
foreach ($def['campos'] as $k => $c) {
    if (in_array($c['tipo'], ['imagen', 'galeria'], true)) { $foto = $k; break; }
}
$mini = function (array $el) use ($foto, $def): string {
    $v = $el[$foto] ?? null;
    $img = $def['campos'][$foto]['tipo'] === 'galeria' ? ($v[0] ?? null) : $v;
    return $img ? mx_sitio(preg_replace('/\.webp$/', '-m.webp', $img['ruta'])) : '';
};
$titulo_campo = mx_campo_titulo($def);
$columnas = $def['columnas'] ?? [$titulo_campo, 'publicado'];
?>
<p class="migas"><a href="<?= mx_url() ?>">Inicio</a> › <?= mx_e($def['titulo']) ?></p>
<div class="encabezado">
  <h1><?= mx_e($def['titulo']) ?> <span class="encabezado__cuenta"><?= count($elementos) ?></span></h1>
  <a class="boton" href="<?= mx_url("$col/nuevo/") ?>">Agregar <?= mx_e($def['elemento'] ?? 'elemento') ?></a>
</div>
<?php if ($aviso): ?><p class="aviso aviso--bien" role="status"><?= mx_e($aviso) ?></p><?php endif ?>
<?php if (count($elementos) > 8): ?>
<label class="buscador"><span class="visualmente-oculto">Buscar</span>
  <input type="search" placeholder="Buscar…" data-filtrar="tabla-<?= mx_e($col) ?>" autocomplete="off"></label>
<?php endif ?>

<table class="tabla tabla--elementos" id="tabla-<?= mx_e($col) ?>">
  <thead><tr>
    <?php if ($foto): ?><th class="tabla__foto"><span class="visualmente-oculto">Foto</span></th><?php endif ?>
    <?php foreach ($columnas as $c): ?><th><?= $c === 'publicado' ? 'Estado' : mx_e(mx_etiqueta($c, $def['campos'][$c])) ?></th><?php endforeach ?>
    <?php if ($ordenable): ?><th class="tabla__orden">Orden</th><?php endif ?>
  </tr></thead>
  <tbody>
  <?php foreach ($elementos as $i => $el): $url = mx_url("$col/" . rawurlencode($el['id']) . '/'); ?>
    <tr id="el-<?= mx_e($el['id']) ?>"<?= empty($el['publicado']) ? ' class="tabla__oculto"' : '' ?>>
      <?php if ($foto): $m = $mini($el); ?><td class="tabla__foto"><?php if ($m): ?><img src="<?= mx_e($m) ?>" alt="" loading="lazy"><?php endif ?></td><?php endif ?>
      <?php foreach ($columnas as $j => $c): ?>
      <td><?php if ($c === 'publicado'): ?>
        <span class="etiqueta <?= empty($el['publicado']) ? 'etiqueta--oculto' : 'etiqueta--publicado' ?>"><?= empty($el['publicado']) ? 'No publicado' : 'Publicado' ?></span>
      <?php elseif ($j === 0 || $c === $titulo_campo): ?>
        <a href="<?= $url ?>"><?= mx_e(mx_mostrar($def['campos'][$c], $el[$c] ?? null) ?: $el['id']) ?></a>
      <?php else: ?>
        <?= mx_e(mx_mostrar($def['campos'][$c], $el[$c] ?? null)) ?>
      <?php endif ?></td>
      <?php endforeach ?>
      <?php if ($ordenable): ?>
      <td class="tabla__orden">
        <form method="post" action="<?= mx_url("$col/") ?>"><?= mx_campo_csrf() ?>
          <input type="hidden" name="accion" value="mover"><input type="hidden" name="id" value="<?= mx_e($el['id']) ?>">
          <button class="boton-icono" name="a" value="principio" title="Al principio" aria-label="Al principio"<?= $i === 0 ? ' disabled' : '' ?>>⤒</button><button
                  class="boton-icono" name="a" value="arriba" title="Subir" aria-label="Subir"<?= $i === 0 ? ' disabled' : '' ?>>↑</button><button
                  class="boton-icono" name="a" value="abajo" title="Bajar" aria-label="Bajar"<?= $i === count($elementos) - 1 ? ' disabled' : '' ?>>↓</button><button
                  class="boton-icono" name="a" value="final" title="Al final" aria-label="Al final"<?= $i === count($elementos) - 1 ? ' disabled' : '' ?>>⤓</button>
        </form>
      </td>
      <?php endif ?>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<p class="ayuda"><?= $ordenable ? 'El orden de esta lista es el orden en que se muestran en el sitio.'
                                : 'Se muestran en el sitio ordenados por ' . mx_e(mb_strtolower(mx_etiqueta(ltrim($def['orden'], '-'), []))) . '.' ?></p>
