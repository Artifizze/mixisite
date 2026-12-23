<?php
/**
 * Buscador del catálogo y botones de las categorías.
 * @var array $categorias
 * @var string $q lo buscado
 * @var ?string $categoria_actual id de la categoría abierta
 */
$categoria_actual ??= null;
?>
<div class="filtros">
  <form class="buscador" method="get" action="<?= base() ?>/catalogo/" role="search">
    <label class="visualmente-oculto" for="q">Buscar en el catálogo</label>
    <input type="search" id="q" name="q" value="<?= e($q ?? '') ?>" placeholder="Buscar en el catálogo" maxlength="60">
    <button class="boton">Buscar</button>
  </form>
  <nav class="chips" aria-label="Categorías">
    <a href="<?= base() ?>/catalogo/"<?= $categoria_actual === null && ($q ?? '') === '' ? ' aria-current="page"' : '' ?>>Todo</a>
    <?php foreach ($categorias as $id => $c): ?>
    <a href="<?= base() ?>/catalogo/<?= e($id) ?>/"<?= $categoria_actual === $id ? ' aria-current="page"' : '' ?>><?= e($c['nombre']) ?></a>
    <?php endforeach ?>
  </nav>
</div>
