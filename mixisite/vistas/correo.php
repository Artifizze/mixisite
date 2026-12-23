<?php
/** @var array $yo @var string $modo @var string $desvio @var string $usuario @var array $registro */
$ultimo = $registro[0] ?? null;
?>
<p class="migas"><a href="<?= mx_url() ?>">Inicio</a> › Correo del sitio</p>
<h1>Correo del sitio</h1>

<?php if ($ultimo && !$ultimo[1]): ?>
<p class="aviso aviso--mal" role="alert">El último envío falló (<?= mx_e(date('d/m/Y H:i', strtotime($ultimo[0]))) ?>). Los mensajes del formulario no están llegando: revise la clave de la casilla en datos/correo.php.</p>
<?php endif ?>

<?php if ($modo !== 'smtp'): ?>
<p class="aviso aviso--info">Modo de prueba: los mensajes del formulario <strong>no se envían</strong>, solo se anotan en datos/registro/correo-prueba.log.</p>
<?php elseif ($desvio !== ''): ?>
<p class="aviso aviso--info">Publicación de prueba: todos los mensajes se envían a <strong><?= mx_e($desvio) ?></strong>, no a quien corresponde.</p>
<?php else: ?>
<p class="ayuda">Los mensajes del formulario se envían desde <?= mx_e($usuario) ?>.</p>
<?php endif ?>

<?php if (!$registro): ?>
<p class="caja caja--ancha">Todavía no hay envíos registrados.</p>
<?php else: ?>
<table class="tabla">
  <thead><tr><th>Cuándo</th><th>Resultado</th><th>Detalle</th></tr></thead>
  <tbody>
  <?php foreach ($registro as [$fecha, $bien, $texto]): ?>
    <tr>
      <td><?= mx_e(date('d/m/Y H:i', strtotime($fecha))) ?></td>
      <td><span class="etiqueta etiqueta--<?= $bien ? 'agrego' : 'quito' ?>"><?= $bien ? 'enviado' : 'falló' ?></span></td>
      <td><?= mx_e(preg_replace('/^(enviado a |FALLO al enviar a )/', '', $texto)) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<p class="ayuda">Se muestran los <?= count($registro) ?> más recientes.</p>
<?php endif ?>
