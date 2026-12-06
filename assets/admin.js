/*! WWV · assets/admin.js – Bedienung des Admins (Editor, Ziehen, Assistent, Test)
 *  © 2026 Manuel Marmillod · https://marmillod.email
 */
(function () {
  'use strict';
  var A = window.WS_ADMIN || { texte: {} }, T = A.texte || {};
  function $(s, w) { return (w || document).querySelector(s); }
  function $$(s, w) { return Array.prototype.slice.call((w || document).querySelectorAll(s)); }
  function el(tag, attr, text) { var e = document.createElement(tag); for (var k in attr || {}) e.setAttribute(k, attr[k]); if (text !== undefined) e.textContent = text; return e; }

  /* ---------- Sprach-Reiter DE / EN / FR ---------- */
  function mlEinrichten(w) {
    $$('[data-ml]', w).forEach(function (box) {
      if (box.__ml) return; box.__ml = 1;
      $$('.a-ml-reiter button', box).forEach(function (b) {
        b.addEventListener('click', function () {
          var l = b.getAttribute('data-l');
          $$('.a-ml-reiter button', box).forEach(function (x) { x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
          $$('.a-ml-teil', box).forEach(function (t) { if (t.parentNode === box) t.hidden = t.getAttribute('data-l') !== l; });
        });
      });
    });
  }

  /* ---------- Text-Editor (ohne fremde Bibliothek) ---------- */
  function bilderListe() { try { return JSON.parse(($('#a-bilderliste') || {}).textContent || '[]'); } catch (e) { return []; } }
  function editorEinrichten(w) {
    $$('[data-editor]', w).forEach(function (box) {
      if (box.__ed) return; box.__ed = 1;
      var ta = $('textarea', box); ta.hidden = true;
      var leiste = el('div', { 'class': 'a-ed-leiste', role: 'toolbar' }), feld = el('div', { 'class': 'a-ed-feld', contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true' });
      feld.innerHTML = ta.value || '<p><br></p>';
      var knoepfe = [['B', 'bold', '<b>B</b>'], ['I', 'italic', '<i>I</i>'], ['H2', 'h2', 'H2'], ['H3', 'h3', 'H3'], ['P', 'p', '¶'], ['UL', 'insertUnorderedList', '• –'], ['OL', 'insertOrderedList', '1.'],
        ['Q', 'blockquote', '❝'], ['A', 'link', '🔗'], ['IMG', 'bild', '🖼'], ['HR', 'insertHorizontalRule', '―'], ['X', 'removeFormat', '⌫'], ['SRC', 'quelle', '&lt;/&gt;']];
      knoepfe.forEach(function (k) {
        var b = el('button', { type: 'button', title: k[0] }); b.innerHTML = k[2];
        b.addEventListener('mousedown', function (e) { e.preventDefault(); });
        b.addEventListener('click', function () {
          if (k[1] === 'quelle') { var q = ta.hidden; if (q) { ta.value = feld.innerHTML; } else { feld.innerHTML = ta.value; } ta.hidden = !q; feld.hidden = q; return; }
          feld.focus();
          if (k[1] === 'h2' || k[1] === 'h3' || k[1] === 'p' || k[1] === 'blockquote') document.execCommand('formatBlock', false, k[1]);
          else if (k[1] === 'link') { var u = prompt(T.link || 'https://', 'https://'); if (u) { document.execCommand('createLink', false, u); if (/^https?:/.test(u)) $$('a[href="' + u.replace(/"/g, '') + '"]', feld).forEach(function (a) { a.target = '_blank'; a.rel = 'noopener'; }); } }
          else if (k[1] === 'bild') bildWahl(function (d) { document.execCommand('insertHTML', false, '<img src="' + (A.bilderUrl || 'bilder/') + encodeURIComponent(d) + '" alt="">'); sync(); });
          else document.execCommand(k[1], false, null);
          sync();
        });
        leiste.appendChild(b);
      });
      function sync() { if (ta.hidden) ta.value = feld.innerHTML; }
      feld.addEventListener('input', sync); feld.addEventListener('blur', sync);
      ta.addEventListener('input', function () { if (!ta.hidden) feld.innerHTML = ta.value; });
      box.insertBefore(leiste, ta); box.insertBefore(feld, ta);
      box.__sync = function () { if (ta.hidden) ta.value = feld.innerHTML; };
    });
  }
  function bildWahl(fertig) {
    var L = bilderListe(); if (!L.length) { alert(T.bild + ': –'); return; }
    var d = el('dialog', { 'class': 'a-dialog' }); d.appendChild(el('h3', {}, T.bild || 'Bild'));
    var raster = el('div', { 'class': 'a-dialog-bilder' });
    L.forEach(function (b) { var k = el('button', { type: 'button' }); var i = el('img', { src: (A.bilderUrl || 'bilder/') + encodeURIComponent(b.datei), alt: '' }); k.appendChild(i); k.appendChild(el('span', {}, b.titel || b.datei)); k.addEventListener('click', function () { d.close(); d.remove(); fertig(b.datei); }); raster.appendChild(k); });
    d.appendChild(raster); var z = el('button', { type: 'button', 'class': 'a-knopf2' }, T.schliessen || '✕'); z.addEventListener('click', function () { d.close(); d.remove(); }); d.appendChild(z);
    document.body.appendChild(d); d.showModal();
  }

  /* ---------- Sortieren: Ziehen und Pfeile ---------- */
  var gezogen = null;
  document.addEventListener('dragstart', function (e) {
    var t = e.target.closest && e.target.closest('[data-sortierbar] > [draggable="true"]'); if (!t) return;
    if (e.target.closest('input, textarea, select, [contenteditable="true"]')) { e.preventDefault(); return; }
    gezogen = t; t.classList.add('a-zieht'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', ''); } catch (x) { }
  });
  document.addEventListener('dragover', function (e) {
    if (!gezogen) return; var ziel = e.target.closest && e.target.closest('[data-sortierbar] > [draggable="true"]');
    if (!ziel || ziel === gezogen || ziel.parentNode !== gezogen.parentNode) return;
    e.preventDefault(); var r = ziel.getBoundingClientRect(), nachher = (r.width > r.height * 2 ? e.clientY > r.top + r.height / 2 : e.clientX > r.left + r.width / 2) || e.clientY > r.bottom - 4;
    ziel.parentNode.insertBefore(gezogen, nachher ? ziel.nextSibling : ziel); geaendert = true;
  });
  document.addEventListener('dragend', function () { if (gezogen) gezogen.classList.remove('a-zieht'); gezogen = null; });
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-hoch],[data-runter]'); if (!b) return;
    var z = b.closest('[data-sortierbar] > *'); if (!z) return;
    if (b.hasAttribute('data-hoch') && z.previousElementSibling) z.parentNode.insertBefore(z, z.previousElementSibling);
    if (b.hasAttribute('data-runter') && z.nextElementSibling) z.parentNode.insertBefore(z.nextElementSibling, z);
    b.focus(); geaendert = true;
  });

  /* ---------- Bestätigen, Suchen, Kopieren ---------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-bestaetigen]'); if (b && !confirm(T.wirklich || 'Sicher?')) { e.preventDefault(); return; }
    var k = e.target.closest && e.target.closest('[data-kopieren]');
    if (k) { var u = new URL(k.getAttribute('data-kopieren'), location.href).href; (navigator.clipboard ? navigator.clipboard.writeText(u) : Promise.reject()).then(function () { k.textContent = '✓ ' + (T.kopiert || 'OK'); }).catch(function () { prompt('', u); }); }
  });
  $$('[data-filter]').forEach(function (f) { f.addEventListener('input', function () { var q = f.value.toLowerCase(); $$(f.getAttribute('data-filter')).forEach(function (r) { r.hidden = q && r.textContent.toLowerCase().indexOf(q) < 0 && !$$('input', r).some(function (i) { return (i.value || '').toLowerCase().indexOf(q) >= 0; }); }); }); });

  /* ---------- Farben ---------- */
  $$('[data-farbe-fuer]').forEach(function (p) { var t = document.getElementById(p.getAttribute('data-farbe-fuer')); p.addEventListener('input', function () { t.value = p.value; geaendert = true; }); t.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(t.value)) p.value = t.value; }); });
  var zurueck = $('#a-farben-zurueck'); if (zurueck) zurueck.addEventListener('click', function () { $$('[data-standard]').forEach(function (t) { t.value = t.getAttribute('data-standard'); var p = $('[data-farbe-fuer="' + t.id + '"]'); if (p && /^#[0-9a-f]{6}$/i.test(t.value)) p.value = t.value; }); geaendert = true; });
  document.addEventListener('input', function (e) { if (e.target.matches && e.target.matches('[data-farbe-zu]')) { var t = e.target.nextElementSibling; if (t) t.value = e.target.value; } });

  /* ---------- Assistent «Station & Software» ---------- */
  var kat = $('#a-katalog');
  if (kat) {
    var K = JSON.parse(kat.textContent), hS = $('#a-hersteller'), mS = $('#a-modell'), sS = $('#a-software'), datei = $('#a-datei');
    var API_FELDER = { davis: ['schluessel', 'geheim', 'station'], netatmo: ['schluessel', 'geheim', 'refresh', 'station'], tempest: ['token', 'station'], ambientapi: ['appkey', 'schluessel', 'mac'], ecowittapi: ['appkey', 'schluessel', 'mac'], wunderground: ['station', 'schluessel'] };
    function fuellen(sel, liste, wert) { sel.innerHTML = ''; liste.forEach(function (x) { var o = el('option', { value: x[0] }, x[1]); if (x[0] === wert) o.selected = true; sel.appendChild(o); }); }
    function modelle() {
      var h = K.hersteller[hS.value]; if (!h) { mS.innerHTML = ''; sS.innerHTML = ''; zeigen(); return; }
      fuellen(mS, Object.keys(h.modelle).map(function (k) { return [k, h.modelle[k].name]; }), mS.getAttribute('data-wert')); mS.setAttribute('data-wert', ''); wege();
    }
    function wege() {
      var h = K.hersteller[hS.value], m = h && h.modelle[mS.value]; if (!m) return;
      fuellen(sS, m.wege.map(function (k) { return [k, (K.wege[k] || {}).name || k]; }), sS.getAttribute('data-wert')); sS.setAttribute('data-wert', '');
      var t = $('#a-modelltext'); t.textContent = m.text || ''; t.hidden = !m.text; zeigen();
    }
    function zeigen() {
      var w = K.wege[sS.value] || null;
      $$('.a-anleitung').forEach(function (a) { a.hidden = !w || a.getAttribute('data-weg') !== sS.value; });
      $$('.a-wegfelder > [data-gruppe]').forEach(function (g) { g.hidden = !w || g.getAttribute('data-gruppe') !== w.gruppe; });
      var f = w && API_FELDER[w.art] || [];
      $$('[data-api]').forEach(function (i) { i.closest('.a-feld').hidden = f.indexOf(i.getAttribute('data-api')) < 0; });
      var dv = $('#a-davis-suchen'); if (dv) dv.hidden = !(w && w.art === 'davis');
      if (w && w.datei && datei && (!datei.value || Object.keys(K.wege).some(function (k) { return K.wege[k].datei === datei.value; }))) datei.value = w.datei;
    }
    hS.addEventListener('change', modelle); mS.addEventListener('change', wege); sS.addEventListener('change', zeigen); modelle();
    function formQuelle() {
      var w = K.wege[sS.value] || {}, api = {}; $$('[data-api]').forEach(function (i) { api[i.getAttribute('data-api')] = i.value; });
      return { art: w.art || '', datei: datei ? datei.value : '', passkey: ($('[name="passkey"]') || {}).value || '', api: api };
    }
    function post(akt, daten) { return fetch('admin.php?aktion=' + akt, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WS-Token': A.token }, body: JSON.stringify(daten) }).then(function (r) { return r.json(); }); }
    var tb = $('#a-test'), aus = $('#a-testergebnis');
    if (tb) tb.addEventListener('click', function () {
      aus.className = 'a-hinweis'; aus.textContent = T.laden || '…';
      post('test', formQuelle()).then(function (r) {
        aus.innerHTML = ''; aus.className = r.ok ? 'a-ok' : 'a-fehler';
        var p = el('p'); p.appendChild(el('b', {}, r.ok ? (T.ok || 'OK') : (T.fehler || 'Problem:'))); p.appendChild(document.createTextNode(' ' + (r.fehler || '') + (r.zeit ? ' (' + r.zeit + (r.veraltet ? ', ⚠' : '') + ')' : ''))); aus.appendChild(p);
        var ks = Object.keys(r.werte || {}); if (ks.length) { var ul = el('ul', { 'class': 'a-testwerte' }); ks.forEach(function (k) { ul.appendChild(el('li', {}, k + ': ' + r.werte[k])); }); aus.appendChild(ul); }
        if (r.empfang && (r.empfang.zeit || r.empfang.abgelehnt)) aus.appendChild(el('p', { 'class': 'a-klein' }, 'empfang.php: ' + (r.empfang.zeit || '–') + (r.empfang.kennung ? ' · PASSKEY/ID: ' + r.empfang.kennung : '') + (r.empfang.geraet ? ' · ' + r.empfang.geraet : '') + (r.empfang.abgelehnt ? ' · ✗ ' + r.empfang.abgelehnt : '')));
      }).catch(function (e) { aus.className = 'a-fehler'; aus.textContent = (T.fehler || '') + ' ' + e.message; });
    });
    var dv = $('#a-davis-suchen');
    if (dv) dv.addEventListener('click', function () {
      var q = formQuelle().api; aus.className = 'a-hinweis'; aus.textContent = T.laden || '…';
      post('davis', q).then(function (r) {
        aus.innerHTML = ''; if (!r.stationen || !r.stationen.length) { aus.textContent = T.keine || '–'; return; }
        aus.appendChild(el('p', {}, T.stationen || ''));
        r.stationen.forEach(function (s) { var b = el('button', { type: 'button', 'class': 'a-knopf2' }, s.name + ' (' + s.id + ')'); b.addEventListener('click', function () { $('[data-api="station"]').value = s.id; }); aus.appendChild(b); });
      });
    });
  }

  /* ---------- Block-Editor ---------- */
  var bf = $('#a-blockformular');
  if (bf) {
    var liste = $('[data-bloecke]');
    function einrichten(w) { mlEinrichten(w); editorEinrichten(w); }
    $('#a-block-dazu').addEventListener('click', function () {
      var typ = $('#a-blocktyp').value; if (!typ) return;
      var v = $('template[data-vorlage="' + typ + '"]'); var n = document.importNode(v.content, true).firstElementChild;
      liste.appendChild(n); einrichten(n); n.scrollIntoView({ behavior: 'smooth', block: 'center' }); geaendert = true;
    });
    liste.addEventListener('click', function (e) {
      var b = e.target.closest('[data-einst]'); if (b) { var e2 = b.closest('.a-block').querySelector('.a-block-einst'); e2.hidden = !e2.hidden; b.setAttribute('aria-expanded', !e2.hidden); }
      var w = e.target.closest('[data-weg]'); if (w && confirm(T.wirklich || 'Sicher?')) { w.closest('.a-block').remove(); geaendert = true; }
      var d = e.target.closest('[data-dup]'); if (d) { $('#a-dup').value = $$('.a-block', liste).indexOf(d.closest('.a-block')); if (bf.requestSubmit) bf.requestSubmit(); else { bf.dispatchEvent(new Event('submit')); bf.submit(); } }
    });
    bf.addEventListener('submit', function () {
      $$('[data-editor]', bf).forEach(function (x) { if (x.__sync) x.__sync(); });
      var out = $$('.a-block', liste).map(function (blk) {
        var o = { typ: blk.getAttribute('data-typ') };
        $$('[data-k]', blk).forEach(function (i) {
          var k = i.getAttribute('data-k');
          if (i.hasAttribute('data-liste')) { o[k] = $$('input[type=checkbox]', i).filter(function (c) { return c.checked; }).map(function (c) { return c.value; }); return; }
          if (i.closest('[data-liste]')) return;
          if (i.hasAttribute('data-l')) { o[k] = o[k] || {}; o[k][i.getAttribute('data-l')] = i.value; return; }
          if (i.hasAttribute('data-unter')) { o[k] = o[k] || {}; if (i.value) o[k][i.getAttribute('data-unter')] = i.value; return; }
          o[k] = i.type === 'checkbox' ? (i.checked ? 1 : 0) : i.value;
        });
        return o;
      });
      $('#a-bloecke-json').value = JSON.stringify(out); geaendert = false;
    });
  }

  /* ---------- Hochladen per Ziehen ---------- */
  $$('.a-hochladen').forEach(function (z) {
    var i = $('input', z), s = $('span', z), t0 = s.textContent;
    i.addEventListener('change', function () { s.textContent = i.files.length ? Array.prototype.map.call(i.files, function (f) { return f.name; }).join(', ') : t0; });
    ['dragenter', 'dragover'].forEach(function (ev) { z.addEventListener(ev, function () { z.classList.add('a-drueber'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { z.addEventListener(ev, function () { z.classList.remove('a-drueber'); }); });
  });

  /* ---------- ungespeicherte Änderungen ---------- */
  var geaendert = false;
  document.addEventListener('input', function (e) { if (e.target.closest && e.target.closest('form.a-karte-form')) geaendert = true; });
  document.addEventListener('submit', function (e) { $$('[data-editor]', e.target).forEach(function (x) { if (x.__sync) x.__sync(); }); geaendert = false; }, true);
  window.addEventListener('beforeunload', function (e) { if (geaendert) { e.preventDefault(); e.returnValue = T.ungespeichert || ''; } });

  /* Sprachen: Schnellwahl (nur Deutsch, nur Englisch …) setzt die Schalter und eine passende Standardsprache */
  document.addEventListener('click', function (e) {
    var k = e.target.closest ? e.target.closest('[data-sprachen]') : null; if (!k) return;
    var w = k.getAttribute('data-sprachen').split(','), f = k.closest('form');
    ['de', 'en', 'fr'].forEach(function (l) { var c = f.querySelector('input[name="aktiv[' + l + ']"]'); if (c) c.checked = w.indexOf(l) >= 0; });
    var s = f.querySelector('select[name="standard"]'); if (s && w.indexOf(s.value) < 0) s.value = w[0];
    $$('[data-sprachen]', f).forEach(function (x) { x.setAttribute('aria-pressed', x === k ? 'true' : 'false'); });
    geaendert = true;
  });

  mlEinrichten(document); editorEinrichten(document);
})();

/* Animationen: Vorschau abspielen (Admin → Design & Farben → Darstellung) */
(function () {
  var b = document.querySelector('.a-anim-spielen'); if (!b) return;
  var T = { einblenden: '', unten: 'translateY(36px)', oben: 'translateY(-36px)', links: 'translateX(-48px)', rechts: 'translateX(48px)', wechselnd: 'translateX(-48px)', zoom: 'scale(.9)', kippen: 'perspective(900px) rotateX(22deg)', unschaerfe: 'scale(1.02)', aufklappen: 'scaleY(.55)' };
  var V = { schnell: .35, normal: .6, langsam: 1 };
  b.addEventListener('click', function () {
    var f = b.closest('form'), wert = function (n) { var e = f.querySelector('[name="' + n + '"]'); return e ? (e.type === 'checkbox' ? e.checked : e.value) : ''; };
    var rein = wert('anim_rein'), t = V[wert('anim_tempo')] || .6, folge = wert('anim_folge');
    var I = [].slice.call(document.querySelectorAll('.a-anim-probe i'));
    I.forEach(function (i, n) {
      i.style.transition = 'none'; i.style.opacity = rein ? '0' : '1'; i.style.filter = rein === 'unschaerfe' ? 'blur(10px)' : '';
      i.style.transformOrigin = rein === 'kippen' || rein === 'aufklappen' ? '50% 0' : ''; i.style.transform = rein && T[rein] ? (rein === 'wechselnd' && n % 2 ? 'translateX(48px)' : T[rein]) : '';
    });
    void document.body.offsetWidth;
    I.forEach(function (i, n) {
      i.style.transition = 'opacity ' + t + 's ease, transform ' + t + 's cubic-bezier(.2,.75,.25,1), filter ' + t + 's ease';
      i.style.transitionDelay = folge ? n * 0.08 + 's' : '0s';
      setTimeout(function () { i.style.opacity = '1'; i.style.transform = 'none'; i.style.filter = 'none'; }, 40);
    });
  });
})();

/* Design anklicken → sofort unten in der Vorschau zeigen (ohne Speichern) */
(function () {
  var f = document.querySelector('.a-vorschau iframe'); if (!f) return;
  [].forEach.call(document.querySelectorAll('input[name="design"]'), function (r) {
    r.addEventListener('change', function () {
      if (!r.checked) return;
      f.src = 'index.php?design=' + encodeURIComponent(r.value) + '&vorschau=1';
    });
  });
})();
