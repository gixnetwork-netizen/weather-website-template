/* WWV · assets/karte.js – Karte mit dem Standort (Leaflet, mitgeliefert) · © 2026 Manuel Marmillod · https://marmillod.email */
(function () {
  'use strict';
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var merk = { lesen: function () { try { return localStorage.getItem('wwv-karte') === '1'; } catch (e) { return false; } }, setzen: function () { try { localStorage.setItem('wwv-karte', '1'); } catch (e) {} } };
  var geladen = null;
  function leaflet(basis) {
    if (window.L) return Promise.resolve();
    if (geladen) return geladen;
    geladen = new Promise(function (ok, fehler) {
      var c = document.createElement('link'); c.rel = 'stylesheet'; c.href = basis + 'leaflet.css'; document.head.appendChild(c);
      var s = document.createElement('script'); s.src = basis + 'leaflet.js'; s.onload = ok; s.onerror = fehler; document.head.appendChild(s);
    });
    return geladen;
  }
  function sektor(lat, lon, richtung, winkel, meter) {
    var P = [[lat, lon]], dl = meter / 111320, dk = meter / (111320 * Math.cos(lat * Math.PI / 180));
    for (var a = richtung - winkel / 2; a <= richtung + winkel / 2 + 0.01; a += winkel / 16) { var r = a * Math.PI / 180; P.push([lat + dl * Math.cos(r), lon + dk * Math.sin(r)]); }
    P.push([lat, lon]); return P;
  }
  function zeichnen(el, C) {
    var fl = el.querySelector('.ws-karte-flaeche'); fl.innerHTML = '';
    var akz = (getComputedStyle(document.documentElement).getPropertyValue('--ws-akzent') || '#2563eb').trim();
    var m = L.map(fl, { scrollWheelZoom: false, zoomControl: true }).setView([C.lat, C.lon], C.zoom || 12);
    m.on('focus', function () { m.scrollWheelZoom.enable(); }); m.on('blur', function () { m.scrollWheelZoom.disable(); });
    var K = C.kacheln === 'topo'
      ? L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', { maxZoom: 17, subdomains: 'abc', attribution: 'Karte: © <a href="https://opentopomap.org">OpenTopoMap</a> (CC-BY-SA) · Daten: © <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>-Mitwirkende, SRTM' })
      : L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>-Mitwirkende' });
    K.addTo(m);
    var ueber = {};
    if (C.kreis) L.circle([C.lat, C.lon], { radius: C.kreis, color: akz, weight: 2, fillOpacity: 0.12 }).addTo(m).bindPopup('<b>' + esc(C.name) + '</b><br>' + esc(C.ort));
    else {
      var pin = L.divIcon({ className: 'ws-karte-pin', html: '<span class="ws-karte-pin-punkt"></span>' + (C.temp ? '<span class="ws-karte-pin-wert" data-ws="temp">' + esc(C.temp) + '</span>' : ''), iconSize: [18, 18], iconAnchor: [9, 9] });
      L.marker([C.lat, C.lon], { icon: pin, title: C.name, alt: C.name }).addTo(m).bindPopup('<b>' + esc(C.name) + '</b><br>' + esc(C.ort) + (C.temp ? '<br>' + esc(C.temp) : ''));
    }
    if (C.webcam) {
      var w = L.polygon(sektor(C.lat, C.lon, C.webcam.richtung, C.webcam.winkel, Math.max(400, 2400 / Math.pow(2, Math.max(0, (C.zoom || 12) - 13)))), { color: '#f59e0b', weight: 1, fillOpacity: 0.25, interactive: false });
      w.addTo(m); ueber[C.texte.webcam] = w;
    }
    if (C.radar) {
      var r = L.tileLayer.wms('https://maps.dwd.de/geoserver/dwd/wms', { layers: 'dwd:Niederschlagsradar', format: 'image/png', transparent: true, version: '1.3.0', opacity: 0.65, attribution: 'Radar: © <a href="https://www.dwd.de">Deutscher Wetterdienst</a>' });
      r.addTo(m); ueber[C.texte.radar] = r;
    }
    if (C.nachbarn) {
      var g = L.layerGroup().addTo(m); ueber[C.texte.nachbarn] = g;
      fetch(C.daten + '?nachbarn=1', { cache: 'default' }).then(function (x) { return x.json(); }).then(function (L2) {
        (L2 || []).forEach(function (n) {
          if (n.temp == null) return;
          var E = (window.WS_CONF && window.WS_CONF.einh) || {}, sp = document.documentElement.lang || 'de', f = E.temp === 'f';
          var t = (Math.round((f ? n.temp * 9 / 5 + 32 : n.temp) * 10) / 10).toLocaleString(sp) + (f ? ' °F' : ' °C');
          var wf = { ms: [1 / 3.6, 'm/s'], kn: [1 / 1.852, 'kn'], mph: [1 / 1.609344, 'mph'] }[E.wind] || [1, 'km/h'];
          var pf = E.druck === 'inhg' ? [0.0295299830714, 'inHg', 100] : E.druck === 'mmhg' ? [0.750061683, 'mmHg', 1] : [1, 'hPa', 1];
          var ic = L.divIcon({ className: 'ws-karte-nachbar', html: '<span>' + esc(t) + '</span>', iconSize: null });
          var zeit = n.zeit ? new Date(n.zeit * 1000).toLocaleTimeString(document.documentElement.lang || 'de', { hour: '2-digit', minute: '2-digit' }) : '';
          L.marker([n.lat, n.lon], { icon: ic, title: n.name }).addTo(g).bindPopup('<b>' + esc(n.name || n.id) + '</b> (' + esc(n.id) + ')<br>' + esc(t) + (n.wind != null ? ' · ' + esc(Math.round(n.wind * wf[0])) + ' ' + wf[1] : '') + (n.druck != null ? ' · ' + esc(Math.round(n.druck * pf[0] * pf[2]) / pf[2]) + ' ' + pf[1] : '') + (zeit ? '<br><small>' + esc(C.texte.stand) + ' ' + esc(zeit) + ' · METAR (NOAA)</small>' : ''));
        });
      }).catch(function () {});
    }
    if (Object.keys(ueber).length) L.control.layers(null, ueber, { collapsed: false }).addTo(m);
    setTimeout(function () { m.invalidateSize(); }, 200);
  }
  function starten(el) {
    var C; try { C = JSON.parse(el.getAttribute('data-ws-karte')); } catch (e) { return; }
    var los = function () { leaflet(C.leaflet).then(function () { zeichnen(el, C); }).catch(function () { el.querySelector('.ws-karte-flaeche').textContent = '–'; }); };
    if (!C.zweiklick || merk.lesen()) { los(); return; }
    var fl = el.querySelector('.ws-karte-flaeche');
    fl.innerHTML = '<div class="ws-karte-zustimmung"><p class="ws-karte-ort">📍 ' + esc(C.name) + (C.ort ? ' · ' + esc(C.ort) : '') + '</p><button type="button" class="ws-knopf">' + esc(C.texte.laden) + '</button>'
      + '<label><input type="checkbox"> ' + esc(C.texte.immer) + '</label><p class="ws-klein">' + esc(C.texte.hinweis) + '</p></div>';
    fl.querySelector('button').addEventListener('click', function () { if (fl.querySelector('input').checked) merk.setzen(); los(); });
  }
  document.querySelectorAll('[data-ws-karte]').forEach(starten);
})();
