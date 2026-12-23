<?php
/** @var array $yo @var array $u @var bool $es_cliente @var array $form @var ?string $error @var ?array $nueva */
$url = mx_url('usuarios/' . rawurlencode($u['usuario']) . '/');
$soy_yo = $u['usuario'] === $yo['usuario'];
?>
<p class="migas"><a href="<?= mx_url() ?>">Inicio</a> › <a href="<?= mx_url('usuarios/') ?>">Usuarios</a> › <?= mx_e($u['usuario']) ?></p>
<h1><?= mx_e($u['nombre'] ?: $u['usuario']) ?> <span class="etiqueta"><?= mx_e(MX_ROLES[$u['rol']]) ?></span></h1>
<?php if ($error): ?><p class="aviso aviso--mal" role="alert"><?= mx_e($error) ?></p><?php endif ?>
<?php if ($nueva) require __DIR__ . '/_clave-temporal.php' ?>

<section class="caja caja--ancha">
  <h2>Datos</h2>
  <form method="post" action="<?= $url ?>">
    <?= mx_campo_csrf() ?>
    <input type="hidden" name="accion" value="guardar">
    <label class="campo">Nombre de usuario
      <input name="usuario" value="<?= mx_e($form['usuario']) ?>" pattern="[a-z0-9][a-z0-9._\-]{2,31}" maxlength="32"
             autocapitalize="none" spellcheck="false" autocomplete="off" required>
      <span class="ayuda"><?= $soy_yo
          ? 'Si lo cambia, entrará con el nombre nuevo la próxima vez.'
          : 'Si lo cambia, sus sesiones abiertas se cierran y tendrá que entrar con el nombre nuevo. Avísele.' ?></span>
    </label>
    <label class="campo"><span>Nombre de la persona <span class="ayuda">(opcional)</span></span>
      <input name="nombre" value="<?= mx_e($form['nombre']) ?>" maxlength="<?= MX_NOMBRE_MAX ?>" autocomplete="off">
    </label>
    <button class="boton">Guardar</button>
    <a class="boton boton--secundario" href="<?= mx_url('usuarios/') ?>">Volver</a>
  </form>
</section>

<?php if ($es_cliente): ?>
<section class="caja caja--ancha">
  <h2>Clave</h2>
  <p>Si la persona olvidó su clave, dele una temporal nueva. La actual deja de servir y sus sesiones abiertas se cierran.</p>
  <form method="post" action="<?= $url ?>">
    <?= mx_campo_csrf() ?>
    <input type="hidden" name="accion" value="restablecer">
    <button class="boton boton--secundario">Restablecer la clave</button>
  </form>
</section>

<section class="caja caja--ancha caja--peligro">
  <h2>Quitar usuario</h2>
  <p>Ya no podrá entrar al editor. Lo que guardó sigue en el sitio y en el historial.</p>
  <form method="post" action="<?= $url ?>">
    <?= mx_campo_csrf() ?>
    <input type="hidden" name="accion" value="quitar">
    <label class="casilla"><input type="checkbox" name="confirmar" value="<?= mx_e($u['usuario']) ?>" required>
      Sí, quitar a <strong><?= mx_e($u['usuario']) ?></strong></label>
    <button class="boton boton--peligro">Quitar</button>
  </form>
</section>
<?php elseif ($soy_yo): ?>
<p class="ayuda">Su clave se cambia en <a href="<?= mx_url('clave/') ?>">Mi clave</a>. El webmaster no se puede quitar: siempre hay exactamente uno.</p>
<?php endif ?>
