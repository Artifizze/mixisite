<?php
/**
 * Tarjeta de un producto en un listado.
 * @var array $t el producto (se llama $t para no pisar el $p de la ficha)
 */
$foto = $t['imagenes'][0] ?? null;
?>
<li class="tarjeta<?= !empty($t['agotado']) ? ' tarjeta--agotada' : '' ?>">
  <a href="<?= base() ?>/productos/<?= e($t['id']) ?>/">
    <span class="tarjeta__foto">
      <?= mx_etiqueta_img($foto, true) ?>
      <?php if (!empty($t['agotado'])): ?><span class="marca marca--agotado">Agotado</span>
      <?php elseif (hay($t['etiqueta'] ?? '')): ?><span class="marca"><?= e($t['etiqueta']) ?></span><?php endif ?>
    </span>
    <span class="tarjeta__nombre"><?= e($t['nombre']) ?></span>
    <span class="tarjeta__precio"><?= hay($t['precio'] ?? '') ? e($t['precio']) : 'Consultar precio' ?></span>
  </a>
</li>
