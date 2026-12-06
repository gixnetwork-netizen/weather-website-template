/* WWV · assets/wetter-bloecke.js – Webcam-Zeitraffer · © 2026 Manuel Marmillod · https://marmillod.email */
(function () {
  'use strict';
  document.querySelectorAll('[data-ws-zeitraffer]').forEach(function (box) {
    var C; try { C = JSON.parse(box.getAttribute('data-ws-zeitraffer')); } catch (e) { return; }
    var B = C.b || [], img = box.querySelector('img'), zeit = box.querySelector('.ws-zr-zeit'), regler = box.querySelector('input[type=range]'), knopf = box.querySelector('[data-zr-los]');
    var i = B.length - 1, uhr = null, geladen = {};
    function zeigen(n) { i = (n + B.length) % B.length; img.src = B[i].u; zeit.textContent = B[i].t; regler.value = i; }
    function vorladen() { B.forEach(function (b) { if (geladen[b.u]) return; var x = new Image(); x.src = b.u; geladen[b.u] = 1; }); }
    function stopp() { clearInterval(uhr); uhr = null; knopf.textContent = '▶'; }
    knopf.addEventListener('click', function () {
      if (uhr) return stopp();
      vorladen(); knopf.textContent = '❚❚'; if (i === B.length - 1) zeigen(0);
      uhr = setInterval(function () { if (i >= B.length - 1) return stopp(); zeigen(i + 1); }, Math.max(60, C.ms || 250));
    });
    regler.addEventListener('input', function () { stopp(); zeigen(parseInt(regler.value, 10) || 0); });
  });
})();
