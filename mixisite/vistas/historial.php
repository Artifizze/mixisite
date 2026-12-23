<?php
/** @var array $yo @var array $cambios @var int $total @var string $de @var ?string $titulo_filtro @var ?string $aviso */
?>
<p class="migas"><a href="<?= mx_url() ?>">Inicio</a> › <?php if ($titulo_filtro): ?><a href="<?= mx_url('historial/') ?>">Historial</a> › <?= mx_e($titulo_filtro) ?><?php else: ?>Historial<?php endif ?></p>
<h1>Historial<?= $titulo_filtro ? ': ' . mx_e($titulo_filtro) : '' ?></h1>
<?php if ($aviso): ?><p class="aviso aviso--bien" role="status"><?= mx_e($aviso) ?></p><?php endif ?>
<p class="ayuda">Cada vez que alguien guarda, queda una copia de cómo estaba antes. Abra un cambio para ver qué se modificó y, si hace falta, volver atrás.
  Se guardan las últimas <?= MX_HISTORIAL_MAX ?> copias de cada página o lista.</p>

<?php if (!$cambios): ?>
<p class="caja caja--ancha">Todavía no hay cambios guardados<?= $titulo_filtro ? ' aquí' : '' ?>.</p>
<?php else: ?>
<table class="tabla">
  <thead><tr><th>Cuándo</th><th>Quién</th><th>Qué</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($cambios as $c): ?>
    <tr>
      <td><?= mx_e(date('d/m/Y H:i', strtotime($c['fecha']))) ?></td>
      <td><?= mx_e($c['usuario']) ?></td>
      <td><span class="etiqueta etiqueta--<?= mx_e(mx_slug($c['accion'])) ?>"><?= mx_e($c['accion']) ?></span> <?= mx_e(mx_historial_titulo($c)) ?></td>
      <td><a href="<?= mx_url("historial/{$c['nombre']}/{$c['archivo']}/") ?>">Ver</a></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php if ($total > count($cambios)): ?><p class="ayuda">Se muestran los <?= count($cambios) ?> más recientes de <?= $total ?>.</p><?php endif ?>
<?php endif ?>
