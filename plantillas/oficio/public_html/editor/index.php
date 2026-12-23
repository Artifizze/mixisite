<?php
// Editor MixiSite. Todo su código está en la carpeta mixisite/ de la cuenta, fuera de la web.
define('MX_CUENTA', require dirname(__DIR__) . '/cuenta.php');
define('MX_PUBLICO', dirname(__DIR__));   // la carpeta pública del sitio (donde está medios/)
require MX_CUENTA . '/mixisite/arranque.php';
