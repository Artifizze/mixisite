<?php
/**
 * Comienzo de cada página: <head>, aviso, cabecera y menú.
 * @var array $sitio
 * @var string $titulo título de la página ('' en el inicio)
 * @var string $descripcion para los buscadores ('' usa la del negocio)
 * @var ?array $imagen para compartir en redes
 * @var bool $noindex
 * @var string $menu_actual 'catalogo', 'nosotros', 'contacto' o ''
 */
$titulo_completo = $titulo !== '' ? "$titulo · {$sitio['nombre']}" : $sitio['nombre'] . ($sitio['rubro'] !== '' ? ' · ' . $sitio['rubro'] : '');
$desc = $descripcion !== '' ? $descripcion : mx_resumen($sitio['descripcion'] ?? '');
$menu_actual ??= '';
$hay_nosotros = hay(mx_documento('nosotros')['texto'] ?? '');
$actual = fn(string $m) => $menu_actual === $m ? ' aria-current="page"' : '';
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo_completo) ?></title>
<?php if ($desc !== ''): ?>
<meta name="description" content="<?= e($desc) ?>">
<?php endif ?>
<meta property="og:title" content="<?= e($titulo_completo) ?>">
<?php if (hay($imagen)): ?>
<meta property="og:image" content="<?= e(url_absoluta('/' . $imagen['ruta'])) ?>">
<?php endif ?>
<?php if ($noindex || no_indexar()): ?>
<meta name="robots" content="noindex">
<?php endif ?>
<link rel="stylesheet" href="<?= base() ?>/css/sitio.css?v=1">
</head>
<body>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<?php if (hay($sitio['aviso'] ?? '')): ?>
<p class="aviso-arriba"><?= e($sitio['aviso']) ?></p>
<?php endif ?>

<header class="cabecera">
  <div class="ancho cabecera__fila">
    <a class="logo" href="<?= base() ?>/">
      <?php if (hay($sitio['logo'] ?? null)): ?>
        <img src="<?= e(mx_img($sitio['logo'])) ?>" alt="<?= e($sitio['nombre']) ?>">
      <?php else: ?>
        <span class="logo__nombre"><?= e($sitio['nombre']) ?></span>
      <?php endif ?>
    </a>
    <input type="checkbox" id="menu-abierto" class="menu-interruptor" aria-label="Abrir el menú">
    <label for="menu-abierto" class="menu-boton" aria-hidden="true"><span></span></label>
    <nav class="menu" aria-label="Menú">
      <a href="<?= base() ?>/catalogo/"<?= $actual('catalogo') ?>>Catálogo</a>
      <?php if ($hay_nosotros): ?><a href="<?= base() ?>/nosotros/"<?= $actual('nosotros') ?>>Nosotros</a><?php endif ?>
      <a href="<?= base() ?>/contacto/" class="menu__destacado"<?= $actual('contacto') ?>>Contacto</a>
    </nav>
  </div>
</header>

<main id="contenido">
