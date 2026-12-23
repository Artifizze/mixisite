<?php /** @var array $sitio */ ?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Página no encontrada · <?= e($sitio['nombre']) ?></title>
<meta name="robots" content="noindex">
<link rel="stylesheet" href="<?= base() ?>/css/sitio.css?v=1">
</head>
<body class="no-encontrada">
<main class="ancho ancho--angosto">
  <p class="antetitulo"><?= e($sitio['nombre']) ?></p>
  <h1>Esta página no existe</h1>
  <p>Puede que la dirección esté mal escrita o que la página ya no esté.</p>
  <p><a class="boton" href="<?= base() ?>/">Ir al inicio</a></p>
</main>
</body>
</html>
