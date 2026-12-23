<?php
/**
 * Una categoría con todos sus productos.
 * @var array $sitio @var array $categoria @var array $categorias @var array $productos
 */
$menu_actual = 'catalogo';
$categoria_actual = $categoria['id'];
$q = '';
require __DIR__ . '/cabecera.php';
?>
  <div class="ancho pagina">
    <nav class="migas" aria-label="Estás en"><a href="<?= base() ?>/catalogo/">Catálogo</a> › <span><?= e($categoria['nombre']) ?></span></nav>
    <header class="pagina__cabeza">
      <h1><?= e($categoria['nombre']) ?></h1>
      <?= mx_parrafos($categoria['texto'] ?? '') ?>
    </header>
    <?php require __DIR__ . '/_buscador.php' ?>
    <?php if ($productos): ?>
      <ul class="tarjetas"><?php foreach ($productos as $t) { require __DIR__ . '/_tarjeta.php'; } ?></ul>
    <?php else: ?>
      <p>Esta categoría todavía no tiene productos.</p>
    <?php endif ?>
  </div>
<?php require __DIR__ . '/pie.php';
