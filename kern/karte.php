<?php
/**
 * WWV · kern/karte.php – Block «Karte mit dem Standort» (OpenStreetMap über die mitgelieferte Bibliothek Leaflet)
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Datenschutz: Standardmässig lädt die Karte erst nach einem Klick (dann verbindet sich der Browser des Besuchers mit dem
 * Kartenserver). Der Besucher kann «immer laden» wählen – das merkt sich nur sein Browser (localStorage, kein Cookie).
 * Kartenbilder: OpenStreetMap (© OpenStreetMap-Mitwirkende, ODbL) oder OpenTopoMap (CC-BY-SA). Regenradar: Deutscher
 * Wetterdienst, «Niederschlagsradar» (WMS, CC BY 4.0, Quelle: DWD) – nur wenn die Station im Radargebiet liegt.
 * Nachbarstationen: METAR-Meldungen der Flughäfen von aviationweather.gov (NOAA, gemeinfrei) – vom eigenen Server geholt
 * und 30 Minuten zwischengespeichert.
 */
const WS_RADAR_DWD = [1.46, 45.68, 18.74, 56.22];   // Gebiet des DWD-Radarverbunds (W, S, O, N)

function ws_skript_dazu($datei) { $GLOBALS['ws_skripte'][$datei] = 1; }

function ws_block_landkarte($b, $D)
{
    $lat = ws_zahl(ws_e('station.lat')); $lon = ws_zahl(ws_e('station.lon'));
    if ($lat === null || $lon === null || ($lat == 47.0 && $lon == 8.0 && (string)ws_e('station.ort') === 'Musterdorf')) return ws_admin_eingeloggt_still() ? '<p class="ws-leer">' . ws_t('Bitte im Admin unter «Station & Software» den Standort eintragen.') . '</p>' : '';
    $genau = (string)ws_bw($b, 'genau'); $kreis = 0;
    if ($genau === 'ungefaehr') { $lat = round($lat, 3) + 0.0011; $lon = round($lon, 3) - 0.0013; $kreis = 550; }
    elseif ($genau === 'ort') { $lat = round($lat, 2); $lon = round($lon, 2); $kreis = 3000; }
    $o = ws_aktuell();
    $radar = ws_bw($b, 'radar') && $lon >= WS_RADAR_DWD[0] && $lat >= WS_RADAR_DWD[1] && $lon <= WS_RADAR_DWD[2] && $lat <= WS_RADAR_DWD[3];
    $cfg = ['lat' => $lat, 'lon' => $lon, 'zoom' => (int)ws_bw($b, 'zoom'), 'kreis' => $kreis, 'name' => ws_tx(ws_e('station.titel')), 'ort' => (string)ws_e('station.ort'),
        'temp' => ws_sensor('temp') && $o['temp'] !== null ? ws_fmt('temp', $o['temp']) : '', 'kacheln' => (string)ws_bw($b, 'kacheln'), 'zweiklick' => (bool)ws_bw($b, 'zweiklick'),
        'radar' => $radar, 'nachbarn' => (bool)ws_bw($b, 'nachbarn'), 'webcam' => ws_bw($b, 'webcam') ? ['richtung' => (int)ws_bw($b, 'richtung'), 'winkel' => (int)ws_bw($b, 'winkel')] : null,
        'leaflet' => WS_URL . 'assets/leaflet/', 'daten' => ws_station_url('daten.php'),
        'texte' => ['laden' => ws_t('Karte laden'), 'immer' => ws_t('Karte künftig immer laden'), 'hinweis' => ws_t('Beim Laden der Karte verbindet sich Ihr Browser mit dem Kartenserver von %s.', ($radar ? 'OpenStreetMap / Deutscher Wetterdienst' : (ws_bw($b, 'kacheln') === 'topo' ? 'OpenTopoMap' : 'OpenStreetMap'))),
            'radar' => ws_t('Regenradar'), 'nachbarn' => ws_t('Flughäfen in der Nähe'), 'webcam' => ws_t('Blickrichtung der Webcam'), 'karte' => ws_t('Karte'), 'station' => ws_t('Wetterstation'), 'stand' => ws_t('Stand')]];
    ws_skript_dazu('karte.js');
    return '<div class="ws-karte" data-ws-karte="' . ws_h(json_encode($cfg, JSON_UNESCAPED_UNICODE)) . '" style="--ws-karte-h:' . (int)ws_bw($b, 'hoehe') . 'px">'
        . '<div class="ws-karte-flaeche" role="region" aria-label="' . ws_h(ws_t('Karte mit dem Standort der Wetterstation')) . '"></div></div>';
}

/** METAR-Meldungen in der Nähe (für die Karte): [{id, name, lat, lon, temp, taupunkt, wind, boe, richtung, druck, zeit}] */
function ws_nachbarn()
{
    $lat = ws_zahl(ws_e('station.lat')); $lon = ws_zahl(ws_e('station.lon')); if ($lat === null || $lon === null) return [];
    $f = WS_DATEN . '/cache/' . (ws_station() !== '' ? 'st-' . ws_station() . '-' : '') . 'nachbarn.json'; $C = ws_json_lesen($f, null);
    if (is_array($C) && time() - (int)($C['t'] ?? 0) < 1800) return $C['l'];
    $d = 1.0; $url = 'https://aviationweather.gov/api/data/metar?format=json&bbox=' . round($lat - $d, 2) . ',' . round($lon - $d * 1.4, 2) . ',' . round($lat + $d, 2) . ',' . round($lon + $d * 1.4, 2);
    $J = json_decode((string)ws_holen($url, ['Accept: application/json'], null, 10), true);
    $L = [];
    foreach ((array)$J as $m) {
        if (!is_array($m) || !isset($m['lat'], $m['lon'])) continue;
        $kt = function ($v) { return is_numeric($v) ? round($v * 1.852) : null; };
        $L[] = ['id' => (string)($m['icaoId'] ?? ''), 'name' => (string)($m['name'] ?? ''), 'lat' => (float)$m['lat'], 'lon' => (float)$m['lon'], 'temp' => is_numeric($m['temp'] ?? null) ? (float)$m['temp'] : null,
            'taupunkt' => is_numeric($m['dewp'] ?? null) ? (float)$m['dewp'] : null, 'wind' => $kt($m['wspd'] ?? null), 'boe' => $kt($m['wgst'] ?? null), 'richtung' => is_numeric($m['wdir'] ?? null) ? (int)$m['wdir'] : null,
            'druck' => is_numeric($m['altim'] ?? null) ? round((float)$m['altim'], 1) : null, 'zeit' => is_numeric($m['obsTime'] ?? null) ? (int)$m['obsTime'] : null];
    }
    if ($J !== null) ws_json_schreiben($f, ['t' => time(), 'l' => $L]);
    elseif (is_array($C)) { ws_json_schreiben($f, ['t' => time() - 1200, 'l' => $C['l']]); return $C['l']; }   // Störung: alte Werte, in 10 Min. neu versuchen
    else ws_json_schreiben($f, ['t' => time() - 1200, 'l' => []]);
    return $L;
}
