<?php
/** @var array $yo @var array $e @var array $def @var bool $es_col @var string $titulo_cambio @var array $filas
 *  @var ?array $v_antes @var ?array $v_despues @var ?int $pos_antes @var ?int $pos_despues
 *  @var int $posteriores @var bool $se_puede @var ?string $error */
$de = $e['nombre'] . ($es_col && $e['id'] !== null ? '/' . $e['id'] : '');
$elemento = $es_col ? ($def['elemento'] ?? 'elemento') : 'página';
?>
<p class="migas"><a href="<?= mx_url() ?>">Inicio</a> › <a href="<?= mx_url('historial/') ?>">Historial</a> ›
  <a href="<?= mx_url('historial/?de=' . rawurlencode($de)) ?>"><?= mx_e($titulo_cambio) ?></a></p>
<h1><?= mx_e($e['usuario']) ?> <?= mx_e($e['accion']) ?> <?= mx_e($titulo_cambio) ?></h1>
<p class="ayuda"><?= mx_e(date('d/m/Y \a \l\a\s H:i', strtotime($e['fecha']))) ?></p>
<?php if ($error): ?><p class="aviso aviso--mal" role="alert"><?= mx_e($error) ?></p><?php endif ?>

<?php if ($e['accion'] === 'movió'): ?>
<p class="caja caja--ancha">Cambió de lugar en la lista: estaba en la posición <?= $pos_antes + 1 ?> y pasó a la <?= $pos_despues + 1 ?>.</p>
<?php elseif ($v_antes === null): ?>
<p class="caja caja--ancha">Este cambio <strong>agregó</strong> el <?= mx_e($elemento) ?>: antes no existía.</p>
<?php elseif ($v_despues === null): ?>
<p class="caja caja--ancha">Este cambio <strong>quitó</strong> el <?= mx_e($elemento) ?>. Así estaba:</p>
<?php endif ?>

<?php if ($filas && $e['accion'] !== 'movió'): ?>
<table class="tabla tabla--cambio">
  <thead><tr><th>Dato</th><th>Antes</th><th>Después</th></tr></thead>
  <tbody>
  <?php foreach ($filas as $f): ?>
    <tr>
      <th scope="row"><?= mx_e(mx_etiqueta($f['clave'], $f['def'])) ?></th>
      <td class="antes"><?= $v_antes === null ? '' : mx_html_valor($f['def'], $f['antes']) ?></td>
      <td class="despues"><?= $v_despues === null ? '' : mx_html_valor($f['def'], $f['despues']) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php elseif ($e['accion'] !== 'movió'): ?>
<p class="caja caja--ancha">No hay diferencias en los datos que muestra el editor.</p>
<?php endif ?>

<?php if ($se_puede): ?>
<section class="caja caja--ancha caja--peligro">
  <h2>Restaurar como estaba antes</h2>
  <p><?php if ($v_antes === null): ?>
    El <?= mx_e($elemento) ?> no existía antes de este cambio: restaurar lo <strong>quita</strong>.
  <?php elseif ($es_col && $v_despues === null): ?>
    El <?= mx_e($elemento) ?> vuelve a la lista, en el lugar que tenía.
  <?php elseif ($es_col): ?>
    Solo cambia este <?= mx_e($elemento) ?>; el resto de la lista queda como está.
  <?php else: ?>
    La página entera vuelve a como estaba antes de este cambio.
  <?php endif ?>
  <?php if ($posteriores): ?>
    <strong>Ojo:</strong> después hubo <?= $posteriores ?> cambio<?= $posteriores > 1 ? 's' : '' ?> más
    en <?= $es_col ? 'este ' . mx_e($elemento) : 'esta página' ?>, que también se deshacen.
  <?php endif ?>
  Restaurar queda en el historial, así que también se puede deshacer.</p>
  <form method="post" action="<?= mx_url("historial/{$e['nombre']}/{$e['archivo']}/") ?>">
    <?= mx_campo_csrf() ?>
    <input type="hidden" name="accion" value="restaurar">
    <label class="casilla"><input type="checkbox" name="confirmar" value="1" required> Sí, restaurar</label>
    <button class="boton boton--peligro">Restaurar</button>
  </form>
</section>
<?php elseif ($e['accion'] === 'movió'): ?>
<p class="ayuda">Un cambio de orden se deshace moviéndolo de nuevo en la lista.</p>
<?php endif ?>
