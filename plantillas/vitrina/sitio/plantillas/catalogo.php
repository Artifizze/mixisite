<?php
/**
 * Catálogo: todas las categorías con sus productos, o los resultados de una búsqueda.
 * @var array $sitio @var array $catalogo @var array $categorias @var array $productos
 * @var string $q @var ?array $encontrados null si no se buscó
 */
$menu_actual = 'catalogo';
require __DIR__ . '/cabecera.php';
?>
  <div class="ancho pagina">
    <header class="pagina__cabeza">
      <h1><?= e($catalogo['titulo'] ?: 'Catálogo') ?></h1>
      <?= mx_parrafos($catalogo['texto'] ?? '') ?>
    </header>
    <?php require __DIR__ . '/_buscador.php' ?>

    <?php if ($encontrados !== null): ?>
      <h2 class="resultado"><?= count($encontrados) === 0 ? 'No encontramos productos con' : (count($encontrados) === 1 ? '1 producto con' : count($encontrados) . ' productos con') ?> «<?= e($q) ?>»</h2>
      <?php if ($encontrados): ?>
        <ul class="tarjetas"><?php foreach ($encontrados as $t) { require __DIR__ . '/_tarjeta.php'; } ?></ul>
      <?php else: ?>
        <p>Prueba con otra palabra, mira las categorías o <a href="<?= base() ?>/contacto/">pregúntanos</a>: quizá lo tenemos y aún no está en la página.</p>
      <?php endif ?>
    <?php elseif (!$categorias): ?>
      <p>Pronto vas a encontrar aquí nuestros productos.</p>
    <?php else: ?>
      <?php foreach ($categorias as $id => $c): $suyos = array_filter($productos, fn($x) => $x['categoria'] === $id); ?>
      <section class="grupo">
        <header class="seccion__cabeza--fila">
          <h2><?= e($c['nombre']) ?></h2>
          <a href="<?= base() ?>/catalogo/<?= e($id) ?>/"><?= count($suyos) > 4 ? 'Ver los ' . count($suyos) : 'Ver la categoría' ?> →</a>
        </header>
        <ul class="tarjetas"><?php foreach (array_slice($suyos, 0, 4) as $t) { require __DIR__ . '/_tarjeta.php'; } ?></ul>
      </section>
      <?php endforeach ?>
    <?php endif ?>
  </div>
<?php require __DIR__ . '/pie.php';
