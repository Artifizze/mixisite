<?php /** @var array $nueva usuario, clave, motivo */ ?>
<div class="aviso aviso--bien clave-temporal" role="status">
  <p><strong>Clave <?= $nueva['motivo'] === 'creado' ? 'del nuevo usuario' : 'restablecida' ?>.</strong>
     Anótela ahora y entréguesela a la persona: no se vuelve a mostrar.</p>
  <dl>
    <dt>Usuario</dt><dd><code><?= mx_e($nueva['usuario']) ?></code></dd>
    <dt>Clave temporal</dt><dd><code><?= mx_e($nueva['clave']) ?></code></dd>
  </dl>
  <p class="ayuda">Al entrar por primera vez se le pedirá elegir su propia clave.</p>
</div>
