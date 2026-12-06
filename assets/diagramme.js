/*! Wetter-Diagramme 1.0
 *  © 2026 Manuel Marmillod (marmillod.email)
 *  Kostenlos für private und nicht-kommerzielle Webseiten – siehe LIZENZ.txt.
 *  Bitte diesen Hinweis und die kleine Zeile «© Manuel Marmillod» unter den Diagrammen nicht entfernen.
 *
 *  Einbinden:
 *    <div class="wu-diagramm" data-verlauf="wetter/verlauf.php" data-art="temperatur"></div>
 *    <script src="wetter/diagramme.js"></script>
 *
 *  Einstellungen (alle freiwillig, siehe ANLEITUNG.html):
 *    data-verlauf    Adresse von verlauf.php                          (Standard: verlauf.php)
 *    data-art        temperatur · feuchte · druck · wind · regen · solar · uv · richtung
 *    data-typ        linie · flaeche · balken                         (Standard je nach Art)
 *    data-stunden    Zeitraum in Stunden, 1 bis 192 (mit Tageskurven bis 9000) (Standard: 24)
 *    data-vorlage    klassisch · nacht · messing · glas · modern
 *    data-hoehe      Höhe in Pixel                                     (Standard: 260)
 *    data-titel      eigener Titel, «» = ohne Titel
 *    data-intervall  Sekunden bis zum Auffrischen (mind. 60)          (Standard: 300)
 *    data-sprache    de · en · fr                                     (Standard: Sprache der Seite)
 *    data-info       aktuell · minmax (ohne «aktuell», z. B. für vergangene Tage)
 */
(function () {
  'use strict';
  if (window.WetterDiagramme) return;
  var NS = 'http://www.w3.org/2000/svg';
  var SCHRIFT = '"Segoe UI",system-ui,-apple-system,Roboto,"Helvetica Neue",Arial,sans-serif';

  var V = {
    klassisch: { grund: '#ffffff', rand: '#dbe1e8', text: '#1f2933', leise: '#627385', gitter: '#e8edf2', achse: '#b8c3cf', tip: '#ffffff', tipRand: '#cfd8e3', schrift: SCHRIFT, f: ['#d32f2f', '#1e88e5', '#43a047', '#fb8c00'] },
    nacht: { grund: '#0d1522', rand: '#22324b', text: '#e6eef8', leise: '#8ea4c2', gitter: '#1b2940', achse: '#34486a', tip: '#16233a', tipRand: '#2d4366', schrift: SCHRIFT, f: ['#ff7a59', '#4fc3f7', '#69f0ae', '#ffd54f'] },
    messing: { grund: '#f8f1e1', rand: '#c7a764', text: '#3a2d18', leise: '#76664a', gitter: '#eadcb9', achse: '#b9a275', tip: '#fffaf0', tipRand: '#c7a764', schrift: 'Georgia,"Palatino Linotype","Times New Roman",serif', f: ['#9b2222', '#2f5d8a', '#4f7b2c', '#b86e00'] },
    glas: { grund: 'rgba(255,255,255,.12)', rand: 'rgba(255,255,255,.35)', text: '#ffffff', leise: 'rgba(255,255,255,.85)', gitter: 'rgba(255,255,255,.18)', achse: 'rgba(255,255,255,.45)', tip: 'rgba(20,30,50,.85)', tipRand: 'rgba(255,255,255,.35)', schrift: SCHRIFT, glas: true, f: ['#ffd54f', '#80deea', '#b9f6ca', '#ffab91'] },
    modern: { grund: '#ffffff', rand: '#e3e8ef', text: '#1f2933', leise: '#6b7a8c', gitter: '#eef1f5', achse: '#e3e8ef', tip: '#0f172a', tipRand: '#0f172a', tipText: '#ffffff', schrift: SCHRIFT, rund: true, f: ['#ef4444', '#3b82f6', '#10b981', '#f59e0b'] }
  };
  V.kacheln = V.modern;

  var ARTEN = {
    temperatur: { einheit: '°C', st: 1, typ: 'linie', reihen: [['temp', 'temp', 0], ['taupunkt', 'taupunkt', 1, true], ['tmax', 'tmax', 0], ['tmin', 'tmin', 1]] },
    feuchte: { einheit: '%', st: 0, typ: 'flaeche', min: 0, max: 100, reihen: [['feuchte', 'feuchte', 2]] },
    druck: { einheit: 'hPa', st: 1, typ: 'linie', reihen: [['druck', 'druck', 1]], spanne: 6 },
    wind: { einheit: 'km/h', st: 0, typ: 'flaeche', min: 0, reihen: [['wind', 'wind', 2], ['boe', 'boe', 3, false, true]] },
    regen: { einheit: 'mm', st: 1, typ: 'balken', min: 0, regen: true, reihen: [['regen', 'regenStunde', 1]] },
    solar: { einheit: 'W/m²', st: 0, typ: 'flaeche', min: 0, reihen: [['solar', 'solar', 3]] },
    uv: { einheit: '', st: 1, typ: 'flaeche', min: 0, reihen: [['uv', 'uv', 3]] },
    richtung: { einheit: '°', st: 0, typ: 'punkte', min: 0, max: 360, richtung: true, reihen: [['richtung', 'richtung', 1]] },
    eigen: { einheit: '', st: 1, typ: 'linie', reihen: [['wert', 'eigen', 0]] }   // WWV: eigener Sensor (data-eigen, data-name, data-einheit, data-st)
  };

  /* Sprachen (data-sprache="de" | "en" | "fr") */
  var SPR = {
    de: { titel: { temperatur: 'Temperatur', feuchte: 'Luftfeuchte', druck: 'Luftdruck', wind: 'Wind', regen: 'Regen', solar: 'Sonnenstrahlung', uv: 'UV-Index', richtung: 'Windrichtung' },
      reihe: { temp: 'Temperatur', taupunkt: 'Taupunkt', feuchte: 'Feuchte', druck: 'Luftdruck', wind: 'Wind', boe: 'Böen', solar: 'Strahlung', uv: 'UV-Index', richtung: 'Windrichtung', regenStunde: 'Regen pro Stunde', regenTag: 'Regen pro Tag', tmax: 'Höchstwert', tmin: 'Tiefstwert' },
      zusatz: { mittel: 'Tagesmittel', max: 'Tageshöchstwert' }, monate: ['Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'],
      tage: ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'], stunden: 'letzte {n} Stunden', tageN: 'letzte {n} Tage', summe: 'Summe ', aktuell: 'aktuell ', min: 'Min', max: 'Max',
      leer: 'Für diesen Zeitraum sind noch keine Messwerte aufgezeichnet.', ladefehler: 'Der Verlauf konnte nicht geladen werden', fuss: 'Wetter-Diagramme', fussTitel: 'Gratis Wetter-Diagramme für Ihre Webseite',
      r4: ['N', 'O', 'S', 'W', 'N'], r8: ['N', 'NO', 'O', 'SO', 'S', 'SW', 'W', 'NW'], datum: function (d) { return d.getDate() + '.' + (d.getMonth() + 1) + '.'; }, tag: function (d) { return d.getDate() + '.'; } },
    en: { titel: { temperatur: 'Temperature', feuchte: 'Humidity', druck: 'Pressure', wind: 'Wind', regen: 'Rain', solar: 'Solar radiation', uv: 'UV index', richtung: 'Wind direction' },
      reihe: { temp: 'Temperature', taupunkt: 'Dew point', feuchte: 'Humidity', druck: 'Pressure', wind: 'Wind', boe: 'Gusts', solar: 'Radiation', uv: 'UV index', richtung: 'Wind direction', regenStunde: 'Rain per hour', regenTag: 'Rain per day', tmax: 'Maximum', tmin: 'Minimum' },
      zusatz: { mittel: 'daily mean', max: 'daily maximum' }, monate: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
      tage: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], stunden: 'last {n} hours', tageN: 'last {n} days', summe: 'Total ', aktuell: 'now ', min: 'Min', max: 'Max',
      leer: 'No readings have been recorded for this period yet.', ladefehler: 'The history could not be loaded', fuss: 'Weather charts', fussTitel: 'Free weather charts for your website',
      r4: ['N', 'E', 'S', 'W', 'N'], r8: ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'], datum: function (d) { return d.getDate() + '/' + (d.getMonth() + 1); }, tag: function (d) { return String(d.getDate()); } },
    fr: { titel: { temperatur: 'Température', feuchte: 'Humidité', druck: 'Pression', wind: 'Vent', regen: 'Pluie', solar: 'Rayonnement solaire', uv: 'Indice UV', richtung: 'Direction du vent' },
      reihe: { temp: 'Température', taupunkt: 'Point de rosée', feuchte: 'Humidité', druck: 'Pression', wind: 'Vent', boe: 'Rafales', solar: 'Rayonnement', uv: 'Indice UV', richtung: 'Direction du vent', regenStunde: 'Pluie par heure', regenTag: 'Pluie par jour', tmax: 'Maximum', tmin: 'Minimum' },
      zusatz: { mittel: 'moyenne du jour', max: 'maximum du jour' }, monate: ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'],
      tage: ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'], stunden: '{n} dernières heures', tageN: '{n} derniers jours', summe: 'Total ', aktuell: 'actuel ', min: 'Min', max: 'Max',
      leer: "Aucune mesure n'a encore été enregistrée pour cette période.", ladefehler: "L'historique n'a pas pu être chargé", fuss: 'Graphiques météo', fussTitel: 'Graphiques météo gratuits pour votre site',
      r4: ['N', 'E', 'S', 'O', 'N'], r8: ['N', 'NE', 'E', 'SE', 'S', 'SO', 'O', 'NO'], datum: function (d) { return d.getDate() + '.' + (d.getMonth() + 1) + '.'; }, tag: function (d) { return String(d.getDate()); } }
  };

  function el(tag, a, p) { var e = document.createElementNS(NS, tag); for (var k in a) if (a.hasOwnProperty(k)) e.setAttribute(k, a[k]); if (p) p.appendChild(e); return e; }
  function zz(n) { return (n < 10 ? '0' : '') + n; }
  function zahl(v, st) { return v === null || v === undefined || isNaN(v) ? '–' : Number(v).toFixed(st); }

  /* «schöne» Achsenschritte */
  function schritte(lo, hi, n) {
    if (hi - lo < 1e-9) { lo -= 1; hi += 1; }
    var roh = (hi - lo) / n, p = Math.pow(10, Math.floor(Math.log(roh) / Math.LN10)), q = roh / p;
    var s = (q < 1.5 ? 1 : q < 3 ? 2 : q < 7 ? 5 : 10) * p;
    var a = Math.floor(lo / s) * s, b = Math.ceil(hi / s) * s, t = [];
    for (var x = a; x <= b + s / 2; x += s) t.push(Math.round(x * 1e6) / 1e6);
    return { lo: a, hi: b, t: t, s: s };
  }

  var CSS = '.wu-diagramm{box-sizing:border-box;position:relative;font-family:var(--wd-schrift);color:var(--wd-text);background:var(--wd-grund);border:1px solid var(--wd-rand);border-radius:16px;padding:12px 14px 10px;line-height:1.35}' +
    '.wu-diagramm.wd-glas{backdrop-filter:blur(12px) saturate(1.2);-webkit-backdrop-filter:blur(12px) saturate(1.2)}' +
    '.wd-kopf{display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:4px 12px;margin:0 2px 4px}' +
    '.wd-titel{font-weight:700;font-size:1.02em}.wd-info{font-size:.85em;color:var(--wd-leise)}' +
    '.wd-legende{display:flex;flex-wrap:wrap;gap:4px 14px;font-size:.8em;color:var(--wd-leise);margin:0 2px 2px}.wd-legende i{display:inline-block;width:14px;height:3px;border-radius:2px;vertical-align:middle;margin-right:5px}' +
    '.wd-flaeche{position:relative;touch-action:pan-y}.wd-flaeche svg{display:block;width:100%;overflow:visible}' +
    '.wd-tip{position:absolute;pointer-events:none;background:var(--wd-tip);color:var(--wd-tiptext);border:1px solid var(--wd-tiprand);border-radius:9px;padding:6px 9px;font-size:.8em;white-space:nowrap;box-shadow:0 4px 14px rgba(0,0,0,.18);opacity:0;transition:opacity .15s;z-index:2}' +
    '.wd-tip b{font-weight:700}.wd-tip i{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:5px}' +
    '.wd-fuss{text-align:right;font-size:.72em;opacity:.75;margin-top:4px}.wd-fuss a{color:inherit;text-decoration:none}.wd-fuss a:hover{text-decoration:underline}' +
    '.wd-leer{padding:28px 10px;text-align:center;color:var(--wd-leise);font-size:.9em}' +
    '.wd-linie{stroke-dasharray:var(--wd-l);stroke-dashoffset:var(--wd-l);animation:wdZeichnen 1.2s ease forwards}' +
    '.wd-ein{animation:wdEin .8s ease both}.wd-balken{transform-box:fill-box;transform-origin:50% 100%;animation:wdWachsen .7s cubic-bezier(.3,1,.4,1) both}' +
    '@keyframes wdZeichnen{to{stroke-dashoffset:0}}@keyframes wdEin{from{opacity:0}to{opacity:1}}@keyframes wdWachsen{from{transform:scaleY(0)}to{transform:scaleY(1)}}' +
    '@media (prefers-reduced-motion:reduce){.wd-linie,.wd-ein,.wd-balken{animation:none;stroke-dasharray:none}}';

  function cssEinfuegen() {
    if (document.getElementById('wu-diagramme-css')) return;
    var s = document.createElement('style'); s.id = 'wu-diagramme-css'; s.textContent = CSS;
    (document.head || document.documentElement).appendChild(s);
  }

  function Diagramm(knoten) {
    var o = knoten.dataset || {}, vn = (o.vorlage || 'klassisch').toLowerCase(), v = V[vn] || V.klassisch;
    if (o.farben) { try { var eig = JSON.parse(o.farben), v2 = {}, k0; for (k0 in v) v2[k0] = v[k0]; for (k0 in eig) if (eig[k0]) v2[k0] = eig[k0]; if (eig.f1 || eig.f2) v2.f = [eig.f1 || v.f[0], eig.f2 || v.f[1], eig.f3 || v.f[2], eig.f4 || v.f[3]]; v = v2; } catch (e) { } }   // WWV: eigene Farben
    var artName = ARTEN[(o.art || 'temperatur').toLowerCase()] ? (o.art || 'temperatur').toLowerCase() : 'temperatur', art = {}, k1;
    for (k1 in ARTEN[artName]) art[k1] = ARTEN[artName][k1];
    /* WWV: Einheiten (data-einheiten oder WS_CONF.einh) – verlauf.php liefert immer °C, km/h, hPa, mm */
    var E = null; try { E = o.einheiten ? JSON.parse(o.einheiten) : (window.WS_CONF && window.WS_CONF.einh) || null; } catch (e) { } E = E || {};
    var umr = function (v) { return v; };
    if (artName === 'temperatur' && E.temp === 'f') { art.einheit = '°F'; umr = function (v) { return v * 9 / 5 + 32; }; }
    if (artName === 'druck' && E.druck && E.druck !== 'hpa') { var pf = E.druck === 'inhg' ? 0.0295299830714 : 0.750061683; art.einheit = E.druck === 'inhg' ? 'inHg' : 'mmHg'; art.st = E.druck === 'inhg' ? 2 : 0; art.spanne = 6 * pf; umr = function (v) { return v * pf; }; }
    if (artName === 'wind' && E.wind && E.wind !== 'kmh') { var wf = { ms: 1 / 3.6, kn: 1 / 1.852, mph: 1 / 1.609344 }[E.wind] || 1; art.einheit = { ms: 'm/s', kn: 'kn', mph: 'mph' }[E.wind] || 'km/h'; art.st = 1; umr = function (v) { return v * wf; }; }
    if (artName === 'regen' && E.regen === 'in') { art.einheit = 'in'; art.st = 2; umr = function (v) { return v / 25.4; }; }
    if (artName === 'eigen') {
      art.einheit = o.einheit || ''; art.st = Math.max(0, Math.min(3, parseInt(o.st || '1', 10) || 0));
      var ea = { '°C': 't', mm: 'r', 'km/h': 'w', hPa: 'p', cm: 's' }[art.einheit] || '';
      if (ea === 't' && E.temp === 'f') { art.einheit = '°F'; umr = function (v) { return v * 9 / 5 + 32; }; }
      else if (ea === 'r' && E.regen === 'in') { art.einheit = 'in'; art.st = 2; umr = function (v) { return v / 25.4; }; }
      else if (ea === 's' && E.regen === 'in') { art.einheit = 'in'; art.st = 1; umr = function (v) { return v / 2.54; }; }
      else if (ea === 'p' && E.druck && E.druck !== 'hpa') { var pf2 = E.druck === 'inhg' ? 0.0295299830714 : 0.750061683; art.einheit = E.druck === 'inhg' ? 'inHg' : 'mmHg'; art.st = E.druck === 'inhg' ? 2 : 0; umr = function (v) { return v * pf2; }; }
      else if (ea === 'w' && E.wind && E.wind !== 'kmh') { var wf2 = { ms: 1 / 3.6, kn: 1 / 1.852, mph: 1 / 1.609344 }[E.wind] || 1; art.einheit = { ms: 'm/s', kn: 'kn', mph: 'mph' }[E.wind] || 'km/h'; umr = function (v) { return v * wf2; }; }
    }
    var sk = (o.sprache || (document.documentElement.lang || 'de')).toLowerCase().slice(0, 2), sp = SPR[sk] || SPR.en;
    var typ = (o.typ || art.typ).toLowerCase();
    if (art.richtung) typ = 'punkte';
    var stunden = Math.max(1, Math.min(9000, parseInt(o.stunden || '24', 10) || 24));
    var url = (o.verlauf || 'verlauf.php') + (artName === 'eigen' && o.eigen ? ((o.verlauf || '').indexOf('?') < 0 ? '?' : '&') + 'eigen=' + encodeURIComponent(o.eigen) : ''), hoehe = Math.max(140, parseInt(o.hoehe || '260', 10) || 260);
    var intervall = Math.max(60, parseInt(o.intervall || '300', 10) || 300) * 1000;
    var titel = o.titel !== undefined ? o.titel : (artName === 'eigen' ? (o.name || '') : sp.titel[artName]) + ' – ' + (stunden % 24 === 0 && stunden > 24 ? sp.tageN.replace('{n}', stunden / 24) : sp.stunden.replace('{n}', stunden));

    knoten.innerHTML = '';
    knoten.className = knoten.className.replace(/\s*wd-glas/g, '') + (v.glas ? ' wd-glas' : '');
    var st = knoten.style;
    st.setProperty('--wd-grund', v.grund); st.setProperty('--wd-rand', v.rand); st.setProperty('--wd-text', v.text); st.setProperty('--wd-leise', v.leise);
    st.setProperty('--wd-tip', v.tip); st.setProperty('--wd-tiprand', v.tipRand); st.setProperty('--wd-tiptext', v.tipText || v.text); st.setProperty('--wd-schrift', v.schrift);

    var kopf = document.createElement('div'); kopf.className = 'wd-kopf';
    var tEl = document.createElement('span'); tEl.className = 'wd-titel'; tEl.textContent = titel;
    var info = document.createElement('span'); info.className = 'wd-info';
    kopf.appendChild(tEl); kopf.appendChild(info);
    if (titel !== '') knoten.appendChild(kopf);
    var legende = document.createElement('div'); legende.className = 'wd-legende'; knoten.appendChild(legende);
    var flaeche = document.createElement('div'); flaeche.className = 'wd-flaeche'; knoten.appendChild(flaeche);
    var tip = document.createElement('div'); tip.className = 'wd-tip'; flaeche.appendChild(tip);
    var fuss = document.createElement('div'); fuss.className = 'wd-fuss';
    fuss.innerHTML = '<a href="https://marmillod.email" target="_blank" rel="noopener" title="' + sp.fussTitel + ' – marmillod.email">' + sp.fuss + ' · © Manuel Marmillod</a>';
    if (o.fuss !== '0') knoten.appendChild(fuss);

    var daten = null, svg = null, erstes = true;

    /* Rohdaten → Reihen [{name, farbe, punkte:[[t,v],…]}] */
    function reihenBauen(J) {
      var spalten = J.spalten || [], idx = {};
      spalten.forEach(function (k, i) { idx[k] = i; });
      var R = [];
      if (art.regen) {
        var p = (J.regenStunde || []).map(function (r) { return [r[0], r[1] === null ? null : umr(r[1])]; });
        if (stunden > 48) {   // über 2 Tage: Regen pro Tag
          var tage = {}, liste = [];
          p.forEach(function (r) { var d = new Date((r[0] - 1) * 1000); d.setHours(12, 0, 0, 0); var k = d.getTime() / 1000; if (!(k in tage)) { tage[k] = 0; liste.push(k); } tage[k] += r[1]; });
          p = liste.map(function (k) { return [k, art.st >= 2 ? Math.round(tage[k] * 100) / 100 : Math.round(tage[k] * 10) / 10]; });
          R.push({ name: sp.reihe.regenTag, farbe: v.f[1], punkte: p, breite: 86400 });
        } else R.push({ name: sp.reihe.regenStunde, farbe: v.f[1], punkte: p.map(function (r) { return [r[0] - 1800, r[1]]; }), breite: 3600 });
        return R;
      }
      art.reihen.forEach(function (r) {
        if (!(r[0] in idx)) return;
        var i = idx[r[0]], pk = [];
        (J.zeilen || []).forEach(function (z) { if (z[i] !== null && z[i] !== undefined) pk.push([z[0], umr(z[i])]); });
        var zu = J.zusatz && J.zusatz[r[0]] && sp.zusatz[J.zusatz[r[0]]];   // Tageswerte: «Wind (Tagesmittel)» usw.
        if (artName === 'eigen') zu = J.agg && sp.zusatz[J.agg === 'mittel' ? 'mittel' : (J.agg === 'max' ? 'max' : '')] || '';
        if (pk.length) R.push({ name: (artName === 'eigen' ? (o.name || 'Sensor') : (sp.reihe[r[1]] || r[1])) + (zu ? ' (' + zu + ')' : ''), farbe: v.f[r[2]], punkte: pk, gestrichelt: !!r[3], neben: !!(r[3] || r[4]) });
      });
      if (typ === 'balken') R.forEach(function (r) { r.punkte = buendeln(r.punkte); r.breite = stunden > 48 ? 21600 : 3600; });
      return R;
    }

    /* für Balken: Mittel je Stunde (bis 2 Tage) bzw. je 6 Stunden */
    function buendeln(pk) {
      var b = stunden > 48 ? 21600 : 3600, m = {}, liste = [];
      pk.forEach(function (p) { var k = Math.floor(p[0] / b) * b + b / 2; if (!m[k]) { m[k] = [0, 0]; liste.push(k); } m[k][0] += p[1]; m[k][1]++; });
      return liste.map(function (k) { return [k, m[k][0] / m[k][1]]; });
    }

    function leerZeigen(t) {
      if (svg && svg.parentNode) svg.parentNode.removeChild(svg);
      svg = document.createElement('div'); svg.className = 'wd-leer'; svg.textContent = t;
      flaeche.insertBefore(svg, tip);
    }

    function zeichnen() {
      if (!daten) return;
      var R = reihenBauen(daten), B = Math.max(260, flaeche.clientWidth || 600), H = hoehe;
      if (svg && svg.parentNode) svg.parentNode.removeChild(svg);
      legende.innerHTML = '';
      var leer = !R.length || R.every(function (r) { return !r.punkte.length; });
      if (leer) { leerZeigen(daten.hinweis || sp.leer); info.textContent = ''; return; }
      if (R.length > 1) R.forEach(function (r) { var s = document.createElement('span'); s.innerHTML = '<i style="background:' + r.farbe + '"></i>' + r.name; legende.appendChild(s); });

      var jetzt = daten.jetzt || Date.now() / 1000, t1 = jetzt, t0 = jetzt - stunden * 3600;
      if (art.regen && stunden > 48) { t0 -= 43200; t1 += 43200; }
      var L = 44, Rr = 12, O = art.einheit && !art.richtung ? 22 : 10, U = 26, w = B - L - Rr, h = H - O - U;
      var lo = Infinity, hi = -Infinity;
      R.forEach(function (r) { r.punkte.forEach(function (p) { if (p[0] >= t0 - 3600) { lo = Math.min(lo, p[1]); hi = Math.max(hi, p[1]); } }); });
      if (!isFinite(lo)) { lo = 0; hi = 1; }
      if (art.min !== undefined) lo = Math.min(lo, art.min);
      if (art.max !== undefined) hi = art.richtung ? 360 : Math.max(hi, art.min === 0 && art.max === 100 ? 100 : hi);
      if (art.spanne && hi - lo < art.spanne) { var m0 = (hi + lo) / 2; lo = m0 - art.spanne / 2; hi = m0 + art.spanne / 2; }
      if (art.regen || typ === 'balken') { if (hi <= 0) hi = art.regen ? 1 : hi; }
      var ax = art.richtung ? { lo: 0, hi: 360, t: [0, 90, 180, 270, 360] } : schritte(lo, hi, h > 200 ? 5 : 4);
      if (art.min === 0 && ax.lo < 0) ax.lo = 0;
      var X = function (t) { return L + (t - t0) / (t1 - t0) * w; }, Y = function (x) { return O + h - (x - ax.lo) / (ax.hi - ax.lo) * h; };

      svg = el('svg', { viewBox: '0 0 ' + B + ' ' + H, height: H, 'font-family': v.schrift, role: 'img', 'aria-label': titel }, null);
      flaeche.insertBefore(svg, tip);
      var defs = el('defs', {}, svg);
      var clipId = 'wdC' + Math.random().toString(36).slice(2, 8);
      var cp = el('clipPath', { id: clipId }, defs); el('rect', { x: L, y: O - 2, width: w, height: h + 4 }, cp);

      // Gitter + y-Achse
      ax.t.forEach(function (x) {
        if (x < ax.lo - 1e-9 || x > ax.hi + 1e-9) return;
        el('line', { x1: L, x2: L + w, y1: Y(x), y2: Y(x), stroke: v.gitter, 'stroke-width': 1 }, svg);
        var tx = el('text', { x: L - 6, y: Y(x), 'text-anchor': 'end', 'dominant-baseline': 'middle', 'font-size': 11, fill: v.leise }, svg);
        tx.textContent = art.richtung ? sp.r4[x / 90] : String(Math.round(x * 100) / 100);
      });
      if (art.einheit && !art.richtung) { var te = el('text', { x: L - 6, y: 2, 'font-size': 10, fill: v.leise, 'text-anchor': 'end', 'dominant-baseline': 'hanging' }, svg); te.textContent = art.einheit; }
      // x-Achse: Zeitmarken
      var schr = [1, 2, 3, 6, 12, 24, 48].filter(function (s) { return (t1 - t0) / 3600 / s <= Math.max(3, Math.floor(w / 70)); })[0] || 48;
      var d0 = new Date(t0 * 1000); d0.setMinutes(0, 0, 0);
      var marke = function (tm, fett, text) {
        el('line', { x1: X(tm), x2: X(tm), y1: O, y2: O + h, stroke: fett ? v.achse : v.gitter, 'stroke-width': 1, 'stroke-dasharray': fett ? '' : '2 4' }, svg);
        var tl = el('text', { x: X(tm), y: O + h + 16, 'text-anchor': 'middle', 'font-size': 11, fill: fett ? v.text : v.leise, 'font-weight': fett ? '600' : '400' }, svg); tl.textContent = text;
      };
      if (t1 - t0 > 120 * 86400) {          // lange Zeiträume: Monate
        var dm = new Date(t0 * 1000); dm.setHours(0, 0, 0, 0); dm.setDate(1); if (dm.getTime() / 1000 < t0) dm.setMonth(dm.getMonth() + 1);
        var nM = Math.max(1, Math.ceil(((t1 - t0) / 2629800) / Math.max(3, Math.floor(w / 46))));
        for (; dm.getTime() / 1000 <= t1; dm.setMonth(dm.getMonth() + 1)) if (dm.getMonth() % nM === 0) marke(dm.getTime() / 1000, dm.getMonth() === 0, sp.monate[dm.getMonth()] + (dm.getMonth() === 0 ? ' ' + dm.getFullYear() : ''));
        d0 = new Date((t1 + 1) * 1000);    // Stundenschleife unten überspringen
      } else if (t1 - t0 > 10 * 86400) {    // Wochen bis einige Monate: Tage
        var nT = [1, 2, 5, 7, 14, 28].filter(function (s) { return (t1 - t0) / 86400 / s <= Math.max(3, Math.floor(w / 56)); })[0] || 28;
        var dt = new Date(t0 * 1000); dt.setHours(0, 0, 0, 0); if (dt.getTime() / 1000 < t0) dt.setDate(dt.getDate() + 1);
        for (var zt0 = 0; dt.getTime() / 1000 <= t1; dt.setDate(dt.getDate() + 1), zt0++) if (zt0 % nT === 0) marke(dt.getTime() / 1000, dt.getDate() === 1, sp.datum(dt));
        d0 = new Date((t1 + 1) * 1000);
      }
      for (var t = d0.getTime() / 1000; t <= t1; t += 3600) {
        var d = new Date(t * 1000);
        if (t < t0 || d.getHours() % schr !== 0) continue;
        var mitternacht = d.getHours() === 0;
        el('line', { x1: X(t), x2: X(t), y1: O, y2: O + h, stroke: mitternacht ? v.achse : v.gitter, 'stroke-width': 1, 'stroke-dasharray': mitternacht ? '' : '2 4' }, svg);
        var tl = el('text', { x: X(t), y: O + h + 16, 'text-anchor': 'middle', 'font-size': 11, fill: mitternacht ? v.text : v.leise, 'font-weight': mitternacht ? '600' : '400' }, svg);
        tl.textContent = mitternacht ? sp.tage[d.getDay()] + ' ' + sp.tag(d) : zz(d.getHours()) + ':00';
      }
      el('line', { x1: L, x2: L + w, y1: O + h, y2: O + h, stroke: v.achse, 'stroke-width': 1 }, svg);
      if (ax.lo < 0 && ax.hi > 0) el('line', { x1: L, x2: L + w, y1: Y(0), y2: Y(0), stroke: v.achse, 'stroke-width': 1.2 }, svg);

      // Reihen
      var g = el('g', { 'clip-path': 'url(#' + clipId + ')' }, svg);
      R.forEach(function (r, ri) {
        var pk = r.punkte.filter(function (p) { return p[0] >= t0 - (r.breite || 3600) && p[0] <= t1 + (r.breite || 3600); });
        if (!pk.length) return;
        if (typ === 'balken' || art.regen) {
          var bw = Math.max(1.5, (r.breite || 3600) / (t1 - t0) * w * (R.length > 1 ? 0.42 : 0.78)), off = R.length > 1 ? (ri - (R.length - 1) / 2) * bw * 1.05 : 0;
          pk.forEach(function (p, i) {
            if (p[1] === 0 && art.regen) return;
            var y0 = Y(Math.max(ax.lo, Math.min(0, ax.hi))), y = Y(p[1]), x = X(p[0]) - bw / 2 + off;
            var rect = el('rect', { x: x.toFixed(1), y: Math.min(y, y0).toFixed(1), width: bw.toFixed(1), height: Math.max(0.5, Math.abs(y0 - y)).toFixed(1), fill: r.farbe, rx: v.rund ? Math.min(3, bw / 2) : 0.5, 'class': erstes ? 'wd-balken' : '' }, g);
            if (erstes) rect.style.animationDelay = (i * 12) + 'ms';
          });
          return;
        }
        if (typ === 'punkte') {
          pk.forEach(function (p) { el('circle', { cx: X(p[0]).toFixed(1), cy: Y(p[1]).toFixed(1), r: 2.2, fill: r.farbe, opacity: 0.8, 'class': erstes ? 'wd-ein' : '' }, g); });
          return;
        }
        // Linie mit Lücken (fehlen mehr als 30 min Werte, wird die Linie unterbrochen)
        var teile = [], akt = [];
        var luecke = daten.luecke || 1800;   // Tageskurven über viele Tage: Abstand der Werte ist grösser
        pk.forEach(function (p, i) { if (i && p[0] - pk[i - 1][0] > luecke) { teile.push(akt); akt = []; } akt.push(p); });
        teile.push(akt);
        teile.forEach(function (tp) {
          if (!tp.length) return;
          var dd = tp.map(function (p, i) { return (i ? 'L' : 'M') + X(p[0]).toFixed(1) + ' ' + Y(p[1]).toFixed(1); }).join('');
          if (typ === 'flaeche' && !r.neben) {
            var basis = Y(Math.max(ax.lo, Math.min(0, ax.hi)));
            var gid = 'wdG' + Math.random().toString(36).slice(2, 8), lg = el('linearGradient', { id: gid, x1: 0, y1: 0, x2: 0, y2: 1 }, defs);
            el('stop', { offset: 0, 'stop-color': r.farbe, 'stop-opacity': 0.35 }, lg); el('stop', { offset: 1, 'stop-color': r.farbe, 'stop-opacity': 0.03 }, lg);
            el('path', { d: dd + 'L' + X(tp[tp.length - 1][0]).toFixed(1) + ' ' + basis + 'L' + X(tp[0][0]).toFixed(1) + ' ' + basis + 'Z', fill: 'url(#' + gid + ')', 'class': erstes ? 'wd-ein' : '' }, g);
          }
          var pfad = el('path', { d: dd, fill: 'none', stroke: r.farbe, opacity: r.neben && !r.gestrichelt ? 0.75 : 1, 'stroke-width': r.neben ? 1.4 : 2.2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round', 'stroke-dasharray': r.gestrichelt ? '5 4' : '' }, g);
          if (erstes && !r.gestrichelt && pfad.getTotalLength) { var len = Math.ceil(pfad.getTotalLength()); pfad.style.setProperty('--wd-l', len); pfad.setAttribute('class', 'wd-linie'); }
          else if (erstes) pfad.setAttribute('class', 'wd-ein');
        });
      });

      // Zusammenfassung oben rechts
      var h0 = R[0].punkte.filter(function (p) { return p[0] >= t0; });
      if (art.regen) { var s = 0; h0.forEach(function (p) { s += p[1]; }); info.textContent = sp.summe + zahl(s, art.st) + ' ' + art.einheit; }
      else if (art.richtung) info.textContent = '';
      else if (h0.length) {
        var mn = Infinity, mx = -Infinity; (daten.agg === 'tag' ? R : [R[0]]).forEach(function (r) { r.punkte.forEach(function (p) { if (p[0] >= t0) { mn = Math.min(mn, p[1]); mx = Math.max(mx, p[1]); } }); });
        info.textContent = ((o.info || '').toLowerCase() === 'minmax' ? '' : sp.aktuell + zahl(h0[h0.length - 1][1], art.st) + ' ' + art.einheit + ' · ') + sp.min + ' ' + zahl(mn, art.st) + ' · ' + sp.max + ' ' + zahl(mx, art.st);
      }

      // Fadenkreuz + Tooltip
      var kreuz = el('line', { y1: O, y2: O + h, stroke: v.leise, 'stroke-width': 1, 'stroke-dasharray': '3 3', opacity: 0 }, svg);
      var punkte = R.map(function (r) { return el('circle', { r: 4, fill: r.farbe, stroke: v.glas ? '#fff' : v.grund, 'stroke-width': 2, opacity: 0 }, svg); });
      function zeige(ev) {
        var box = svg.getBoundingClientRect(), mx = (ev.clientX - box.left) * B / box.width;
        if (mx < L - 10 || mx > L + w + 10) { weg(); return; }
        var t = t0 + (mx - L) / w * (t1 - t0), zeilen = [], best = null;
        R.forEach(function (r, i) {
          var nah = null, ab = Infinity;
          r.punkte.forEach(function (p) { var a = Math.abs(p[0] - t); if (a < ab) { ab = a; nah = p; } });
          var max = (r.breite || Math.max(1800, (daten.luecke || 1800) / 2)) * 0.75;
          if (!nah || ab > max) { punkte[i].setAttribute('opacity', 0); return; }
          punkte[i].setAttribute('cx', X(nah[0])); punkte[i].setAttribute('cy', Y(nah[1])); punkte[i].setAttribute('opacity', typ === 'balken' || art.regen ? 0 : 1);
          if (!best) best = nah[0];
          var wert = art.richtung ? sp.r8[Math.round(nah[1] / 45) % 8] + ' (' + Math.round(nah[1]) + '°)' : zahl(nah[1], art.st) + ' ' + art.einheit;
          zeilen.push('<i style="background:' + r.farbe + '"></i>' + r.name + ': <b>' + wert + '</b>');
        });
        if (!best) { weg(); return; }
        var d = new Date(best * 1000), zt = art.regen ? (stunden > 48 ? sp.tage[d.getDay()] + ' ' + sp.datum(d) : zz(d.getHours()) + ':00 – ' + zz((d.getHours() + 1) % 24) + ':00') :
          sp.tage[d.getDay()] + ' ' + sp.datum(d) + (daten.agg === 'tag' ? ' ' + d.getFullYear() : ' ' + zz(d.getHours()) + ':' + zz(d.getMinutes()));
        kreuz.setAttribute('x1', X(best)); kreuz.setAttribute('x2', X(best)); kreuz.setAttribute('opacity', 0.8);
        tip.innerHTML = '<div style="opacity:.8;margin-bottom:2px">' + zt + '</div>' + zeilen.join('<br>');
        tip.style.opacity = 1;
        var px = X(best) / B * box.width, tw = tip.offsetWidth, links = px + 14 + tw > box.width ? px - tw - 14 : px + 14;
        tip.style.left = Math.max(0, links) + 'px'; tip.style.top = '8px';
      }
      function weg() { tip.style.opacity = 0; kreuz.setAttribute('opacity', 0); punkte.forEach(function (p) { p.setAttribute('opacity', 0); }); }
      svg.addEventListener('pointermove', zeige);
      svg.addEventListener('pointerdown', zeige);
      svg.addEventListener('pointerleave', weg);
      erstes = false;
    }

    function laden() {
      var trenn = url.indexOf('?') < 0 ? '?' : '&';
      fetch(url + trenn + 'stunden=' + stunden + '&_=' + Math.floor(Date.now() / 60000), { cache: 'no-store', credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(function (J) { daten = J; zeichnen(); })
        .catch(function (e) {
          if (daten) return;
          leerZeigen(sp.ladefehler + ' (' + url + ': ' + e.message + ').');
        });
    }

    var breiteAlt = 0, warte = null;
    if (window.ResizeObserver) new ResizeObserver(function () {
      var b = flaeche.clientWidth; if (Math.abs(b - breiteAlt) < 4) return; breiteAlt = b;
      clearTimeout(warte); warte = setTimeout(zeichnen, 120);
    }).observe(flaeche);
    else window.addEventListener('resize', function () { clearTimeout(warte); warte = setTimeout(zeichnen, 150); });
    laden();
    var uhr = setInterval(function () { if (!knoten.isConnected) { clearInterval(uhr); return; } if (!document.hidden) laden(); }, intervall);
    this.neuLaden = laden;
  }

  function start(wurzel) {
    cssEinfuegen();
    var k = (wurzel || document).querySelectorAll('.wu-diagramm');
    for (var i = 0; i < k.length; i++) if (!k[i].__wd) k[i].__wd = new Diagramm(k[i]);
  }
  window.WetterDiagramme = { start: start, version: '1.0' };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { start(); });
  else start();
})();
