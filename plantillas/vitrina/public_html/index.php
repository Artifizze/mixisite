<?php
// Sitio hecho con la plantilla Vitrina de MixiSite. Todo el código está fuera de la web, en ../sitio/.
// Con el servidor de prueba de PHP (php -S), los archivos que existen se sirven tal cual.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}
if (PHP_SAPI === 'cli-server' && str_starts_with($_SERVER['REQUEST_URI'], '/editor/')) {
    require __DIR__ . '/editor/index.php';   // en Apache lo resuelve editor/.htaccess
    return;
}
define('MX_CUENTA', require __DIR__ . '/cuenta.php');
require MX_CUENTA . '/sitio/arranque.php';
