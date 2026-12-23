"""Valida datos/contenido/*.json contra datos/esquema.json, con las reglas del editor.
Uso: python3 -I validar.py <carpeta datos>"""
import sys, json, os, re
D = sys.argv[1]
E = json.load(open(os.path.join(D, 'esquema.json'), encoding='utf-8'))
C = lambda n: json.load(open(os.path.join(D, 'contenido', n + '.json'), encoding='utf-8'))
datos = {n: C(n) for n in list(E['documentos']) + list(E['colecciones'])}
ids = {n: {x['id'] for x in datos[n]['elementos']} for n in E['colecciones']}
errores = []
RE = {'correo': r'^[^@\s]+@[^@\s]+\.[a-z]{2,}$', 'telefono': r'^[0-9 +()\-]{6,20}$',
      'fecha': r'^\d{4}-\d{2}-\d{2}$', 'video': r'^https://(www\.)?(youtube\.com/(watch\?v=|shorts/)|youtu\.be/)[\w-]{6,}',
      'enlace': r'^https?://'}

def vacio(v): return v in (None, '', [], {})

# Como el editor: un elemento sin publicar (borrador) puede estar incompleto.
estricto = [True]

def campo(ruta, f, v):
    t = f['tipo']
    if vacio(v):
        if (f.get('requerido') or f.get('min')) and estricto[0]: errores.append(f'{ruta}: obligatorio')
        return
    if t in ('texto', 'parrafos', 'correo', 'telefono', 'fecha', 'video', 'enlace'):
        if not isinstance(v, str): return errores.append(f'{ruta}: debe ser texto')
        if '<' in v and re.search(r'<[a-z/!]', v, re.I): errores.append(f'{ruta}: contiene HTML')
        if t == 'texto' and '\n' in v: errores.append(f'{ruta}: texto de una línea con saltos')
        if len(v) > f.get('max', 10**9): errores.append(f'{ruta}: {len(v)} caracteres > {f["max"]}')
        if t in RE and not re.match(RE[t], v): errores.append(f'{ruta}: formato de {t} inválido: {v!r}')
    elif t == 'numero':
        if not isinstance(v, int) or isinstance(v, bool): return errores.append(f'{ruta}: debe ser un número entero')
        if v < f.get('min', -10**9) or v > f.get('max', 10**9): errores.append(f'{ruta}: {v} fuera de rango')
    elif t == 'interruptor':
        if not isinstance(v, bool): errores.append(f'{ruta}: debe ser sí/no')
    elif t == 'imagen':
        if set(v) - {'ruta', 'alt'} or not re.match(r'^medios/[a-z0-9/-]+\.webp$', v.get('ruta', '')):
            errores.append(f'{ruta}: imagen inválida {v}')
    elif t == 'galeria':
        for i, x in enumerate(v): campo(f'{ruta}[{i}]', {'tipo': 'imagen'}, x)
        if len(v) > f.get('max', 10**9): errores.append(f'{ruta}: {len(v)} > {f["max"]} imágenes')
    elif t == 'referencia':
        if v not in ids[f['coleccion']]: errores.append(f'{ruta}: no existe {f["coleccion"]}/{v}')
    elif t == 'referencias':
        for x in v:
            if x not in ids[f['coleccion']]: errores.append(f'{ruta}: no existe {f["coleccion"]}/{x}')
    elif t == 'grupo':
        objeto(ruta, f['campos'], v)
    elif t == 'lista':
        if len(v) > f.get('max', 10**9): errores.append(f'{ruta}: {len(v)} > {f["max"]} filas')
        for i, x in enumerate(v): objeto(f'{ruta}[{i}]', f['campos'], x)
    else:
        errores.append(f'{ruta}: tipo desconocido {t}')

def objeto(ruta, campos, o, extra=()):
    for k in set(o) - set(campos) - set(extra): errores.append(f'{ruta}.{k}: campo no declarado')
    for k, f in campos.items(): campo(f'{ruta}.{k}', f, o.get(k))

for n, doc in E['documentos'].items(): objeto(n, doc['campos'], datos[n])
for n, col in E['colecciones'].items():
    vistos = set()
    for x in datos[n]['elementos']:
        r = f"{n}/{x.get('id')}"
        if not re.match(r'^[a-z0-9]+(-[a-z0-9]+)*$', x.get('id', '')): errores.append(f'{r}: id inválido')
        if x['id'] in vistos: errores.append(f'{r}: id repetido')
        vistos.add(x['id'])
        estricto[0] = bool(x.get('publicado'))
        objeto(r, col['campos'], x, extra=('id', 'publicado'))
        estricto[0] = True

total = sum(len(datos[n]['elementos']) for n in E['colecciones'])
print(f'{len(E["documentos"])} documentos, {total} elementos en {len(E["colecciones"])} colecciones')
print(f'{len(errores)} errores'); [print(' -', e) for e in errores[:40]]
sys.exit(1 if errores else 0)
