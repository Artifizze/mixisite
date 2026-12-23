<?php
/**
 * Tarjetas de las categorías, con su foto (o la del primer producto).
 * @var array $categorias de categorias_con_productos()
 */
?>
<ul class="categorias">
  <?php foreach ($categorias as $id => $c): $foto = hay($c['imagen'] ?? null) ? $c['imagen'] : ($c['primero']['imagenes'][0] ?? null); ?>
  <li>
    <a class="categoria" href="<?= base() ?>/catalogo/<?= e($id) ?>/">
      <?= mx_etiqueta_img($foto, true) ?>
      <span class="categoria__texto"><strong><?= e($c['nombre']) ?></strong> <span><?= $c['cantidad'] ?> <?= $c['cantidad'] === 1 ? 'producto' : 'productos' ?></span></span>
    </a>
  </li>
  <?php endforeach ?>
</ul>
