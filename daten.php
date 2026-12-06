<?php
/**
 * WWV · daten.php – aktuelle Messwerte als JSON (für die Instrumente und die Live-Werte der Seite)
 * © 2026 Manuel Marmillod · https://marmillod.email
 * Test: diese Datei im Browser öffnen. Jeder Aufruf zeichnet (höchstens alle 5 Minuten) eine Zeile in daten/verlauf/ auf.
 */
require __DIR__ . '/kern/start.php';
ws_station_aus_anfrage();                                                         // ?station=… (kern/mehrstation.php)
if (isset($_GET['nachbarn'])) {                                                     // Flughafen-Wettermeldungen für die Karte (kern/karte.php)
    require WS_KERN . '/bloecke_extra.php'; require WS_KERN . '/karte.php';
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=600');
    echo json_encode(ws_nachbarn(), JSON_UNESCAPED_UNICODE); exit;
}
if (isset($_GET['wwv'])) {                                                          // Angaben für die Wetterkarte von wetter-uesslingen.ch (LIZENZ.txt Punkt 8)
    require WS_KERN . '/seite.php';
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
    echo json_encode(ws_karte_meta() + ['aktuell' => ws_aktuell()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
$o = ws_aktuell();
ws_aufzeichnen($o);
if (ws_station() === '') { ws_alle_aufzeichnen(); if (ws_e('alarm.an')) { require_once WS_KERN . '/seite.php'; ws_alarm_pruefen(); } }   // + Ausfall-Mail (kern/darstellung.php)                                      // weitere Stationen mit aufzeichnen (je höchstens alle 5 Min.)
$T = ws_tage(); $h = $T[date('Y-m-d')] ?? null;                                     // Höchst-/Tiefstwert heute aus der Aufzeichnung, falls die Software keinen liefert
if ($h) { if ($o['tempMax'] === null && $h['tmax'] !== null && ws_e('sensoren.temp')) $o['tempMax'] = $h['tmax']; if ($o['tempMin'] === null && $h['tmin'] !== null && ws_e('sensoren.temp')) $o['tempMin'] = $h['tmin']; }
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
if (ws_e('freigabe.cors') && ws_e('freigabe.json') && (string)ws_e('freigabe.lizenz') !== 'privat') header('Access-Control-Allow-Origin: *');
echo json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
