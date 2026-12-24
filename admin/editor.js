/* Panel Kosmostic: editor de artículos del blog y revisión SEO en vivo */
(function () {
  'use strict';
  var f = document.getElementById('artform'), ed = document.getElementById('editor'), out = document.getElementById('contenido');
  if (!f || !ed) return;
  var csrf = f.querySelector('[name=csrf]').value;
  try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}

  // barra de formato
  f.querySelectorAll('.ed-barra button').forEach(function (b) {
    b.addEventListener('mousedown', function (e) { e.preventDefault(); });
    b.addEventListener('click', function () {
      var c = b.dataset.cmd; ed.focus();
      if (c === 'link') {
        var u = prompt('Dirección del enlace (https://… o /#contacto para la página de Kosmostic):', 'https://');
        if (u && u !== 'https://') document.execCommand('createLink', false, u.trim());
      } else if (c === 'imagen') { foto.click(); }
      else if (c === 'formatBlock') document.execCommand('formatBlock', false, '<' + b.dataset.v + '>');
      else document.execCommand(c, false, null);
      revisar();
    });
  });

  // fotos dentro del artículo
  var foto = document.getElementById('ed-foto'), rango = null;
  ed.addEventListener('blur', function () { var s = getSelection(); if (s.rangeCount) rango = s.getRangeAt(0); });
  foto.addEventListener('change', function () {
    var x = foto.files && foto.files[0]; if (!x) return;
    var alt = prompt('Describa la foto en pocas palabras (ayuda a Google):', '') || '';
    var fd = new FormData(); fd.append('accion', 'subir'); fd.append('csrf', csrf); fd.append('archivo', x);
    fetch('api.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok) { alert(j.error || 'No se pudo subir la foto.'); return; }
      ed.focus(); if (rango) { var s = getSelection(); s.removeAllRanges(); s.addRange(rango); }
      var img = document.createElement('img'); img.src = j.url; img.alt = alt;
      document.execCommand('insertHTML', false, img.outerHTML); revisar();
    }).catch(function () { alert('Sin conexión. Intente de nuevo.'); }).finally(function () { foto.value = ''; });
  });

  // al pegar desde Word o Google Docs se queda solo el formato permitido
  var PERM = { P: 1, H2: 1, H3: 1, STRONG: 1, B: 1, EM: 1, I: 1, UL: 1, OL: 1, LI: 1, BLOCKQUOTE: 1, A: 1, BR: 1, TABLE: 1, THEAD: 1, TBODY: 1, TR: 1, TH: 1, TD: 1 };
  function limpiar(n) {
    [].slice.call(n.childNodes).forEach(function (c) {
      if (c.nodeType === 3) return;
      if (c.nodeType !== 1 || /^(SCRIPT|STYLE|META|LINK|O:P|XML|SVG|IFRAME)$/.test(c.tagName)) { c.remove(); return; }
      limpiar(c);
      var t = c.tagName === 'H1' ? 'H2' : /^H[4-6]$/.test(c.tagName) ? 'H3' : c.tagName === 'DIV' ? 'P' : c.tagName;
      if (!PERM[t]) { while (c.firstChild) c.parentNode.insertBefore(c.firstChild, c); c.remove(); return; }
      var nuevo = document.createElement(t);
      if (t === 'A' && c.getAttribute('href')) nuevo.setAttribute('href', c.getAttribute('href'));
      while (c.firstChild) nuevo.appendChild(c.firstChild);
      c.replaceWith(nuevo);
    });
  }
  ed.addEventListener('paste', function (e) {
    var h = e.clipboardData && e.clipboardData.getData('text/html');
    var t = e.clipboardData && e.clipboardData.getData('text/plain');
    e.preventDefault();
    if (h) { var d = document.createElement('div'); d.innerHTML = h; limpiar(d); document.execCommand('insertHTML', false, d.innerHTML); }
    else if (t) document.execCommand('insertHTML', false, t.split(/\n{2,}/).map(function (p) { return '<p>' + p.replace(/[&<>]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]; }).replace(/\n/g, '<br>') + '</p>'; }).join(''));
    revisar();
  });

  f.addEventListener('submit', function () { out.value = ed.innerHTML; window.onbeforeunload = null; });
  var cambio = false;
  ed.addEventListener('input', function () { cambio = true; revisar(); });
  f.addEventListener('input', function () { cambio = true; });
  window.onbeforeunload = function () { if (cambio) return 'Tiene cambios sin guardar.'; };

  // dirección automática desde el título mientras no la hayan tocado
  var q = function (s) { return f.querySelector('[data-seo=' + s + ']'); };
  var slug = q('slug'), slugTocado = !!slug.value;
  var aSlug = function (t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 90); };
  slug.addEventListener('input', function () { slugTocado = true; });
  q('titulo').addEventListener('input', function () { if (!slugTocado) slug.value = aSlug(q('titulo').value); });
  if (!slug.value && q('titulo').value) slug.value = aSlug(q('titulo').value);

  // revisión SEO en vivo (las mismas reglas que el servidor)
  function revisar() {
    var kw = aSlug(q('kw').value.trim()), tit = q('tseo').value.trim() || q('titulo').value.trim(), des = q('desc').value.trim();
    var tiene = function (t) { return kw !== '' && aSlug(t).indexOf(kw) >= 0; };
    var txt = ed.innerText.trim(), pal = txt ? txt.split(/\s+/).length : 0;
    var p1 = ed.querySelector('p'), hs = [].slice.call(ed.querySelectorAll('h2,h3'));
    var portada = f.querySelector('.campo-archivo img') || (f.querySelector('[name=portada]').files || []).length;
    var pts = [
      ['Tiene palabra clave principal', kw !== '', 10],
      ['La palabra clave está en el título', tiene(tit), 15],
      ['La palabra clave está en la descripción', tiene(des), 10],
      ['La palabra clave está en la dirección (URL)', tiene(slug.value), 10],
      ['La palabra clave está en el primer párrafo', !!p1 && tiene(p1.innerText), 10],
      ['La palabra clave está en un subtítulo', hs.some(function (h) { return tiene(h.innerText); }), 10],
      ['Título de 30 a 60 caracteres', tit.length >= 30 && tit.length <= 60, 5],
      ['Descripción de 120 a 160 caracteres', des.length >= 120 && des.length <= 160, 5],
      ['Al menos 600 palabras (' + pal + ')', pal >= 600, 10],
      ['Tiene subtítulos para ordenar el texto', !!ed.querySelector('h2'), 5],
      ['Tiene foto de portada con descripción', !!portada && !!q('alt').value.trim(), 5],
      ['Enlaza a otra página de Kosmostic', [].slice.call(ed.querySelectorAll('a[href]')).some(function (a) { return /^(\/|https?:\/\/(www\.)?kosmostic\.com)/.test(a.getAttribute('href')); }), 5]
    ];
    var total = 0, h = '';
    pts.forEach(function (p) { if (p[1]) total += p[2]; h += '<li class="' + (p[1] ? 'si' : 'no') + '">' + p[0] + '</li>'; });
    document.getElementById('seo-lista').innerHTML = h;
    var nt = document.getElementById('seo-total'); nt.textContent = total; nt.className = total >= 80 ? 'a' : total >= 50 ? 'b' : 'c';
    document.getElementById('ed-cuenta').textContent = pal + ' palabras · ' + Math.max(1, Math.round(pal / 200)) + ' min de lectura';
    var gv = function (k, v) { var e = f.querySelector('[data-gv=' + k + ']'); if (e) e.textContent = v; };
    gv('t', tit || 'Título del artículo'); gv('d', des || 'Aquí va la descripción que verán en Google.'); gv('s', slug.value);
  }
  f.addEventListener('input', revisar); f.addEventListener('change', revisar); revisar();
})();
