/* WWV · assets/admin-karte.js – Standort der Station auf der Karte wählen · © 2026 Manuel Marmillod · https://marmillod.email */
(function () {
  'use strict';
  var box = document.querySelector('[data-standortkarte]'); if (!box) return;
  var C = JSON.parse(box.getAttribute('data-standortkarte')), T = C.texte;
  var feld = function (n) { return document.querySelector('input[name="' + n + '"]'); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  function laden() {
    return new Promise(function (ok, f) {
      if (window.L) return ok();
      var c = document.createElement('link'); c.rel = 'stylesheet'; c.href = C.leaflet + 'leaflet.css'; document.head.appendChild(c);
      var s = document.createElement('script'); s.src = C.leaflet + 'leaflet.js'; s.onload = ok; s.onerror = f; document.head.appendChild(s);
    });
  }
  box.querySelector('[data-standort-laden]').addEventListener('click', function () {
    var knopf = this;
    laden().then(function () {
      knopf.remove();
      box.insertAdjacentHTML('beforeend', '<p class="a-klein">' + esc(T.hinweis) + '</p><div class="a-standortsuche"><input type="search" placeholder="' + esc(T.suchen) + '" aria-label="' + esc(T.suchen) + '"><button type="button" class="a-knopf2">' + esc(T.los) + '</button></div><div class="a-standortflaeche"></div><p class="a-klein" aria-live="polite" data-standort-status></p>');
      var lat = parseFloat(String(feld('lat').value).replace(',', '.')), lon = parseFloat(String(feld('lon').value).replace(',', '.'));
      var gueltig = isFinite(lat) && isFinite(lon) && !(lat === 47 && lon === 8);
      var m = L.map(box.querySelector('.a-standortflaeche')).setView(gueltig ? [lat, lon] : [47.3, 9.5], gueltig ? 15 : 6);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>-Mitwirkende' }).addTo(m);
      var mk = L.marker(gueltig ? [lat, lon] : m.getCenter(), { draggable: true }).addTo(m);
      var status = box.querySelector('[data-standort-status]');
      var setzen = function (ll) {
        mk.setLatLng(ll); feld('lat').value = ll.lat.toFixed(5); feld('lon').value = ll.lng.toFixed(5);
        feld('lat').dispatchEvent(new Event('input', { bubbles: true }));
        if (C.hoehe_ok === false) return;   // Open-Meteo nur für nicht-kommerzielle Seiten kostenlos (kern/nutzung.php)
        fetch('https://api.open-meteo.com/v1/elevation?latitude=' + ll.lat.toFixed(5) + '&longitude=' + ll.lng.toFixed(5)).then(function (r) { return r.json(); }).then(function (j) {
          var h = j && j.elevation && j.elevation[0]; if (h == null || !feld('hoehe')) return;
          feld('hoehe').value = Math.round(h); status.textContent = T.hoehe.replace('%s', Math.round(h));
        }).catch(function () {});
      };
      m.on('click', function (e) { setzen(e.latlng); });
      mk.on('dragend', function () { setzen(mk.getLatLng()); });
      var such = function () {
        var q = box.querySelector('.a-standortsuche input').value.trim(); if (!q) return;
        fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(q), { headers: { 'Accept-Language': document.documentElement.lang || 'de' } })
          .then(function (r) { return r.json(); }).then(function (L2) {
            if (!L2 || !L2.length) { status.textContent = T.nichts; return; }
            m.setView([+L2[0].lat, +L2[0].lon], 16); status.textContent = L2[0].display_name || '';
          }).catch(function () { status.textContent = T.nichts; });
      };
      box.querySelector('.a-standortsuche button').addEventListener('click', such);
      box.querySelector('.a-standortsuche input').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); such(); } });
      setTimeout(function () { m.invalidateSize(); }, 150);
    });
  });
})();
