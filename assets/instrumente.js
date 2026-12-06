/*! Wetter-Instrumente 1.0
 *  © 2026 Manuel Marmillod (marmillod.email)
 *  Kostenlos für private und nicht-kommerzielle Webseiten – siehe LIZENZ.txt.
 *  Bitte diesen Hinweis und die kleine Zeile «© Manuel Marmillod» unter den Instrumenten nicht entfernen.
 *
 *  Einbinden:
 *    <div class="wu-instrumente" data-daten="wetter/daten.php" data-vorlage="klassisch"></div>
 *    <script src="wetter/instrumente.js"></script>
 *
 *  Einstellungen (alle freiwillig, siehe ANLEITUNG.html):
 *    data-daten      Adresse von daten.php                       (Standard: daten.php)
 *    data-vorlage    klassisch · nacht · messing · glas · modern · kacheln
 *    data-anzeige    temp,feuchte,druck,wind,richtung,regen,solar,uv   oder «alle»
 *    data-intervall  Sekunden bis zum Auffrischen (mind. 15)    (Standard: 60)
 *    data-titel      eigener Titel, «» = ohne Titelzeile          (Standard: Name aus einstellungen.php)
 *    data-breite     Mindestbreite eines Instruments in Pixel     (Standard: 140)
 *    data-wind       kmh · ms · kn                                 (Standard: kmh)
 *    data-sprache    de · en · fr                                  (Standard: Sprache der Seite)
 */
(function () {
  'use strict';
  if (window.WetterInstrumente) return;

  var NS = 'http://www.w3.org/2000/svg', nr = 0;
  var GRUND = '"Segoe UI",system-ui,-apple-system,Roboto,"Helvetica Neue",Arial,sans-serif';

  /* ---------------- Vorlagen ---------------- */
  var V = {
    klassisch: { stil: 'zeiger', grund: '#ffffff', karte: '#f4f6f9', rand: '#dbe1e8', ring1: '#f5f7fa', ring2: '#b8c3cf', blatt: '#ffffff', skala: '#37474f', fein: '#9aa9b7',
      zahl: '#263238', zeiger: '#d32f2f', zeiger2: '#1e88e5', nabe: '#37474f', text: '#1f2933', leise: '#627385', wert: '#0f2740', glanz: true, schrift: GRUND },
    nacht: { stil: 'zeiger', grund: '#0d1522', karte: '#131e30', rand: '#22324b', ring1: '#2a3a55', ring2: '#0b1220', blatt: '#0f1828', skala: '#cfe0f5', fein: '#5a7194',
      zahl: '#e7f0fb', zeiger: '#ff6e4a', zeiger2: '#4fc3f7', nabe: '#dfe9f6', text: '#e6eef8', leise: '#8ea4c2', wert: '#ffffff', leuchten: true, schrift: GRUND },
    messing: { stil: 'zeiger', grund: '#f3ead6', karte: '#efe3c8', rand: '#c7a764', ring1: '#f6e1a6', ring2: '#7d5b1e', blatt: '#fbf5e6', skala: '#3a2d18', fein: '#9b875f',
      zahl: '#3a2d18', zeiger: '#231a12', zeiger2: '#9b2222', nabe: '#b38b3a', text: '#3a2d18', leise: '#76664a', wert: '#3a2d18', messing: true, glanz: true,
      schrift: 'Georgia,"Palatino Linotype","Book Antiqua","Times New Roman",serif' },
    glas: { stil: 'zeiger', grund: 'rgba(255,255,255,.12)', karte: 'rgba(255,255,255,.10)', rand: 'rgba(255,255,255,.35)', ring1: 'rgba(255,255,255,.55)', ring2: 'rgba(255,255,255,.15)',
      blatt: 'rgba(255,255,255,.06)', skala: '#ffffff', fein: 'rgba(255,255,255,.65)', zahl: '#ffffff', zeiger: '#ffd54f', zeiger2: '#80deea', nabe: '#ffffff',
      text: '#ffffff', leise: 'rgba(255,255,255,.82)', wert: '#ffffff', unschaerfe: true, schatten: true, schrift: GRUND },
    modern: { stil: 'bogen', grund: '#ffffff', karte: '#f6f8fb', rand: '#e3e8ef', spur: '#e6ebf2', text: '#1f2933', leise: '#6b7a8c', wert: '#0f172a', schrift: GRUND },
    kacheln: { stil: 'kachel', grund: '#ffffff', karte: '#f4f7fb', rand: '#e3e8ef', spur: '#e3e8ef', text: '#1f2933', leise: '#6b7a8c', wert: '#0f172a', schrift: GRUND }
  };

  /* ---------------- Messgrössen ---------------- */
  /* Sprachen (data-sprache="de" | "en" | "fr") */
  var SPR = {
    de: { r16: ['N', 'NNO', 'NO', 'ONO', 'O', 'OSO', 'SO', 'SSO', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'], r8: ['Nord', 'Nordost', 'Ost', 'Südost', 'Süd', 'Südwest', 'West', 'Nordwest'],
      temp: 'Temperatur', feuchte: 'Luftfeuchte', druck: 'Luftdruck', wind: 'Wind', richtung: 'Windrichtung', regen: 'Regen heute', solar: 'Sonnenstrahlung', uv: 'UV-Index',
      max: 'Max', min: 'Min', taupunkt: 'Taupunkt', steigend: '↗ steigend', fallend: '↘ fallend', gleich: '→ gleichbleibend', boeen: 'Böen', bft: 'Bft', still: 'windstill', aus: 'aus ',
      jetzt: 'jetzt ', trocken: 'aktuell trocken', uvStufen: ['gering', 'mässig', 'hoch', 'sehr hoch', 'extrem'], worte: ['Sturm', 'Regen', 'Veränderlich', 'Schön', 'Trocken'],
      stand: 'Stand ', alt: 'Daten veraltet', hinweis: 'Hinweis für den Betreiber: ', ladefehler: 'Die Messwerte konnten nicht geladen werden', letzter: ' Angezeigt: letzter Stand.',
      fuss: 'Wetter-Instrumente', fussTitel: 'Gratis Wetter-Instrumente für Ihre Webseite', unbekannt: 'unbekannt', grad: ' Grad', station: 'Wetterstation' },
    en: { r16: ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW'], r8: ['the north', 'the north-east', 'the east', 'the south-east', 'the south', 'the south-west', 'the west', 'the north-west'],
      temp: 'Temperature', feuchte: 'Humidity', druck: 'Pressure', wind: 'Wind', richtung: 'Wind direction', regen: 'Rain today', solar: 'Solar radiation', uv: 'UV index',
      max: 'Max', min: 'Min', taupunkt: 'Dew point', steigend: '↗ rising', fallend: '↘ falling', gleich: '→ steady', boeen: 'Gusts', bft: 'Bft', still: 'calm', aus: 'from ',
      jetzt: 'now ', trocken: 'currently dry', uvStufen: ['low', 'moderate', 'high', 'very high', 'extreme'], worte: ['Stormy', 'Rain', 'Change', 'Fair', 'Very dry'],
      stand: 'As of ', alt: 'Data outdated', hinweis: 'Note for the site owner: ', ladefehler: 'The readings could not be loaded', letzter: ' Showing: last values.',
      fuss: 'Weather instruments', fussTitel: 'Free weather instruments for your website', unbekannt: 'unknown', grad: ' degrees', station: 'Weather station' },
    fr: { r16: ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSO', 'SO', 'OSO', 'O', 'ONO', 'NO', 'NNO'], r8: ['du nord', 'du nord-est', "d'est", 'du sud-est', 'du sud', 'du sud-ouest', "d'ouest", 'du nord-ouest'],
      temp: 'Température', feuchte: 'Humidité', druck: 'Pression', wind: 'Vent', richtung: 'Direction du vent', regen: "Pluie aujourd'hui", solar: 'Rayonnement solaire', uv: 'Indice UV',
      max: 'Max', min: 'Min', taupunkt: 'Point de rosée', steigend: '↗ en hausse', fallend: '↘ en baisse', gleich: '→ stable', boeen: 'Rafales', bft: 'Bft', still: 'calme', aus: 'vent ',
      jetzt: 'actuellement ', trocken: 'actuellement sec', uvStufen: ['faible', 'modéré', 'élevé', 'très élevé', 'extrême'], worte: ['Tempête', 'Pluie', 'Variable', 'Beau temps', 'Très sec'],
      stand: 'État ', alt: 'Données périmées', hinweis: "Remarque pour l'exploitant : ", ladefehler: 'Les mesures n\'ont pas pu être chargées', letzter: ' Affichage : dernières valeurs.',
      fuss: 'Instruments météo', fussTitel: 'Instruments météo gratuits pour votre site', unbekannt: 'inconnue', grad: ' degrés', station: 'Station météo' }
  };
  var BFT = [1, 6, 12, 20, 29, 39, 50, 62, 75, 89, 103, 118];

  function beaufort(kmh) { var b = 0; while (b < BFT.length && kmh >= BFT[b]) b++; return b; }
  function zahl(v, st) { return v === null || v === undefined || isNaN(v) ? '–' : Number(v).toFixed(st); }
  function istZahl(v) { return typeof v === 'number' && !isNaN(v); }

  function tempFarbe(t) {
    var P = [[-20, [94, 53, 177]], [-5, [30, 136, 229]], [5, [0, 172, 193]], [15, [67, 160, 71]], [22, [253, 216, 53]], [28, [251, 140, 0]], [35, [229, 57, 53]], [45, [136, 14, 79]]];
    if (t <= P[0][0]) return rgb(P[0][1]);
    for (var i = 1; i < P.length; i++) if (t <= P[i][0]) {
      var a = P[i - 1], b = P[i], f = (t - a[0]) / (b[0] - a[0]);
      return rgb([a[1][0] + (b[1][0] - a[1][0]) * f, a[1][1] + (b[1][1] - a[1][1]) * f, a[1][2] + (b[1][2] - a[1][2]) * f]);
    }
    return rgb(P[P.length - 1][1]);
  }
  function rgb(c) { return 'rgb(' + Math.round(c[0]) + ',' + Math.round(c[1]) + ',' + Math.round(c[2]) + ')'; }

  var WINDEINHEIT = { kmh: [1, 'km/h'], ms: [1 / 3.6, 'm/s'], kn: [1 / 1.852, 'kn'], mph: [1 / 1.609344, 'mph'] };
  /* WWV: Einheiten für Temperatur, Druck und Regen (data-einheiten='{"temp":"f","druck":"inhg","regen":"in"}'); die Daten kommen immer in °C, hPa, mm */
  function umrechner(E) {
    E = E || {};
    var f = E.temp === 'f', p = E.druck === 'inhg' ? 0.0295299830714 : E.druck === 'mmhg' ? 0.750061683 : 1, r = E.regen === 'in' ? 1 / 25.4 : 1;
    return { f: f, druck: E.druck || 'hpa', zoll: E.regen === 'in', t: function (v) { return istZahl(v) ? (f ? v * 9 / 5 + 32 : v) : v; }, p: function (v) { return istZahl(v) ? v * p : v; },
      r: function (v) { return istZahl(v) ? v * r : v; }, te: f ? '°F' : '°C', pe: { inhg: 'inHg', mmhg: 'mmHg' }[E.druck] || 'hPa', re: E.regen === 'in' ? 'in' : 'mm',
      zurueckT: function (v) { return f ? (v - 32) * 5 / 9 : v; }, pf: p };
  }
  function umgerechnet(d, U) {
    var o = {}, k; for (k in d) if (d.hasOwnProperty(k)) o[k] = d[k];
    ['temp', 'taupunkt', 'tempMax', 'tempMin', 'tempInnen'].forEach(function (x) { o[x] = U.t(d[x]); });
    o.druck = U.p(d.druck); o.druckTendenz = U.p(d.druckTendenz); o.regenHeute = U.r(d.regenHeute); o.regenRate = U.r(d.regenRate);
    return o;
  }

  function messgroessen(opt) {
    var we = WINDEINHEIT[opt.wind] || WINDEINHEIT.kmh, tx = opt.tx, U = opt.U, P = U.pf, ps = U.druck === 'inhg' ? 2 : U.druck === 'mmhg' ? 0 : 1;
    var M = {
      temp: U.f ? { titel: tx.temp, einheit: '°F', st: 1, min: 0, max: 110, schritt: 20, fein: 5, auto: 20,
        baender: [[-80, 32, '#42a5f5'], [86, 150, '#ef5350']], farbe: function (v) { return tempFarbe(U.zurueckT(v)); } }
        : { titel: tx.temp, einheit: '°C', st: 1, min: -20, max: 40, schritt: 10, fein: 2, auto: 10,
        baender: [[-60, 0, '#42a5f5'], [30, 60, '#ef5350']], farbe: tempFarbe },
      _temp: {
        wert: function (d) { return d.temp; },
        marken: function (d) { return [d.tempMin, d.tempMax]; },
        sub: function (d) { return istZahl(d.tempMax) && istZahl(d.tempMin) ? tx.max + ' ' + zahl(d.tempMax, 1) + ' · ' + tx.min + ' ' + zahl(d.tempMin, 1) : (istZahl(d.taupunkt) ? tx.taupunkt + ' ' + zahl(d.taupunkt, 1) + ' ' + U.te : ''); } },
      feuchte: { titel: tx.feuchte, einheit: '%', st: 0, min: 0, max: 100, schritt: 20, fein: 5,
        baender: [[0, 30, '#ffb74d'], [90, 100, '#4fc3f7']], farbe: function (v) { return v < 30 ? '#fb8c00' : v > 90 ? '#039be5' : '#26a69a'; },
        wert: function (d) { return d.feuchte; },
        sub: function (d) { return istZahl(d.taupunkt) ? tx.taupunkt + ' ' + zahl(d.taupunkt, 1) + ' ' + U.te : ''; } },
      druck: { titel: tx.druck, einheit: U.pe, st: ps, min: U.druck === 'inhg' ? 28 : U.druck === 'mmhg' ? 710 : 950, max: U.druck === 'inhg' ? 31 : U.druck === 'mmhg' ? 790 : 1050, schritt: U.druck === 'inhg' ? 0.5 : U.druck === 'mmhg' ? 20 : 25, fein: U.druck === 'inhg' ? 0.1 : 5, auto: U.druck === 'inhg' ? 0.5 : U.druck === 'mmhg' ? 20 : 25, rand: U.druck === 'inhg' ? 0.03 : 1,
        worte: [[970 * P, tx.worte[0]], [990 * P, tx.worte[1]], [1010 * P, tx.worte[2]], [1030 * P, tx.worte[3]], [1045 * P, tx.worte[4]]],
        farbe: function (v) { return v < 995 * P ? '#5c6bc0' : v > 1025 * P ? '#f9a825' : '#26a69a'; },
        wert: function (d) { return d.druck; },
        sub: function (d) {
          if (!istZahl(d.druckTendenz)) return '';
          var t = d.druckTendenz, p = t > 0.4 * P ? tx.steigend : t < -0.4 * P ? tx.fallend : tx.gleich;
          return p + ' (' + (t > 0 ? '+' : '') + zahl(t, ps + (U.druck === 'mmhg' ? 1 : 0)) + ')';
        } },
      wind: { titel: tx.wind, einheit: we[1], st: opt.wind === 'ms' ? 1 : 0, min: 0, max: 60 * we[0] < 20 ? 20 : Math.round(60 * we[0] / 10) * 10,
        stufen: opt.wind === 'ms' ? [20, 30, 40, 60] : opt.wind === 'kn' ? [40, 60, 80, 120] : [60, 100, 150, 200], fein: 2,
        baender: [[62 * we[0], 400, '#ef5350']], farbe: function (v) { var k = v / we[0]; return k < 20 ? '#26a69a' : k < 50 ? '#fbc02d' : k < 75 ? '#fb8c00' : '#e53935'; },
        wert: function (d) { return istZahl(d.wind) ? d.wind * we[0] : null; },
        zweiter: function (d) { return istZahl(d.boe) ? d.boe * we[0] : null; },
        sub: function (d) {
          var s = istZahl(d.boe) ? tx.boeen + ' ' + zahl(d.boe * we[0], opt.wind === 'ms' ? 1 : 0) + ' ' + we[1] : '';
          if (istZahl(d.wind)) s += (s ? ' · ' : '') + beaufort(d.wind) + ' ' + tx.bft;
          return s;
        } },
      richtung: { titel: tx.richtung, kompass: true, wert: function (d) { return d.richtung; },
        sub: function (d) {
          if (!istZahl(d.richtung)) return '';
          if (istZahl(d.wind) && d.wind < 0.5) return tx.still;
          return tx.aus + tx.r8[Math.round(d.richtung / 45) % 8];
        } },
      regen: { titel: tx.regen, einheit: U.re, st: U.zoll ? 2 : 1, zylinder: true, farbe: function () { return '#1e88e5'; },
        wert: function (d) { return d.regenHeute; },
        sub: function (d) { return istZahl(d.regenRate) && d.regenRate > 0 ? tx.jetzt + zahl(d.regenRate, U.zoll ? 2 : 1) + ' ' + U.re + '/h' : tx.trocken; } },
      solar: { titel: tx.solar, einheit: 'W/m²', st: 0, min: 0, max: 1200, schritt: 200, fein: 50,
        baender: [[800, 1600, '#ffb300']], farbe: function () { return '#f9a825'; },
        wert: function (d) { return d.solar; }, sub: function () { return ''; } },
      uv: { titel: tx.uv, einheit: '', st: 1, min: 0, max: 12, schritt: 2, fein: 1,
        baender: [[0, 3, '#66bb6a'], [3, 6, '#fdd835'], [6, 8, '#fb8c00'], [8, 11, '#e53935'], [11, 12, '#8e24aa']],
        farbe: function (v) { return v < 3 ? '#43a047' : v < 6 ? '#f9a825' : v < 8 ? '#fb8c00' : v < 11 ? '#e53935' : '#8e24aa'; },
        wert: function (d) { return d.uv; },
        sub: function (d) { var v = d.uv; return !istZahl(v) ? '' : v < 3 ? tx.uvStufen[0] : v < 6 ? tx.uvStufen[1] : v < 8 ? tx.uvStufen[2] : v < 11 ? tx.uvStufen[3] : tx.uvStufen[4]; } }
    };
    for (var k0 in M._temp) M.temp[k0] = M._temp[k0]; delete M._temp;
    for (var k in M) if (M.hasOwnProperty(k)) { M[k].r16 = tx.r16; M[k].tx = tx; }
    return M;
  }

  /* ---------------- SVG-Hilfen ---------------- */
  function el(tag, attr, eltern) {
    var e = document.createElementNS(NS, tag);
    for (var k in attr) if (attr.hasOwnProperty(k)) e.setAttribute(k, attr[k]);
    if (eltern) eltern.appendChild(e);
    return e;
  }
  function punkt(r, w) { var a = (w - 90) * Math.PI / 180; return [100 + r * Math.cos(a), 100 + r * Math.sin(a)]; }
  function bogen(r, w1, w2) {
    var p1 = punkt(r, w1), p2 = punkt(r, w2), gross = Math.abs(w2 - w1) > 180 ? 1 : 0;
    return 'M' + p1[0].toFixed(2) + ' ' + p1[1].toFixed(2) + 'A' + r + ' ' + r + ' 0 ' + gross + ' 1 ' + p2[0].toFixed(2) + ' ' + p2[1].toFixed(2);
  }
  function text(eltern, x, y, inhalt, gr, farbe, extra) {
    var t = el('text', { x: x, y: y, 'font-size': gr, fill: farbe, 'text-anchor': 'middle', 'dominant-baseline': 'middle' }, eltern);
    if (extra) for (var k in extra) t.setAttribute(k, extra[k]);
    t.textContent = inhalt;
    return t;
  }

  /* Ziffernblatt mit Rand, Skala, Bändern – gemeinsam für alle Zeiger-Instrumente */
  function blatt(svg, v, id) {
    var d = el('defs', {}, svg);
    if (v.messing) {
      var g = el('linearGradient', { id: 'wuR' + id, x1: '0', y1: '0', x2: '1', y2: '1' }, d);
      el('stop', { offset: '0', 'stop-color': '#fbe7a9' }, g); el('stop', { offset: '.35', 'stop-color': '#c99a3b' }, g);
      el('stop', { offset: '.6', 'stop-color': '#7b561b' }, g); el('stop', { offset: '1', 'stop-color': '#e4c27a' }, g);
      var f = el('radialGradient', { id: 'wuB' + id, cx: '.5', cy: '.42', r: '.6' }, d);
      el('stop', { offset: '0', 'stop-color': '#fffaf0' }, f); el('stop', { offset: '1', 'stop-color': '#efe2c2' }, f);
    } else {
      var g2 = el('linearGradient', { id: 'wuR' + id, x1: '0', y1: '0', x2: '0', y2: '1' }, d);
      el('stop', { offset: '0', 'stop-color': v.ring1 }, g2); el('stop', { offset: '1', 'stop-color': v.ring2 }, g2);
    }
    var gl = el('linearGradient', { id: 'wuG' + id, x1: '0', y1: '0', x2: '0', y2: '1' }, d);
    el('stop', { offset: '0', 'stop-color': '#fff', 'stop-opacity': v.messing ? '.55' : '.7' }, gl); el('stop', { offset: '1', 'stop-color': '#fff', 'stop-opacity': '0' }, gl);
    if (v.leuchten) {
      var fi = el('filter', { id: 'wuL' + id, x: '-50%', y: '-50%', width: '200%', height: '200%' }, d);
      el('feGaussianBlur', { stdDeviation: '2.2', result: 'b' }, fi);
      var m = el('feMerge', {}, fi); el('feMergeNode', { in: 'b' }, m); el('feMergeNode', { in: 'SourceGraphic' }, m);
    }
    if (v.schatten) {
      var fs = el('filter', { id: 'wuS' + id, x: '-20%', y: '-20%', width: '140%', height: '140%' }, d);
      el('feDropShadow', { dx: '0', dy: '1', stdDeviation: '1.2', 'flood-color': '#000', 'flood-opacity': '.45' }, fs);
    }
    el('circle', { cx: 100, cy: 100, r: 97, fill: 'url(#wuR' + id + ')' }, svg);
    el('circle', { cx: 100, cy: 100, r: 89, fill: v.messing ? 'url(#wuB' + id + ')' : v.blatt, stroke: v.messing ? '#6b4b14' : 'none', 'stroke-width': v.messing ? 0.8 : 0 }, svg);
    return d;
  }

  function glanz(svg, v, id) {
    if (!v.glanz) return;
    el('path', { d: 'M24 92 A76 76 0 0 1 176 92 Q100 70 24 92Z', fill: 'url(#wuG' + id + ')', 'pointer-events': 'none' }, svg);
  }

  /* ---------------- Zeiger-Instrument (klassisch, nacht, messing, glas) ---------------- */
  function zeigerInstrument(box, m, v, wert0) {
    var id = ++nr, svg = el('svg', { viewBox: '0 0 200 200', role: 'img', 'font-family': v.schrift }, null);
    box.appendChild(svg);
    var min = m.min, max = m.max, W0 = -135, W = 270;
    var ziel = { m: m, v: v, svg: svg, min: min, max: max };
    if (m.stufen) { for (var s = 0; s < m.stufen.length; s++) { max = m.stufen[s]; if (!istZahl(wert0) || wert0 <= max * 0.92) break; } ziel.max = max; }
    if (m.auto && istZahl(wert0)) {
      while (wert0 < min + (m.rand || 1)) min -= m.auto;
      while (wert0 > max - (m.rand || 1)) max += m.auto;
      ziel.min = min; ziel.max = max;
    }
    function winkel(x) { if (!istZahl(x)) return W0; return W0 + Math.max(0, Math.min(1, (x - min) / (max - min))) * W; }
    ziel.winkel = winkel;

    blatt(svg, v, id);
    var schatten = v.schatten ? { filter: 'url(#wuS' + id + ')' } : {};
    // farbige Bänder
    (m.baender || []).forEach(function (b) {
      var a = Math.max(b[0], min), e = Math.min(b[1], max);
      if (e > a) el('path', { d: bogen(80, winkel(a), winkel(e)), stroke: b[2], 'stroke-width': 6, fill: 'none', opacity: v.leuchten ? 0.8 : 0.9 }, svg);
    });
    // Skala
    var schritt = m.schritt || (max - min) / 6, fein = m.fein || schritt / 5;
    if (m.stufen) { schritt = max <= 20 ? 5 : max <= 60 ? 10 : max <= 100 ? 20 : max <= 150 ? 25 : 50; fein = schritt / 5; }
    var gr = (max - min) / schritt > 9 ? 10 : 12;
    for (var x = min; x <= max + 1e-9; x += fein) {
      var istGross = Math.abs((x - min) / schritt - Math.round((x - min) / schritt)) < 1e-6, w = winkel(x);
      var p1 = punkt(istGross ? 74 : 78, w), p2 = punkt(86, w);
      el('line', { x1: p1[0], y1: p1[1], x2: p2[0], y2: p2[1], stroke: istGross ? v.skala : v.fein, 'stroke-width': istGross ? 2 : 1, 'stroke-linecap': 'round' }, svg);
      if (istGross) { var pt = punkt(61, w); text(svg, pt[0], pt[1], String(Math.round(x * 10) / 10), gr, v.zahl, schatten); }
    }
    // Worte am Barometer
    if (m.worte && v.stil === 'zeiger') m.worte.forEach(function (o) {
      if (o[0] < min || o[0] > max) return;
      var p = punkt(43, winkel(o[0]));
      text(svg, p[0], p[1], o[1], 7, v.leise, { 'font-style': v.messing ? 'italic' : 'normal' });
    });
    // Einheit, Wert
    if (!m.worte) text(svg, 100, 66, m.einheit, 11, v.leise);
    ziel.wertText = m.worte ? text(svg, 100, 156, '–', 18, v.wert, { 'font-weight': '700' }) : text(svg, 100, 150, '–', 21, v.wert, { 'font-weight': '700' });
    if (m.worte) text(svg, 100, 172, m.einheit, 9.5, v.leise);
    // Min/Max-Marken
    if (m.marken) {
      ziel.marken = [el('path', { d: 'M100 15 L95.5 5 L104.5 5Z', fill: '#1e88e5', opacity: 0 }, svg), el('path', { d: 'M100 15 L95.5 5 L104.5 5Z', fill: '#e53935', opacity: 0 }, svg)];
      ziel.marken.forEach(function (mk) { mk.style.transformOrigin = '100px 100px'; mk.style.transition = 'transform 1.4s ease, opacity .6s'; });
    }
    // zweiter Zeiger (Böen)
    if (m.zweiter) {
      ziel.nadel2 = el('g', { 'class': 'wu-nadel' }, svg);
      el('path', { d: 'M100 100 L98.5 30 L100 22 L101.5 30Z', fill: v.zeiger2, opacity: 0.85 }, ziel.nadel2);
    }
    // Hauptzeiger
    ziel.nadel = el('g', { 'class': 'wu-nadel' }, svg);
    var z = el('g', v.leuchten ? { filter: 'url(#wuL' + id + ')' } : schatten, ziel.nadel);
    if (v.messing) {
      el('path', { d: 'M100 118 L97.4 100 L99.2 26 L100 16 L100.8 26 L102.6 100Z', fill: v.zeiger }, z);
      el('circle', { cx: 100, cy: 116, r: 5, fill: 'none', stroke: v.zeiger, 'stroke-width': 2 }, z);
    } else {
      el('path', { d: 'M100 116 L96.8 100 L99 24 L100 17 L101 24 L103.2 100Z', fill: v.zeiger }, z);
    }
    el('circle', { cx: 100, cy: 100, r: 8, fill: v.nabe }, svg);
    el('circle', { cx: 100, cy: 100, r: 3, fill: v.messing ? '#f6e1a6' : v.blatt === '#ffffff' ? '#cfd8dc' : v.zeiger }, svg);
    glanz(svg, v, id);
    drehen(ziel.nadel, W0); if (ziel.nadel2) drehen(ziel.nadel2, W0);

    ziel.setzen = function (d) {
      var x = m.wert(d);
      ziel.wertText.textContent = zahl(x, m.st);
      svg.setAttribute('aria-label', m.titel + ' ' + zahl(x, m.st) + ' ' + m.einheit);
      spaeter(function () {
        drehen(ziel.nadel, winkel(x));
        ziel.nadel.style.opacity = istZahl(x) ? 1 : 0.35;
        if (ziel.nadel2) { var y = m.zweiter(d); drehen(ziel.nadel2, winkel(y)); ziel.nadel2.style.opacity = istZahl(y) ? 1 : 0; }
        if (ziel.marken) m.marken(d).forEach(function (wm, i) {
          var mk = ziel.marken[i]; mk.style.opacity = istZahl(wm) ? 0.95 : 0; mk.style.transform = 'rotate(' + winkel(wm) + 'deg)';
        });
      });
    };
    ziel.passt = function (d) {   // muss die Skala neu gezeichnet werden?
      var x = m.wert(d);
      if (!istZahl(x)) return true;
      if (m.stufen) { var neu = m.stufen[m.stufen.length - 1]; for (var i = 0; i < m.stufen.length; i++) if (x <= m.stufen[i] * 0.92) { neu = m.stufen[i]; break; } return neu === max; }
      if (m.auto) { var a = m.min, b = m.max; while (x < a + (m.rand || 1)) a -= m.auto; while (x > b - (m.rand || 1)) b += m.auto; return a === min && b === max; }
      return true;
    };
    return ziel;
  }

  /* ---------------- Kompass ---------------- */
  function kompass(box, m, v) {
    var id = ++nr, svg = el('svg', { viewBox: '0 0 200 200', role: 'img', 'font-family': v.schrift }, null);
    box.appendChild(svg);
    var ziel = { svg: svg }, bogenStil = v.stil === 'bogen';
    if (bogenStil) {
      el('circle', { cx: 100, cy: 100, r: 82, fill: 'none', stroke: v.spur, 'stroke-width': 12 }, svg);
    } else blatt(svg, v, id);
    for (var i = 0; i < 16; i++) {
      var w = i * 22.5, gross = i % 2 === 0;
      if (!bogenStil) {
        var p1 = punkt(gross ? 76 : 80, w), p2 = punkt(87, w);
        el('line', { x1: p1[0], y1: p1[1], x2: p2[0], y2: p2[1], stroke: gross ? v.skala : v.fein, 'stroke-width': gross ? 2 : 1 }, svg);
      }
      if (gross) {
        var p = punkt(bogenStil ? 62 : 64, w), haupt = i % 4 === 0;
        text(svg, p[0], p[1], m.r16[i], haupt ? 14 : 9.5, i === 0 ? '#e53935' : (bogenStil ? v.leise : v.zahl), { 'font-weight': haupt ? '700' : '400' });
      }
    }
    ziel.nadel = el('g', { 'class': 'wu-nadel' }, svg);
    if (bogenStil) {
      el('path', { d: 'M100 30 L90 11 L110 11Z', fill: '#2563eb' }, ziel.nadel);
      ziel.wertText = text(svg, 100, 94, '–', 26, v.wert, { 'font-weight': '700' });
      ziel.gradText = text(svg, 100, 120, '', 12, v.leise);
    } else {
      var z = el('g', v.leuchten ? { filter: 'url(#wuL' + id + ')' } : (v.schatten ? { filter: 'url(#wuS' + id + ')' } : {}), ziel.nadel);
      el('path', { d: 'M100 22 L108 100 L92 100Z', fill: v.zeiger }, z);
      el('path', { d: 'M100 178 L108 100 L92 100Z', fill: v.messing ? '#d9c08a' : (v.blatt === '#ffffff' ? '#b0bec5' : v.fein) }, z);
      el('circle', { cx: 100, cy: 100, r: 7, fill: v.nabe }, svg);
      glanz(svg, v, id);
      ziel.wertText = null;
    }
    drehen(ziel.nadel, 0);
    ziel.setzen = function (d) {
      var x = m.wert(d);
      if (ziel.wertText) { ziel.wertText.textContent = istZahl(x) ? m.r16[Math.round(x / 22.5) % 16] : '–'; ziel.gradText.textContent = istZahl(x) ? Math.round(x) + '°' : ''; }
      svg.setAttribute('aria-label', m.titel + ' ' + (istZahl(x) ? m.r16[Math.round(x / 22.5) % 16] + ' ' + Math.round(x) + m.tx.grad : m.tx.unbekannt));
      spaeter(function () {
        if (!istZahl(x)) { ziel.nadel.style.opacity = 0.3; return; }
        // kürzester Weg (nicht über 360° zurückdrehen)
        var alt = ziel.letzter === undefined ? 0 : ziel.letzter, neu = x;
        while (neu - alt > 180) neu -= 360;
        while (neu - alt < -180) neu += 360;
        ziel.letzter = neu;
        ziel.nadel.style.opacity = 1;
        drehen(ziel.nadel, neu);
      });
    };
    ziel.passt = function () { return true; };
    return ziel;
  }

  /* ---------------- Regenmesser (Messzylinder) ---------------- */
  var REGENSKALA = [2, 5, 10, 20, 30, 50, 80, 120, 200, 300, 500];
  var REGENSKALA_IN = [0.1, 0.2, 0.5, 1, 2, 3, 5, 10, 20];
  function regenMax(x, zoll) { var S = zoll ? REGENSKALA_IN : REGENSKALA; for (var i = 0; i < S.length; i++) if (!istZahl(x) || x <= S[i] * 0.95) return S[i]; return zoll ? 40 : 1000; }

  function zylinder(box, m, v, wert0) {
    var id = ++nr, svg = el('svg', { viewBox: '0 0 200 200', role: 'img', 'font-family': v.schrift }, null);
    box.appendChild(svg);
    var max = regenMax(wert0, m.einheit === 'in'), ziel = { svg: svg, max: max }, bogenStil = v.stil === 'bogen';
    var d = el('defs', {}, svg);
    var gw = el('linearGradient', { id: 'wuW' + id, x1: '0', y1: '0', x2: '1', y2: '0' }, d);
    el('stop', { offset: '0', 'stop-color': '#1565c0' }, gw); el('stop', { offset: '.45', 'stop-color': '#42a5f5' }, gw); el('stop', { offset: '1', 'stop-color': '#1565c0' }, gw);
    var gg = el('linearGradient', { id: 'wuZ' + id, x1: '0', y1: '0', x2: '1', y2: '0' }, d);
    el('stop', { offset: '0', 'stop-color': '#fff', 'stop-opacity': '.05' }, gg); el('stop', { offset: '.3', 'stop-color': '#fff', 'stop-opacity': '.55' }, gg); el('stop', { offset: '.5', 'stop-color': '#fff', 'stop-opacity': '.08' }, gg);
    var cp = el('clipPath', { id: 'wuC' + id }, d); el('rect', { x: 78, y: 28, width: 44, height: 150, rx: 7 }, cp);
    if (v.messing) {
      el('rect', { x: 70, y: 20, width: 60, height: 8, rx: 2, fill: '#b38b3a' }, svg);
      el('rect', { x: 70, y: 176, width: 60, height: 10, rx: 2, fill: '#b38b3a' }, svg);
    }
    el('rect', { x: 78, y: 28, width: 44, height: 150, rx: 7, fill: bogenStil ? v.spur : (v.blatt === '#ffffff' ? '#eef3f8' : v.blatt), stroke: bogenStil ? 'none' : v.fein, 'stroke-width': 1.2 }, svg);
    ziel.wasser = el('rect', { x: 78, y: 28, width: 44, height: 150, fill: bogenStil ? '#3b82f6' : 'url(#wuW' + id + ')', 'clip-path': 'url(#wuC' + id + ')', 'class': 'wu-wasser' }, svg);
    ziel.wasser.style.transform = 'scaleY(0)';
    // Skala links
    var teile = 5;
    for (var i = 0; i <= teile * 2; i++) {
      var y = 178 - i * 150 / (teile * 2), gross = i % 2 === 0;
      el('line', { x1: gross ? 64 : 69, y1: y, x2: 76, y2: y, stroke: gross ? (bogenStil ? v.leise : v.skala) : (bogenStil ? v.spur : v.fein), 'stroke-width': gross ? 1.6 : 1 }, svg);
      if (gross) text(svg, 50, y, String(Math.round(max * i / (teile * 2) * 100) / 100), 10, bogenStil ? v.leise : v.zahl, { 'text-anchor': 'middle' });
    }
    if (!bogenStil) el('rect', { x: 78, y: 28, width: 44, height: 150, rx: 7, fill: 'url(#wuZ' + id + ')', 'pointer-events': 'none' }, svg);
    ziel.wertText = text(svg, 160, 92, '–', 20, v.wert, { 'font-weight': '700' });
    text(svg, 160, 112, m.einheit, 11, v.leise);
    ziel.setzen = function (dd) {
      var x = m.wert(dd);
      ziel.wertText.textContent = zahl(x, m.st);
      svg.setAttribute('aria-label', m.titel + ' ' + zahl(x, m.st) + ' ' + m.einheit);
      spaeter(function () { ziel.wasser.style.transform = 'scaleY(' + (istZahl(x) ? Math.max(0, Math.min(1, x / max)) : 0) + ')'; });
    };
    ziel.passt = function (dd) { return regenMax(m.wert(dd), m.einheit === 'in') === max; };
    return ziel;
  }

  /* ---------------- Bogen-Instrument (modern) ---------------- */
  function bogenInstrument(box, m, v, wert0) {
    var svg = el('svg', { viewBox: '0 0 200 200', role: 'img', 'font-family': v.schrift }, null);
    box.appendChild(svg);
    var min = m.min, max = m.max, W0 = -125, W = 250, ziel = { svg: svg };
    if (m.stufen) for (var s = 0; s < m.stufen.length; s++) { max = m.stufen[s]; if (!istZahl(wert0) || wert0 <= max * 0.92) break; }
    if (m.auto && istZahl(wert0)) { while (wert0 < min + (m.rand || 1)) min -= m.auto; while (wert0 > max - (m.rand || 1)) max += m.auto; }
    var R = 84, pfad = bogen(R, W0, W0 + W);
    el('path', { d: pfad, stroke: v.spur, 'stroke-width': 14, fill: 'none', 'stroke-linecap': 'round' }, svg);
    ziel.bogen = el('path', { d: pfad, stroke: '#2563eb', 'stroke-width': 14, fill: 'none', 'stroke-linecap': 'round', pathLength: 1000, 'stroke-dasharray': '0 1000', 'class': 'wu-bogenwert' }, svg);
    var pa = punkt(R, W0), pe = punkt(R, W0 + W);
    text(svg, pa[0] + 4, pa[1] + 18, String(min), 10, v.leise);
    text(svg, pe[0] - 4, pe[1] + 18, String(max), 10, v.leise);
    ziel.wertText = text(svg, 100, 100, '–', 38, v.wert, { 'font-weight': '700' });
    text(svg, 100, 132, m.einheit, 13, v.leise);
    if (m.zweiter) { ziel.marke = el('circle', { cx: 100, cy: 16, r: 4.5, fill: '#fff', stroke: '#0f172a', 'stroke-width': 2, opacity: 0, 'class': 'wu-nadel' }, svg); }
    ziel.setzen = function (d) {
      var x = m.wert(d), f = istZahl(x) ? Math.max(0, Math.min(1, (x - min) / (max - min))) : 0;
      ziel.wertText.textContent = zahl(x, m.st);
      svg.setAttribute('aria-label', m.titel + ' ' + zahl(x, m.st) + ' ' + m.einheit);
      spaeter(function () {
        ziel.bogen.setAttribute('stroke-dasharray', Math.max(f * 1000, 0.1).toFixed(1) + ' 1000');
        ziel.bogen.style.strokeDasharray = Math.max(f * 1000, 0.1).toFixed(1) + ' 1000';
        ziel.bogen.style.stroke = istZahl(x) && m.farbe ? m.farbe(x) : '#2563eb';
        if (ziel.marke) {
          var y = m.zweiter(d), fy = istZahl(y) ? Math.max(0, Math.min(1, (y - min) / (max - min))) : 0, p = punkt(R, W0 + fy * W);
          ziel.marke.setAttribute('cx', p[0].toFixed(1)); ziel.marke.setAttribute('cy', p[1].toFixed(1)); ziel.marke.setAttribute('opacity', istZahl(y) ? 1 : 0);
        }
      });
    };
    ziel.passt = function (d) {
      var x = m.wert(d);
      if (!istZahl(x)) return true;
      if (m.stufen) { var neu = m.stufen[m.stufen.length - 1]; for (var i = 0; i < m.stufen.length; i++) if (x <= m.stufen[i] * 0.92) { neu = m.stufen[i]; break; } return neu === max; }
      if (m.auto) { var a = m.min, b = m.max; while (x < a + (m.rand || 1)) a -= m.auto; while (x > b - (m.rand || 1)) b += m.auto; return a === min && b === max; }
      return true;
    };
    return ziel;
  }

  /* ---------------- Kachel ---------------- */
  function kachel(box, m, v) {
    box.className += ' wu-kachel';
    var ziel = {};
    var w = document.createElement('div'); w.className = 'wu-k-wert'; box.appendChild(w);
    var b = document.createElement('div'); b.className = 'wu-k-balken'; var i = document.createElement('i'); b.appendChild(i);
    if (m.kompass) {
      var svg = el('svg', { viewBox: '0 0 40 40', 'class': 'wu-k-pfeil', 'aria-hidden': 'true' }, null);
      ziel.pfeil = el('g', { 'class': 'wu-nadel', style: 'transform-origin:20px 20px' }, svg);
      el('path', { d: 'M20 4 L28 30 L20 24 L12 30Z', fill: '#2563eb' }, ziel.pfeil);
      w.appendChild(svg);
    } else box.appendChild(b);
    var zahlEl = document.createElement('span'); w.appendChild(zahlEl);
    ziel.setzen = function (d) {
      var x = m.wert(d);
      if (m.kompass) {
        zahlEl.innerHTML = istZahl(x) ? m.r16[Math.round(x / 22.5) % 16] + '<small>' + Math.round(x) + '°</small>' : '–';
        spaeter(function () { if (istZahl(x)) { ziel.pfeil.style.transform = 'rotate(' + (x + 180) + 'deg)'; } });   // Pfeil zeigt, wohin der Wind weht
        return;
      }
      zahlEl.innerHTML = zahl(x, m.st) + (m.einheit ? '<small>' + m.einheit + '</small>' : '');
      var lo = m.zylinder ? 0 : m.min, hi = m.zylinder ? regenMax(x, m.einheit === 'in') : (m.stufen ? m.stufen[0] : m.max);
      if (m.stufen && istZahl(x)) for (var k = 0; k < m.stufen.length; k++) { hi = m.stufen[k]; if (x <= hi) break; }
      var f = istZahl(x) ? Math.max(0.02, Math.min(1, (x - lo) / (hi - lo))) : 0;
      spaeter(function () { i.style.width = (f * 100).toFixed(1) + '%'; i.style.background = istZahl(x) && m.farbe ? m.farbe(x) : '#2563eb'; });
    };
    ziel.passt = function () { return true; };
    return ziel;
  }

  /* ---------------- Hilfen ---------------- */
  function drehen(g, w) { g.style.transform = 'rotate(' + w.toFixed(2) + 'deg)'; }
  function spaeter(f) { (window.requestAnimationFrame || setTimeout)(function () { (window.requestAnimationFrame || setTimeout)(f); }); }
  function zeitText(z) {
    if (!z) return '';
    var d = new Date(z * 1000), h = new Date(), zz = function (n) { return (n < 10 ? '0' : '') + n; };
    var t = zz(d.getHours()) + ':' + zz(d.getMinutes());
    return d.toDateString() === h.toDateString() ? t : zz(d.getDate()) + '.' + zz(d.getMonth() + 1) + '. ' + t;
  }

  var CSS = '.wu-instrumente{box-sizing:border-box;font-family:var(--wu-schrift);color:var(--wu-text);background:var(--wu-grund);border:1px solid var(--wu-rand);border-radius:16px;padding:14px;line-height:1.35}' +
    '.wu-instrumente *{box-sizing:border-box}' +
    '.wu-glas{backdrop-filter:blur(12px) saturate(1.2);-webkit-backdrop-filter:blur(12px) saturate(1.2);text-shadow:0 1px 2px rgba(0,0,0,.35)}' +
    '.wu-kopf{display:flex;justify-content:space-between;align-items:baseline;gap:6px 12px;flex-wrap:wrap;margin:0 2px 10px}' +
    '.wu-station{font-weight:700;font-size:1.05em}.wu-stand{font-size:.85em;color:var(--wu-leise)}' +
    '.wu-alt{display:inline-block;color:#fff;background:#d32f2f;border-radius:999px;padding:1px 9px;font-size:.78em;font-weight:600;text-shadow:none}' +
    '.wu-gitter{display:grid;grid-template-columns:repeat(auto-fill,minmax(var(--wu-breite),1fr));gap:12px}' +
    '.wu-i{background:var(--wu-karte);border-radius:12px;padding:10px 8px 10px;text-align:center;min-width:0;animation:wuEin .5s ease both}' +
    '.wu-i svg{width:100%;height:auto;display:block;overflow:visible}' +
    '.wu-titel{font-size:.9em;font-weight:600;margin-top:4px}.wu-sub{font-size:.78em;color:var(--wu-leise);min-height:1.25em}' +
    '.wu-nadel{transition:transform 1.4s cubic-bezier(.34,1.32,.55,1),opacity .5s;transform-origin:100px 100px}' +
    '.wu-wasser{transition:transform 1.3s cubic-bezier(.3,1,.4,1);transform-box:fill-box;transform-origin:50% 100%}' +
    '.wu-bogenwert{transition:stroke-dasharray 1.3s cubic-bezier(.3,1,.4,1),stroke .6s}' +
    '.wu-kachel{text-align:left;padding:14px 14px 12px}.wu-kachel .wu-titel{margin:0 0 4px;font-size:.85em;color:var(--wu-leise);font-weight:600}' +
    '.wu-k-wert{display:flex;align-items:center;gap:8px;font-size:2em;font-weight:700;color:var(--wu-wert);line-height:1.1}.wu-k-wert small{font-size:.45em;font-weight:600;color:var(--wu-leise);margin-left:4px}' +
    '.wu-i .wu-k-pfeil{width:1.1em;height:1.1em;flex:none}.wu-k-balken{height:6px;border-radius:3px;background:var(--wu-spur);margin:8px 0 6px;overflow:hidden}' +
    '.wu-k-balken i{display:block;height:100%;width:0;border-radius:3px;transition:width 1.2s cubic-bezier(.3,1,.4,1),background .6s}' +
    '.wu-kachel .wu-sub{text-align:left}' +
    '.wu-fuss{text-align:right;font-size:.72em;margin-top:9px;opacity:.75}.wu-fuss a{color:inherit;text-decoration:none}.wu-fuss a:hover{text-decoration:underline}' +
    '.wu-meldung{background:#fff3cd;color:#664d03;border:1px solid #ffe69c;border-radius:10px;padding:8px 12px;margin:0 0 10px;font-size:.88em;text-shadow:none}' +
    '@keyframes wuEin{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}' +
    '@media (prefers-reduced-motion:reduce){.wu-nadel,.wu-wasser,.wu-bogenwert,.wu-k-balken i{transition:none}.wu-i{animation:none}}';

  function cssEinfuegen() {
    if (document.getElementById('wu-instrumente-css')) return;
    var s = document.createElement('style'); s.id = 'wu-instrumente-css'; s.textContent = CSS;
    (document.head || document.documentElement).appendChild(s);
  }

  /* ---------------- eine Instrumenten-Gruppe ---------------- */
  function Gruppe(knoten) {
    var o = knoten.dataset || {}, vn = (o.vorlage || 'klassisch').toLowerCase();
    var v = V[vn] || V.klassisch;
    if (o.farben) { try { var eig = JSON.parse(o.farben), v2 = {}, k0; for (k0 in v) v2[k0] = v[k0]; for (k0 in eig) if (eig[k0]) v2[k0] = eig[k0]; v = v2; } catch (e) { } }   // WWV: eigene Farben
    var sp = (o.sprache || (document.documentElement.lang || 'de')).toLowerCase().slice(0, 2); if (!SPR[sp]) sp = 'en';
    var tx = SPR[sp];
    var E0 = null; try { E0 = o.einheiten ? JSON.parse(o.einheiten) : (window.WS_CONF && window.WS_CONF.einh) || null; } catch (e) { }
    var U = umrechner(E0);
    var opt = { wind: (o.wind || 'kmh').toLowerCase(), tx: tx, U: U };
    var M = messgroessen(opt);
    var liste = (o.anzeige || 'temp,feuchte,druck,wind,richtung,regen').toLowerCase().replace(/\s+/g, '');
    liste = liste === 'alle' ? ['temp', 'feuchte', 'druck', 'wind', 'richtung', 'regen', 'solar', 'uv'] : liste.split(',').filter(function (k) { return M[k]; });
    var url = o.daten || 'daten.php', intervall = Math.max(15, parseInt(o.intervall || '60', 10) || 60) * 1000;
    var eigenerTitel = o.titel !== undefined ? o.titel : null;

    knoten.innerHTML = '';
    knoten.className = knoten.className.replace(/\s*wu-v-\S+|\s*wu-glas/g, '') + ' wu-v-' + vn + (v.unschaerfe ? ' wu-glas' : '');
    var stil = knoten.style;
    stil.setProperty('--wu-grund', v.grund); stil.setProperty('--wu-karte', v.karte); stil.setProperty('--wu-rand', v.rand);
    stil.setProperty('--wu-text', v.text); stil.setProperty('--wu-leise', v.leise); stil.setProperty('--wu-wert', v.wert);
    stil.setProperty('--wu-spur', v.spur || v.rand); stil.setProperty('--wu-schrift', v.schrift);
    stil.setProperty('--wu-breite', (parseInt(o.breite || '140', 10) || 140) + 'px');

    var kopf = document.createElement('div'); kopf.className = 'wu-kopf';
    var name = document.createElement('span'); name.className = 'wu-station';
    var stand = document.createElement('span'); stand.className = 'wu-stand';
    kopf.appendChild(name); kopf.appendChild(stand);
    if (eigenerTitel !== '') knoten.appendChild(kopf);
    var meldung = document.createElement('div'); meldung.className = 'wu-meldung'; meldung.hidden = true; knoten.appendChild(meldung);
    var gitter = document.createElement('div'); gitter.className = 'wu-gitter'; knoten.appendChild(gitter);
    var fuss = document.createElement('div'); fuss.className = 'wu-fuss';
    fuss.innerHTML = '<a href="https://marmillod.email" target="_blank" rel="noopener" title="' + tx.fussTitel + ' – marmillod.email">' + tx.fuss + ' · © Manuel Marmillod</a>';
    if (o.fuss !== '0') knoten.appendChild(fuss);   // WWV: Copyright steht dann im Seitenfuss

    var teile = {}, letzte = null, timer = null;

    function bauen(k, d) {
      var m = M[k], box = teile[k] ? teile[k].box : document.createElement('div');
      box.className = 'wu-i'; box.innerHTML = '';
      var x0 = d ? m.wert(d) : null, ziel;
      if (v.stil === 'kachel') { var t0 = document.createElement('div'); t0.className = 'wu-titel'; t0.textContent = m.titel; box.appendChild(t0); ziel = kachel(box, m, v); }
      else if (m.kompass) ziel = kompass(box, m, v);
      else if (m.zylinder) ziel = zylinder(box, m, v, x0);
      else if (v.stil === 'bogen') ziel = bogenInstrument(box, m, v, x0);
      else ziel = zeigerInstrument(box, m, v, x0);
      if (v.stil !== 'kachel') { var t = document.createElement('div'); t.className = 'wu-titel'; t.textContent = m.titel; box.appendChild(t); }
      var sub = document.createElement('div'); sub.className = 'wu-sub'; box.appendChild(sub);
      ziel.box = box; ziel.sub = sub;
      if (!teile[k]) gitter.appendChild(box);
      teile[k] = ziel;
    }

    liste.forEach(function (k) { bauen(k, null); });

    function zeigen(d) {
      d = umgerechnet(d, U);
      name.textContent = eigenerTitel !== null && eigenerTitel !== '' ? eigenerTitel : (d.station || tx.station);
      stand.innerHTML = '';
      if (d.zeit) stand.appendChild(document.createTextNode(tx.stand + zeitText(d.zeit) + ' '));
      if (d.veraltet) { var a = document.createElement('span'); a.className = 'wu-alt'; a.textContent = tx.alt; stand.appendChild(a); }
      if (d.fehler) { meldung.hidden = false; meldung.textContent = tx.hinweis + d.fehler; } else meldung.hidden = true;
      liste.forEach(function (k) {
        var z = teile[k];
        if (!z.passt(d)) { bauen(k, d); z = teile[k]; }
        z.setzen(d);
        z.sub.textContent = M[k].sub(d) || ' ';
      });
      letzte = d; d._geladen = Date.now() / 1000;
    }

    function laden() {
      var trenn = url.indexOf('?') < 0 ? '?' : '&';
      fetch(url + trenn + '_=' + Math.floor(Date.now() / 15000), { cache: 'no-store', credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(zeigen)
        .catch(function (e) {
          meldung.hidden = false;
          meldung.textContent = tx.ladefehler + ' (' + url + ': ' + e.message + ').' + (letzte ? tx.letzter : '');
        });
    }

    function planen() { clearInterval(timer); timer = setInterval(function () { if (!document.hidden) laden(); }, intervall); }
    document.addEventListener('visibilitychange', function () { if (!document.hidden && letzte && Date.now() / 1000 - (letzte._geladen || 0) > intervall / 1000) laden(); });
    laden(); planen();
    this.neuLaden = laden;
  }

  function start(wurzel) {
    cssEinfuegen();
    var k = (wurzel || document).querySelectorAll('.wu-instrumente');
    for (var i = 0; i < k.length; i++) if (!k[i].__wu) k[i].__wu = new Gruppe(k[i]);
  }

  window.WetterInstrumente = { start: start, version: '1.0' };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { start(); });
  else start();
})();
