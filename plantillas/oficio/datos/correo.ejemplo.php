<?php
// Correo del formulario de contacto. Para activarlo:
//   1. Copie este archivo como datos/correo.php (en el servidor, nunca en public_html).
//   2. Complete los datos de una casilla de correo con SMTP: la de su hospedaje,
//      o una de servicio (Gmail, Zoho, Outlook… con una «clave de aplicación»).
// Mientras datos/correo.php no exista, los mensajes solo se anotan en
// datos/registro/correo-prueba.log. A quién llegan se elige en el editor, en
// «Datos del negocio». En el editor, «Correo del sitio» muestra si algún envío falló.
return [
    'modo'             => 'smtp',               // 'smtp' envía de verdad; 'log' solo anota en datos/registro/
    'servidor'         => 'smtp.ejemplo.com',   // ← el servidor SMTP de su casilla
    'puerto'           => 587,                  // 587 con 'tls'; 465 con 'ssl'
    'cifrado'          => 'tls',
    'usuario'          => 'avisos@ejemplo.com', // ← la casilla
    'clave'            => '',                   // ← su clave (o clave de aplicación)
    'remitente'        => 'avisos@ejemplo.com', // normalmente, la misma casilla
    'nombre_remitente' => 'Sitio web',
];
