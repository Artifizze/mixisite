<?php
/** @var array $yo @var string $col @var array $def @var array $el @var ?string $id @var string $version
 *  @var array $errores @var ?string $aviso @var string $nombre_el @var string $titulo */
$publica = $id !== null && !empty($el['publicado']) ? mx_url_publica($def, $id) : null;
$accion = mx_url($id === null ? "$col/nuevo/" : "$col/" . rawurlencode($id) . '/');
?>
<p class="migas"><a href="<?= mx_url() ?>">Inicio</a> › <a href="<?= mx_url("$col/") ?>"><?= mx_e($def['titulo']) ?></a> › <?= mx_e($titulo) ?></p>
<div class="encabezado">
  <h1><?= mx_e($titulo) ?></h1>
  <span class="encabezado__enlaces">
    <?php if ($id !== null && $yo['rol'] === 'webmaster'): ?><a href="<?= mx_url('historial/?de=' . rawurlencode("$col/$id")) ?>">Historial</a><?php endif ?>
    <?php if ($publica): ?><a href="<?= mx_e($publica) ?>" target="_blank" rel="noopener">Ver en el sitio ↗</a><?php endif ?>
  </span>
</div>
<?php if ($aviso): ?><p class="aviso aviso--bien" role="status"><?= mx_e($aviso) ?></p><?php endif ?>
<?php if (isset($errores['_'])): ?><p class="aviso aviso--mal" role="alert"><?= mx_e($errores['_']) ?></p><?php endif ?>

<form method="post" action="<?= $accion ?>" class="formulario" data-formulario
      data-subir="<?= mx_url('subir/') ?>" data-carpeta="<?= mx_e($col) ?>" data-id="<?= mx_e($id ?? '') ?>" data-limite="<?= mx_limite_subida() ?>">
  <?= mx_campo_csrf() ?>
  <input type="hidden" name="accion" value="guardar">
  <input type="hidden" name="version" value="<?= mx_e($version) ?>">
  <div class="campo campo--publicado">
    <input type="hidden" name="publicado" value="0">
    <label class="casilla"><input type="checkbox" name="publicado" value="1"<?= !empty($el['publicado']) ? ' checked' : '' ?>> <span><strong>Publicado</strong>: se ve en el sitio</span></label>
    <span class="ayuda">Mientras no esté publicado, puede guardarlo aunque le falten datos.</span>
  </div>
  <?= mx_html_campos($def['campos'], $el, 'c', '', $errores) ?>
  <div class="formulario__guardar">
    <button class="boton">Guardar</button>
    <a class="boton boton--secundario" href="<?= mx_url("$col/") ?>">Volver a la lista</a>
  </div>
</form>

<?php if ($id !== null): ?>
<section class="caja caja--ancha caja--peligro">
  <h2>Quitar <?= mx_e($nombre_el) ?></h2>
  <?php if (isset($errores['_quitar'])): ?><p class="aviso aviso--mal" role="alert"><?= mx_e($errores['_quitar']) ?></p><?php endif ?>
  <p>Desaparece del sitio y del editor; queda una copia en el historial. Si solo quiere ocultarlo, desmarque <strong>Publicado</strong>.</p>
  <form method="post" action="<?= $accion ?>">
    <?= mx_campo_csrf() ?>
    <input type="hidden" name="accion" value="quitar">
    <label class="casilla"><input type="checkbox" name="confirmar" value="<?= mx_e($id) ?>" required> Sí, quitar «<?= mx_e($titulo) ?>»</label>
    <button class="boton boton--peligro">Quitar</button>
  </form>
</section>
<?php endif ?>
