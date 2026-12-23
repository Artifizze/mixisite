# Plantilla Oficio

Primera mixi-plantilla (2026-12-22). Un sitio de **una sola página** para un
autónomo o un negocio chico: portada con WhatsApp, servicios, quiénes somos,
trabajos, opiniones, preguntas frecuentes y contacto con formulario.

El contenido de ejemplo es un negocio ficticio, **Taller Molle** (carpintería
en Cochabamba). Los datos de contacto son de mentira (`example.com`,
`70000000`) y las «fotos» son ilustraciones propias (las fuentes SVG se
se generaron aparte; no hacen falta para usar la plantilla).

Demostración: https://mixi-site.com/demos/oficio/

## Forma

Igual que una cuenta de MixiSite (ver `docs/diseno-v1.md` §2):

```
oficio/
├── mixisite/                   el editor (idéntico en todos los sitios)
├── datos/
│   ├── esquema.json             8 documentos, uno por sección; sin colecciones
│   └── contenido/*.json         el contenido de ejemplo
├── sitio/
│   ├── arranque.php             enrutador: /, /robots.txt, /sitemap.xml y 404
│   ├── formulario.php           contacto (trampa + tiempo mínimo, sin captcha)
│   ├── plantillas/pagina.php    la página entera; 404.php
│   └── lector.php, correo.php, phpmailer/   copias de sitio-base/
└── public_html/
    ├── index.php, cuenta.php, .htaccess
    ├── css/sitio.css            estilos y Lato
    ├── medios/                  fotos (con su .htaccess que impide ejecutar)
    └── editor/                  entrada al editor
```

## Reglas de la plantilla

- **Cada sección es un documento** del editor. Así el cliente encuentra
  «Servicios», «Trabajos», etc. en el panel, en el orden de la página.
- **Una sección vacía no se muestra**, y tampoco su enlace en el menú. Sirve
  para quien no tiene opiniones o preguntas todavía. Portada y Contacto
  siempre están.
- **Sin WhatsApp** no aparecen los botones verdes ni el botón flotante; el
  botón de la portada lleva al formulario.
- El formulario se puede apagar desde «Contacto». Quien recibe los mensajes
  está en «Datos del negocio» y no se muestra en la página.
- Un número de WhatsApp de 8 cifras se toma como boliviano (591); con otro
  país, se escribe con su código.

## Adaptarla a otro negocio

1. Colores: las variables de `:root` al comienzo de `public_html/css/sitio.css`
   (`--acento`, `--fondo`, `--oscuro`…). Con eso cambia todo.
2. Contenido: desde el editor, o editando `datos/contenido/*.json` antes de
   instalar.
3. Fotos de ejemplo: se reemplazan desde el editor; las de `medios/` que ya
   no se usen se pueden borrar.

## Instalar en un hospedaje (solo FTP)

No hace falta terminal ni base de datos: PHP 8.1 o más nuevo, con GD (WebP).

1. **Subir los archivos.** Lo de `public_html/` va a la carpeta pública del
   hospedaje (puede llamarse `public_html`, `www`, `htdocs`…). Las carpetas
   `mixisite/`, `datos/` y `sitio/` van **al lado**, fuera de la web:

   ```
   (raíz de su FTP)
   ├── mixisite/
   ├── datos/
   ├── sitio/
   └── public_html/     ← index.php, .htaccess, css/, medios/, editor/…
   ```

   Si la carpeta pública no se llama `public_html`, no importa: lo que cuenta
   es que las otras tres queden al lado. Si eligió otro lugar, ajuste
   `public_html/cuenta.php`, que dice dónde están.
   Muchos programas de FTP esconden los archivos que empiezan con punto:
   asegúrese de que se suban los `.htaccess` (y `.user.ini`).
2. **Abrir `https://su-dominio/editor/`.** El editor revisa el hospedaje
   (versión de PHP, permisos de escritura, que los datos queden fuera de la
   web) y explica qué corregir si algo falta.
3. **La llave.** Cree en su computadora un archivo `llave.txt` con una frase
   de 12 caracteres o más, súbalo a `datos/` y escriba la misma frase en la
   pantalla, junto con su usuario y clave de webmaster. Así el editor sabe que
   usted administra el hospedaje. El archivo se borra solo.
4. **Las personas que editan.** Ya dentro, en «Usuarios», cree una cuenta por
   persona. Cada una recibe una clave temporal que cambia al entrar.
5. **El correo del formulario.** Copie `datos/correo.ejemplo.php` como
   `datos/correo.php` y complete los datos de una casilla SMTP. Mientras no
   exista, los mensajes solo se anotan en `datos/registro/correo-prueba.log`.

**¿Olvidó la clave del webmaster?** En la pantalla de entrada, «recupere el
acceso por FTP»: con otra `llave.txt` se pone una clave nueva. (Con terminal
también sirve `php mixisite/cli.php restablecer datos <usuario>`.)

**Si el hospedaje no permite nada fuera de la carpeta pública**, ponga las
tres carpetas en `public_html/privado/`, agregue ahí un `.htaccess` con
`Require all denied` y cambie `cuenta.php` por `return __DIR__ . '/privado';`.
Funciona solo en servidores Apache que obedecen el `.htaccess`; el editor lo
advierte al instalar.

**Actualizar el editor:** reemplace la carpeta `mixisite/` por la de la
versión nueva. Nada de su sitio vive ahí.

**No se distribuyen** (son de cada instalación): `datos/usuarios.json`,
`datos/correo.php`, `datos/llave.txt`, `datos/historial/`, `datos/registro/`
y `datos/sesiones/`.

## Probar en local

```
cd oficio
php -S 127.0.0.1:8091 -t public_html public_html/index.php
```

Sitio en http://127.0.0.1:8091/ y editor en http://127.0.0.1:8091/editor/
(en local no exige HTTPS). Validar el contenido después de editar los JSON a
mano: `python3 -I validar.py datos`, con el `validar.py` del repositorio.
