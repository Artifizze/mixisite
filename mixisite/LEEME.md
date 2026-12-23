# MixiSite: el editor

Editor liviano de textos y fotos para sitios hechos a medida. Edita solo lo
que el esquema del sitio (`datos/esquema.json`) declara como editable; la
maqueta no se toca. Sin base de datos: el contenido son archivos JSON.

Más información y plantillas: https://mixi-site.com/

## Qué es esta carpeta

Es **idéntica en todos los sitios**: nada propio de un sitio vive aquí. Va
fuera de la carpeta pública, junto a `datos/` y `sitio/`, y la carga
`public_html/editor/index.php`.

- **Instalar:** lo más fácil es partir de una plantilla, que ya trae esta
  carpeta y las instrucciones (`LEEME.md` de la plantilla). Sin terminal: se
  abre `/editor/` y se sigue la pantalla, con una llave subida por FTP.
- **Actualizar:** reemplace esta carpeta completa por la de la versión nueva.
- **Requisitos:** PHP 8.1 o más nuevo, con GD (WebP). HTTPS en el servidor:
  el editor no abre sin él (salvo en la propia computadora).

## Terminal (opcional)

```
php mixisite/cli.php instalar <carpeta datos> <webmaster> <cliente>
php mixisite/cli.php restablecer <carpeta datos> <usuario>
```

Hacen lo mismo que las pantallas de instalar y recuperar, sobre una copia de
`datos/` en su computadora; después se sube `usuarios.json` por FTP.

Licencia MIT (ver `LICENSE`).
