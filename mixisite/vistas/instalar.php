<?php /** @var array $puntos @var bool $bloqueado @var bool $hay_llave @var ?string $error @var array $form @var array $sitio */ ?>
<div class="caja caja--entrar caja--instalar">
  <p class="marca"><img src="<?= mx_url('recursos/isotipo.svg') ?>?v=<?= MX_VERSION ?>" alt="" width="56" height="56"><span class="marca__nombre"><b>Mixi</b>Site</span></p>
  <h1>Instalar el editor de <?= mx_e($sitio['nombre']) ?></h1>

  <h2>1. El hospedaje</h2>
  <ul class="comprobaciones">
    <?php foreach ($puntos as $p): ?>
    <li class="comprobacion comprobacion--<?= mx_e($p['estado']) ?>">
      <span class="comprobacion__marca" aria-hidden="true"><?= ['bien' => '✓', 'ojo' => '!', 'mal' => '✗'][$p['estado']] ?></span>
      <span><?= mx_e($p['texto']) ?><?php if ($p['detalle']): ?><small><?= mx_e($p['detalle']) ?></small><?php endif ?></span>
    </li>
    <?php endforeach ?>
  </ul>

  <?php if ($bloqueado): ?>
  <p class="aviso aviso--mal" role="alert">Corrija lo marcado con ✗ y recargue esta página.</p>
  <?php else: ?>
  <h2>2. La llave</h2>
  <?php if ($error): ?><p class="aviso aviso--mal" role="alert"><?= mx_e($error) ?></p><?php endif ?>
  <?php if (!$hay_llave): ?>
    <?php $para = 'crear su cuenta'; require __DIR__ . '/_llave.php'; ?>
    <p><a class="boton" href="<?= mx_url('instalar/') ?>">Ya subí llave.txt</a></p>
  <?php else: ?>
  <p class="aviso aviso--bien">Encontré <code>datos/llave.txt</code>.</p>
  <h2>3. Su cuenta de webmaster</h2>
  <form method="post" action="<?= mx_url('instalar/') ?>">
    <?= mx_campo_csrf() ?>
    <label class="campo">La frase de llave.txt
      <input name="frase" type="password" autocomplete="off" required>
    </label>
    <label class="campo">Su nombre de usuario
      <input name="usuario" value="<?= mx_e($form['usuario']) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required>
      <small class="ayuda">Mejor que no sea «admin»: de 3 a 32 letras minúsculas, números, punto o guion.</small>
    </label>
    <label class="campo">Su nombre (opcional)
      <input name="nombre" value="<?= mx_e($form['nombre']) ?>" maxlength="60" autocomplete="name">
    </label>
    <label class="campo">Clave
      <input name="clave" type="password" autocomplete="new-password" minlength="<?= MX_CLAVE_MIN ?>" required>
      <small class="ayuda">Al menos <?= MX_CLAVE_MIN ?> caracteres.</small>
    </label>
    <label class="campo">Repita la clave
      <input name="repetir" type="password" autocomplete="new-password" required>
    </label>
    <button class="boton">Crear mi cuenta</button>
  </form>
  <?php endif ?>
  <?php endif ?>
</div>
