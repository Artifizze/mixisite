<?php
/**
 * Quiénes somos.
 * @var array $sitio @var array $n
 */
$menu_actual = 'nosotros';
require __DIR__ . '/cabecera.php';
?>
  <div class="ancho pagina">
    <div class="sobre<?= hay($n['imagen'] ?? null) ? '' : ' sobre--sola' ?>">
      <div class="sobre__texto">
        <h1><?= e($n['titulo'] ?: 'Nosotros') ?></h1>
        <?= mx_parrafos($n['texto']) ?>
        <?php if (hay($n['datos'] ?? [])): ?>
        <dl class="cifras">
          <?php foreach ($n['datos'] as $d): ?>
          <div><dt><?= e($d['cifra']) ?></dt><dd><?= e($d['texto']) ?></dd></div>
          <?php endforeach ?>
        </dl>
        <?php endif ?>
        <p class="botones"><a class="boton" href="<?= base() ?>/catalogo/">Ver el catálogo</a></p>
      </div>
      <?php if (hay($n['imagen'] ?? null)): ?>
        <div class="sobre__imagen"><?= mx_etiqueta_img($n['imagen'], false, '', false) ?></div>
      <?php endif ?>
    </div>
  </div>
<?php require __DIR__ . '/pie.php';
