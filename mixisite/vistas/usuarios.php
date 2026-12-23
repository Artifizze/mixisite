<?php
/** @var array $yo @var array $usuarios @var ?string $error @var array $form @var ?array $nueva @var ?string $aviso */
$fecha = fn(?string $f) => $f ? date('d/m/Y H:i', strtotime($f)) : 'nunca';
?>
<p class="migas"><a href="<?= mx_url() ?>">Inicio</a> › Usuarios</p>
<h1>Usuarios del editor</h1>
<?php if ($aviso): ?><p class="aviso aviso--bien" role="status"><?= mx_e($aviso) ?></p><?php endif ?>
<?php if ($nueva) require __DIR__ . '/_clave-temporal.php' ?>

<table class="tabla">
  <thead><tr><th>Usuario</th><th>Nombre</th><th>Rol</th><th>Último ingreso</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($usuarios as $u): ?>
    <tr>
      <td><code><?= mx_e($u['usuario']) ?></code><?= $u['usuario'] === $yo['usuario'] ? ' <span class="etiqueta">usted</span>' : '' ?></td>
      <td><?= mx_e($u['nombre']) ?></td>
      <td><?= mx_e(MX_ROLES[$u['rol']]) ?></td>
      <td><?= mx_e($fecha($u['ultimo_ingreso'])) ?><?= $u['cambiar_clave'] ? ' <span class="etiqueta">clave temporal</span>' : '' ?></td>
      <td><a href="<?= mx_url('usuarios/' . rawurlencode($u['usuario']) . '/') ?>">Modificar</a></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<p class="ayuda">Una cuenta por persona: cada guardado anota quién lo hizo.</p>

<section class="caja caja--ancha">
  <h2>Agregar un editor del sitio</h2>
  <?php if ($error): ?><p class="aviso aviso--mal" role="alert"><?= mx_e($error) ?></p><?php endif ?>
  <form method="post" action="<?= mx_url('usuarios/') ?>">
    <?= mx_campo_csrf() ?>
    <input type="hidden" name="accion" value="agregar">
    <label class="campo">Nombre de usuario
      <input name="usuario" value="<?= mx_e($form['usuario']) ?>" pattern="[a-z0-9][a-z0-9._\-]{2,31}" maxlength="32"
             autocapitalize="none" spellcheck="false" autocomplete="off" required>
      <span class="ayuda">De 3 a 32 caracteres: minúsculas, números, punto, guion o guion bajo. Evite nombres obvios como «admin».</span>
    </label>
    <label class="campo"><span>Nombre de la persona <span class="ayuda">(opcional)</span></span>
      <input name="nombre" value="<?= mx_e($form['nombre']) ?>" maxlength="<?= MX_NOMBRE_MAX ?>" autocomplete="off">
    </label>
    <button class="boton">Agregar</button>
    <p class="ayuda">Recibirá una clave temporal que tendrá que cambiar al entrar.</p>
  </form>
</section>
