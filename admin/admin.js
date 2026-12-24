/* Panel Kosmostic: menú en celular, confirmaciones, vista previa de fotos y contadores */
(function () {
  'use strict';
  var b = document.querySelector('.abrir-menu'), lado = document.getElementById('lado');
  if (b && lado) b.addEventListener('click', function () { var a = lado.classList.toggle('abierto'); b.setAttribute('aria-expanded', a ? 'true' : 'false'); });
  document.querySelectorAll('form.js-confirmar').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirmar') || '¿Confirmar?')) e.preventDefault(); });
  });
  // Muestra la imagen o el video elegido antes de guardar
  document.querySelectorAll('.campo-archivo input[type=file]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var f = inp.files && inp.files[0]; if (!f) return;
      var caja = inp.parentNode, prev = caja.querySelector('.prev');
      var video = f.type.indexOf('video') === 0;
      if (!prev || prev.tagName.toLowerCase() !== (video ? 'video' : 'img')) {
        if (prev) prev.remove();
        prev = document.createElement(video ? 'video' : 'img'); prev.className = 'prev'; if (video) prev.controls = true;
        caja.insertBefore(prev, inp);
      }
      prev.src = URL.createObjectURL(f);
      var aviso = caja.querySelector('small');
      if (aviso) aviso.textContent = 'Archivo nuevo: ' + f.name + ' (' + (f.size / 1048576).toFixed(1) + ' MB). Se guarda al tocar «Guardar y publicar».';
    });
  });
  // Al guardar con archivos pesados, avisa que está subiendo
  document.querySelectorAll('form.editor').forEach(function (f) {
    f.addEventListener('submit', function () { var s = f.querySelector('button[type=submit]'); if (s) { s.disabled = true; s.textContent = 'Subiendo y guardando…'; } });
  });
})();
/* Contadores de caracteres y vista previa en Google */
(function () {
  'use strict';
  document.querySelectorAll('[data-cuenta]').forEach(function (c) {
    var campo = document.querySelector('[name="' + c.dataset.cuenta + '"]'), max = +c.dataset.max;
    if (!campo) return;
    var pinta = function () { var n = campo.value.trim().length; c.textContent = n + ' / ' + max; c.className = 'cont ' + (n > max ? 'largo' : n >= max * 0.75 ? 'bien' : ''); };
    campo.addEventListener('input', pinta); pinta();
  });
  var f = document.querySelector('form[data-seo]');
  if (f) f.addEventListener('input', function (e) { var g = e.target.dataset.g; if (!g) return; var v = f.querySelector('[data-gv="' + g + '"]'); if (v) v.textContent = e.target.value; });
})();
