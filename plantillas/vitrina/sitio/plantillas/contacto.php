<?php
/**
 * Contacto: datos del negocio y formulario.
 * @var array $sitio @var array $co @var ?array $f formulario (null si está apagado)
 */
$menu_actual = 'contacto';
$wa = $sitio['whatsapp'] ?? '';
$wa_url = enlace_whatsapp($wa, 'Hola, vi su página y quiero hacer una consulta.');
require __DIR__ . '/cabecera.php';
?>
  <div class="ancho pagina">
    <div class="contacto<?= $f === null ? ' contacto--sin-formulario' : '' ?>">
      <div class="contacto__datos">
        <h1><?= e($co['titulo'] ?: 'Contacto') ?></h1>
        <?= mx_parrafos($co['texto'] ?? '') ?>
        <ul class="datos">
          <?php if ($wa_url !== ''): ?><li><span>WhatsApp</span><a href="<?= e($wa_url) ?>" target="_blank" rel="noopener"><?= e($wa) ?></a></li><?php endif ?>
          <?php if (hay($sitio['telefono'] ?? '')): ?><li><span>Teléfono</span><a href="<?= e(enlace_telefono($sitio['telefono'])) ?>"><?= e($sitio['telefono']) ?></a></li><?php endif ?>
          <?php if (hay($sitio['correo'] ?? '')): ?><li><span>Correo</span><a href="mailto:<?= e($sitio['correo']) ?>"><?= e($sitio['correo']) ?></a></li><?php endif ?>
          <?php if (hay($sitio['direccion'] ?? '')): ?><li><span>Dirección</span><?= e($sitio['direccion']) ?></li><?php endif ?>
          <?php if (hay($sitio['horario'] ?? '')): ?><li><span>Horario</span><?= e($sitio['horario']) ?></li><?php endif ?>
        </ul>
      </div>

      <?php if ($f !== null): $v = $f['valores']; $er = $f['errores']; ?>
      <div class="contacto__formulario">
        <?php if ($f['enviado']): ?>
          <p class="aviso aviso--bien" role="status">¡Gracias! Recibimos tu mensaje y te responderemos pronto.</p>
        <?php else: ?>
          <?php if ($f['fallo']): ?>
            <p class="aviso aviso--mal" role="alert">No pudimos enviar tu mensaje. Por favor, inténtalo de nuevo o escríbenos<?= $wa_url !== '' ? ' por WhatsApp' : ' por correo' ?>.</p>
          <?php elseif ($er): ?>
            <p class="aviso aviso--mal" role="alert">Revisa los datos marcados.</p>
          <?php endif ?>
          <form method="post" action="<?= base() ?>/contacto/" novalidate>
            <input type="hidden" name="t" value="<?= time() ?>">
            <div class="trampa" aria-hidden="true"><label>No completar <input name="web" tabindex="-1" autocomplete="off"></label></div>
            <?php
            $campo = function (string $n, string $etiqueta, string $tipo = 'text', string $extra = '') use ($v, $er): void { ?>
              <label class="campo<?= isset($er[$n]) ? ' campo--error' : '' ?>"><?= $etiqueta ?>
                <?php if ($tipo === 'textarea'): ?>
                  <textarea name="<?= $n ?>" rows="5" maxlength="5000"<?= $extra ?>><?= e($v[$n]) ?></textarea>
                <?php else: ?>
                  <input type="<?= $tipo ?>" name="<?= $n ?>" value="<?= e($v[$n]) ?>"<?= $extra ?>>
                <?php endif ?>
                <?php if (isset($er[$n])): ?><span class="campo__error"><?= e($er[$n]) ?></span><?php endif ?>
              </label>
            <?php };
            $campo('nombre', 'Nombre', 'text', ' autocomplete="name" maxlength="100" required');
            ?>
            <div class="campos-2">
              <?php
              $campo('correo', 'Correo', 'email', ' autocomplete="email" maxlength="150"');
              $campo('telefono', 'Teléfono', 'tel', ' autocomplete="tel" maxlength="30"');
              ?>
            </div>
            <?php $campo('mensaje', 'Mensaje', 'textarea', ' required'); ?>
            <button class="boton">Enviar mensaje</button>
          </form>
        <?php endif ?>
      </div>
      <?php endif ?>
    </div>
  </div>
<?php require __DIR__ . '/pie.php';
