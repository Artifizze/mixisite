<?php
// Dónde está la parte privada de la cuenta (mixisite/, datos/, sitio/), fuera de la web.
// En la cuenta del sitio es la carpeta de al lado de public_html/; al publicar en otro lugar
// (una subcarpeta de prueba) se reemplaza este archivo.
return dirname(__DIR__);
