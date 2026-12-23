<?php /** @var bool $hay_llave @var ?string $error */ ?>
<div class="caja caja--entrar">
  <p class="marca"><img src="<?= mx_url('recursos/isotipo.svg') ?>?v=<?= MX_VERSION ?>" alt="" width="56" height="56"><span class="marca__nombre"><b>Mixi</b>Site</span></p>
  <h1>Recuperar el acceso del webmaster</h1>
  <p class="ayuda">Si usted es editor del sitio, no necesita esto: pídale a su webmaster que le restablezca la clave.</p>
  <?php if ($error): ?><p class="aviso aviso--mal" role="alert"><?= mx_e($error) ?></p><?php endif ?>
  <?php if (!$hay_llave): ?>
    <?php $para = 'ponerle una clave nueva a la cuenta del webmaster'; require __DIR__ . '/_llave.php'; ?>
    <p><a class="boton" href="<?= mx_url('recuperar/') ?>">Ya subí llave.txt</a>
       <a class="boton boton--secundario" href="<?= mx_url('entrar/') ?>">Volver</a></p>
  <?php else: ?>
  <form method="post" action="<?= mx_url('recuperar/') ?>">
    <?= mx_campo_csrf() ?>
    <label class="campo">La frase de llave.txt
      <input name="frase" type="password" autocomplete="off" required autofocus>
    </label>
    <label class="campo">Clave nueva del webmaster
      <input name="clave" type="password" autocomplete="new-password" minlength="<?= MX_CLAVE_MIN ?>" required>
      <small class="ayuda">Al menos <?= MX_CLAVE_MIN ?> caracteres.</small>
    </label>
    <label class="campo">Repita la clave
      <input name="repetir" type="password" autocomplete="new-password" required>
    </label>
    <button class="boton">Cambiar la clave y entrar</button>
  </form>
  <?php endif ?>
</div>
