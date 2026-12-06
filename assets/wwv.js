/*! WWV · assets/wwv.js – Live-Werte, Menü, Bildanzeige, Webcam
 *  © 2026 Manuel Marmillod · https://marmillod.email
 */
(function () {
  'use strict';
  var C = window.WS_CONF || { sprache: 'de', intervall: 60, wind: 'kmh', texte: {} };
  var T = C.texte || {};
  /* Einheiten (vom Server: C.einh – Admin-Standard oder Wahl des Besuchers); daten.php liefert immer °C, km/h, hPa, mm */
  var E = C.einh || { temp: 'c', wind: C.wind || 'kmh', druck: 'hpa', regen: 'mm' };
  var TE = E.temp === 'f' ? '°F' : '°C', PE = { hpa: 'hPa', inhg: 'inHg', mmhg: 'mmHg' }[E.druck] || 'hPa', PS = E.druck === 'inhg' ? 2 : E.druck === 'mmhg' ? 0 : 1,
    RE = E.regen === 'in' ? 'in' : 'mm', RS = E.regen === 'in' ? 2 : 1, SE = E.regen === 'in' ? 'in' : 'cm';
  var EINH = { temp: [TE, 1, 't'], taupunkt: [TE, 1, 't'], feuchte: ['%', 0], druck: [PE, PS, 'p'], druckTendenz: [PE, PS + (E.druck === 'mmhg' ? 1 : 0), 'p'], wind: ['km/h', 0], boe: ['km/h', 0], richtung: ['°', 0],
    regenHeute: [RE, RS, 'r'], regenRate: [RE + '/h', RS, 'r'], solar: ['W/m²', 0], uv: ['', 1], schnee: [SE, E.regen === 'in' ? 1 : 0, 's'], tempInnen: [TE, 1, 't'], feuchteInnen: ['%', 0], tempMax: [TE, 1, 't'], tempMin: [TE, 1, 't'] };
  var W = { kmh: ['km/h', 1, 0], ms: ['m/s', 1 / 3.6, 1], kn: ['kn', 1 / 1.852, 1], mph: ['mph', 1 / 1.609344, 1] }[E.wind] || ['km/h', 1, 0];
  function umr(a, v) {
    if (a === 't') return E.temp === 'f' ? v * 9 / 5 + 32 : v;
    if (a === 'p') return E.druck === 'inhg' ? v * 0.0295299830714 : E.druck === 'mmhg' ? v * 0.750061683 : v;
    if (a === 'r') return E.regen === 'in' ? v / 25.4 : v;
    if (a === 's') return E.regen === 'in' ? v / 2.54 : v;
    return v;
  }
  var R16 = { de: ['N', 'NNO', 'NO', 'ONO', 'O', 'OSO', 'SO', 'SSO', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'], fr: ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSO', 'SO', 'OSO', 'O', 'ONO', 'NO', 'NNO'] };

  function zahl(v, st) {
    var s = Number(v).toFixed(st);
    if (C.sprache !== 'en') s = s.replace('.', ',');
    return s;
  }
  function fmt(k, v, ohne) {
    if (v === null || v === undefined || isNaN(v)) return '–';
    var e = EINH[k]; if (!e) return String(v);
    var einheit = e[0], st = e[1];
    if (e[2]) v = umr(e[2], Number(v));
    if (k === 'wind' || k === 'boe') { v = v * W[1]; einheit = W[0]; st = W[2]; }
    if (ohne && k === 'temp') return zahl(v, st) + '°';
    return zahl(v, st) + (einheit ? (einheit === '%' || einheit === '°' ? '' : ' ') + einheit : '');
  }
  function eigenFmt(el, v) {
    if (v === null || v === undefined || isNaN(v)) return '–';
    var a = el.getAttribute('data-ws-umr') || '', st = parseInt(el.getAttribute('data-ws-st') || '1', 10), e = el.getAttribute('data-ws-einh') || '';
    if (a === 'w') { v = v * W[1]; e = W[0]; } else if (a) { v = umr(a, Number(v)); e = { t: TE, p: PE, r: RE, s: SE }[a] || e; if (a === 'r' && E.regen === 'in') st = 2; }
    return zahl(v, st) + (e ? (e === '%' ? '' : ' ') + e : '');
  }
  function richtungText(g) { if (g === null || g === undefined) return ''; var r = R16[C.sprache] || ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW']; return r[Math.round(((g % 360) + 360) % 360 / 22.5) % 16]; }
  function zeitText(t) {
    var d = new Date(t * 1000), zz = function (n) { return (n < 10 ? '0' : '') + n; };
    return (C.sprache === 'en' ? d.getDate() + '/' + (d.getMonth() + 1) + '/' + d.getFullYear() : zz(d.getDate()) + '.' + zz(d.getMonth() + 1) + '.' + d.getFullYear()) + ', ' + zz(d.getHours()) + ':' + zz(d.getMinutes());
  }

  /* ---------- Live-Werte ---------- */
  var felder = document.querySelectorAll('[data-ws]'), stand = document.querySelectorAll('[data-ws-stand]'), letzte = 0;
  function zeigen(d) {
    for (var i = 0; i < felder.length; i++) {
      var el = felder[i], k = el.getAttribute('data-ws'), neu;
      if (k.indexOf('e:') === 0) neu = eigenFmt(el, d.eigene ? d.eigene[k.slice(2)] : null);   // eigene Sensoren (kern/eigene.php)
      else neu = k === 'richtungText' ? richtungText(d.richtung) : fmt(k, d[k], el.hasAttribute('data-ws-ohne'));
      if (el.textContent !== neu) { el.textContent = neu; el.classList.remove('ws-blink'); void el.offsetWidth; if (letzte) el.classList.add('ws-blink'); }
    }
    for (var j = 0; j < stand.length; j++) {
      stand[j].innerHTML = '';
      if (!d.zeit) { var s0 = document.createElement('span'); s0.className = 'ws-alt'; s0.textContent = T.keine || 'keine Messwerte'; stand[j].appendChild(s0); continue; }
      stand[j].appendChild(document.createTextNode((T.stand || 'Stand') + ' ' + zeitText(d.zeit)));
      if (d.veraltet) { var a = document.createElement('span'); a.className = 'ws-alt'; a.textContent = T.alt || 'Daten veraltet'; stand[j].appendChild(document.createTextNode(' ')); stand[j].appendChild(a); }
    }
    letzte = Date.now();
  }
  function laden() {
    var du = (window.WS_CONF && WS_CONF.daten) || 'daten.php';
    fetch(du + (du.indexOf('?') < 0 ? '?' : '&') + '_=' + Math.floor(Date.now() / 15000), { cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }).then(zeigen).catch(function () { });
  }
  if (felder.length || stand.length) {
    setInterval(function () { if (!document.hidden) laden(); }, Math.max(15, C.intervall || 60) * 1000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden && Date.now() - letzte > 30000) laden(); });
    setTimeout(laden, 1500);
  }

  /* ---------- Menü-Knopf (Handy, Vollbild-Menü) ---------- */
  document.addEventListener('click', function (e) {
    var k = e.target.closest ? e.target.closest('[data-ws-menue-knopf]') : null;
    if (k) {
      var ziel = document.getElementById(k.getAttribute('aria-controls')); if (!ziel) return;
      var offen = k.getAttribute('aria-expanded') === 'true';
      k.setAttribute('aria-expanded', offen ? 'false' : 'true'); ziel.classList.toggle('ist-offen', !offen); document.documentElement.classList.toggle('ws-menue-offen', !offen);
      return;
    }
    var g = e.target.closest ? e.target.closest('[data-ws-gross]') : null;
    if (g) {
      e.preventDefault();
      var box = document.createElement('div'); box.className = 'ws-gross'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true');
      var img = document.createElement('img'); img.src = g.getAttribute('href'); img.alt = (g.querySelector('img') || {}).alt || '';
      var x = document.createElement('button'); x.type = 'button'; x.textContent = '✕'; x.setAttribute('aria-label', T.schliessen || 'Schliessen');
      box.appendChild(img); box.appendChild(x); document.body.appendChild(box); x.focus();
      var zu = function () { box.remove(); g.focus(); document.removeEventListener('keydown', esc); };
      var esc = function (ev) { if (ev.key === 'Escape') zu(); };
      box.addEventListener('click', function (ev) { if (ev.target !== img) zu(); }); document.addEventListener('keydown', esc);
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var k = document.querySelector('[data-ws-menue-knopf][aria-expanded="true"]'); if (k) k.click();
  });

  /* ---------- Webcam erneuern ---------- */
  /* Hell / dunkel / automatisch (kern/extras.php) – Wahl im Browser gemerkt (localStorage, kein Cookie) */
  document.addEventListener('click', function (e) {
    var u = e.target.closest ? e.target.closest('[data-ws-einheiten]') : null;   // Einheiten-Wahl merken (lokaler Speicher, kein Cookie)
    if (u) { try { localStorage.setItem('wwv-einheiten', u.getAttribute('data-ws-einheiten')); } catch (x) {} return; }
    var k = e.target.closest ? e.target.closest('[data-ws-modus]') : null; if (!k) return;
    var h = document.documentElement, jetzt = (h.className.match(/ws-modus-(\w+)/) || [])[1] || 'auto';
    var dunkelJetzt = jetzt === 'dunkel' || (jetzt === 'auto' && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
    var neu = dunkelJetzt ? 'hell' : 'dunkel';
    h.className = h.className.replace(/ws-modus-\w+/, 'ws-modus-' + neu); try { localStorage.setItem('wwv-modus', neu); } catch (x) {}
  });
  var cams = document.querySelectorAll('img[data-ws-webcam]');
  for (var c = 0; c < cams.length; c++) (function (img) {
    var basis = img.getAttribute('src'), s = Math.max(30, parseInt(img.getAttribute('data-ws-webcam'), 10) || 60);
    setInterval(function () { if (!document.hidden) img.src = basis + (basis.indexOf('?') < 0 ? '?' : '&') + 't=' + Date.now(); }, s * 1000);
  })(cams[c]);

  /* Animationen (Admin → Design & Farben → Darstellung → Animationen): Kästen beim Laden oder Scrollen einblenden,
     beim Wegscrollen wieder ausblenden, nacheinander, Zahlen hochzählen. Ohne «weniger Bewegung» im Gerät. */
  (function () {
    var a = document.documentElement.getAttribute('data-ws-anim');
    if (!a || (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
    var p = a.split('|'), rein = p[0], scroll = p[1] !== 'laden', raus = p[2] === '1', folge = p[3] === '1', zaehlen = p[4] === '1', tempo = parseFloat(p[5]) || 0.6;
    var el = [].slice.call(document.querySelectorAll('.ws-bloecke>.ws-block, .ws-news-eintrag, .ws-galerie-bild'));
    var gezaehlt = typeof WeakSet === 'function' ? new WeakSet() : null;
    function hoch(box) {
      if (!zaehlen || !gezaehlt || gezaehlt.has(box)) return; gezaehlt.add(box);
      [].forEach.call(box.querySelectorAll('.ws-wert-zahl, .ws-gruss-temp'), function (z) {
        var n = null, t0 = null;
        for (var i = 0; i < z.childNodes.length; i++) if (z.childNodes[i].nodeType === 3 && /-?\d/.test(z.childNodes[i].nodeValue)) { n = z.childNodes[i]; break; }
        if (!n) return;
        var m = n.nodeValue.match(/(-?\d+)([.,](\d+))?/); if (!m) return;
        var ziel = parseFloat(m[1] + '.' + (m[3] || '0')), st = m[3] ? m[3].length : 0, sep = m[2] ? m[2][0] : ',', vor = n.nodeValue.slice(0, m.index), nach = n.nodeValue.slice(m.index + m[0].length), dauer = 900 * Math.max(0.6, tempo / 0.6);
        function schritt(ts) {
          if (t0 === null) t0 = ts; var f = Math.min(1, (ts - t0) / dauer), e = 1 - Math.pow(1 - f, 3);
          n.nodeValue = vor + (ziel * e).toFixed(st).replace('.', sep) + nach;
          if (f < 1) requestAnimationFrame(schritt);
        }
        requestAnimationFrame(schritt);
      });
    }
    var warte = [], tm = null;
    function zeigen(x) { warte.push(x); if (!tm) tm = setTimeout(function () { warte.forEach(function (y, i) { y.style.transitionDelay = folge ? Math.min(i, 8) * 0.08 + 's' : ''; y.classList.add('ws-sicht'); hoch(y); }); warte = []; tm = null; }, 30); }
    if (zaehlen && !rein) { el.forEach(function (x) { hoch(x); }); var g = document.querySelector('.ws-gruss'); if (g) hoch(g); return; }
    document.documentElement.classList.add('ws-anim-an');
    var g2 = document.querySelector('.ws-gruss'); if (g2) hoch(g2);
    if (!scroll || !('IntersectionObserver' in window)) { el.forEach(zeigen); return; }
    var io = new IntersectionObserver(function (E) {
      E.forEach(function (e) {
        if (e.isIntersecting) zeigen(e.target);
        else if (raus && e.boundingClientRect.top > 0 || raus && e.boundingClientRect.bottom < 0) { e.target.style.transitionDelay = ''; e.target.classList.remove('ws-sicht'); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    el.forEach(function (x) { io.observe(x); });
  })();
})();
