<?php /** @var array $yo @var ?string $error @var bool $obligatoria */ ?>
<div class="caja">
  <h1>Cambiar mi clave</h1>
  <?php if ($obligatoria): ?>
  <p class="aviso aviso--info">Antes de seguir, elija una clave propia. La que recibió era temporal.</p>
  <?php endif ?>
  <?php if ($error): ?><p class="aviso aviso--mal" role="alert"><?= mx_e($error) ?></p><?php endif ?>
  <form method="post" action="<?= mx_url('clave/') ?>">
    <?= mx_campo_csrf() ?>
    <input type="hidden" name="usuario" value="<?= mx_e($yo['usuario']) ?>" autocomplete="username">
    <label class="campo">Clave actual
      <input name="actual" type="password" autocomplete="current-password" required>
    </label>
    <label class="campo">Clave nueva
      <input name="nueva" type="password" autocomplete="new-password" minlength="<?= MX_CLAVE_MIN ?>" maxlength="<?= MX_CLAVE_MAX ?>" required>
      <span class="ayuda">Al menos <?= MX_CLAVE_MIN ?> caracteres. Una frase de varias palabras es fácil de recordar y difícil de adivinar.</span>
    </label>
    <label class="campo">Repita la clave nueva
      <input name="repetir" type="password" autocomplete="new-password" required>
    </label>
    <button class="boton">Guardar la clave</button>
    <?php if (!$obligatoria): ?><a class="boton boton--secundario" href="<?= mx_url() ?>">Cancelar</a><?php endif ?>
  </form>
  <p class="ayuda">Al cambiarla se cierran sus sesiones abiertas en otros equipos.</p>
</div>
