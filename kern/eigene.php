<?php
/**
 * WWV · kern/eigene.php – eigene Sensoren (Bodentemperatur, Bodenfeuchte, Blattnässe, Feinstaub, CO₂, Blitze, 2. Temperatur …)
 *                         und Schneehöhe von Hand (Handmessungen, Saison-Grafik)
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Eigene Sensoren stehen in den Einstellungen unter «eigene» (je Station). Woher der Wert kommt:
 *   haupt  – aus den Daten, die die Station ohnehin liefert: Feldname (Ecowitt/WU-Push, JSON-Datei, Pfad mit Punkt) oder Feldnummer #n (realtime.txt, clientraw.txt, awekas.txt)
 *   url    – aus einer eigenen Datei oder Adresse (gleiche Regeln für Feld)
 *   hand   – von Hand im Admin eingetragen
 * Aufzeichnung: daten/verlauf/eigen-JJJJ-MM-TT.csv (zeit;e1=…;e2=…), Verlauf: verlauf.php?eigen=e1&stunden=24
 * Schneehöhe von Hand: daten/schnee.json (bei weiteren Stationen daten/stationen/<id>/schnee.json)
 */

/** Vorlagen: [Name, Einheit, Nachkommastellen, Feld, Umrechnung, Tageswert, Hinweis] */
function ws_eigen_vorlagen()
{
    $L = function ($de, $en, $fr) { return ['de' => $de, 'en' => $en, 'fr' => $fr]; };
    return [
        'frei' => [$L('Eigener Sensor', 'Own sensor', 'Capteur propre'), '', 1, '', '', 'mittel', ''],
        'bodentemp' => [$L('Bodentemperatur', 'Soil temperature', 'Température du sol'), '°C', 1, 'tf_ch1', 'f2c', 'mittel', 'Ecowitt WN34: tf_ch1 · WU: soiltempf'],
        'bodenfeuchte' => [$L('Bodenfeuchte', 'Soil moisture', 'Humidité du sol'), '%', 0, 'soilmoisture1', '', 'mittel', 'Ecowitt WH51: soilmoisture1 · WU: soilmoisture'],
        'blattnaesse' => [$L('Blattnässe', 'Leaf wetness', 'Humectation foliaire'), '%', 0, 'leafwetness_ch1', '', 'mittel', 'Ecowitt WN35: leafwetness_ch1 · WU: leafwetness'],
        'pm25' => [$L('Feinstaub PM2.5', 'Particulate matter PM2.5', 'Particules fines PM2.5'), 'µg/m³', 0, 'pm25_ch1', '', 'mittel', 'Ecowitt WH41/WH43: pm25_ch1 · WH45: pm25_co2'],
        'pm10' => [$L('Feinstaub PM10', 'Particulate matter PM10', 'Particules fines PM10'), 'µg/m³', 0, 'pm10_co2', '', 'mittel', 'Ecowitt WH45: pm10_co2'],
        'co2' => [$L('CO₂', 'CO₂', 'CO₂'), 'ppm', 0, 'co2', '', 'mittel', 'Ecowitt WH45: co2 · co2in'],
        'blitze' => [$L('Blitze heute', 'Lightning strikes today', 'Éclairs aujourd\'hui'), '', 0, 'lightning_num', '', 'max', 'Ecowitt WH57: lightning_num'],
        'blitzdist' => [$L('Distanz letzter Blitz', 'Distance of last strike', 'Distance du dernier éclair'), 'km', 0, 'lightning', '', 'min', 'Ecowitt WH57: lightning (km)'],
        'temp2' => [$L('Temperatur Kanal 1', 'Temperature channel 1', 'Température canal 1'), '°C', 1, 'temp1f', 'f2c', 'mittel', 'Ecowitt WH31: temp1f … temp8f'],
        'feuchte2' => [$L('Luftfeuchte Kanal 1', 'Humidity channel 1', 'Humidité canal 1'), '%', 0, 'humidity1', '', 'mittel', 'Ecowitt WH31: humidity1 … humidity8'],
        'wassertemp' => [$L('Wassertemperatur', 'Water temperature', 'Température de l\'eau'), '°C', 1, 'tf_ch2', 'f2c', 'mittel', 'Ecowitt WN34 (2. Fühler): tf_ch2'],
        'pegel' => [$L('Pegel', 'Water level', 'Niveau d\'eau'), 'cm', 0, '', '', 'mittel', ''],
    ];
}
/** Umrechnungen beim Einlesen (nur Einheiten, keine Korrektur der Messwerte) */
function ws_eigen_umrechnungen()
{
    return ['' => ws_s('keine', 'none', 'aucune'), 'f2c' => '°F → °C', 'in2mm' => 'in → mm', 'inhg2hpa' => 'inHg → hPa', 'mph2kmh' => 'mph → km/h', 'ms2kmh' => 'm/s → km/h', 'mi2km' => ws_s('Meilen → km', 'miles → km', 'miles → km')];
}
function ws_eigen_umrechnen($v, $u)
{
    if ($v === null) return null;
    switch ($u) { case 'f2c': return ($v - 32) * 5 / 9; case 'in2mm': return $v * 25.4; case 'inhg2hpa': return $v * 33.8639; case 'mph2kmh': return $v * 1.609344; case 'ms2kmh': return $v * 3.6; case 'mi2km': return $v * 1.609344; }
    return $v;
}
/** die eigenen Sensoren der aktuellen Station (gültige Einträge) */
function ws_eigene()
{
    $R = [];
    foreach ((array)ws_e('eigene') as $s) if (is_array($s) && preg_match('/^e\d{1,2}$/', (string)($s['id'] ?? ''))) $R[$s['id']] = $s;
    return $R;
}
function ws_eigen_name(array $s) { $n = ws_tx($s['name'] ?? ''); return $n !== '' ? $n : (string)$s['id']; }
/** welche Einheit wird bei «imperial» umgerechnet? (°C, mm, km/h, hPa, cm) */
function ws_eigen_umr_art(array $s) { return ['°C' => 't', 'mm' => 'r', 'km/h' => 'w', 'hPa' => 'p', 'cm' => 's'][(string)($s['einheit'] ?? '')] ?? ''; }
function ws_eigen_einheit(array $s) { $a = ws_eigen_umr_art($s); return $a !== '' && function_exists('ws_einh_text') ? ws_einh_text($a) : (string)($s['einheit'] ?? ''); }
function ws_eigen_fmt(array $s, $v)
{
    if ($v === null) return '–';
    $a = ws_eigen_umr_art($s); $st = max(0, min(3, (int)($s['st'] ?? 1)));
    if ($a !== '' && function_exists('ws_umr')) { $v = ws_umr($a, $v); if ($a === 'r' && ws_einheiten()['regen'] === 'in') $st = 2; }
    $l = ws_sprache(); $e = ws_eigen_einheit($s);
    return number_format((float)$v, $st, $l === 'en' ? '.' : ',', $l === 'en' ? ',' : "\u{2009}") . ($e !== '' ? ($e === '%' ? '' : "\u{202F}") . $e : '');
}

/* ---------- Werte lesen ---------- */
/** Wert an einer Stelle: Feldname/Pfad (Array oder JSON) oder Feldnummer #n (Textdatei) */
function ws_eigen_feld($roh, $feld)
{
    $feld = trim((string)$feld); if ($feld === '' || $roh === null) return null;
    if (is_string($roh)) {
        $t = trim($roh);
        if ($t !== '' && ($t[0] === '{' || $t[0] === '[')) { $J = json_decode($t, true); if (is_array($J)) $roh = $J; }
    }
    if (is_array($roh)) {
        if (array_key_exists($feld, $roh)) return ws_zahl(is_array($roh[$feld]) ? ($roh[$feld]['value'] ?? null) : $roh[$feld]);
        $X = $roh;
        foreach (explode('.', $feld) as $k) { if (is_array($X) && array_key_exists($k, $X)) $X = $X[$k]; elseif (is_array($X) && ctype_digit($k) && array_key_exists((int)$k, $X)) $X = $X[(int)$k]; else return null; }
        return is_array($X) ? ws_zahl($X['value'] ?? null) : ws_zahl($X);
    }
    if (!preg_match('/^#?(\d{1,3})$/', $feld, $m) || (int)$m[1] < 1) return null;
    return ws_zahl(ws_eigen_teile((string)$roh)[(int)$m[1] - 1] ?? null);
}
/** Textdatei in Felder zerlegen: mehrzeilig (awekas.txt) → Zeilen, sonst Leerzeichen/Strichpunkt */
function ws_eigen_teile($t)
{
    $t = trim(str_replace("\r", '', html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8')));
    $z = explode("\n", $t);
    return count(array_filter($z, 'strlen')) >= 5 ? array_map('trim', $z) : preg_split('/[\s;]+/', $t);
}
/** aktuelle Werte aller eigenen Sensoren [id => Wert] */
function ws_eigene_werte()
{
    $S = ws_eigene(); if (!$S) return [];
    $roh = $GLOBALS['ws_roh'][ws_station()] ?? null; $R = [];
    foreach ($S as $id => $s) {
        if (empty($s['an'])) continue;
        $q = (string)($s['quelle'] ?? 'haupt'); $v = null;
        if ($q === 'hand') $v = isset($s['wert']) && is_numeric($s['wert']) ? (float)$s['wert'] : null;
        elseif ($q === 'url') { $f = null; $z = 0; $b = trim((string)($s['url'] ?? '')) !== '' ? ws_datei_lesen((string)$s['url'], $f, $z) : null; $v = ws_eigen_feld($b, $s['feld'] ?? ''); }
        else $v = ws_eigen_feld($roh, $s['feld'] ?? '');
        if (WS_DEMO && $v === null && function_exists('ws_demo_eigen')) $v = ws_demo_eigen($s);
        $v = ws_eigen_umrechnen($v, (string)($s['umr'] ?? ''));
        $R[$id] = $v === null ? null : round($v, max(0, min(3, (int)($s['st'] ?? 1))) + 1);
    }
    return $R;
}
/** mit der Aufzeichnung (alle 5 Minuten) eine Zeile für die eigenen Sensoren */
function ws_eigen_aufzeichnen($z, array $werte)
{
    $t = []; foreach ($werte as $id => $v) if ($v !== null && preg_match('/^e\d{1,2}$/', (string)$id)) $t[] = $id . '=' . $v;
    if (!$t) return;
    @file_put_contents(ws_verlauf_dir() . '/eigen-' . date('Y-m-d', $z) . '.csv', $z . ';' . implode(';', $t) . "\n", FILE_APPEND | LOCK_EX);
}
/** Verlauf eines eigenen Sensors für verlauf.php?eigen=… */
function ws_eigen_verlauf($id, $stunden)
{
    $S = ws_eigene(); $s = $S[$id] ?? null; if (!$s) return ['spalten' => ['zeit', 'wert'], 'zeilen' => []];
    $bis = time(); $ab = $bis - $stunden * 3600; $Z = [];
    for ($d = strtotime(date('Y-m-d', $ab)); $d <= $bis; $d += 86400) {
        if (WS_DEMO && function_exists('ws_demo_eigen_tag')) { foreach (ws_demo_eigen_tag($s, $d) as $r) if ($r[0] >= $ab) $Z[] = $r; continue; }
        $f = ws_verlauf_dir() . '/eigen-' . date('Y-m-d', $d) . '.csv'; if (!is_file($f)) continue;
        foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
            $w = explode(';', $l); $t = (int)$w[0]; if ($t < $ab || $t > $bis) continue;
            foreach (array_slice($w, 1) as $p) { [$k, $v] = array_pad(explode('=', $p, 2), 2, null); if ($k === $id && is_numeric($v)) { $Z[] = [$t, (float)$v]; break; } }
        }
    }
    $agg = (string)($s['agg'] ?? 'mittel');
    if ($stunden > 62 * 24 && $Z) {   // lange Zeiträume: ein Wert pro Tag
        $T = []; foreach ($Z as $r) $T[date('Y-m-d', $r[0])][] = $r[1]; $Z = [];
        foreach ($T as $tag => $v) $Z[] = [strtotime($tag . ' 12:00'), round($agg === 'max' ? max($v) : ($agg === 'min' ? min($v) : ($agg === 'letzter' ? end($v) : array_sum($v) / count($v))), 2)];
    }
    return ['spalten' => ['zeit', 'wert'], 'zeilen' => $Z, 'name' => ws_eigen_name($s), 'einheit' => (string)($s['einheit'] ?? ''), 'agg' => $stunden > 62 * 24 ? $agg : null];
}

/* ---------- Schneehöhe von Hand ---------- */
function ws_schnee_datei() { return ws_station_dir() . '/schnee.json'; }
/** alle Handmessungen, nach Datum sortiert [['tag','zeit','hoehe','neu','notiz'], …] */
function ws_schnee_messungen()
{
    if (WS_DEMO && function_exists('ws_demo_schnee')) return ws_demo_schnee();
    $M = array_values(array_filter((array)(ws_json_lesen(ws_schnee_datei(), [])['messungen'] ?? []), function ($m) { return is_array($m) && preg_match('/^\d{4}-\d\d-\d\d$/', (string)($m['tag'] ?? '')); }));
    usort($M, function ($a, $b) { return strcmp($a['tag'] . ($a['zeit'] ?? ''), $b['tag'] . ($b['zeit'] ?? '')); });
    return $M;
}
/** neueste Handmessung als aktuelle Schneehöhe (höchstens 36 Stunden alt) → [cm, Zeit] oder null */
function ws_schnee_hand_aktuell()
{
    if (!ws_e('schnee.hand_aktuell')) return null;
    $M = ws_schnee_messungen(); if (!$M) return null; $m = end($M);
    $t = strtotime($m['tag'] . ' ' . (preg_match('/^\d\d:\d\d$/', (string)($m['zeit'] ?? '')) ? $m['zeit'] : '07:00'));
    return $t && time() - $t <= 36 * 3600 && is_numeric($m['hoehe'] ?? null) ? [(float)$m['hoehe'], $t] : null;
}
/** Winter, zu dem ein Tag gehört (Beginn im Juli): 2026-01-10 → 2025 */
function ws_schnee_saison($tag) { $t = strtotime($tag); $j = (int)date('Y', $t); return (int)date('n', $t) >= 7 ? $j : $j - 1; }

/* ---------- Blöcke ---------- */
function ws_bloecke_eigen()
{
    return [
        'eigensensor' => ['name' => 'Eigener Sensor (grosse Anzeige)', 'felder' => ['sensor' => ['text', 'Sensor (z. B. e1 – siehe Admin «Eigene Sensoren»)', 'e1']]],
        'schneemessungen' => ['name' => 'Schneehöhe: Handmessungen (Tabelle)', 'felder' => ['anzahl' => ['zahl', 'Höchstens so viele Messungen', 30, 5, 200]]],
    ];
}
/** grosse Anzeige eines eigenen Sensors */
function ws_block_eigensensor($b, $D)
{
    $id = (string)ws_bw($b, 'sensor'); $S = ws_eigene(); $s = $S[$id] ?? null; if (!$s || empty($s['an'])) return '';
    $o = ws_aktuell(); $v = $o['eigene'][$id] ?? null;
    return '<div class="ws-eigen-gross"><span class="ws-eigen-name">' . ws_h(ws_eigen_name($s)) . '</span><b data-ws="e:' . ws_h($id) . '"' . ws_eigen_attr($s) . '>' . ws_h(ws_eigen_fmt($s, $v)) . '</b>'
        . (($s['quelle'] ?? '') === 'hand' && !empty($s['wzeit']) ? '<small>' . ws_h(ws_s('Handmessung', 'Manual reading', 'Mesure manuelle') . ' ' . ws_datum((int)$s['wzeit'])) . '</small>' : '<small data-ws-stand>' . ws_stand_text($o) . '</small>') . '</div>';
}
/** Angaben für die Live-Werte (assets/wwv.js) */
function ws_eigen_attr(array $s) { $a = ws_eigen_umr_art($s); return ' data-ws-st="' . max(0, min(3, (int)($s['st'] ?? 1))) . '" data-ws-einh="' . ws_h((string)($s['einheit'] ?? '')) . '"' . ($a !== '' ? ' data-ws-umr="' . $a . '"' : ''); }
/** Tabelle der Handmessungen (neueste zuerst) */
function ws_block_schneemessungen($b, $D)
{
    $M = array_reverse(ws_schnee_messungen()); if (!$M) return ws_admin_eingeloggt_still() ? '<p class="ws-leer">' . ws_s('Noch keine Handmessung – im Admin unter «Schneehöhe» eintragen.', 'No manual reading yet – enter one in the admin under «Snow depth».', 'Pas encore de mesure manuelle – à saisir dans l\'admin sous « Hauteur de neige ».') . '</p>' : '';
    $M = array_slice($M, 0, (int)ws_bw($b, 'anzahl')); $e = ws_einh_text('s'); $st = ws_einheiten()['regen'] === 'in' ? 1 : 0;
    $h = '<div class="ws-tabelle-rahmen"><table class="ws-tabelle"><thead><tr><th>' . ws_s('Datum', 'Date', 'Date') . '</th><th>' . ws_s('Schneehöhe', 'Snow depth', 'Hauteur de neige') . '</th><th>' . ws_s('Neuschnee', 'New snow', 'Neige fraîche') . '</th><th>' . ws_s('Bemerkung', 'Note', 'Remarque') . '</th></tr></thead><tbody>';
    foreach ($M as $m) $h .= '<tr><th>' . ws_h(ws_datum(strtotime($m['tag']), false) . (($m['zeit'] ?? '') !== '' ? ' ' . $m['zeit'] : '')) . '</th><td><b>' . ws_n(ws_umr('s', $m['hoehe'] ?? null), $st) . ' ' . $e . '</b></td><td>'
        . (isset($m['neu']) && $m['neu'] !== null && $m['neu'] !== '' ? ws_n(ws_umr('s', $m['neu']), $st) . ' ' . $e : '–') . '</td><td>' . ws_h((string)($m['notiz'] ?? '')) . '</td></tr>';
    return $h . '</tbody></table></div>';
}

/* ---------- Admin: eigene Sensoren ---------- */
/** verfügbare Felder der aktuellen Datenquelle (Hilfe beim Eintragen) */
function ws_eigen_felder_hilfe()
{
    ws_aktuell(true); $roh = $GLOBALS['ws_roh'][ws_station()] ?? null; $L = [];
    if (is_string($roh) && ($t = trim($roh)) !== '' && ($t[0] === '{' || $t[0] === '[')) $roh = json_decode($t, true);
    if (is_array($roh)) {
        $flach = function ($A, $p) use (&$flach, &$L) { foreach ($A as $k => $v) { if (count($L) >= 120) return; $n = $p === '' ? (string)$k : $p . '.' . $k; if (is_array($v)) { if (array_key_exists('value', $v) && !is_array($v['value'])) $L[$n] = (string)$v['value']; else $flach($v, $n); } elseif (is_scalar($v)) $L[$n] = (string)$v; } };
        $flach($roh, '');
    } elseif (is_string($roh)) foreach (array_slice(ws_eigen_teile($roh), 0, 120) as $i => $v) $L['#' . ($i + 1)] = (string)$v;
    return $L;
}
function ws_bereich_eigene()
{
    $S = ws_eigene(); $V = ws_eigen_vorlagen(); $o = ws_aktuell();
    echo '<section class="a-karte"><h2>🧪 ' . ws_s('Eigene Sensoren', 'Own sensors', 'Capteurs propres') . '</h2><p>'
        . ws_s('Zeigen Sie weitere Messwerte Ihrer Station: Bodentemperatur, Bodenfeuchte, Blattnässe, Feinstaub, CO₂, Blitze, zusätzliche Temperaturfühler – oder etwas ganz Eigenes, auch von Hand eingetragen. Jeder Sensor erscheint bei den aktuellen Werten, wird alle 5 Minuten aufgezeichnet und kann als Diagramm gezeigt werden (Seiten & Menü → Block «Diagramm» → Messgrösse).',
            'Show further readings of your station: soil temperature, soil moisture, leaf wetness, particulate matter, CO₂, lightning, extra temperature probes – or something entirely your own, also entered by hand. Each sensor appears with the current values, is recorded every 5 minutes and can be shown as a chart (Pages & menu → block «Chart» → reading).',
            'Affichez d\'autres mesures de votre station : température et humidité du sol, humectation foliaire, particules fines, CO₂, éclairs, sondes supplémentaires – ou quelque chose de tout à fait propre, aussi saisi à la main. Chaque capteur apparaît avec les valeurs actuelles, est enregistré toutes les 5 minutes et peut être affiché en graphique.') . '</p>';
    $F = ws_eigen_felder_hilfe();
    if ($F) { echo '<details><summary>' . ws_s('Welche Felder liefert Ihre Datenquelle gerade? (anklicken)', 'Which fields does your data source deliver right now? (click)', 'Quels champs votre source fournit-elle ? (cliquer)') . '</summary><div class="a-tabelle-rahmen"><table class="a-tabelle"><tbody>';
        foreach ($F as $k => $v) echo '<tr><td><code>' . ws_h($k) . '</code></td><td>' . ws_h(mb_substr($v, 0, 60)) . '</td></tr>';
        echo '</tbody></table></div><p class="a-klein">' . ws_s('Den Namen links (z. B. <code>tf_ch1</code> oder <code>#14</code>) unten bei «Feld» eintragen.', 'Enter the name on the left (e.g. <code>tf_ch1</code> or <code>#14</code>) under «Field» below.', 'Saisissez le nom de gauche (p. ex. <code>tf_ch1</code> ou <code>#14</code>) sous « Champ ».') . '</p></details>'; }
    else echo '<p class="a-klein">' . ws_s('Ihre Datenquelle zeigt hier keine einzelnen Felder (z. B. bei Abholung beim Hersteller). Dann «aus eigener Datei oder Adresse» wählen oder den Wert von Hand eintragen.', 'Your data source shows no single fields here (e.g. when fetching from the manufacturer). Then choose «from own file or address» or enter the value by hand.', 'Votre source ne montre pas de champs (p. ex. récupération chez le fabricant). Choisissez alors « fichier ou adresse propre » ou saisissez la valeur à la main.') . '</p>';
    echo '</section>';
    if ($S) {
        echo ws_formular_anfang('eigene');
        $Q = ['haupt' => ws_s('aus den Daten der Station', 'from the station data', 'des données de la station'), 'url' => ws_s('aus eigener Datei oder Adresse', 'from own file or address', 'd\'un fichier ou d\'une adresse propre'), 'hand' => ws_s('von Hand eintragen', 'enter by hand', 'saisir à la main')];
        $A = ['mittel' => ws_s('Mittelwert', 'mean', 'moyenne'), 'max' => ws_s('Höchstwert', 'maximum', 'maximum'), 'min' => ws_s('Tiefstwert', 'minimum', 'minimum'), 'letzter' => ws_s('letzter Wert', 'last value', 'dernière valeur')];
        foreach ($S as $id => $s) {
            $n = function ($k) use ($id) { return "e[$id][$k]"; }; $v = $o['eigene'][$id] ?? null;
            echo '<section class="a-karte"><h2>' . ws_h(ws_eigen_name($s)) . ' <small class="a-klein">(' . ws_h($id) . ')</small></h2>'
                . '<p class="' . ($v !== null ? 'a-gut' : 'a-warn') . '">' . ($v !== null ? '✓ ' . ws_s('liefert gerade', 'currently delivers', 'fournit') . ' ' . ws_h(ws_eigen_fmt($s, $v)) : '– ' . ws_s('kein Wert', 'no value', 'pas de valeur')) . '</p>'
                . ws_f_schalter($n('an'), ws_s('Sensor eingeschaltet', 'Sensor switched on', 'Capteur activé'), !empty($s['an']))
                . ws_f_ml($n('name'), ws_s('Name', 'Name', 'Nom'), $s['name'] ?? [])
                . '<div class="a-zwei">' . ws_f_text($n('einheit'), ws_s('Einheit (z. B. °C, %, µg/m³, ppm)', 'Unit (e.g. °C, %, µg/m³, ppm)', 'Unité (p. ex. °C, %, µg/m³, ppm)'), $s['einheit'] ?? '', 'maxlength="12"')
                . ws_f_wahl($n('st'), ws_s('Nachkommastellen', 'Decimals', 'Décimales'), ['0' => '0', '1' => '1', '2' => '2', '3' => '3'], (string)($s['st'] ?? 1))
                . ws_f_wahl($n('quelle'), ws_s('Woher kommt der Wert?', 'Where does the value come from?', 'D\'où vient la valeur ?'), $Q, $s['quelle'] ?? 'haupt')
                . ws_f_text($n('feld'), ws_s('Feld (Name, Pfad mit Punkt oder #Nummer)', 'Field (name, path with dot or #number)', 'Champ (nom, chemin avec point ou #numéro)'), $s['feld'] ?? '', 'maxlength="80"', ws_h((string)($s['hinweis'] ?? '')))
                . ws_f_text($n('url'), ws_s('Eigene Datei oder Adresse (nur bei «aus eigener Datei»)', 'Own file or address (only with «own file»)', 'Fichier ou adresse propre (seulement avec « fichier propre »)'), $s['url'] ?? '', 'maxlength="300" placeholder="https://… oder boden.txt"')
                . ws_f_wahl($n('umr'), ws_s('Einheit umrechnen beim Einlesen', 'Convert unit when reading', 'Convertir l\'unité à la lecture'), ws_eigen_umrechnungen(), $s['umr'] ?? '')
                . ws_f_wahl($n('agg'), ws_s('Tageswert für lange Diagramme', 'Daily value for long charts', 'Valeur journalière (longs graphiques)'), $A, $s['agg'] ?? 'mittel')
                . ws_f_text($n('wert'), ws_s('Wert von Hand (nur bei «von Hand»)', 'Value by hand (only with «by hand»)', 'Valeur à la main (seulement « à la main »)'), isset($s['wert']) ? (string)$s['wert'] : '', 'inputmode="decimal" maxlength="20"', !empty($s['wzeit']) ? ws_h(ws_s('eingetragen', 'entered', 'saisie') . ' ' . ws_datum((int)$s['wzeit'])) : '')
                . '</div>' . ws_f_schalter($n('anzeigen'), ws_s('Bei «Aktuelle Werte» zeigen', 'Show with «Current values»', 'Afficher dans « Valeurs actuelles »'), !isset($s['anzeigen']) || !empty($s['anzeigen']))
                . ws_f_schalter($n('weg'), '🗑 ' . ws_s('Diesen Sensor entfernen (aufgezeichnete Werte bleiben)', 'Remove this sensor (recorded values stay)', 'Supprimer ce capteur (les valeurs enregistrées restent)'), false) . '</section>';
        }
        echo ws_speichern_knopf() . '</form>';
    }
    $vo = []; foreach ($V as $k => $x) $vo[$k] = ws_tx($x[0]) . ($x[1] !== '' ? ' (' . $x[1] . ')' : '');
    echo ws_formular_anfang('eigene_neu') . '<section class="a-karte"><h2>➕ ' . ws_s('Sensor hinzufügen', 'Add sensor', 'Ajouter un capteur') . '</h2>'
        . ws_f_wahl('vorlage', ws_s('Vorlage', 'Template', 'Modèle'), $vo, 'bodentemp', ws_s('Die Vorlage füllt Name, Einheit und ein übliches Feld aus – alles lässt sich danach ändern.', 'The template fills in name, unit and a common field – everything can be changed afterwards.', 'Le modèle remplit nom, unité et un champ courant – tout reste modifiable.'))
        . (count($S) >= 20 ? '<p class="a-warn">' . ws_s('Höchstens 20 eigene Sensoren.', 'At most 20 own sensors.', 'Au maximum 20 capteurs.') . '</p>' : ws_speichern_knopf(ws_s('Hinzufügen', 'Add', 'Ajouter'))) . '</section></form>';
}
function ws_speichern_eigene_neu()
{
    $V = ws_eigen_vorlagen(); $k = (string)($_POST['vorlage'] ?? 'frei'); $x = $V[$k] ?? $V['frei'];
    $ok = ws_einstellungen_setzen(function ($E) use ($x, $k) {
        $L = array_values(array_filter((array)($E['eigene'] ?? []), 'is_array')); if (count($L) >= 20) return $E;
        $n = 1; $ids = array_column($L, 'id'); while (in_array('e' . $n, $ids, true)) $n++;
        $L[] = ['id' => 'e' . $n, 'an' => 1, 'name' => $x[0], 'einheit' => $x[1], 'st' => $x[2], 'quelle' => 'haupt', 'feld' => $x[3], 'url' => '', 'umr' => $x[4], 'agg' => $x[5], 'hinweis' => $x[6], 'anzeigen' => 1, 'vorlage' => $k];
        $E['eigene'] = $L; return $E;
    });
    return $ok ? ws_ok() : ws_nichtok();
}
function ws_speichern_eigene()
{
    $P = (array)($_POST['e'] ?? []);
    $ok = ws_einstellungen_setzen(function ($E) use ($P) {
        $L = [];
        foreach (array_values(array_filter((array)($E['eigene'] ?? []), 'is_array')) as $s) {
            $id = (string)($s['id'] ?? ''); $p = (array)($P[$id] ?? null); if (!$p) { $L[] = $s; continue; }
            if (!empty($p['weg'])) continue;
            $s['an'] = !empty($p['an']) ? 1 : 0; $s['anzeigen'] = !empty($p['anzeigen']) ? 1 : 0;
            $s['name'] = ws_post_ml_wert((array)($p['name'] ?? []));
            $s['einheit'] = mb_substr(trim(strip_tags((string)($p['einheit'] ?? ''))), 0, 12);
            $s['st'] = max(0, min(3, (int)($p['st'] ?? 1)));
            $s['quelle'] = in_array($p['quelle'] ?? '', ['haupt', 'url', 'hand'], true) ? $p['quelle'] : 'haupt';
            $s['feld'] = preg_replace('/[^A-Za-z0-9_.#\-\[\]]/', '', mb_substr((string)($p['feld'] ?? ''), 0, 80));
            $u = trim((string)($p['url'] ?? '')); $s['url'] = (preg_match('#^https?://[^\s<>"]+$#i', $u) || (preg_match('#^[A-Za-z0-9_./\-]+$#', $u) && strpos($u, '..') === false)) ? mb_substr($u, 0, 300) : '';
            $s['umr'] = array_key_exists((string)($p['umr'] ?? ''), ws_eigen_umrechnungen()) ? (string)$p['umr'] : '';
            $s['agg'] = in_array($p['agg'] ?? '', ['mittel', 'max', 'min', 'letzter'], true) ? $p['agg'] : 'mittel';
            $w = str_replace(',', '.', trim((string)($p['wert'] ?? '')));
            if ($w === '') unset($s['wert'], $s['wzeit']); elseif (is_numeric($w) && (string)($s['wert'] ?? '') !== (string)(float)$w) { $s['wert'] = (float)$w; $s['wzeit'] = time(); }
            $L[] = $s;
        }
        $E['eigene'] = $L; return $E;
    });
    return $ok ? ws_ok() : ws_nichtok();
}
/** mehrsprachiger Wert aus einem Teil-Array (wie ws_post_ml) */
function ws_post_ml_wert(array $x) { $R = []; foreach (array_keys(WS_SPRACHEN) as $l) $R[$l] = mb_substr(trim(strip_tags((string)($x[$l] ?? ''))), 0, 80); return $R; }

/* ---------- Admin: Schneehöhe ---------- */
function ws_bereich_schnee()
{
    $M = ws_schnee_messungen(); $E = (array)ws_e('schnee');
    echo '<section class="a-karte"><h2>❄️ ' . ws_s('Schneehöhe von Hand messen', 'Measure snow depth by hand', 'Mesurer la hauteur de neige à la main') . '</h2><p>'
        . ws_s('Messen Sie die Schneehöhe mit dem Messstab (am besten täglich zur gleichen Zeit, z. B. 7 Uhr) und tragen Sie sie hier ein. Daraus entsteht die Grafik «Schneehöhe pro Winter» – zusammen mit den Werten eines Schneesensors, falls Sie einen haben. Bei gleichem Datum gilt die Handmessung.',
            'Measure the snow depth with a snow stake (ideally daily at the same time, e.g. 7 am) and enter it here. This produces the chart «Snow depth per winter» – together with a snow sensor\'s values if you have one. On the same date the manual reading counts.',
            'Mesurez la hauteur de neige avec une perche (idéalement chaque jour à la même heure, p. ex. 7 h) et saisissez-la ici. Cela donne le graphique « Hauteur de neige par hiver » – avec les valeurs d\'un capteur si vous en avez un. À date égale, la mesure manuelle prévaut.') . '</p>'
        . ws_formular_anfang('schnee_neu') . '<div class="a-zwei">'
        . ws_f_text('tag', ws_s('Datum', 'Date', 'Date'), date('Y-m-d'), 'type="date" required max="' . date('Y-m-d') . '"')
        . ws_f_text('zeit', ws_s('Uhrzeit', 'Time', 'Heure'), '07:00', 'type="time"')
        . ws_f_text('hoehe', ws_s('Schneehöhe in cm (0 = kein Schnee)', 'Snow depth in cm (0 = no snow)', 'Hauteur de neige en cm (0 = pas de neige)'), '', 'type="number" min="0" max="1500" step="1" required inputmode="numeric"')
        . ws_f_text('neu', ws_s('Neuschnee in cm seit gestern (freiwillig)', 'New snow in cm since yesterday (optional)', 'Neige fraîche en cm depuis hier (facultatif)'), '', 'type="number" min="0" max="500" step="1" inputmode="numeric"')
        . '</div>' . ws_f_text('notiz', ws_s('Bemerkung (freiwillig, z. B. «nass», «Verwehungen»)', 'Note (optional, e.g. «wet», «drifts»)', 'Remarque (facultatif, p. ex. « mouillée », « congères »)'), '', 'maxlength="80"')
        . ws_speichern_knopf(ws_s('Messung eintragen', 'Add reading', 'Enregistrer la mesure')) . '</form></section>';
    if ($M) {
        echo '<section class="a-karte"><h2>' . ws_s('Eingetragene Messungen', 'Entered readings', 'Mesures saisies') . ' (' . count($M) . ')</h2><div class="a-tabelle-rahmen"><table class="a-tabelle"><thead><tr><th>' . ws_s('Datum', 'Date', 'Date') . '</th><th>cm</th><th>' . ws_s('Neuschnee', 'New snow', 'Neige fraîche') . '</th><th>' . ws_s('Bemerkung', 'Note', 'Remarque') . '</th><th></th></tr></thead><tbody>';
        foreach (array_slice(array_reverse($M), 0, 200) as $m) echo '<tr><td>' . ws_h(ws_datum(strtotime($m['tag']), false) . ' ' . ($m['zeit'] ?? '')) . '</td><td><b>' . ws_h((string)($m['hoehe'] ?? '')) . '</b></td><td>' . ws_h((string)($m['neu'] ?? '')) . '</td><td>' . ws_h((string)($m['notiz'] ?? '')) . '</td><td>'
            . ws_formular_anfang('schnee_weg') . '<input type="hidden" name="tag" value="' . ws_h($m['tag']) . '"><input type="hidden" name="zeit" value="' . ws_h((string)($m['zeit'] ?? '')) . '"><button class="a-knopf2 a-gefahr" data-bestaetigen title="' . ws_h(ws_s('löschen', 'delete', 'supprimer')) . '">🗑</button></form></td></tr>';
        echo '</tbody></table></div></section>';
    }
    echo ws_formular_anfang('schnee') . '<section class="a-karte"><h2>' . ws_s('Anzeige', 'Display', 'Affichage') . '</h2>'
        . ws_f_schalter('hand_aktuell', ws_s('Neueste Handmessung als aktuelle Schneehöhe zeigen (bis 36 Stunden alt, wenn der Sensor nichts liefert)', 'Show the newest manual reading as current snow depth (up to 36 hours old, if the sensor delivers nothing)', 'Afficher la dernière mesure manuelle comme hauteur actuelle (jusqu\'à 36 heures, si le capteur ne fournit rien)'), !empty($E['hand_aktuell']))
        . '<div class="a-zwei">' . ws_f_wahl('von', ws_s('Grafik ab Monat', 'Chart from month', 'Graphique à partir du mois'), [9 => ws_monatsname(9), 10 => ws_monatsname(10), 11 => ws_monatsname(11), 12 => ws_monatsname(12)], (string)($E['von'] ?? 10))
        . ws_f_wahl('bis', ws_s('bis Monat', 'to month', 'jusqu\'au mois'), [3 => ws_monatsname(3), 4 => ws_monatsname(4), 5 => ws_monatsname(5), 6 => ws_monatsname(6)], (string)($E['bis'] ?? 5)) . '</div>'
        . ws_speichern_knopf() . '</section></form>';
    $da = (bool)ws_seite_finden('schnee');
    echo '<section class="a-karte"><h2>' . ws_s('Seite «Schnee»', 'Page «Snow»', 'Page « Neige »') . '</h2><p>' . ($da ? ws_s('Die Seite «Schnee» gibt es schon. Ändern unter «Seiten & Menü».', 'The page «Snow» already exists. Change it under «Pages & menu».', 'La page « Neige » existe déjà. À modifier sous « Pages et menu ».') . ' <a href="' . ws_h(ws_link('schnee')) . '" target="_blank" rel="noopener">' . ws_s('ansehen', 'view', 'voir') . ' ↗</a>'
        : ws_s('Mit einem Klick eine Seite mit der Saison-Grafik und der Tabelle der Handmessungen anlegen (Menü unter «Statistik»).', 'Create a page with the season chart and the table of manual readings in one click (menu under «Statistics»).', 'Créer en un clic une page avec le graphique de saison et le tableau des mesures (menu sous « Statistique »).')) . '</p>'
        . ($da ? '' : ws_formular_anfang('schnee_seite') . ws_speichern_knopf('❄️ ' . ws_s('Seite «Schnee» anlegen', 'Create page «Snow»', 'Créer la page « Neige »')) . '</form>') . '</section>';
}
function ws_speichern_schnee_neu()
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    $tag = (string)($_POST['tag'] ?? ''); $zeit = (string)($_POST['zeit'] ?? '');
    if (!preg_match('/^\d{4}-\d\d-\d\d$/', $tag) || $tag > date('Y-m-d') || !strtotime($tag)) return [false, ws_s('Bitte ein gültiges Datum wählen.', 'Please choose a valid date.', 'Veuillez choisir une date valide.')];
    if (!preg_match('/^\d\d:\d\d$/', $zeit)) $zeit = '';
    $h = str_replace(',', '.', trim((string)($_POST['hoehe'] ?? ''))); if (!is_numeric($h) || $h < 0 || $h > 1500) return [false, ws_s('Bitte die Schneehöhe in cm eintragen (0 bis 1500).', 'Please enter the snow depth in cm (0 to 1500).', 'Veuillez saisir la hauteur en cm (0 à 1500).')];
    $n = str_replace(',', '.', trim((string)($_POST['neu'] ?? ''))); $n = is_numeric($n) && $n >= 0 && $n <= 500 ? round((float)$n, 1) : null;
    $J = ws_json_lesen(ws_schnee_datei(), []); $L = array_values(array_filter((array)($J['messungen'] ?? []), function ($m) use ($tag, $zeit) { return !(($m['tag'] ?? '') === $tag && (string)($m['zeit'] ?? '') === $zeit); }));
    $L[] = ['tag' => $tag, 'zeit' => $zeit, 'hoehe' => round((float)$h, 1), 'neu' => $n, 'notiz' => mb_substr(trim(strip_tags((string)($_POST['notiz'] ?? ''))), 0, 80)];
    if (count($L) > 5000) $L = array_slice($L, -5000);
    $J['messungen'] = $L;
    return ws_json_schreiben(ws_schnee_datei(), $J) ? ws_ok(ws_s('Messung gespeichert.', 'Reading saved.', 'Mesure enregistrée.')) : ws_nichtok();
}
function ws_speichern_schnee_weg()
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    $tag = (string)($_POST['tag'] ?? ''); $zeit = (string)($_POST['zeit'] ?? '');
    $J = ws_json_lesen(ws_schnee_datei(), []);
    $J['messungen'] = array_values(array_filter((array)($J['messungen'] ?? []), function ($m) use ($tag, $zeit) { return !(($m['tag'] ?? '') === $tag && (string)($m['zeit'] ?? '') === $zeit); }));
    return ws_json_schreiben(ws_schnee_datei(), $J) ? ws_ok(ws_s('Messung gelöscht.', 'Reading deleted.', 'Mesure supprimée.')) : ws_nichtok();
}
function ws_speichern_schnee()
{
    $ok = ws_einstellungen_setzen(function ($E) {
        $E['schnee'] = ['hand_aktuell' => !empty($_POST['hand_aktuell']) ? 1 : 0, 'von' => max(9, min(12, (int)($_POST['von'] ?? 10))), 'bis' => max(3, min(6, (int)($_POST['bis'] ?? 5)))];
        return $E;
    });
    return $ok ? ws_ok() : ws_nichtok();
}
function ws_speichern_schnee_seite()
{
    if (ws_seite_finden('schnee')) return ws_ok();
    $T = function ($de, $en, $fr) { return ['de' => $de, 'en' => $en, 'fr' => $fr]; };
    $D = ws_doc('seiten'); $hatStat = (bool)ws_seite_finden('statistik');
    $D['seiten'][] = ['id' => 'schnee', 'titel' => $T('Schnee', 'Snow', 'Neige'), 'menue' => 1, 'eltern' => $hatStat ? 'statistik' : '', 'bloecke' => [
        ['typ' => 'schneesaison', 'titel' => $T('Schneehöhe pro Winter', 'Snow depth per winter', 'Hauteur de neige par hiver'), 'saisons' => 4],
        ['typ' => 'schneemessungen', 'titel' => $T('Handmessungen', 'Manual readings', 'Mesures manuelles'), 'anzahl' => 30],
    ]];
    return ws_doc_speichern('seiten', $D) ? ws_ok(ws_s('Seite «Schnee» angelegt.', 'Page «Snow» created.', 'Page « Neige » créée.')) : ws_nichtok();
}
