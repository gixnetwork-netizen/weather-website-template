<?php
/**
 * WWV · kern/bloecke_extra.php – weitere Blockarten mit beschriebenen Einstellungen
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Jede Blockart nennt hier ihren Namen und ihre Einstellungen. Der Seiten-Editor zeigt die Felder dann von selbst an,
 * und beim Speichern wird jeder Wert geprüft. Die Darstellung steht in ws_block_<art>() (z. B. kern/karte.php).
 * Feldarten: zahl (min, max), wahl (optionen), schalter, text, ml (mehrsprachiger Text).
 */
function ws_bloecke_extra()
{
    static $B = null; if ($B !== null) return $B;
    $B = [
        'landkarte' => ['name' => 'Karte mit dem Standort', 'felder' => [
            'zoom' => ['zahl', 'Zoomstufe (3 = Land, 10 = Region, 15 = Ort, 18 = Strasse)', 12, 3, 18],
            'hoehe' => ['zahl', 'Höhe (Pixel)', 380, 200, 900],
            'genau' => ['wahl', 'Standort zeigen', 'genau', ['genau' => 'genau (Markierung)', 'ungefaehr' => 'ungefähr (Kreis von etwa 500 m)', 'ort' => 'nur den Ort (Kreis von etwa 3 km)']],
            'kacheln' => ['wahl', 'Kartenstil', 'osm', ['osm' => 'OpenStreetMap', 'topo' => 'OpenTopoMap (Höhenlinien)']],
            'zweiklick' => ['schalter', 'Karte erst nach Klick laden (Datenschutz – empfohlen)', 1],
            'radar' => ['schalter', 'Regenradar zeigen (Deutscher Wetterdienst, Mitteleuropa)', 0],
            'nachbarn' => ['schalter', 'Wettermeldungen der Flughäfen in der Nähe zeigen (METAR)', 0],
            'webcam' => ['schalter', 'Blickrichtung der Webcam zeigen', 0],
            'richtung' => ['zahl', 'Blickrichtung der Webcam (Grad, 0 = Norden, 90 = Osten)', 180, 0, 359],
            'winkel' => ['zahl', 'Bildwinkel der Webcam (Grad)', 70, 10, 180],
        ]],
        'zaehler' => ['name' => 'Besucherzähler', 'felder' => [
            'art' => ['wahl', 'Was zählen?', 'besucher', ['besucher' => 'Besucher seit Beginn', 'aufrufe' => 'Seitenaufrufe seit Beginn', 'heute' => 'Besucher heute', 'alle' => 'alles']],
        ]],
        'gaestebuch' => ['name' => 'Gästebuch (Einträge nach Freigabe)', 'felder' => ['anzahl' => ['zahl', 'Anzahl Einträge', 20, 5, 200]]],
        'suche' => ['name' => 'Suche (Seiten und News)', 'felder' => []],
        'stationen' => ['name' => 'Unsere Stationen (alle Stationen mit aktuellen Werten)', 'felder' => []],
        'datenschutz' => ['name' => 'Datenschutzerklärung (passt sich selbst an)', 'felder' => [
            'verantwortlich' => ['ml', 'Verantwortlich (Name und Adresse, freiwillig – sonst wie im Impressum)', ''],
        ]],
    ];
    if (function_exists('ws_bloecke_wetter')) $B += ws_bloecke_wetter();   // Etappe C: Wetter-Blöcke
    if (function_exists('ws_bloecke_eigen')) $B += ws_bloecke_eigen();     // eigene Sensoren, Schnee-Handmessungen (kern/eigene.php)
    return $B;
}

/** Felder im Seiten-Editor */
function ws_extra_felder_html($typ, array $b, callable $f, callable $sel, callable $inp, callable $ml)
{
    $X = ws_bloecke_extra()[$typ] ?? null; if (!$X) return '';
    $h = '<div class="a-zwei">';
    foreach ($X['felder'] as $k => $d) {
        $wert = array_key_exists($k, $b) ? $b[$k] : $d[2];
        switch ($d[0]) {
            case 'zahl': $h .= $f($k, ws_t($d[1]), $inp($k, $wert, 'type="number" min="' . (int)$d[3] . '" max="' . (int)$d[4] . '"')); break;
            case 'wahl': $o = []; foreach ($d[3] as $ok => $on) $o[$ok] = ws_t($on); $h .= $f($k, ws_t($d[1]), $sel($k, $o, $wert)); break;
            case 'schalter': $h .= '<label class="a-schalter"><input type="checkbox" data-k="' . $k . '"' . (!empty($wert) ? ' checked' : '') . '><span>' . ws_h(ws_t($d[1])) . '</span></label>'; break;
            case 'text': $h .= $f($k, ws_t($d[1]), $inp($k, $wert)); break;
            case 'ml': $h .= $ml($k, ws_t($d[1]), is_array($wert) ? $wert : []); break;
        }
    }
    return $h . '</div>';
}
/** Werte beim Speichern prüfen */
function ws_extra_speichern($typ, array $x)
{
    $X = ws_bloecke_extra()[$typ] ?? null; $b = []; if (!$X) return $b;
    foreach ($X['felder'] as $k => $d) {
        $v = $x[$k] ?? null;
        switch ($d[0]) {
            case 'zahl': $b[$k] = max((float)$d[3], min((float)$d[4], is_numeric($v) ? (float)$v : (float)$d[2])); if ((float)(int)$b[$k] === $b[$k]) $b[$k] = (int)$b[$k]; break;
            case 'wahl': $b[$k] = isset($d[3][(string)$v]) ? (string)$v : (string)$d[2]; break;
            case 'schalter': $b[$k] = !empty($v) && $v !== 'false' ? 1 : 0; break;
            case 'text': $b[$k] = mb_substr(strip_tags((string)$v), 0, 300); break;
            case 'ml': $t = []; foreach (array_keys(WS_SPRACHEN) as $l) $t[$l] = mb_substr(strip_tags((string)($v[$l] ?? '')), 0, 1000); $b[$k] = $t; break;
        }
    }
    return $b;
}
/** Wert eines Feldes (mit Standard) */
function ws_bw(array $b, $k)
{
    if (array_key_exists($k, $b)) return $b[$k];
    $typ = (string)($b['typ'] ?? ''); $d = ws_bloecke_extra()[$typ]['felder'][$k] ?? null;
    return $d ? $d[2] : null;
}
