/* WWV · assets/admin-import.js – Admin «Alte Daten übernehmen» · © 2026 Manuel Marmillod · https://marmillod.email */
(function () {
  'use strict';
  var A = window.WS_ADMIN || {}, T = (A.texte || {}).imp || {};
  var $ = function (s) { return document.querySelector(s); };
  if (!$('#imp-liste')) return;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var f = function (t) { var a = [].slice.call(arguments, 1), i = 0; return String(t || '').replace(/%s/g, function () { return a[i++]; }).replace(/%%/g, '%'); };
  var groesse = function (b) { return b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; };
  var post = function (akt, daten) {
    return fetch('admin.php?aktion=' + akt, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WS-Token': A.token }, body: JSON.stringify(daten || {}) })
      .then(function (r) { return r.json(); });
  };
  var DATEIEN = [], ANALYSE = null, AUFTRAG = null, LAUF = false, DEMO = false;

  /* ---------- Reiter in der Anleitung ---------- */
  document.querySelectorAll('[data-reiter]').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('[data-reiter]').forEach(function (x) { x.setAttribute('aria-selected', x === b ? 'true' : 'false'); var t = document.getElementById(x.getAttribute('data-reiter')); if (t) t.hidden = x !== b; });
    });
  });

  /* ---------- Liste ---------- */
  function liste() {
    return post('import_liste').then(function (L) {
      DATEIEN = L.dateien || []; AUFTRAG = L.auftrag; DEMO = !!L.demo;
      var h = '';
      if (!DATEIEN.length) h = '<p class="a-klein">' + esc(T.keine) + '</p>';
      else {
        var sum = DATEIEN.reduce(function (a, d) { return a + d.groesse; }, 0);
        h = '<p class="a-klein">' + esc(f(T.dateien, DATEIEN.length, groesse(sum))) + '</p><ul class="a-impdateien">' + DATEIEN.map(function (d) {
          return '<li><label><input type="checkbox" class="imp-mit" value="' + esc(d.datei) + '" checked> <b>' + esc(d.datei) + '</b></label> <span class="a-klein">' + groesse(d.groesse) + '</span>'
            + (DEMO ? '' : ' <button type="button" class="a-linkknopf" data-loeschen="' + esc(d.datei) + '">🗑 ' + esc(T.loeschen) + '</button>') + '</li>';
        }).join('') + '</ul>';
      }
      $('#imp-liste').innerHTML = h;
      var w = $('#imp-wahl'), alt = w.value;
      w.innerHTML = DATEIEN.map(function (d) { return '<option value="' + esc(d.datei) + '">' + esc(DEMO ? T.demo : d.datei) + '</option>'; }).join('');
      if (alt && DATEIEN.some(function (d) { return d.datei === alt; })) w.value = alt;
      $('#imp-pruef').hidden = !DATEIEN.length; $('#imp-start').hidden = !DATEIEN.length && !L.letzter;
      var lz = '';
      if (AUFTRAG) lz += '<p class="a-hinweis">' + esc(f(T.unterbrochen, AUFTRAG.pos + 1, AUFTRAG.anzahl)) + '</p>';
      if (L.letzter && L.letzter.fertig) lz += '<p>' + esc(f(T.letzter, L.letzter.zeit, L.letzter.tage)) + ' <button type="button" class="a-knopf2 a-gefahr" id="imp-rueck">↺ ' + esc(T.rueck) + '</button></p>';
      $('#imp-letzter').innerHTML = lz;
      if (DATEIEN.length && (!ANALYSE || ANALYSE.datei !== w.value)) analyse();
    });
  }

  /* ---------- Hochladen ---------- */
  function hochladen(files) {
    if (!files || !files.length || DEMO) return;
    var fd = new FormData(); [].forEach.call(files, function (x) { fd.append('dateien[]', x); });
    $('#imp-hochstatus').textContent = T.laedt;
    fetch('admin.php?aktion=import_hochladen', { method: 'POST', credentials: 'same-origin', headers: { 'X-WS-Token': A.token }, body: fd })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var t = j.fehler ? T.fehler + ' ' + j.fehler : f(T.hoch_ok, (j.ok || []).length);
        if (j.fehler_liste && j.fehler_liste.length) t += ' · ' + j.fehler_liste.join(' · ');
        $('#imp-hochstatus').textContent = t; ANALYSE = null; liste();
      }).catch(function (e) { $('#imp-hochstatus').textContent = T.fehler + ' ' + e; });
  }
  $('#imp-datei').addEventListener('change', function () { hochladen(this.files); this.value = ''; });
  var ab = $('#imp-ablage');
  ['dragenter', 'dragover'].forEach(function (ev) { ab.addEventListener(ev, function (e) { e.preventDefault(); ab.classList.add('a-zieht'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { ab.addEventListener(ev, function (e) { e.preventDefault(); ab.classList.remove('a-zieht'); }); });
  ab.addEventListener('drop', function (e) { hochladen(e.dataTransfer.files); });

  /* ---------- Prüfen ---------- */
  function analyse(planAenderung) {
    var datei = $('#imp-wahl').value; if (!datei) return;
    if (!planAenderung) $('#imp-analyse').innerHTML = '<p class="a-klein">' + esc(T.pruefe) + '</p>';
    post('import_analyse', { datei: datei, plan: planAenderung || null }).then(function (a) {
      if (a.fehler) { $('#imp-analyse').innerHTML = '<p class="a-fehler">' + esc(a.fehler) + '</p>'; ANALYSE = null; return; }
      ANALYSE = a; zeichnen();
    });
  }
  function opt(liste, wert) { return Object.keys(liste).map(function (k) { return '<option value="' + esc(k) + '"' + (k === wert ? ' selected' : '') + '>' + esc(liste[k]) + '</option>'; }).join(''); }
  function zeichnen() {
    var a = ANALYSE, p = a.plan, F = a.felder, E = a.einheiten;
    var iv = a.intervall ? (a.intervall >= 60 ? Math.round(a.intervall / 60) + ' ' + T.min : a.intervall + ' s') : '–';
    var fm = { wswin: T.f_wswin, cumulus: T.f_cumulus, csv: T.f_csv }[p.format] || p.format;
    var h = '<dl class="a-fakten"><div><dt>' + esc(T.format) + '</dt><dd>' + esc(fm) + '</dd></div><div><dt>' + esc(T.zeitraum) + '</dt><dd>' + esc(a.von_text) + ' – ' + esc(a.bis_text) + '</dd></div>'
      + '<div><dt>' + esc(T.abstand) + '</dt><dd>' + esc(iv) + '</dd></div><div><dt>' + esc(T.zeilen) + '</dt><dd>' + Number(a.zeilen_schaetzung || 0).toLocaleString() + '</dd></div></dl>';
    h += '<div class="a-tabelle-rahmen"><table class="a-tabelle"><thead><tr><th>' + esc(T.spalte) + '</th><th>' + esc(T.einheit_datei) + '</th><th>' + esc(T.wird) + '</th><th>' + esc(T.einheit) + '</th></tr></thead><tbody>';
    p.spalten.forEach(function (s, k) {
      var ein = s.feld && E[s.feld] ? '<select data-ein="' + k + '">' + opt(E[s.feld], s.einheit) + '</select>' : '';
      h += '<tr' + (s.feld ? '' : ' class="a-leise"') + '><td>' + esc(s.name) + '</td><td>' + esc(s.einheit_text) + '</td><td><select data-feld="' + k + '">' + opt(F, s.feld || '') + '</select></td><td>' + ein + '</td></tr>';
    });
    h += '</tbody></table></div>';
    var RA = { auto: f(T.regen_auto, { intervall: T.r_intervall, tag: T.r_tag, gesamt: T.r_gesamt }[p.regen_erkannt] || '–'), intervall: T.r_intervall, tag: T.r_tag, gesamt: T.r_gesamt };
    h += '<div class="a-drei"><label class="a-feld"><span>' + esc(T.datum) + '</span><select id="imp-datumsart">' + opt({ dmy: T.tmj, mdy: T.mtj, ymd: T.jmt }, p.datumsart) + '</select></label>'
      + '<label class="a-feld"><span>' + esc(T.dezimal) + '</span><select id="imp-komma">' + opt({ '1': T.komma, '0': T.punkt }, p.komma ? '1' : '0') + '</select></label>'
      + '<label class="a-feld"><span>' + esc(T.regen) + '</span><select id="imp-regenart">' + opt(RA, p.regenart || 'auto') + '</select></label></div>';
    // Vorschau
    var NAMEN = { zeit_text: '', temp: F.temp, feuchte: F.feuchte, taupunkt: F.taupunkt, druck: F.druck, wind: F.wind, boe: F.boe, richtung: F.richtung, regen: F.regen, regenRate: F.regenRate, solar: F.solar, uv: F.uv, schnee: F.schnee };
    var EIN = { temp: '°C', taupunkt: '°C', feuchte: '%', druck: 'hPa', wind: 'km/h', boe: 'km/h', richtung: '°', regen: 'mm', regenRate: 'mm/h', solar: 'W/m²', uv: '', schnee: 'cm' };
    var spalten = ['zeit_text'].concat(Object.keys(NAMEN).filter(function (k) { return k !== 'zeit_text' && (a.beispiel || []).some(function (b) { return b[k] != null; }); }));
    h += '<h3>' + esc(T.vorschau) + '</h3><div class="a-tabelle-rahmen"><table class="a-tabelle a-klein"><thead><tr>' + spalten.map(function (k) { return '<th>' + esc(NAMEN[k]) + (EIN[k] ? ' <small>' + EIN[k] + '</small>' : '') + '</th>'; }).join('') + '</tr></thead><tbody>'
      + (a.beispiel || []).map(function (b) { return '<tr>' + spalten.map(function (k) { var v = b[k]; return '<td>' + (v == null ? '–' : esc(typeof v === 'number' ? (Math.round(v * 10) / 10).toLocaleString() : v)) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table></div>';
    h += '<p><button type="button" class="a-knopf2" id="imp-planspeichern"' + (DEMO ? ' disabled' : '') + '>💾 ' + esc(T.speichern) + '</button> <span id="imp-planstatus" class="a-klein" aria-live="polite">' + (a.gespeichert ? '✓ ' + esc(T.gespeichert) : '') + '</span></p>';
    $('#imp-analyse').innerHTML = h;
  }
  function planAusFormular() {
    var p = JSON.parse(JSON.stringify(ANALYSE.plan));
    document.querySelectorAll('[data-feld]').forEach(function (s) { var k = +s.getAttribute('data-feld'); if (p.spalten[k].feld !== s.value) { p.spalten[k].feld = s.value; p.spalten[k].einheit = ''; } });
    document.querySelectorAll('[data-ein]').forEach(function (s) { p.spalten[+s.getAttribute('data-ein')].einheit = s.value; });
    var d = $('#imp-datumsart'); if (d) p.datumsart = d.value; var k = $('#imp-komma'); if (k) p.komma = k.value === '1'; var r = $('#imp-regenart'); if (r) p.regenart = r.value;
    return p;
  }
  $('#imp-analyse').addEventListener('change', function (e) { if (e.target.matches('select')) { $('#imp-planstatus') && ($('#imp-planstatus').textContent = ''); analyse(planAusFormular()); } });
  $('#imp-analyse').addEventListener('click', function (e) {
    if (e.target.id !== 'imp-planspeichern') return;
    post('import_plan', { datei: $('#imp-wahl').value, plan: planAusFormular() }).then(function (j) { $('#imp-planstatus').textContent = j.ok ? '✓ ' + T.gespeichert : T.fehler + ' ' + (j.fehler || ''); });
  });
  $('#imp-wahl').addEventListener('change', function () { analyse(); });

  /* ---------- Löschen / Rückgängig ---------- */
  document.addEventListener('click', function (e) {
    var l = e.target.closest('[data-loeschen]');
    if (l) { if (!confirm(A.texte.wirklich || '?')) return; post('import_loeschen', { dateien: [l.getAttribute('data-loeschen')] }).then(function () { ANALYSE = null; liste(); }); return; }
    if (e.target.id === 'imp-rueck') { if (!confirm(T.wirklich_rueck)) return; post('import_rueckgaengig').then(function (j) { $('#imp-forttext').textContent = j.ok ? T.rueck_ok : T.fehler + ' ' + (j.fehler || ''); $('#imp-fort').hidden = false; liste(); }); }
  });

  /* ---------- Übernehmen ---------- */
  function lauf() {
    if (!LAUF) { $('#imp-forttext').textContent = T.gestoppt; ende(); liste(); return; }
    post('import_schritt').then(function (r) {
      if (r.fehler) { $('#imp-forttext').textContent = T.fehler + ' ' + r.fehler; ende(); return; }
      var s = r.stat || {};
      $('#imp-balken').style.width = (r.prozent || 0) + '%';
      if (r.fertig) {
        var d = function (t) { return t ? new Date(t * 1000).toLocaleDateString() : '–'; };
        $('#imp-forttext').textContent = f(T.fertig, Number(s.zeilen || 0).toLocaleString(), s.tage_neu || 0, d(s.von), d(s.bis), s.tage_uebersprungen || 0);
        $('#imp-balken').style.width = '100%'; ende(); liste(); return;
      }
      $('#imp-forttext').textContent = f(T.lauf, r.prozent || 0, r.datei || '', Number(s.zeilen || 0).toLocaleString(), s.tage_neu || 0);
      setTimeout(lauf, 150);
    }).catch(function (e) { $('#imp-forttext').textContent = T.fehler + ' ' + e + ' – ' + T.gestoppt; ende(); });
  }
  function ende() { LAUF = false; $('#imp-los').disabled = DEMO; $('#imp-stopp').hidden = true; }
  $('#imp-los').addEventListener('click', function () {
    if (LAUF || DEMO) return;
    LAUF = true; $('#imp-los').disabled = true; $('#imp-stopp').hidden = false; $('#imp-fort').hidden = false; $('#imp-balken').style.width = '0%'; $('#imp-forttext').textContent = T.start;
    if (AUFTRAG) { lauf(); return; }                                                  // unterbrochenen Import fortsetzen
    var mit = [].map.call(document.querySelectorAll('.imp-mit:checked'), function (c) { return c.value; });
    var was = (document.querySelector('input[name="imp-was"]:checked') || {}).value;
    post('import_start', { dateien: mit, raster: +$('#imp-raster').value, vorhandene: $('#imp-vorhanden').value, nur_tage: was === 'tage' })
      .then(function (j) { if (j.fehler) { $('#imp-forttext').textContent = T.fehler + ' ' + j.fehler; ende(); return; } AUFTRAG = null; lauf(); });
  });
  $('#imp-stopp').addEventListener('click', function () { LAUF = false; });
  window.addEventListener('beforeunload', function (e) { if (LAUF) { e.preventDefault(); e.returnValue = ''; } });

  liste();
})();
