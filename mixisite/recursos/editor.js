/* MixiSite: lo poco que el editor hace en el navegador.
 *  - contador de caracteres en los campos con largo máximo;
 *  - listas: agregar, quitar, subir y bajar filas (y renumerar los nombres de los campos);
 *  - fotos: reducirlas en el equipo (máx. 2000 px) y subirlas al elegirlas;
 *  - avisar si se sale de un formulario con cambios sin guardar;
 *  - filtrar las tablas largas.
 * Sin dependencias. */
(() => {
  'use strict';
  const LADO_MAX = 2000;
  let cambios = false;

  // ---------- contador ----------
  function contar(el) {
    let s = el.nextElementSibling;
    if (!s || !s.classList.contains('contador')) {
      s = document.createElement('span');
      s.className = 'contador';
      el.after(s);
    }
    const n = [...el.value].length, max = el.maxLength;
    s.textContent = `${n} / ${max}`;
    s.classList.toggle('contador--cerca', n > max * 0.9);
  }
  document.querySelectorAll('[data-contador]').forEach(contar);

  document.addEventListener('input', (e) => {
    if (e.target.matches('[data-contador]')) contar(e.target);
    if (e.target.closest('[data-formulario]')) cambios = true;
  });
  document.addEventListener('change', (e) => {
    if (e.target.closest('[data-formulario]')) cambios = true;
  });

  // ---------- listas ----------
  const filasDe = (lista) => [...lista.querySelector(':scope > [data-filas]').children];

  /** Pone el número de cada fila en los nombres: c[lista][0][texto], c[lista][1][texto]… (también en listas anidadas). */
  function renumerar(lista) {
    const pref = lista.dataset.nombre;
    filasDe(lista).forEach((fila, i) => {
      fila.querySelectorAll('[name], [data-nombre]').forEach((el) => {
        for (const at of ['name', 'data-nombre']) {
          const v = el.getAttribute(at);
          if (v && v.startsWith(pref + '[')) {
            el.setAttribute(at, pref + v.slice(pref.length).replace(/^\[[^\]]*\]/, `[${i}]`));
          }
        }
      });
    });
    botones(lista);
  }

  function botones(lista) {
    const filas = filasDe(lista);
    filas.forEach((f, i) => {
      const sub = f.querySelector(':scope > .fila__botones [data-accion="subir"]');
      const baj = f.querySelector(':scope > .fila__botones [data-accion="bajar"]');
      if (sub) sub.disabled = i === 0;
      if (baj) baj.disabled = i === filas.length - 1;
    });
    const max = Number(lista.dataset.max || 0);
    const agregar = lista.querySelector(':scope > [data-accion="agregar"], :scope > [data-agregar]');
    if (agregar && max) agregar.hidden = filas.length >= max;
  }

  function agregarFila(lista) {
    const plantilla = lista.querySelector(':scope > template');
    const cont = lista.querySelector(':scope > [data-filas]');
    cont.insertAdjacentHTML('beforeend', plantilla.innerHTML.replaceAll(`__${lista.dataset.prof}__`, String(cont.children.length)));
    const fila = cont.lastElementChild;
    fila.querySelectorAll('[data-lista]').forEach(botones);
    fila.querySelectorAll('[data-contador]').forEach(contar);
    renumerar(lista);
    return fila;
  }

  document.querySelectorAll('[data-lista]').forEach(botones);

  document.addEventListener('click', (e) => {
    const b = e.target.closest('button[data-accion]');
    if (!b) return;
    const accion = b.dataset.accion;
    if (accion === 'agregar') {
      const fila = agregarFila(b.closest('[data-lista]'));
      fila.querySelector('input:not([type=hidden]), textarea, select')?.focus();
    } else if (accion === 'quitar-foto') {
      ponerFoto(b.closest('[data-foto]'), null);
    } else if (['subir', 'bajar', 'quitar'].includes(accion)) {
      const fila = b.closest('[data-fila]');
      const lista = fila.closest('[data-lista]');
      if (accion === 'subir' && fila.previousElementSibling) fila.previousElementSibling.before(fila);
      if (accion === 'bajar' && fila.nextElementSibling) fila.nextElementSibling.after(fila);
      if (accion === 'quitar') fila.remove();
      renumerar(lista);
      (accion === 'quitar' ? lista.querySelector('[data-accion="agregar"]') : b)?.focus();
    } else {
      return;
    }
    cambios = true;
  });

  // ---------- fotos ----------
  function ponerFoto(cont, foto) {
    const caja = cont.querySelector('.foto');
    cont.querySelector('[data-ruta]').value = foto ? foto.ruta : '';
    const img = caja.querySelector('.foto__mini');
    img.src = foto ? foto.mini : '';
    img.hidden = !foto;
    const nada = caja.querySelector('.foto__nada');
    if (nada) nada.hidden = !!foto;
    caja.classList.toggle('foto--vacia', !foto);
    cambios = true;
  }

  function aviso(cont, texto, error) {
    let s = cont.querySelector(':scope > .estado');
    if (!s) {
      s = document.createElement('p');
      s.className = 'estado';
      s.setAttribute('role', 'status');
      cont.append(s);
    }
    s.textContent = texto;
    s.classList.toggle('estado--mal', !!error);
    s.hidden = !texto;
  }

  const lienzoABlob = (lienzo, tipo, calidad) => new Promise((ok) => lienzo.toBlob(ok, tipo, calidad));

  /** Reduce la foto a 2000 px de lado como máximo. Las fotos de celular de 48 MP no caben en la memoria de PHP. */
  async function reducir(archivo, limite) {
    let bmp;
    try {
      bmp = await createImageBitmap(archivo, { imageOrientation: 'from-image' });
    } catch {
      return archivo;   // el navegador no la entiende: que el servidor diga qué pasa
    }
    const { width: a, height: h } = bmp;
    if (Math.max(a, h) <= LADO_MAX && archivo.size <= limite) {
      bmp.close();
      return archivo;
    }
    const k = Math.min(1, LADO_MAX / Math.max(a, h));
    const lienzo = document.createElement('canvas');
    lienzo.width = Math.round(a * k);
    lienzo.height = Math.round(h * k);
    const ctx = lienzo.getContext('2d');
    const conTransparencia = archivo.type !== 'image/jpeg';
    if (!conTransparencia) {
      ctx.fillStyle = '#fff';
      ctx.fillRect(0, 0, lienzo.width, lienzo.height);
    }
    ctx.drawImage(bmp, 0, 0, lienzo.width, lienzo.height);
    bmp.close();
    let blob = null;
    if (conTransparencia) {   // logos y PNG: se intenta conservar la transparencia
      blob = await lienzoABlob(lienzo, 'image/webp', 0.9);
      if (!blob || blob.type !== 'image/webp' || blob.size > limite) blob = await lienzoABlob(lienzo, 'image/png');
    }
    if (!blob || blob.size > limite) {
      if (conTransparencia) {   // no queda otra que JPEG: fondo blanco
        ctx.globalCompositeOperation = 'destination-over';
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, lienzo.width, lienzo.height);
      }
      blob = await lienzoABlob(lienzo, 'image/jpeg', 0.88);
    }
    return blob;
  }

  async function subir(archivo, form) {
    const limite = Number(form.dataset.limite);
    const blob = await reducir(archivo, limite);
    if (blob.size > limite) throw new Error(`«${archivo.name}» pesa demasiado, incluso reducida.`);
    const datos = new FormData();
    datos.append('csrf', form.querySelector('input[name=csrf]').value);
    datos.append('carpeta', form.dataset.carpeta);
    datos.append('id', form.dataset.id);
    datos.append('foto', blob, 'foto');
    let r;
    try {
      r = await fetch(form.dataset.subir, { method: 'POST', body: datos, credentials: 'same-origin' });
    } catch {
      throw new Error('No hay conexión con el servidor. Vuelva a intentarlo.');
    }
    let j = null;
    try { j = await r.json(); } catch { /* respuesta que no es JSON */ }
    if (!r.ok || !j || !j.ruta) {
      if (r.status === 400 && !j) throw new Error('La página venció. Recárguela (sus cambios sin guardar se perderán).');
      throw new Error(`«${archivo.name}»: ${j?.error || 'no se pudo subir.'}`);
    }
    return j;
  }

  document.addEventListener('change', async (e) => {
    const inp = e.target;
    if (!inp.matches('[data-subir]')) return;
    const archivos = [...inp.files];
    inp.value = '';
    const form = inp.closest('form');
    const cont = inp.closest('[data-lista], [data-foto]');
    const esGaleria = cont.matches('[data-lista]');
    const max = Number(cont.dataset.max || 0);
    const boton = form.querySelector('.formulario__guardar .boton');
    boton.disabled = true;
    let errores = [];
    for (const [i, archivo] of archivos.entries()) {
      if (esGaleria && max && filasDe(cont).length >= max) {
        errores.push(`Se alcanzó el máximo de ${max} fotos.`);
        break;
      }
      aviso(cont, `Subiendo ${archivos.length > 1 ? `${i + 1} de ${archivos.length}` : 'la foto'}…`);
      try {
        const foto = await subir(archivo, form);
        ponerFoto(esGaleria ? agregarFila(cont) : cont, foto);
      } catch (err) {
        errores.push(err.message);
      }
    }
    aviso(cont, errores.join(' '), errores.length > 0);
    boton.disabled = false;
  });

  // ---------- cambios sin guardar ----------
  document.addEventListener('submit', (e) => {
    if (e.target.matches('[data-formulario]')) cambios = false;
  });
  window.addEventListener('beforeunload', (e) => {
    if (cambios) e.preventDefault();
  });

  // ---------- filtrar tablas ----------
  const normal = (s) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  document.querySelectorAll('[data-filtrar]').forEach((inp) => {
    const filas = [...document.getElementById(inp.dataset.filtrar).tBodies[0].rows];
    const textos = filas.map((f) => normal(f.textContent));
    inp.addEventListener('input', () => {
      const q = normal(inp.value.trim());
      filas.forEach((f, i) => { f.hidden = q !== '' && !textos[i].includes(q); });
    });
  });
})();
