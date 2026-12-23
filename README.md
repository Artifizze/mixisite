<p align="center">
  <img src="docs/marca/isotipo.svg" alt="" width="88" height="88">
</p>

<h1 align="center">MixiSite</h1>

<p align="center">
  Un sitio simple, que el dueño mismo actualiza.<br>
  Editor liviano de textos y fotos para sitios hechos a medida: sin WordPress, sin plugins, sin base de datos.
</p>

<p align="center">
  <a href="https://mixi-site.com/">mixi-site.com</a> ·
  <a href="https://mixi-site.com/demos/oficio/">Ver la demo</a> ·
  <a href="https://mixi-site.com/frente-a-wordpress/">MixiSite frente a WordPress</a> ·
  <a href="../../releases/latest">Descargar</a>
</p>

---

## Qué es

MixiSite acompaña a un sitio hecho a mano (HTML y CSS propios). El sitio
declara en un **esquema** qué se puede editar —un título, un párrafo, una
foto, una lista de servicios— y el editor arma los formularios a partir de
él. El dueño cambia sus textos y fotos; **el diseño no se puede romper**,
porque lo que no está declarado no se edita. Ese límite es la idea, no una
carencia.

- **Sin base de datos.** El contenido son archivos JSON. El sitio público no
  necesita el editor para mostrarse; respaldar o mudar es copiar carpetas.
- **Solo FTP.** Se instala subiendo archivos, sin terminal ni Composer. Sirve
  en el hospedaje compartido más básico con PHP.
- **Chico.** El editor son unos 40 archivos y es idéntico en todos los sitios.
  En un sitio real migrado desde WordPress, el total pasó de 616 MB y 15.551
  archivos a 19 MB y unos 680 ([la comparación](https://mixi-site.com/frente-a-wordpress/)).
- **Seguro por diseño.** Escribe solo en el contenido y en la carpeta de
  fotos; las fotos se validan y se rehacen; sesión con límite de intentos,
  CSRF y cabeceras estrictas; solo por HTTPS.
- **Pensado para el dueño.** En español, en pantallas simples, con historial
  de cambios y fotos que se achican solas en el navegador antes de subir.

## Instalar (solo FTP)

Necesita PHP 8.1 o más nuevo, con GD (WebP), y HTTPS.

1. Descargue una plantilla desde [las versiones](../../releases/latest)
   (por ejemplo `oficio-0.7.0.zip` o `vitrina-0.7.0.zip`): trae el sitio y el editor.
2. Súbala por FTP: el contenido de `public_html/` en la carpeta pública, y
   `mixisite/`, `datos/` y `sitio/` al lado, fuera de la web.
3. Abra `https://su-dominio/editor/`. El editor revisa el hospedaje y le pide
   una **llave por FTP**: un `llave.txt` con una frase suya, subido a
   `datos/`. Con eso crea su cuenta de webmaster; el archivo se borra solo.
4. En «Usuarios», cree una cuenta para cada persona que va a editar.

Los detalles (correo del formulario, hospedajes sin carpetas fuera de la web,
recuperar la clave) están en el `LEEME.md` de cada plantilla.

**Actualizar el editor:** reemplace la carpeta `mixisite/` por la de
`mixisite-<versión>.zip`. Nada propio de su sitio vive ahí.

## Plantillas

| | |
|---|---|
| **[Oficio](plantillas/oficio/)** | Una página para autónomos y negocios chicos: servicios, trabajos, opiniones, preguntas y contacto con WhatsApp. [Demo](https://mixi-site.com/demos/oficio/) |
| **[Vitrina](plantillas/vitrina/)** | Catálogo de productos por categorías para comercios sin tienda en línea: fichas con fotos, buscador y consulta por WhatsApp. [Demo](https://mixi-site.com/demos/vitrina/) |
| Mesa | Restaurantes y cafés: la carta, horarios y pedidos *(próximamente)* |
| Consulta | Consultorios y despachos *(próximamente)* |
| Estudio | Portafolio con una página por proyecto *(próximamente)* |

Una plantilla es la forma completa de una cuenta: `public_html/`, `sitio/`
(la maqueta en PHP), `datos/esquema.json` y el contenido de ejemplo.

## En este repositorio

```
mixisite/      el editor (lo que se copia en cada sitio)
plantillas/    las mixi-plantillas, cada una lista para subir
sitio-base/    piezas comunes de los sitios: lector del contenido y correo del formulario
web/           el sitio mixi-site.com (HTML estático)
docs/marca/    el isotipo y el logotipo
herramientas/  empaquetar.py (arma los zip), validar.py (valida contenido contra el esquema),
               probar-instalar.sh (prueba la instalación sin terminal; `probar-instalar.sh vitrina`),
               publicar-version.sh (publica una versión en GitHub con sus zip)
```

Probar una plantilla en su computadora:

```
cd plantillas/oficio
php -S 127.0.0.1:8091 -t public_html public_html/index.php
```

## ¿No quiere instalar nada?

Con el **hospedaje de [Patujú](https://patuju.net/)** su sitio viene con
MixiSite instalado y configurado: dominio, HTTPS, correo del formulario
funcionando y actualizaciones del editor. Usted solo entra y cambia sus
textos y fotos. También hacemos el diseño a medida.

El código es el mismo y es libre: lo que se paga es no tener que hacer nada.

## Autor

Hecho por **Moisés Viera** ([Patujú](https://patuju.net/)).

## Licencia

[MIT](LICENSE). Úselo, cámbielo y compártalo como quiera.
