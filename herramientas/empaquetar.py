"""Arma los zip de descarga de MixiSite (para adjuntarlos a cada versión en GitHub).

Uso: python3 herramientas/empaquetar.py

Deja en publicaciones/descargas/<versión>/:
  mixisite-<v>.zip   solo el editor: para actualizar un sitio (se reemplaza la carpeta mixisite/)
  <plantilla>-<v>.zip  cada plantilla lista para subir por FTP, con el editor adentro
  SHA256SUMS         las huellas, para verificar la descarga

Nunca entra nada propio de una instalación: usuarios, sesiones, registros, historial,
la configuración del correo ni la llave.
"""
import hashlib, os, re, sys, zipfile
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent
VERSION = re.search(r"MX_VERSION = '([^']+)'", (RAIZ / 'mixisite/arranque.php').read_text()).group(1)
SALIDA = RAIZ / 'publicaciones/descargas' / VERSION

# Rutas relativas a la plantilla que no se distribuyen.
FUERA_PLANTILLA = re.compile(r'^(datos/(usuarios\.json.*|correo\.php|llave\.txt|historial|registro|sesiones)(/|$)|herramientas(/|$)|mixisite(/|$))')
FUERA_SIEMPRE = re.compile(r'(^|/)(__pycache__|\.DS_Store|Thumbs\.db|.*~|.*\.swp)(/|$)')


def archivos(carpeta: Path, fuera=None):
    for ruta in sorted(carpeta.rglob('*')):
        rel = ruta.relative_to(carpeta).as_posix()
        if FUERA_SIEMPRE.search(rel) or (fuera and fuera.search(rel)):
            continue
        if ruta.is_file() and not ruta.is_symlink():
            yield ruta, rel


def agregar(z: zipfile.ZipFile, ruta: Path, nombre: str):
    info = zipfile.ZipInfo(nombre, date_time=(2026, 1, 1, 0, 0, 0))   # fecha fija: mismo contenido, mismo zip
    info.external_attr = 0o644 << 16
    info.compress_type = zipfile.ZIP_DEFLATED
    z.writestr(info, ruta.read_bytes())


def zip_editor(z, prefijo):
    n = 0
    for ruta, rel in archivos(RAIZ / 'mixisite'):
        agregar(z, ruta, f'{prefijo}mixisite/{rel}')
        n += 1
    return n


def main():
    SALIDA.mkdir(parents=True, exist_ok=True)
    hechos = []

    destino = SALIDA / f'mixisite-{VERSION}.zip'
    with zipfile.ZipFile(destino, 'w') as z:
        n = zip_editor(z, '')
    hechos.append((destino, n))

    for plantilla in sorted(p for p in (RAIZ / 'plantillas').iterdir() if (p / 'datos/esquema.json').is_file()):
        destino = SALIDA / f'{plantilla.name}-{VERSION}.zip'
        with zipfile.ZipFile(destino, 'w') as z:
            n = 0
            for ruta, rel in archivos(plantilla, FUERA_PLANTILLA):
                agregar(z, ruta, f'{plantilla.name}/{rel}')
                n += 1
            n += zip_editor(z, f'{plantilla.name}/')
        hechos.append((destino, n))

    # Revisión: nada privado adentro, y lo indispensable presente.
    prohibido = re.compile(r'(usuarios\.json|datos/correo\.php$|llave\.txt|datos/(historial|registro|sesiones)/|ejemplos/)', re.I)
    # Palabras que no deben aparecer en ningún archivo (nombres de clientes…): una por línea en
    # herramientas/privados.txt, que no va al repositorio.
    lista = RAIZ / 'herramientas/privados.txt'
    palabras = [w.strip().lower() for w in lista.read_text().splitlines() if w.strip()] if lista.is_file() else []
    for destino, _ in hechos:
        z = zipfile.ZipFile(destino)
        nombres = z.namelist()
        malos = [x for x in nombres if prohibido.search(x)]
        malos += [f'{x} (dice «{w}»)' for x in nombres for w in palabras
                  if w in x.lower() or w in z.read(x).decode('utf-8', 'ignore').lower()]
        if malos:
            sys.exit(f'✗ {destino.name} lleva archivos privados: {malos[:5]}')
        if destino.name.startswith('mixisite-'):
            continue
        p = destino.name.rsplit('-', 1)[0]
        for necesario in ('public_html/.htaccess', 'public_html/editor/.htaccess', 'public_html/medios/.htaccess',
                          'datos/esquema.json', 'mixisite/arranque.php', 'LICENSE', 'LEEME.md'):
            if f'{p}/{necesario}' not in nombres:
                sys.exit(f'✗ a {destino.name} le falta {necesario}')

    with open(SALIDA / 'SHA256SUMS', 'w') as f:
        for destino, n in hechos:
            huella = hashlib.sha256(destino.read_bytes()).hexdigest()
            f.write(f'{huella}  {destino.name}\n')
            print(f'  {destino.name:24} {n:4} archivos  {destino.stat().st_size / 1024:7.0f} KB  {huella[:16]}…')
    print(f'Listo: {SALIDA}')


if __name__ == '__main__':
    main()
