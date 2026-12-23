# Plantilla Vitrina

Segunda mixi-plantilla (2026-12-23). Un **catálogo de productos por
categorías** para un comercio o distribuidor sin tienda en línea: cada
producto tiene su ficha con fotos, precio y datos, y un botón «Consultar por
WhatsApp» que ya lleva escrito el nombre y el enlace del producto.

El contenido de ejemplo es una tienda ficticia, **Jacarandá** (cerámica,
textiles, cestería e iluminación en Tarija). Los datos de contacto son de
mentira (`example.com`, `70000000`) y las «fotos» son ilustraciones propias.

Demostración: https://mixi-site.com/demos/vitrina/

## Páginas

| Dirección | Qué muestra |
|---|---|
| `/` | portada, categorías, destacados («En la portada») y «Cómo comprar» |
| `/catalogo/` | todas las categorías con sus primeros productos, y el buscador (`?q=`) |
| `/catalogo/{categoría}/` | todos los productos de una categoría |
| `/productos/{producto}/` | la ficha: fotos, precio, descripción, ficha de datos, consulta y otros de la categoría |
| `/nosotros/` | quiénes somos (si queda sin texto, desaparece del menú y da 404) |
| `/contacto/` | datos y formulario; desde un producto sin WhatsApp llega con la consulta escrita |

Además `/robots.txt` y `/sitemap.xml`, que incluye cada categoría y producto
publicado.

## Forma

```
vitrina/
├── mixisite/                   el editor (idéntico en todos los sitios)
├── datos/
│   ├── esquema.json             5 documentos y 2 colecciones (categorías, productos)
│   └── contenido/*.json         el contenido de ejemplo
├── sitio/
│   ├── arranque.php             enrutador, búsqueda y sitemap
│   ├── formulario.php           contacto (trampa + tiempo mínimo, sin captcha)
│   ├── plantillas/              una por página, más cabecera, pie y piezas (_tarjeta…)
│   └── lector.php, correo.php, phpmailer/   copias de sitio-base/
└── public_html/
    ├── index.php, cuenta.php, .htaccess
    ├── css/sitio.css            estilos y Lato
    ├── medios/                  fotos (con su .htaccess que impide ejecutar)
    └── editor/                  entrada al editor
```

## Reglas de la plantilla

- **Un producto se ve si está publicado y su categoría también.** Despublicar
  una categoría esconde todos sus productos; una categoría sin productos no
  aparece en el inicio ni en el catálogo.
- **El orden es el del editor**, en categorías y en productos (⤒ ↑ ↓ ⤓).
- **Agotado** deja el producto a la vista, con el aviso, y el botón pasa a
  «Preguntar cuándo vuelve». Para esconderlo, se despublica.
- **Sin precio** dice «Consultar precio». La etiqueta («Nuevo», «Oferta»)
  va sobre la primera foto.
- **Sin WhatsApp** no aparecen los botones verdes ni el flotante, y cada
  producto lleva al formulario con la consulta ya escrita.
- El buscador no distingue tildes ni mayúsculas, busca en nombre, frase,
  descripción, categoría y ficha, y sus resultados no se indexan.
- La galería de la ficha funciona sin JavaScript (hasta 10 fotos).
- Un número de WhatsApp de 8 cifras se toma como boliviano (591); con otro
  país, se escribe con su código.

## Adaptarla a otro negocio

1. Colores: las variables de `:root` al comienzo de `public_html/css/sitio.css`
   (`--acento`, `--oscuro`, `--marca`…). Con eso cambia todo.
2. Contenido: desde el editor (categorías primero, después los productos), o
   editando `datos/contenido/*.json` antes de instalar.
3. Fotos: cuadradas se ven mejor en las tarjetas. El editor no las recorta;
   la página las muestra cuadradas, centradas. Las de ejemplo de `medios/` que ya no se
   usen se pueden borrar.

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
cd vitrina
php -S 127.0.0.1:8091 -t public_html public_html/index.php
```

Sitio en http://127.0.0.1:8091/ y editor en http://127.0.0.1:8091/editor/
(en local no exige HTTPS). Validar el contenido después de editar los JSON a
mano: `python3 -I validar.py datos`, con el `validar.py` del repositorio.
