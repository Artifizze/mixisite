<?php
/**
 * Inicio: portada, categorías, destacados y cómo comprar.
 * @var array $sitio @var array $inicio @var array $categorias @var array $destacados
 */
$i = $inicio;
require __DIR__ . '/cabecera.php';
?>
  <section class="portada">
    <div class="ancho portada__fila<?= hay($i['imagen'] ?? null) ? '' : ' portada__fila--sola' ?>">
      <div class="portada__texto">
        <?php if ($sitio['rubro'] !== ''): ?><p class="antetitulo"><?= e($sitio['rubro']) ?></p><?php endif ?>
        <h1><?= e($i['titulo']) ?></h1>
        <?= mx_parrafos($i['texto'] ?? '', 'portada__bajada') ?>
        <p class="botones">
          <a class="boton" href="<?= base() ?>/catalogo/"><?= e($i['boton'] ?: 'Ver el catálogo') ?></a>
          <?php if (hay($sitio['whatsapp'] ?? '')): ?>
            <a class="boton boton--wa" href="<?= e(enlace_whatsapp($sitio['whatsapp'], 'Hola, vi su página y quiero hacer una consulta.')) ?>" target="_blank" rel="noopener">Escríbenos por WhatsApp</a>
          <?php endif ?>
        </p>
      </div>
      <?php if (hay($i['imagen'] ?? null)): ?>
        <div class="portada__imagen"><?= mx_etiqueta_img($i['imagen'], false, '', false) ?></div>
      <?php endif ?>
    </div>
  </section>

  <?php if ($categorias): ?>
  <section class="seccion seccion--suave">
    <div class="ancho">
      <header class="seccion__cabeza"><h2><?= e($i['titulo_categorias'] ?: 'Categorías') ?></h2></header>
      <?php require __DIR__ . '/_categorias.php' ?>
    </div>
  </section>
  <?php endif ?>

  <?php if ($destacados): ?>
  <section class="seccion">
    <div class="ancho">
      <header class="seccion__cabeza seccion__cabeza--fila">
        <h2><?= e($i['titulo_destacados'] ?: 'Destacados') ?></h2>
        <a href="<?= base() ?>/catalogo/">Ver todo el catálogo →</a>
      </header>
      <ul class="tarjetas">
        <?php foreach ($destacados as $t) { require __DIR__ . '/_tarjeta.php'; } ?>
      </ul>
    </div>
  </section>
  <?php endif ?>

  <?php if (hay($i['pasos'] ?? [])): ?>
  <section class="seccion seccion--oscura">
    <div class="ancho">
      <header class="seccion__cabeza"><h2><?= e($i['titulo_pasos'] ?: 'Cómo comprar') ?></h2></header>
      <ol class="pasos">
        <?php foreach ($i['pasos'] as $paso): ?>
        <li><h3><?= e($paso['titulo']) ?></h3><?= mx_parrafos($paso['texto'] ?? '') ?></li>
        <?php endforeach ?>
      </ol>
    </div>
  </section>
  <?php endif ?>
<?php require __DIR__ . '/pie.php';
