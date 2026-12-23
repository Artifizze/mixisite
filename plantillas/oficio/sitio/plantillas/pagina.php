<?php
/**
 * La página completa. Cada sección sale de su documento y se oculta si está vacía.
 * @var array $c contenido: sitio, portada, servicios, sobre, trabajos, opiniones, preguntas, contacto
 * @var ?array $f formulario (null si está apagado)
 */
$s = $c['sitio'];
$wa = $s['whatsapp'] ?? '';
$wa_url = $wa !== '' ? enlace_whatsapp($wa, 'Hola, vi su página y quiero hacer una consulta.') : '';

// Qué secciones tienen algo que mostrar (y por eso aparecen en el menú).
$ver = [
    'servicios' => hay($c['servicios']['servicios'] ?? []),
    'nosotros'  => hay($c['sobre']['texto'] ?? ''),
    'trabajos'  => hay($c['trabajos']['fotos'] ?? []),
    'opiniones' => hay($c['opiniones']['opiniones'] ?? []),
    'preguntas' => hay($c['preguntas']['preguntas'] ?? []),
];
$nombres_menu = ['servicios' => 'Servicios', 'nosotros' => 'Nosotros', 'trabajos' => 'Trabajos', 'preguntas' => 'Preguntas'];
$titulo_pagina = $s['nombre'] . ($s['oficio'] !== '' ? ' · ' . $s['oficio'] : '');
$p = $c['portada'];
$boton = $p['boton'] ?: 'Escríbenos';
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo_pagina) ?></title>
<?php if (hay($s['descripcion'] ?? '')): ?>
<meta name="description" content="<?= e(preg_replace('/\s+/', ' ', $s['descripcion'])) ?>">
<?php endif ?>
<meta property="og:title" content="<?= e($titulo_pagina) ?>">
<?php if (hay($p['imagen'] ?? null)): ?>
<meta property="og:image" content="<?= e(url_absoluta('/' . $p['imagen']['ruta'])) ?>">
<?php endif ?>
<?php if (no_indexar()): ?>
<meta name="robots" content="noindex">
<?php endif ?>
<link rel="stylesheet" href="<?= base() ?>/css/sitio.css?v=1">
</head>
<body>
<a class="saltar" href="#contenido">Saltar al contenido</a>

<header class="cabecera">
  <div class="ancho cabecera__fila">
    <a class="logo" href="#inicio">
      <?php if (hay($s['logo'] ?? null)): ?>
        <img src="<?= e(mx_img($s['logo'])) ?>" alt="<?= e($s['nombre']) ?>">
      <?php else: ?>
        <span class="logo__nombre"><?= e($s['nombre']) ?></span>
      <?php endif ?>
    </a>
    <input type="checkbox" id="menu-abierto" class="menu-interruptor" aria-label="Abrir el menú">
    <label for="menu-abierto" class="menu-boton" aria-hidden="true"><span></span></label>
    <nav class="menu" aria-label="Secciones">
      <?php foreach ($nombres_menu as $id => $nombre): if (!empty($ver[$id])): ?>
        <a href="#<?= $id ?>"><?= e($nombre) ?></a>
      <?php endif; endforeach ?>
      <a href="#contacto" class="menu__destacado">Contacto</a>
    </nav>
  </div>
</header>

<main id="contenido">

  <section class="portada" id="inicio">
    <div class="ancho portada__fila<?= hay($p['imagen'] ?? null) ? '' : ' portada__fila--sola' ?>">
      <div class="portada__texto">
        <?php if ($s['oficio'] !== ''): ?><p class="antetitulo"><?= e($s['oficio']) ?></p><?php endif ?>
        <h1><?= e($p['titulo']) ?></h1>
        <?= mx_parrafos($p['texto'] ?? '', 'portada__bajada') ?>
        <p class="botones">
          <?php if ($wa_url !== ''): ?>
            <a class="boton boton--wa" href="<?= e($wa_url) ?>" target="_blank" rel="noopener"><?= e($boton) ?></a>
            <a class="boton boton--linea" href="#contacto">Otras formas de contacto</a>
          <?php else: ?>
            <a class="boton" href="#contacto"><?= e($boton) ?></a>
          <?php endif ?>
        </p>
      </div>
      <?php if (hay($p['imagen'] ?? null)): ?>
        <div class="portada__imagen"><?= mx_etiqueta_img($p['imagen'], false, '', false) ?></div>
      <?php endif ?>
    </div>
  </section>

  <?php if ($ver['servicios']): $sv = $c['servicios']; ?>
  <section class="seccion" id="servicios">
    <div class="ancho">
      <header class="seccion__cabeza">
        <h2><?= e($sv['titulo'] ?: 'Servicios') ?></h2>
        <?= mx_parrafos($sv['texto'] ?? '') ?>
      </header>
      <ul class="servicios">
        <?php foreach ($sv['servicios'] as $x): ?>
        <li class="servicio">
          <h3><?= e($x['nombre']) ?></h3>
          <?= mx_parrafos($x['texto'] ?? '') ?>
          <?php if (hay($x['precio'] ?? '')): ?><p class="servicio__precio"><?= e($x['precio']) ?></p><?php endif ?>
        </li>
        <?php endforeach ?>
      </ul>
    </div>
  </section>
  <?php endif ?>

  <?php if ($ver['nosotros']): $so = $c['sobre']; ?>
  <section class="seccion seccion--suave" id="nosotros">
    <div class="ancho sobre<?= hay($so['imagen'] ?? null) ? '' : ' sobre--sola' ?>">
      <?php if (hay($so['imagen'] ?? null)): ?>
        <div class="sobre__imagen"><?= mx_etiqueta_img($so['imagen']) ?></div>
      <?php endif ?>
      <div class="sobre__texto">
        <h2><?= e($so['titulo'] ?: 'Quiénes somos') ?></h2>
        <?= mx_parrafos($so['texto']) ?>
        <?php if (hay($so['datos'] ?? [])): ?>
        <dl class="cifras">
          <?php foreach ($so['datos'] as $d): ?>
          <div><dt><?= e($d['cifra']) ?></dt><dd><?= e($d['texto']) ?></dd></div>
          <?php endforeach ?>
        </dl>
        <?php endif ?>
      </div>
    </div>
  </section>
  <?php endif ?>

  <?php if ($ver['trabajos']): $tr = $c['trabajos']; ?>
  <section class="seccion" id="trabajos">
    <div class="ancho">
      <header class="seccion__cabeza">
        <h2><?= e($tr['titulo'] ?: 'Trabajos') ?></h2>
        <?= mx_parrafos($tr['texto'] ?? '') ?>
      </header>
      <ul class="galeria">
        <?php foreach ($tr['fotos'] as $foto): ?>
        <li><a href="<?= e(mx_img($foto)) ?>"><?= mx_etiqueta_img($foto, true) ?></a></li>
        <?php endforeach ?>
      </ul>
    </div>
  </section>
  <?php endif ?>

  <?php if ($ver['opiniones']): $op = $c['opiniones']; ?>
  <section class="seccion seccion--suave" id="opiniones">
    <div class="ancho">
      <header class="seccion__cabeza"><h2><?= e($op['titulo'] ?: 'Opiniones') ?></h2></header>
      <ul class="opiniones">
        <?php foreach ($op['opiniones'] as $o): ?>
        <li>
          <figure class="opinion">
            <blockquote><?= mx_parrafos($o['texto']) ?></blockquote>
            <figcaption><strong><?= e($o['nombre']) ?></strong><?php if (hay($o['detalle'] ?? '')): ?> · <?= e($o['detalle']) ?><?php endif ?></figcaption>
          </figure>
        </li>
        <?php endforeach ?>
      </ul>
    </div>
  </section>
  <?php endif ?>

  <?php if ($ver['preguntas']): $pr = $c['preguntas']; ?>
  <section class="seccion" id="preguntas">
    <div class="ancho ancho--angosto">
      <header class="seccion__cabeza"><h2><?= e($pr['titulo'] ?: 'Preguntas frecuentes') ?></h2></header>
      <div class="preguntas">
        <?php foreach ($pr['preguntas'] as $q): ?>
        <details>
          <summary><?= e($q['pregunta']) ?></summary>
          <?= mx_parrafos($q['respuesta']) ?>
        </details>
        <?php endforeach ?>
      </div>
    </div>
  </section>
  <?php endif ?>

  <?php $co = $c['contacto']; ?>
  <section class="seccion seccion--oscura" id="contacto">
    <div class="ancho contacto<?= $f === null ? ' contacto--sin-formulario' : '' ?>">
      <div class="contacto__datos">
        <h2><?= e($co['titulo'] ?: 'Contacto') ?></h2>
        <?= mx_parrafos($co['texto'] ?? '') ?>
        <ul class="datos">
          <?php if ($wa_url !== ''): ?><li><span>WhatsApp</span><a href="<?= e($wa_url) ?>" target="_blank" rel="noopener"><?= e($wa) ?></a></li><?php endif ?>
          <?php if (hay($s['telefono'] ?? '')): ?><li><span>Teléfono</span><a href="<?= e(enlace_telefono($s['telefono'])) ?>"><?= e($s['telefono']) ?></a></li><?php endif ?>
          <?php if (hay($s['correo'] ?? '')): ?><li><span>Correo</span><a href="mailto:<?= e($s['correo']) ?>"><?= e($s['correo']) ?></a></li><?php endif ?>
          <?php if (hay($s['direccion'] ?? '')): ?><li><span>Dirección</span><?= e($s['direccion']) ?></li><?php endif ?>
          <?php if (hay($s['horario'] ?? '')): ?><li><span>Horario</span><?= e($s['horario']) ?></li><?php endif ?>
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
          <form method="post" action="<?= base() ?>/#contacto" novalidate>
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
  </section>

</main>

<footer class="pie">
  <div class="ancho pie__fila">
    <p>© <?= date('Y') ?> <?= e($s['nombre']) ?></p>
    <?php if (hay($s['redes'] ?? [])): ?>
    <ul class="redes">
      <?php foreach ($s['redes'] as $r): ?>
      <li><a href="<?= e($r['enlace']) ?>" target="_blank" rel="noopener"><?= e($r['red']) ?></a></li>
      <?php endforeach ?>
    </ul>
    <?php endif ?>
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
