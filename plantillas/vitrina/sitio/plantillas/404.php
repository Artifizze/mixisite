<?php /** @var array $sitio */
require __DIR__ . '/cabecera.php';
?>
  <div class="ancho ancho--angosto pagina no-encontrada">
    <h1>Esta página no existe</h1>
    <p>Puede que la dirección esté mal escrita, o que el producto ya no esté en el catálogo.</p>
    <p class="botones"><a class="boton" href="<?= base() ?>/catalogo/">Ver el catálogo</a> <a class="boton boton--linea" href="<?= base() ?>/">Ir al inicio</a></p>
  </div>
<?php require __DIR__ . '/pie.php';
