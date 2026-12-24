/* Panel Kosmostic: editar textos, fotos y enlaces directamente sobre la página */
(function () {
  'use strict';
  var D = window.KOS_EDIT; if (!D) return;
  var C = D.campos, V = D.valores;
  if (window.__lang && window.__lang() === 'en' && window.setLang) window.setLang('es');

  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var marcas = function (s, neg) {
    return esc(s).replace(/\*\*(.+?)\*\*/g, '<' + neg + '>$1</' + neg + '>').replace(/\*(.+?)\*/g, '<em>$1</em>').replace(/\n/g, '<br>');
  };
  var el = function (tag, attrs, html) { var e = document.createElement(tag); for (var k in attrs || {}) e.setAttribute(k, attrs[k]); if (html != null) e.innerHTML = html; return e; };

  document.documentElement.classList.add('kos-editando');
  var nodos = [].slice.call(document.querySelectorAll('[data-k]')).filter(function (n) { return C[n.dataset.k]; });
  nodos.forEach(function (n) { n.classList.add('kos-ed'); if (V[n.dataset.k] && Object.keys(V[n.dataset.k]).some(function (c) { return V[n.dataset.k][c].editado; })) n.classList.add('kos-cambiado'); });

  // barra superior
  var barra = el('div', { class: 'kos-barra', 'data-noi18n': '' },
    '<b>Modo edición</b><span>Toque un texto, una foto o un botón para cambiarlo.</span><a href="/admin/">Volver al panel</a><a href="/">Ver como visitante</a>');
  document.body.appendChild(barra);

  // panel lateral
  var panel = el('aside', { class: 'kos-panel', 'data-noi18n': '', 'aria-live': 'polite', hidden: '' });
  document.body.appendChild(panel);
  var actual = null, restaurarVista = null;

  function cerrar() { if (restaurarVista) restaurarVista(); restaurarVista = null; panel.hidden = true; if (actual) actual.classList.remove('kos-sel'); actual = null; }

  function abrir(nodo) {
    cerrar();
    var k = nodo.dataset.k, m = C[k], v = V[k] || {};
    // si el texto está dentro de un botón o enlace con su propia marca, se muestra también su enlace
    var link = nodo.closest('a[data-k]'); if (link === nodo || !(link && C[link.dataset.k] && C[link.dataset.k].campos.href)) link = null;
    actual = nodo; nodo.classList.add('kos-sel');
    var h = '<div class="kos-p-cab"><div><small>' + esc(m.etiqueta) + '</small><b>' + esc(nombreSec(m.sec)) + '</b></div><button type="button" class="kos-x" aria-label="Cerrar">×</button></div><form class="kos-form">';
    if (m.campos.src) {
      h += '<div class="kos-foto"><img src="' + esc('/' + v.src.es.replace(/^\//, '')) + '" alt=""></div>'
        + '<label>Cambiar foto<input type="file" name="archivo" accept="image/jpeg,image/png,image/webp"></label><p class="kos-ayuda">Use una foto de la misma forma que la actual (horizontal, vertical o cuadrada). Se ajusta sola de tamaño.</p>'
        + '<label>Descripción de la foto<input type="text" name="alt_es" maxlength="200" value="' + esc(v.alt.es) + '"></label>'
        + '<label class="kos-en">En inglés<input type="text" name="alt_en" maxlength="200" value="' + esc(v.alt.en) + '"></label>';
    }
    if (m.campos.texto) {
      var rows = Math.min(9, 2 + Math.round(v.texto.es.length / 45));
      h += '<label>Texto<textarea name="texto_es" rows="' + rows + '">' + esc(v.texto.es) + '</textarea></label>'
        + '<p class="kos-ayuda">Para resaltar: **negrita** o *cursiva*. Enter hace un salto de línea.</p>'
        + '<label class="kos-en">En inglés<textarea name="texto_en" rows="' + rows + '" placeholder="Si lo deja vacío, en inglés se ve el español">' + esc(v.texto.en) + '</textarea></label>';
    }
    if (m.campos.href) h += campoLink('href_es', v.href.es, m.campos.aria && !m.campos.texto ? m.campos.aria.es : '');
    if (link) h += '<input type="hidden" name="_link" value="' + esc(link.dataset.k) + '">' + campoLink('link_href', V[link.dataset.k].href.es, 'Botón al que pertenece este texto');
    var editado = Object.keys(v).some(function (c) { return v[c].editado; });
    h += '<p class="kos-msg" role="status"></p><div class="kos-bot"><button type="submit" class="kos-guardar">Guardar y publicar</button><button type="button" class="kos-cancelar">Cancelar</button></div>'
      + (editado ? '<button type="button" class="kos-orig">Volver al texto original</button>' : '') + '</form>';
    panel.innerHTML = h; panel.hidden = false;
    var f = panel.querySelector('form'), msg = panel.querySelector('.kos-msg');

    // vista previa mientras escribe
    var antesHTML = nodo.innerHTML, antesSrc = nodo.getAttribute('src');
    restaurarVista = function () { if (m.campos.texto) nodo.innerHTML = antesHTML; if (m.campos.src) document.querySelectorAll('[data-k="' + k + '"]').forEach(function (i) { i.setAttribute('src', antesSrc); }); };
    var ta = f.querySelector('[name=texto_es]');
    if (ta) ta.addEventListener('input', function () { nodo.innerHTML = marcas(ta.value, (m.campos.texto.negrita || 'b')); });
    var fi = f.querySelector('[name=archivo]');
    if (fi) fi.addEventListener('change', function () { var x = fi.files && fi.files[0]; if (!x) return; var u = URL.createObjectURL(x); panel.querySelector('.kos-foto img').src = u; document.querySelectorAll('[data-k="' + k + '"]').forEach(function (i) { i.src = u; }); });

    panel.querySelector('.kos-x').onclick = cerrar;
    panel.querySelector('.kos-cancelar').onclick = cerrar;
    var bo = panel.querySelector('.kos-orig');
    if (bo) bo.onclick = function () { enviar({ accion: 'restaurar', clave: k }, msg, k); };
    f.onsubmit = function (e) {
      e.preventDefault();
      var fd = new FormData(f); fd.append('accion', 'guardar'); fd.append('clave', k);
      var lk = fd.get('_link'), lh = fd.get('link_href'); fd.delete('_link'); fd.delete('link_href');
      if (fi && !(fi.files && fi.files[0])) fd.delete('archivo');
      enviar(fd, msg, k).then(function (ok) {
        if (ok && lk && lh !== V[lk].href.es) return enviar({ accion: 'guardar', clave: lk, href_es: lh }, msg, k);
        return ok;
      }).then(function (ok) { if (ok) { restaurarVista = null; volver(k); } });
    };
    setTimeout(function () { var p = f.querySelector('textarea,input[type=text]'); if (p) p.focus(); }, 30);
  }

  function campoLink(nombre, valor, nota) {
    return '<label>A dónde lleva' + (nota ? ' <small>(' + esc(nota) + ')</small>' : '') + '<input type="text" name="' + nombre + '" value="' + esc(valor) + '" inputmode="url" spellcheck="false"></label>'
      + '<p class="kos-ayuda">Página (https://…), WhatsApp (https://wa.me/57…), correo o teléfono.</p>';
  }
  function nombreSec(s) {
    return ({ hdr: 'Encabezado', inicio: 'Portada', video: 'Video', hdlg: 'Aviso de datos', servicios: 'Servicios e industrias', pasos: 'Cómo empezar', nosotros: 'Misión y visión', valor: 'Propuesta de valor', equipo: 'Equipo', opiniones: 'Opiniones y respaldo', faq: 'Preguntas', clientes: 'Zona de clientes', pagos: 'Medios de pago', contacto: 'Contacto', pie: 'Pie de página', otros: 'Otros' })[s] || s;
  }
  function enviar(datos, msg, k) {
    var fd = datos instanceof FormData ? datos : (function () { var x = new FormData(); for (var i in datos) x.append(i, datos[i]); return x; })();
    fd.append('csrf', D.csrf);
    msg.className = 'kos-msg'; msg.textContent = 'Guardando…';
    panel.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
    return fetch('/admin/api.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'Respuesta inesperada del servidor.' }; }); })
      .then(function (j) {
        panel.querySelectorAll('button').forEach(function (b) { b.disabled = false; });
        if (!j.ok) { msg.className = 'kos-msg mal'; msg.textContent = j.error || 'No se pudo guardar.'; return false; }
        msg.className = 'kos-msg bien'; msg.textContent = 'Guardado y publicado.';
        if (fd.get('accion') === 'restaurar') { restaurarVista = null; volver(k); }
        return true;
      })
      .catch(function () { panel.querySelectorAll('button').forEach(function (b) { b.disabled = false; }); msg.className = 'kos-msg mal'; msg.textContent = 'Sin conexión. Intente de nuevo.'; return false; });
  }
  function volver(k) { var u = new URL(location.href); u.searchParams.set('editar', '1'); u.searchParams.set('k', k); u.searchParams.set('y', Math.round(scrollY)); location.replace(u); }

  // clic: abre el editor y no deja que los enlaces naveguen
  document.addEventListener('click', function (e) {
    if (e.target.closest('.kos-panel,.kos-barra')) return;
    var n = e.target.closest('.kos-ed');
    var a = e.target.closest('a[href]');
    if (!n && a && !/^#/.test(a.getAttribute('href'))) { e.preventDefault(); e.stopPropagation(); }
    if (!n) return;
    e.preventDefault(); e.stopPropagation(); abrir(n);
  }, true);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) cerrar(); });

  // al volver de guardar, regresa al mismo punto y resalta lo cambiado
  var q = new URLSearchParams(location.search), kq = q.get('k'), y = q.get('y');
  if (kq) {
    var t = document.querySelector('[data-k="' + kq.replace(/[^a-z0-9]/g, '') + '"]');
    setTimeout(function () {
      if (y) scrollTo(0, +y); else if (t) t.scrollIntoView({ block: 'center' });
      if (t) { t.classList.add('kos-flash'); setTimeout(function () { t.classList.remove('kos-flash'); }, 2200); }
    }, 350);
  }
})();
