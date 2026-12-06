<?php
/**
 * WWV · api.php – Beschreibung der Daten-Schnittstelle für Entwickler (welche Adressen, welche Felder, welche Einheiten)
 * © 2026 Manuel Marmillod · https://marmillod.email
 * Zeigt nur, was im Admin unter «Datenfreigabe» freigegeben ist. Beispiele sind echte Antworten dieser Station.
 */
require __DIR__ . '/kern/start.php';
require WS_KERN . '/seite.php';
require WS_KERN . '/freigabe.php';
ws_station_aus_anfrage();
header('Content-Type: text/html; charset=utf-8'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: public, max-age=600');

$F = (array)ws_e('freigabe'); $offen = ws_freigabe_offen(); $json = $offen && !empty($F['json']); $csv = $offen && !empty($F['csv']); $cors = $json && !empty($F['cors']);
$L = ws_lizenzen(); $lz = $L[$F['lizenz'] ?? 'cc-by-4.0'] ?? $L['cc-by-4.0']; $lname = is_array($lz['name']) ? ws_tx($lz['name']) : $lz['name'];
$basis = ws_karte_basis();
if (!preg_match('#^https?://#', (string)$basis)) $basis = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) . rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/';
$h = 'ws_h';
$S = ws_stationen(); $mehr = count($S) > 1;
$o = ws_aktuell();
$bsp = $o; foreach ($bsp as $k => $v) if (is_float($v)) $bsp[$k] = round($v, 2);
$feld = [
    'station' => ['', ws_s('Name der Station', 'station name', 'nom de la station')], 'ort' => ['', ws_s('Ort', 'place', 'lieu')], 'hoehe' => ['m', ws_s('Höhe über Meer', 'altitude above sea level', 'altitude')],
    'quelle' => ['', ws_s('Datenquelle (Wettersoftware)', 'data source (weather software)', 'source des données')], 'zeit' => ['s', ws_s('Zeit der Messung – Unix-Zeit (Sekunden seit 1970, UTC)', 'time of the reading – Unix time (seconds since 1970, UTC)', 'heure de la mesure – temps Unix (secondes depuis 1970, UTC)')],
    'temp' => ['°C', ws_s('Lufttemperatur', 'air temperature', 'température de l\'air')], 'feuchte' => ['%', ws_s('relative Luftfeuchte', 'relative humidity', 'humidité relative')], 'taupunkt' => ['°C', ws_s('Taupunkt', 'dew point', 'point de rosée')],
    'druck' => ['hPa', ws_s('Luftdruck (auf Meereshöhe)', 'air pressure (sea level)', 'pression (niveau de la mer)')], 'wind' => ['km/h', ws_s('Windgeschwindigkeit (Mittel)', 'wind speed (average)', 'vitesse du vent (moyenne)')], 'boe' => ['km/h', ws_s('Böe', 'gust', 'rafale')],
    'richtung' => ['°', ws_s('Windrichtung (0 = Nord, 90 = Ost)', 'wind direction (0 = north, 90 = east)', 'direction du vent (0 = nord, 90 = est)')], 'regenHeute' => ['mm', ws_s('Regen seit Mitternacht', 'rain since midnight', 'pluie depuis minuit')],
    'regenRate' => ['mm/h', ws_s('Regenrate', 'rain rate', 'intensité de pluie')], 'solar' => ['W/m²', ws_s('Sonnenstrahlung', 'solar radiation', 'rayonnement solaire')], 'uv' => ['', ws_s('UV-Index', 'UV index', 'indice UV')],
    'tempMax' => ['°C', ws_s('Höchstwert heute', 'today\'s maximum', 'maximum du jour')], 'tempMin' => ['°C', ws_s('Tiefstwert heute', 'today\'s minimum', 'minimum du jour')], 'druckTendenz' => ['hPa', ws_s('Druckänderung (3 Std.)', 'pressure change (3 h)', 'tendance de pression (3 h)')],
    'schnee' => ['cm', ws_s('Schneehöhe', 'snow depth', 'hauteur de neige')], 'tempInnen' => ['°C', ws_s('Innentemperatur', 'indoor temperature', 'température intérieure')], 'feuchteInnen' => ['%', ws_s('Innenfeuchte', 'indoor humidity', 'humidité intérieure')],
    'veraltet' => ['', ws_s('true = die letzte Messung ist zu alt (Station sendet nicht)', 'true = the last reading is too old (station not sending)', 'true = la dernière mesure est trop ancienne')],
    'schneeHand' => ['s', ws_s('nur wenn die Schneehöhe von Hand gemessen wurde: Zeit der Messung (Unix-Zeit)', 'only if the snow depth was measured by hand: time of the reading (Unix time)', 'seulement si la neige a été mesurée à la main : heure de la mesure')],
    'eigene' => ['', ws_s('eigene Sensoren als Objekt {"e1": Wert, …} – Namen und Einheiten siehe unten', 'own sensors as object {"e1": value, …} – names and units see below', 'capteurs propres en objet {"e1": valeur, …} – noms et unités ci-dessous')],
];
$tag = ['tag' => ws_s('Datum JJJJ-MM-TT', 'date YYYY-MM-DD', 'date AAAA-MM-JJ'), 'tmax' => 'Temp. max °C', 'tmin' => 'Temp. min °C', 'tmit' => ws_s('Temp. Mittel °C', 'temp. mean °C', 'temp. moyenne °C'), 'fmit' => ws_s('Feuchte Mittel %', 'humidity mean %', 'humidité moyenne %'),
    'pmax' => ws_s('Druck max hPa', 'pressure max hPa', 'pression max hPa'), 'pmin' => ws_s('Druck min hPa', 'pressure min hPa', 'pression min hPa'), 'wmax' => ws_s('Wind max km/h', 'wind max km/h', 'vent max km/h'), 'bmax' => ws_s('Böe max km/h', 'gust max km/h', 'rafale max km/h'),
    'regen' => ws_s('Regen mm', 'rain mm', 'pluie mm'), 'smax' => ws_s('Sonne max W/m²', 'solar max W/m²', 'soleil max W/m²'), 'uvmax' => 'UV max', 'schnee' => ws_s('Schnee cm', 'snow cm', 'neige cm'), 'n' => ws_s('Anzahl Messungen', 'number of readings', 'nombre de mesures')];
$code = function ($t) { return '<pre><code>' . ws_h($t) . '</code></pre>'; };
$url = function ($p) use ($basis) { return '<a href="' . ws_h($p) . '"><code>' . ws_h($basis . $p) . '</code></a>'; };
?><!doctype html>
<html lang="<?= ws_sprache() ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>API – <?= ws_h(ws_titel()) ?></title><meta name="robots" content="noindex">
<style>
:root{--g:#f6f7f9;--f:#fff;--t:#1f2937;--l:#5b6472;--r:#e3e6ea;--a:#2563eb;--c:#0f172a}
@media(prefers-color-scheme:dark){:root{--g:#0f141a;--f:#161d25;--t:#e5e9ee;--l:#9aa6b2;--r:#26313c;--a:#7aa7ff;--c:#0a0e13}}
*{box-sizing:border-box}body{margin:0;background:var(--g);color:var(--t);font:16px/1.6 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.w{max-width:960px;margin:0 auto;padding:24px max(16px,4vw) 60px}h1{font-size:clamp(1.7rem,4vw,2.4rem);line-height:1.15;margin:.2em 0}h2{margin:2em 0 .4em;font-size:1.35rem}
.k{background:var(--f);border:1px solid var(--r);border-radius:12px;padding:16px 18px;margin:12px 0}.l{color:var(--l)}a{color:var(--a)}code{font:14px ui-monospace,Consolas,Menlo,monospace;overflow-wrap:anywhere}
pre{background:var(--c);color:#d6e2f0;border-radius:10px;padding:12px 14px;overflow:auto;max-height:340px}pre code{color:inherit}
.tab{overflow-x:auto}table{border-collapse:collapse;width:100%;font-size:15px}th,td{text-align:left;padding:6px 8px;border-bottom:1px solid var(--r);vertical-align:top}th{font-weight:600}
.aus{background:#fff4e5;color:#7c4a03;border-color:#f5d7a1}@media(prefers-color-scheme:dark){.aus{background:#2b2111;color:#f5d7a1;border-color:#5b4520}}
.sp a{margin-right:10px}
</style></head><body><div class="w">
<p class="sp"><a href="<?= $h(ws_link('start')) ?>">← <?= ws_h(ws_titel()) ?></a> <?php foreach (count((array)ws_e('sprachen.aktiv')) > 1 ? (array)ws_e('sprachen.aktiv') : [] as $l): ?><a href="?lang=<?= $l ?><?= ws_station() !== '' ? '&amp;station=' . rawurlencode(ws_station()) : '' ?>"><?= strtoupper($l) ?></a><?php endforeach; ?></p>
<h1><?= ws_s('Daten-Schnittstelle (API)', 'Data interface (API)', 'Interface de données (API)') ?></h1>
<p class="l"><?= ws_s('So holen Sie die Messwerte dieser Station in Ihr eigenes Programm, Ihre Webseite oder Ihre Hausautomation. Alle Adressen sind einfache GET-Aufrufe ohne Schlüssel.', 'How to get the readings of this station into your own program, website or home automation. All addresses are simple GET requests without a key.', 'Comment récupérer les mesures de cette station dans votre programme, site ou domotique. Toutes les adresses sont de simples requêtes GET sans clé.') ?></p>

<div class="k<?= $offen ? '' : ' aus' ?>"><b><?= ws_s('Lizenz', 'Licence', 'Licence') ?>: <?= ws_h($lname) ?></b> – <?= ws_h(ws_tx($lz['text'])) ?>
<?php if ($lz['url'] !== ''): ?> <a href="<?= ws_h($lz['url']) ?>" rel="license noopener" target="_blank">↗</a><?php endif; ?>
<?php if ($offen): ?><br><?= ws_s('Quellenangabe', 'Attribution', 'Mention de la source') ?>: <code><?= ws_h(ws_t('Messwerte: %s', trim((string)($F['name'] ?? '')) ?: ws_titel())) ?> (<?= ws_h($_SERVER['HTTP_HOST'] ?? '') ?>)</code><?php endif; ?>
<br><?= ws_s('Bitte höchstens alle 5 Minuten abfragen – öfter gibt es keine neuen Werte.', 'Please query at most every 5 minutes – there are no new values more often.', 'Merci d\'interroger au plus toutes les 5 minutes – il n\'y a pas de nouvelles valeurs plus souvent.') ?>
<?= $cors ? '<br>' . ws_s('CORS ist offen: Die Daten dürfen direkt im Browser von anderen Webseiten abgerufen werden.', 'CORS is open: the data may be fetched directly in the browser from other websites.', 'CORS est ouvert : les données peuvent être lues directement dans le navigateur depuis d\'autres sites.') : '' ?></div>

<?php if (!$json && !$csv): ?>
<div class="k aus"><?= ws_s('Der Betreiber dieser Station gibt die Daten derzeit nicht zur Weiterverwendung frei. Die Webseite selbst bleibt natürlich frei zugänglich.', 'The operator of this station does not currently release the data for reuse. The website itself is of course freely accessible.', 'L\'exploitant de cette station ne met actuellement pas les données à disposition pour réutilisation. Le site reste bien sûr librement accessible.') ?></div>
<?php endif; ?>

<?php if ($json): ?>
<h2>1. <?= ws_s('Aktuelle Werte', 'Current values', 'Valeurs actuelles') ?> – JSON</h2>
<p><?= $url('daten.php') ?></p>
<div class="tab"><table><thead><tr><th><?= ws_s('Feld', 'Field', 'Champ') ?></th><th><?= ws_s('Einheit', 'Unit', 'Unité') ?></th><th><?= ws_s('Bedeutung', 'Meaning', 'Signification') ?></th></tr></thead><tbody>
<?php foreach ($feld as $k => $f): ?><tr><td><code><?= $k ?></code></td><td><?= ws_h($f[0]) ?></td><td><?= ws_h($f[1]) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<p class="l"><?= ws_s('Fehlt ein Sensor, steht dort <code>null</code>. Zahlen haben einen Punkt als Dezimalzeichen.', 'If a sensor is missing, the value is <code>null</code>. Numbers use a dot as decimal separator.', 'Si un capteur manque, la valeur est <code>null</code>. Les nombres utilisent le point décimal.') ?></p>
<p><b><?= ws_s('Beispiel (jetzt, echte Antwort)', 'Example (now, real answer)', 'Exemple (maintenant, réponse réelle)') ?>:</b></p>
<?= $code(json_encode($bsp, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>

<?php $EIG = ws_eigene(); if ($EIG): ?>
<p><b><?= ws_s('Eigene Sensoren dieser Station', 'Own sensors of this station', 'Capteurs propres de cette station') ?>:</b></p>
<div class="tab"><table><tbody><?php foreach ($EIG as $id => $s0): if (empty($s0['an'])) continue; ?><tr><td><code><?= ws_h($id) ?></code></td><td><?= ws_h((string)($s0['einheit'] ?? '')) ?></td><td><?= ws_h(ws_eigen_name($s0)) ?></td><td><a href="verlauf.php?eigen=<?= ws_h($id) ?>&amp;stunden=24">verlauf.php?eigen=<?= ws_h($id) ?></a></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>
<h2>2. <?= ws_s('Verlauf', 'History', 'Historique') ?> – JSON</h2>
<p><?= $url('verlauf.php?stunden=24') ?> · <?= ws_s('Stunden', 'hours', 'heures') ?> 1 … 8760</p>
<p><?= $url('verlauf.php?tag=' . date('Y-m-d', time() - 86400)) ?> · <?= ws_s('ein vergangener Tag', 'a past day', 'un jour passé') ?></p>
<p><?= ws_s('Antwort: <code>spalten</code> nennt die Reihenfolge, jede Zeile in <code>zeilen</code> ist eine Messung (alle 5 Minuten). <code>regenStunde</code> = Regen pro Stunde [Zeit, mm]. Ab 63 Tagen kommen Tageswerte (<code>"agg": "tag"</code>).', 'Answer: <code>spalten</code> gives the order, each row in <code>zeilen</code> is one reading (every 5 minutes). <code>regenStunde</code> = rain per hour [time, mm]. From 63 days on you get daily values (<code>"agg": "tag"</code>).', 'Réponse : <code>spalten</code> donne l\'ordre, chaque ligne de <code>zeilen</code> est une mesure (toutes les 5 minutes). <code>regenStunde</code> = pluie par heure [temps, mm]. À partir de 63 jours : valeurs journalières (<code>"agg": "tag"</code>).') ?></p>
<?= $code('{"spalten":' . json_encode(WS_SPALTEN) . ",\n \"zeilen\":[[" . (int)($o['zeit'] ?: time()) . ',' . json_encode($o['temp']) . ',' . json_encode($o['taupunkt']) . ',' . json_encode($o['feuchte']) . ', …], …],' . "\n \"regenStunde\":[[…, 0.2], …], \"station\":\"…\", \"jetzt\":…, \"stunden\":24}") ?>
<?php endif; ?>

<?php if ($csv): ?>
<h2>3. <?= ws_s('Herunterladen', 'Download', 'Téléchargement') ?> – CSV</h2>
<p><?= $url('verlauf.php?format=csv&tag=' . date('Y-m-d', time() - 86400)) ?> · <?= ws_s('alle Messungen eines Tages', 'all readings of a day', 'toutes les mesures d\'un jour') ?></p>
<p class="l"><?= ws_s('Spalten (Strichpunkt getrennt)', 'Columns (semicolon separated)', 'Colonnes (séparées par point-virgule)') ?>: <code><?= implode(';', WS_SPALTEN) ?></code> – <?= ws_s('Einheiten wie oben', 'units as above', 'unités comme ci-dessus') ?>.</p>
<p><?= $url('verlauf.php?format=tage') ?> · <?= ws_s('alle Tageswerte seit Beginn', 'all daily values since the start', 'toutes les valeurs journalières depuis le début') ?></p>
<div class="tab"><table><tbody><?php foreach ($tag as $k => $t): ?><tr><td><code><?= $k ?></code></td><td><?= ws_h($t) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>

<h2><?= $json || $csv ? '4' : '1' ?>. <?= ws_s('Zum Einbinden', 'For embedding', 'Pour intégrer') ?></h2>
<div class="tab"><table><tbody>
<tr><td><?= $url('widget.php') ?></td><td><?= ws_s('kleines Wetter-Fenster als iframe; <code>?stil=dunkel</code>', 'small weather window as iframe; <code>?stil=dunkel</code>', 'petite fenêtre météo en iframe ; <code>?stil=dunkel</code>') ?></td></tr>
<tr><td><?= $url('rss.php') ?></td><td><?= ws_s('RSS-Feed: News und aktuelles Wetter', 'RSS feed: news and current weather', 'flux RSS : actualités et météo') ?></td></tr>
<tr><td><?= $url('kiosk.php') ?></td><td><?= ws_s('Vollbild-Anzeige; <code>?wechsel=30</code> Sekunden zwischen Stationen', 'full-screen display; <code>?wechsel=30</code> seconds between stations', 'affichage plein écran ; <code>?wechsel=30</code> secondes entre stations') ?></td></tr>
</tbody></table></div>

<?php if ($mehr): ?>
<h2><?= ws_s('Mehrere Stationen', 'Several stations', 'Plusieurs stations') ?></h2>
<p><?= ws_s('Alle Adressen nehmen <code>?station=…</code> an (ohne = Hauptstation):', 'All addresses accept <code>?station=…</code> (without = main station):', 'Toutes les adresses acceptent <code>?station=…</code> (sans = station principale) :') ?></p>
<div class="tab"><table><tbody><?php foreach ($S as $id => $s): ?><tr><td><code><?= $id === '' ? '–' : ws_h($id) ?></code></td><td><?= ws_h($s['titel'] ?: $s['ort']) ?></td><?php if ($json): ?><td><a href="daten.php<?= $id === '' ? '' : '?station=' . rawurlencode($id) ?>">daten.php<?= $id === '' ? '' : '?station=' . ws_h($id) ?></a></td><?php endif; ?></tr><?php endforeach; ?></tbody></table></div>
<?php endif; ?>

<?php if ($json): ?>
<h2><?= ws_s('Beispiel-Code', 'Example code', 'Exemple de code') ?></h2>
<p><b>JavaScript</b></p>
<?= $code("fetch('" . $basis . "daten.php')\n  .then(r => r.json())\n  .then(d => console.log(d.temp + ' °C, ' + d.feuchte + ' %'));") ?>
<p><b>PHP</b></p>
<?= $code("\$d = json_decode(file_get_contents('" . $basis . "daten.php'), true);\necho \$d['temp'] . ' °C';") ?>
<p><b>Python</b></p>
<?= $code("import json, urllib.request\nd = json.load(urllib.request.urlopen('" . $basis . "daten.php'))\nprint(d['temp'], '°C')") ?>
<p><b>Home Assistant</b> (configuration.yaml)</p>
<?= $code("sensor:\n  - platform: rest\n    name: Wetterstation Temperatur\n    resource: " . $basis . "daten.php\n    value_template: \"{{ value_json.temp }}\"\n    unit_of_measurement: \"°C\"\n    scan_interval: 300") ?>
<?php endif; ?>

<p class="l" style="margin-top:3em"><?= ws_s('Ohne Gewähr. Gebaut mit der', 'No warranty. Built with the', 'Sans garantie. Réalisé avec le') ?> <a href="https://wetter-uesslingen.ch/skripte/vorlagen/" target="_blank" rel="noopener">Wetter-Webseite-Vorlage</a> · © <a href="https://marmillod.email" target="_blank" rel="noopener">Manuel Marmillod</a></p>
</div></body></html>
