<?php
/** @var array $yo @var string $nombre @var array $def @var array $doc @var string $version @var array $errores @var ?string $aviso */
$publica = mx_url_publica($def);
?>
<p class="migas"><a href="<?= mx_url() ?>">Inicio</a> › <?= mx_e($def['titulo']) ?></p>
<div class="encabezado">
  <h1><?= mx_e($def['titulo']) ?></h1>
  <span class="encabezado__enlaces">
    <?php if ($yo['rol'] === 'webmaster'): ?><a href="<?= mx_url('historial/?de=' . rawurlencode($nombre)) ?>">Historial</a><?php endif ?>
    <?php if ($publica !== null): ?><a href="<?= mx_e($publica) ?>" target="_blank" rel="noopener">Ver en el sitio ↗</a><?php endif ?>
  </span>
</div>
<?php if (isset($def['ayuda'])): ?><p class="ayuda"><?= mx_e($def['ayuda']) ?></p><?php endif ?>
<?php if ($aviso): ?><p class="aviso aviso--bien" role="status"><?= mx_e($aviso) ?></p><?php endif ?>
<?php if (isset($errores['_'])): ?><p class="aviso aviso--mal" role="alert"><?= mx_e($errores['_']) ?></p><?php endif ?>

<form method="post" action="<?= mx_url("$nombre/") ?>" class="formulario" data-formulario
      data-subir="<?= mx_url('subir/') ?>" data-carpeta="<?= mx_e($nombre) ?>" data-id="" data-limite="<?= mx_limite_subida() ?>">
  <?= mx_campo_csrf() ?>
  <input type="hidden" name="accion" value="guardar">
  <input type="hidden" name="version" value="<?= mx_e($version) ?>">
  <?= mx_html_campos($def['campos'], $doc, 'c', '', $errores) ?>
  <div class="formulario__guardar">
    <button class="boton">Guardar</button>
    <a class="boton boton--secundario" href="<?= mx_url() ?>">Volver</a>
  </div>
</form>
