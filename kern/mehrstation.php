<?php
/**
 * WWV · kern/mehrstation.php – mehrere Wetterstationen auf einer Webseite
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Station 1 (Hauptstation) bleibt wie bisher in einstellungen.json (station, quelle, sensoren) und in daten/ (verlauf/, tage.csv …).
 * Weitere Stationen stehen in einstellungen.json unter «stationen» → {id: {station:{…}, quelle:{…}, sensoren:{…}}} und speichern
 * ihre Messwerte in daten/stationen/<id>/ (verlauf/, tage.csv, empfang.json, cache/). Ein Update ändert an Station 1 nichts.
 *
 * «Aktuelle Station»: ws_station() – '' = Hauptstation. Alles, was ws_e('station.…'), ws_e('quelle.…') oder ws_e('sensoren.…')
 * liest, bekommt automatisch die Werte der aktuellen Station; Aufzeichnung, Vorhersage, Warnungen, Archiv, Statistik usw. ebenso.
 * Besucher wählen mit ?station=<id> (Umschalter oben auf jeder Seite, Block «Unsere Stationen»); Links behalten die Wahl.
 * Im Admin gilt die Station, die unter «Stationen» zum Bearbeiten gewählt ist (Station & Software, Messwerte, Alte Daten).
 */
const WS_ST_TEILE = ['station', 'quelle', 'sensoren', 'eigene'];
const WS_ST_MAX = 20;

function ws_station() { return (string)($GLOBALS['ws_st'] ?? ''); }
/** Liste aller Stationen: ['' => [...Hauptstation], 'id' => [...]] mit titel, ort */
function ws_stationen()
{
    $L = ['' => ['titel' => ws_tx(ws_e_haupt('station.titel')), 'ort' => (string)ws_e_haupt('station.ort'), 'land' => (string)ws_e_haupt('station.land')]];
    foreach ((array)(ws_doc('einstellungen')['stationen'] ?? []) as $id => $s) if (is_array($s) && ws_station_id_ok((string)$id))
        $L[(string)$id] = ['titel' => ws_tx($s['station']['titel'] ?? (string)$id), 'ort' => (string)($s['station']['ort'] ?? ''), 'land' => (string)($s['station']['land'] ?? '')];
    return $L;
}
function ws_mehrere_stationen() { return count(ws_stationen()) > 1; }
function ws_station_id_ok($id) { return (bool)preg_match('/^[a-z0-9][a-z0-9-]{0,30}$/', $id); }
/** Station wechseln (ungültige Kennung → Hauptstation) */
function ws_station_setzen($id)
{
    $id = (string)$id;
    if ($id !== '' && (!ws_station_id_ok($id) || !isset(((array)(ws_doc('einstellungen')['stationen'] ?? []))[$id]))) $id = '';
    $GLOBALS['ws_st'] = $id;
    return $id;
}
/** Einstellungen einer weiteren Station: Werkseinstellungen + Gespeichertes */
function ws_station_cfg($id, $E = null)
{
    $E = $E ?? ws_doc('einstellungen'); $S = (array)(($E['stationen'] ?? [])[$id] ?? []); $std = ws_standard('einstellungen'); $R = [];
    foreach (WS_ST_TEILE as $t) $R[$t] = ws_mischen((array)$std[$t], (array)($S[$t] ?? []));
    return $R;
}
/** Wert der Hauptstation (unabhängig von der aktuellen Station) */
function ws_e_haupt($pfad) { $alt = $GLOBALS['ws_st'] ?? ''; $GLOBALS['ws_st'] = ''; $v = ws_e($pfad); $GLOBALS['ws_st'] = $alt; return $v; }

/** Ordner der aktuellen Station für Messwerte */
function ws_station_dir()
{
    $id = ws_station(); if ($id === '') return WS_DATEN;
    $d = WS_DATEN . '/stationen/' . $id; if (!is_dir($d) && !WS_DEMO) @mkdir($d, 0775, true);
    return $d;
}
function ws_station_cache_dir() { $d = ws_station_dir() . '/cache'; if (!is_dir($d) && !WS_DEMO) @mkdir($d, 0775, true); return $d; }
/** Adresse mit der aktuellen Station (für daten.php, verlauf.php) */
function ws_station_url($datei) { $id = ws_station(); return $id === '' ? $datei : $datei . (strpos($datei, '?') === false ? '?' : '&') . 'station=' . rawurlencode($id); }

/** Besuch: Station aus der Adresse übernehmen */
function ws_station_aus_anfrage() { return ws_station_setzen(preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['station'] ?? '')))); }

/** Aufzeichnung aller weiteren Stationen (aus daten.php, höchstens alle 5 Minuten je Station – nur wenn fällig wird die Quelle abgefragt) */
function ws_alle_aufzeichnen()
{
    if (WS_DEMO || !ws_e('aufzeichnung')) return;
    $alt = ws_station();
    foreach (array_keys(ws_stationen()) as $id) {
        if ($id === '' || $id === $alt) continue;
        $letzte = (int)@file_get_contents(WS_DATEN . '/stationen/' . $id . '/verlauf/letzte.txt');
        if (time() - $letzte < 290) continue;
        ws_station_setzen($id); try { ws_aufzeichnen(ws_aktuell()); } catch (Throwable $e) { error_log('WWV Station ' . $id . ': ' . $e->getMessage()); }
    }
    ws_station_setzen($alt);
}

/** Admin: Einstellungen ändern – bei einer weiteren Station landen station/quelle/sensoren in stationen[id] */
function ws_station_einstellungen_umleiten(array $E, callable $aendern)
{
    $id = ws_station(); if ($id === '') return $aendern($E);
    $C = ws_station_cfg($id, $E); $V = $E; foreach (WS_ST_TEILE as $t) $V[$t] = $C[$t];
    $V = $aendern($V);
    foreach ($V as $k => $v) if (!in_array($k, WS_ST_TEILE, true)) $E[$k] = $v;
    foreach (WS_ST_TEILE as $t) $E['stationen'][$id][$t] = $V[$t];
    return $E;
}

/** Umschalter oben auf jeder Seite (nur bei mehreren Stationen) */
function ws_station_umschalter_html($seiteId)
{
    if (!ws_mehrere_stationen() || !ws_e('stationen_umschalter')) return '';
    $h = '<nav class="ws-stationwahl" aria-label="' . ws_h(ws_s('Station wählen', 'Choose station', 'Choisir la station')) . '"><span>📍</span>';
    foreach (ws_stationen() as $id => $s) $h .= '<a href="' . ws_h(ws_link($seiteId, ['station' => $id])) . '"' . ($id === ws_station() ? ' aria-current="true"' : '') . '>' . ws_h($s['titel'] ?: $s['ort']) . '</a>';
    return $h . '</nav>';
}

/** Block «Unsere Stationen»: alle Stationen mit den aktuellen Werten */
function ws_block_stationen($b, $D)
{
    $alt = ws_station(); $seite = preg_replace('/[^a-z0-9-]/', '', (string)($_GET['seite'] ?? 'start')) ?: 'start'; $h = '<div class="ws-stationen">';
    foreach (ws_stationen() as $id => $s) {
        ws_station_setzen($id); $o = ws_aktuell();
        $h .= '<a class="ws-station-karte' . ($id === $alt ? ' ws-aktiv' : '') . '" href="' . ws_h(ws_link($seite === 'stationen' ? 'start' : $seite, ['station' => $id])) . '"><b>' . ws_h($s['titel']) . '</b><small>' . ws_h(trim($s['ort'] . ' · ' . (int)ws_e('station.hoehe') . ' m', ' ·')) . '</small>'
            . '<span class="ws-station-temp">' . ($o['temp'] !== null ? ws_h(ws_fmt('temp', $o['temp'])) : '–') . '</span>'
            . '<span class="ws-station-werte">' . ($o['feuchte'] !== null ? '💧 ' . (int)$o['feuchte'] . ' % ' : '') . ($o['wind'] !== null ? '💨 ' . ws_h(ws_fmt('wind', $o['wind'])) . ' ' : '') . ($o['regenHeute'] !== null ? '☔ ' . ws_h(ws_fmt('regenHeute', $o['regenHeute'])) : '') . '</span>'
            . '<small class="ws-station-stand">' . (!empty($o['zeit']) ? ws_h(ws_datum((int)$o['zeit'])) . (!empty($o['veraltet']) ? ' · ' . ws_t('Daten veraltet') : '') : ws_t('Zurzeit keine Messwerte')) . '</small></a>';
    }
    ws_station_setzen($alt);
    return $h . '</div>';
}
