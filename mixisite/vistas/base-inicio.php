<?php /** @var string $titulo @var array $sitio @var ?array $yo */ $yo ??= null; ?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= mx_e($titulo) ?> · Editor de <?= mx_e($sitio['nombre']) ?></title>
<link rel="icon" href="<?= mx_url('recursos/isotipo-chico.svg') ?>?v=<?= MX_VERSION ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= mx_url('recursos/editor.css') ?>?v=<?= MX_VERSION ?>">
<script src="<?= mx_url('recursos/editor.js') ?>?v=<?= MX_VERSION ?>" defer></script>
</head>
<body class="<?= $yo ? 'con-sesion' : 'sin-sesion' ?>">
<?php if ($yo): ?>
<header class="barra">
  <a class="barra__sitio" href="<?= mx_url() ?>"><img src="<?= mx_url('recursos/isotipo-chico.svg') ?>?v=<?= MX_VERSION ?>" alt="" width="28" height="28"><strong><?= mx_e($sitio['nombre']) ?></strong> <span>Editor</span></a>
  <nav class="barra__menu">
    <a href="<?= mx_e(mx_sitio()) ?>" target="_blank" rel="noopener">Ver el sitio ↗</a>
    <a href="<?= mx_url('clave/') ?>">Mi clave</a>
    <span class="barra__yo" title="<?= mx_e(MX_ROLES[$yo['rol']]) ?>"><?= mx_e($yo['nombre'] ?: $yo['usuario']) ?></span>
    <form method="post" action="<?= mx_url('salir/') ?>"><?= mx_campo_csrf() ?><button class="enlace">Salir</button></form>
  </nav>
</header>
<?php endif ?>
<main class="contenido">
