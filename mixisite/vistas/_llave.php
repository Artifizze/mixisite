<?php /** @var string $para */ ?>
<ol class="pasos">
  <li>En su computadora, cree un archivo de texto llamado <code>llave.txt</code> y escriba dentro una frase
    que solo usted conozca, de <?= MX_LLAVE_MIN ?> caracteres o más (por ejemplo, <i>el gato duerme en la azotea</i>).</li>
  <li>Súbalo por FTP a la carpeta <code>datos/</code> del sitio, junto a <code>esquema.json</code>.</li>
  <li>Vuelva a esta página, recárguela y escriba la misma frase para <?= mx_e($para) ?>.</li>
</ol>
<p class="ayuda">Así el editor sabe que usted administra el hospedaje. La frase no se guarda en ningún lado
  y el archivo se borra solo apenas se usa.</p>
