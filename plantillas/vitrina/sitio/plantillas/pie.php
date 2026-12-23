<?php
/**
 * Final de cada página: pie y botón flotante de WhatsApp.
 * @var array $sitio
 * @var string $wa_url enlace de WhatsApp de esta página ('' para el general)
 */
$wa_url = ($wa_url ?? '') ?: enlace_whatsapp($sitio['whatsapp'] ?? '', 'Hola, vi su página y quiero hacer una consulta.');
?>
</main>

<footer class="pie">
  <div class="ancho pie__fila">
    <div class="pie__negocio">
      <p class="pie__nombre"><?= e($sitio['nombre']) ?></p>
      <?php if (hay($sitio['direccion'] ?? '')): ?><p><?= e($sitio['direccion']) ?></p><?php endif ?>
      <?php if (hay($sitio['horario'] ?? '')): ?><p><?= e($sitio['horario']) ?></p><?php endif ?>
    </div>
    <ul class="pie__enlaces">
      <?php if (hay($sitio['whatsapp'] ?? '')): ?><li><a href="<?= e(enlace_whatsapp($sitio['whatsapp'])) ?>" target="_blank" rel="noopener">WhatsApp <?= e($sitio['whatsapp']) ?></a></li><?php endif ?>
      <?php if (hay($sitio['telefono'] ?? '')): ?><li><a href="<?= e(enlace_telefono($sitio['telefono'])) ?>">Teléfono <?= e($sitio['telefono']) ?></a></li><?php endif ?>
      <?php if (hay($sitio['correo'] ?? '')): ?><li><a href="mailto:<?= e($sitio['correo']) ?>"><?= e($sitio['correo']) ?></a></li><?php endif ?>
      <?php foreach ($sitio['redes'] ?? [] as $r): ?>
      <li><a href="<?= e($r['enlace']) ?>" target="_blank" rel="noopener"><?= e($r['red']) ?></a></li>
      <?php endforeach ?>
    </ul>
  </div>
  <div class="ancho pie__fila pie__fila--abajo">
    <p>© <?= date('Y') ?> <?= e($sitio['nombre']) ?></p>
    <p class="pie__mixi"><a href="https://mixi-site.com/" target="_blank" rel="noopener">Hecho con MixiSite</a></p>
  </div>
</footer>

<?php if ($wa_url !== ''): ?>
<a class="wa-flotante" href="<?= e($wa_url) ?>" target="_blank" rel="noopener" aria-label="Escríbenos por WhatsApp">
  <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.3-.4.8-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 0 0 1.7-1.2 2.2 2.2 0 0 0 .2-1.2c-.1-.1-.3-.2-.5-.3Z"/></svg>
</a>
<?php endif ?>
</body>
</html>
