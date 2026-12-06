<?php
/**
 * WWV · empfang.php – nimmt die Daten an, die eine Station selbst schickt
 * © 2026 Manuel Marmillod · https://marmillod.email
 *   Ecowitt / Froggit / Sainlogic … («Customized», Protokoll Ecowitt): POST mit PASSKEY, tempf, humidity …
 *   Wunderground-Protokoll («Customized», Protokoll WU):   GET ?ID=…&PASSWORD=…&tempf=…&action=updateraw
 *   Ambient Weather «Customized Server»:                    GET ?PASSKEY=… bzw. MAC=…&tempf=…
 * Die Werte (US-Einheiten) werden umgerechnet und in daten/empfang.json gespeichert. Läuft auch über einfaches HTTP (Port 80).
 */
require __DIR__ . '/kern/start.php';
header('Content-Type: text/plain; charset=utf-8');
$P = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST + $_GET : $_GET;
// manche Konsolen hängen die Felder ohne «?» an den Pfad an: /empfang.php&ID=…
if (!$P && !empty($_SERVER['QUERY_STRING'])) parse_str((string)$_SERVER['QUERY_STRING'], $P);
if (!isset($P['tempf']) && !isset($P['humidity']) && !isset($P['baromrelin']) && !isset($P['baromin'])) { echo ws_t('empfang.php ist bereit. Ihre Station muss die Werte hierher schicken (Anleitung im Admin unter «Station & Software»).'), "\n"; exit; }
if (WS_DEMO) { echo "demo\n"; exit; }
$kennung = (string)($P['PASSKEY'] ?? $P['PASSWORD'] ?? $P['MAC'] ?? $P['ID'] ?? '');
// Welche Station? (mehrere Stationen: ?station=… in der Adresse oder der Schlüssel passt zu einer weiteren Station)
if (!ws_station_aus_anfrage() && $kennung !== '') foreach (array_keys(ws_stationen()) as $sid) { if ($sid === '') continue; ws_station_setzen($sid);
    $k = trim((string)ws_e('quelle.passkey')); if ($k !== '' && (hash_equals($k, $kennung) || hash_equals($k, (string)($P['ID'] ?? '')))) break; ws_station_setzen(''); }
$soll = trim((string)ws_e('quelle.passkey'));
$alt = ws_json_lesen(ws_station_dir() . '/empfang.json', []);
if ($soll !== '' && !hash_equals($soll, $kennung) && !hash_equals($soll, (string)($P['ID'] ?? ''))) { http_response_code(403); echo "wrong key\n"; ws_json_schreiben(ws_station_dir() . '/empfang.json', $alt + ['abgelehnt' => date('c') . ' ' . substr($kennung, 0, 40)]); exit; }
$v = ws_lies_push($P);
$roh = []; foreach ($P as $k => $x) if (is_scalar($x) && count($roh) < 150 && !in_array(strtoupper((string)$k), ['PASSKEY', 'PASSWORD', 'ID', 'MAC', 'KEY'], true) && preg_match('/^[A-Za-z0-9_.\-]{1,40}$/', (string)$k)) $roh[(string)$k] = mb_substr((string)$x, 0, 40);   // für eigene Sensoren
ws_json_schreiben(ws_station_dir() . '/empfang.json', ['werte' => $v, 'roh' => $roh, 'zeit' => time(), 'kennung' => substr($kennung, 0, 64), 'geraet' => substr((string)($P['stationtype'] ?? $P['softwaretype'] ?? $P['model'] ?? ''), 0, 60), 'felder' => array_slice(array_keys($P), 0, 80)]);
ws_aufzeichnen(ws_aktuell());
echo isset($P['action']) ? "success\n" : "OK\n";
