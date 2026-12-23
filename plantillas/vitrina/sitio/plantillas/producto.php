<?php
/**
 * Ficha de un producto: fotos, precio, descripción, ficha y consulta.
 * @var array $sitio @var array $p @var ?array $categoria @var array $relacionados @var array $catalogo
 */
$menu_actual = 'catalogo';
$fotos = array_values(array_filter($p['imagenes'] ?? [], 'hay'));
$wa_url = hay($sitio['whatsapp'] ?? '') ? consulta_whatsapp($p) : '';
require __DIR__ . '/cabecera.php';
?>
  <div class="ancho pagina">
    <nav class="migas" aria-label="Estás en">
      <a href="<?= base() ?>/catalogo/">Catálogo</a> ›
      <?php if ($categoria): ?><a href="<?= base() ?>/catalogo/<?= e($categoria['id']) ?>/"><?= e($categoria['nombre']) ?></a> ›<?php endif ?>
      <span><?= e($p['nombre']) ?></span>
    </nav>

    <article class="ficha">
      <div class="fotos">
        <?php if (count($fotos) > 1): /* galería sin JavaScript: cada miniatura es un botón de opción */ ?>
          <?php foreach ($fotos as $n => $f): ?>
          <input type="radio" name="foto" id="foto-<?= $n + 1 ?>" class="fotos__opcion"<?= $n === 0 ? ' checked' : '' ?>>
          <?php endforeach ?>
        <?php endif ?>
        <div class="fotos__grande">
          <?php foreach ($fotos as $n => $f): ?>
          <a class="fotos__foto fotos__foto--<?= $n + 1 ?>" href="<?= e(mx_img($f)) ?>"><?= mx_etiqueta_img($f, false, '', $n > 0) ?></a>
          <?php endforeach ?>
          <?php if (!empty($p['agotado'])): ?><span class="marca marca--agotado">Agotado</span>
          <?php elseif (hay($p['etiqueta'] ?? '')): ?><span class="marca"><?= e($p['etiqueta']) ?></span><?php endif ?>
        </div>
        <?php if (count($fotos) > 1): ?>
        <div class="fotos__miniaturas">
          <?php foreach ($fotos as $n => $f): ?>
          <label for="foto-<?= $n + 1 ?>" title="Foto <?= $n + 1 ?>"><?= mx_etiqueta_img($f, true) ?></label>
          <?php endforeach ?>
        </div>
        <?php endif ?>
      </div>

      <div class="ficha__texto">
        <h1><?= e($p['nombre']) ?></h1>
        <?php if (hay($p['frase'] ?? '')): ?><p class="ficha__frase"><?= e($p['frase']) ?></p><?php endif ?>
        <p class="ficha__precio"><?= hay($p['precio'] ?? '') ? e($p['precio']) : 'Precio a consultar' ?>
          <?php if (!empty($p['agotado'])): ?><span class="ficha__agotado">Agotado por ahora</span><?php endif ?></p>
        <p class="botones">
          <?php if ($wa_url !== ''): ?>
            <a class="boton boton--wa" href="<?= e($wa_url) ?>" target="_blank" rel="noopener"><?= !empty($p['agotado']) ? 'Preguntar cuándo vuelve' : 'Consultar por WhatsApp' ?></a>
          <?php else: ?>
            <a class="boton" href="<?= base() ?>/contacto/?producto=<?= e($p['id']) ?>">Consultar por este producto</a>
          <?php endif ?>
        </p>
        <?= mx_parrafos($p['descripcion'] ?? '') ?>
        <?php if (hay($p['ficha'] ?? [])): ?>
        <dl class="ficha__datos">
          <?php foreach ($p['ficha'] as $d): ?>
          <div><dt><?= e($d['dato']) ?></dt><dd><?= e($d['valor']) ?></dd></div>
          <?php endforeach ?>
        </dl>
        <?php endif ?>
        <?php if (hay($catalogo['nota_precios'] ?? '')): ?><p class="ficha__nota"><?= e($catalogo['nota_precios']) ?></p><?php endif ?>
      </div>
    </article>

    <?php if ($relacionados): ?>
    <section class="grupo">
      <header class="seccion__cabeza--fila">
        <h2>También en <?= e($categoria['nombre']) ?></h2>
        <a href="<?= base() ?>/catalogo/<?= e($categoria['id']) ?>/">Ver todo →</a>
      </header>
      <ul class="tarjetas"><?php foreach ($relacionados as $t) { require __DIR__ . '/_tarjeta.php'; } ?></ul>
    </section>
    <?php endif ?>
  </div>
<?php require __DIR__ . '/pie.php';
