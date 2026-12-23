<?php /** @var ?string $error @var string $usuario @var bool $salio @var array $sitio */ ?>
<div class="caja caja--entrar">
  <p class="marca"><img src="<?= mx_url('recursos/isotipo.svg') ?>?v=<?= MX_VERSION ?>" alt="" width="56" height="56"><span class="marca__nombre"><b>Mixi</b>Site</span></p>
  <h1>Editor de <?= mx_e($sitio['nombre']) ?></h1>
  <?php if ($salio): ?><p class="aviso aviso--bien" role="status">Salió del editor.</p><?php endif ?>
  <?php if ($error): ?><p class="aviso aviso--mal" role="alert"><?= mx_e($error) ?></p><?php endif ?>
  <form method="post" action="<?= mx_e($_SERVER['REQUEST_URI']) ?>">
    <?= mx_campo_csrf() ?>
    <label class="campo">Usuario
      <input name="usuario" value="<?= mx_e($usuario) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
    </label>
    <label class="campo">Clave
      <input name="clave" type="password" autocomplete="current-password" required>
    </label>
    <button class="boton">Entrar</button>
  </form>
  <p class="ayuda">¿Olvidó su clave? Pídale a su webmaster que se la restablezca.
    Si usted es el webmaster, <a href="<?= mx_url('recuperar/') ?>">recupere el acceso por FTP</a>.</p>
</div>
