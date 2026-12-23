<?php
/** @var array $yo @var array $esquema */
$cuenta = function (string $col): int {
    $d = mx_json_leer(MX_DATOS . "/contenido/$col.json", ['elementos' => []]);
    return count($d['elementos']);
};
?>
<?php if (isset($_GET['clave'])): ?><p class="aviso aviso--bien" role="status">Su clave quedó cambiada.</p><?php endif ?>
<?php if (isset($_GET['instalado'])): ?><p class="aviso aviso--bien" role="status">Listo: el editor quedó instalado y usted es su webmaster.
  Ahora, en <a href="<?= mx_url('usuarios/') ?>">Usuarios</a>, cree la cuenta de cada persona que va a editar el sitio.</p><?php endif ?>
<?php if (isset($_GET['recuperado'])): ?><p class="aviso aviso--bien" role="status">Su clave quedó cambiada. Su nombre de usuario es <strong><?= mx_e($yo['usuario']) ?></strong>.</p><?php endif ?>
<?php if ($yo['rol'] === 'webmaster' && is_file(MX_DATOS . '/llave.txt')): ?><p class="aviso aviso--mal" role="alert">Todavía existe <code>datos/llave.txt</code>
  <?= isset($_GET['llave']) ? 'y el editor no pudo borrarlo' : '' ?>. Bórrelo por FTP: mientras esté, alguien que adivine la frase podría cambiar su clave.</p><?php endif ?>
<h1>Hola, <?= mx_e($yo['nombre'] ?: $yo['usuario']) ?></h1>
<p class="ayuda">Elija qué quiere cambiar. Lo que no aparece aquí es parte del diseño del sitio y lo maneja su webmaster.</p>

<section class="tablero">
  <h2>Páginas y datos</h2>
  <ul class="tablero__lista">
    <?php foreach ($esquema['documentos'] as $id => $doc): if (isset($doc['rol'])) continue; ?>
    <li><a class="tablero__item" href="<?= mx_url("$id/") ?>"><?= mx_e($doc['titulo']) ?></a></li>
    <?php endforeach ?>
  </ul>
  <?php $listas = array_filter($esquema['colecciones'], fn($col) => !isset($col['rol'])); ?>
  <?php if ($listas): ?>
  <h2>Listas</h2>
  <ul class="tablero__lista">
    <?php foreach ($listas as $id => $col): ?>
    <li><a class="tablero__item" href="<?= mx_url("$id/") ?>"><?= mx_e($col['titulo']) ?></a> <span class="tablero__cuenta"><?= $cuenta($id) ?></span></li>
    <?php endforeach ?>
  </ul>
  <?php endif ?>
  <?php if ($yo['rol'] === 'webmaster'): ?>
  <h2>Webmaster</h2>
  <ul class="tablero__lista">
    <?php foreach (['documentos', 'colecciones'] as $tipo) foreach ($esquema[$tipo] as $id => $d): if (($d['rol'] ?? '') !== 'webmaster') continue; ?>
    <li><a class="tablero__item" href="<?= mx_url("$id/") ?>"><?= mx_e($d['titulo']) ?></a> <span class="ayuda">el cliente no lo ve</span></li>
    <?php endforeach ?>
    <li><a class="tablero__item" href="<?= mx_url('historial/') ?>">Historial de cambios</a></li>
    <?php require_once MX_EDITOR . '/paginas/correo.php'; $ultimo_correo = mx_correo_registro(1)[0] ?? null; ?>
    <li><a class="tablero__item" href="<?= mx_url('correo/') ?>">Correo del sitio</a><?php if ($ultimo_correo && !$ultimo_correo[1]): ?> <span class="etiqueta etiqueta--quito">el último envío falló</span><?php endif ?></li>
    <li><a class="tablero__item" href="<?= mx_url('usuarios/') ?>">Usuarios</a> <span class="tablero__cuenta"><?= count(mx_usuarios()) ?></span></li>
  </ul>
  <?php endif ?>
</section>
