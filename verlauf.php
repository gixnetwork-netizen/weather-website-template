<?php
/**
 * WWV · verlauf.php – Messwerte über Zeit (für die Diagramme) und Downloads
 * © 2026 Manuel Marmillod · https://marmillod.email
 *   verlauf.php?stunden=24            JSON für diagramme.js (1 Stunde bis 1 Jahr = 8760)
 *   verlauf.php?format=csv&tag=JJJJ-MM-TT   alle Werte eines Tages als CSV (falls im Admin freigegeben)
 *   verlauf.php?tag=JJJJ-MM-TT        JSON eines vergangenen Tages (Archiv)
 *   verlauf.php?format=tage           alle Tageswerte als CSV (falls im Admin freigegeben)
 */
require __DIR__ . '/kern/start.php';
ws_station_aus_anfrage();
$o = ws_aktuell(); ws_aufzeichnen($o);
if (isset($_GET['eigen']) && preg_match('/^e\d{1,2}$/', (string)$_GET['eigen'])) {   // eigener Sensor (kern/eigene.php)
    $v = ws_eigen_verlauf((string)$_GET['eigen'], max(1, min(8760, (int)($_GET['stunden'] ?? 24)))); $v['jetzt'] = time(); $v['stunden'] = max(1, min(8760, (int)($_GET['stunden'] ?? 24)));
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: public, max-age=60'); header('X-Content-Type-Options: nosniff');
    if (ws_e('freigabe.cors') && ws_e('freigabe.json') && (string)ws_e('freigabe.lizenz') !== 'privat') header('Access-Control-Allow-Origin: *');
    echo json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
header('X-Content-Type-Options: nosniff');
$f = (string)($_GET['format'] ?? '');
if ($f === 'csv' || $f === 'tage') {
    if (!ws_e('freigabe.csv') || (string)ws_e('freigabe.lizenz') === 'privat') { http_response_code(403); header('Content-Type: text/plain; charset=utf-8'); exit("Download nicht freigegeben.\n"); }
    header('Content-Type: text/csv; charset=utf-8');
    if ($f === 'tage') {
        header('Content-Disposition: attachment; filename="tageswerte.csv"');
        echo implode(';', WS_TAG_SPALTEN), "\n";
        foreach (ws_tage() as $x) { $w = []; foreach (WS_TAG_SPALTEN as $k) $w[] = $x[$k] === null ? '' : $x[$k]; echo implode(';', $w), "\n"; }
        exit;
    }
    $tag = preg_match('/^\d{4}-\d\d-\d\d$/', (string)($_GET['tag'] ?? '')) ? (string)$_GET['tag'] : date('Y-m-d');
    header('Content-Disposition: attachment; filename="wetter-' . $tag . '.csv"');
    echo implode(';', WS_SPALTEN), "\n";
    foreach (ws_tag_zeilen($tag) as $r) echo implode(';', array_map(function ($x) { return $x === null ? '' : $x; }, $r)), "\n";
    exit;
}
$h = max(1, min(8760, (int)($_GET['stunden'] ?? 24)));
$tagJ = preg_match('/^\d{4}-\d\d-\d\d$/', (string)($_GET['tag'] ?? '')) && $_GET['tag'] <= date('Y-m-d') ? (string)$_GET['tag'] : null;
if ($tagJ) { $h = 24; $v = ws_verlauf(24, min(time(), strtotime($tagJ . ' 23:59:59'))); $v['tag'] = $tagJ; } else $v = ws_verlauf($h);
$v['station'] = $o['station']; $v['jetzt'] = $tagJ ? min(time(), strtotime($tagJ . ' 23:59:59')) : time(); $v['stunden'] = $h;
if (!$v['zeilen']) $v['hinweis'] = ws_t('Noch kein Verlauf aufgezeichnet. Er entsteht von selbst, sobald die Seite besucht wird (oder per Cronjob alle 5 Minuten auf daten.php).');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');
if (ws_e('freigabe.cors') && ws_e('freigabe.json') && (string)ws_e('freigabe.lizenz') !== 'privat') header('Access-Control-Allow-Origin: *');
echo json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
