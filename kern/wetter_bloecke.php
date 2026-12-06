<?php
/**
 * WWV · kern/wetter_bloecke.php – Wetter-Blöcke: Vorhersage, Warnungen, Wetterbericht, Vergleiche, Windrose, Kalender,
 * Wärmestreifen, Klimatabelle, Gradtage, Garten, gefühlte Werte, Schnee, Astronomie, Archiv, Monatsbericht, Zeitraffer
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Fremde Quellen werden direkt beim Anbieter geholt (nie über wetter-uesslingen.ch) und zwischengespeichert:
 *  - Vorhersage: Open-Meteo.com (CC BY 4.0), 1 Stunde
 *  - Warnungen: Deutscher Wetterdienst (DE, CC BY 4.0 / GeoNutzV), GeoSphere Austria (AT, CC BY 4.0), MET Norway (NO, CC BY 4.0) – 10 Minuten
 * Alles andere rechnet die Webseite aus den eigenen Messwerten (daten/tage.csv, daten/verlauf/).
 */
function ws_bloecke_wetter()
{
    return [
        'prognose' => ['name' => 'Wettervorhersage (Open-Meteo)', 'felder' => ['tage' => ['zahl', 'Anzahl Tage', 5, 2, 7], 'stunden' => ['schalter', 'Die nächsten 24 Stunden zeigen', 1]]],
        'warnungen' => ['name' => 'Unwetterwarnungen für den Standort', 'felder' => ['leer' => ['schalter', 'Auch anzeigen, wenn es keine Warnung gibt', 1]]],
        'bericht' => ['name' => 'Wetterbericht in Worten', 'felder' => []],
        'jahresvergleich' => ['name' => 'Jahresvergleich', 'felder' => ['art' => ['wahl', 'Messgrösse', 'temp', ['temp' => 'Temperatur (Monatsmittel)', 'regen' => 'Regen (Monatssumme)']], 'jahre' => ['zahl', 'Anzahl Jahre', 3, 2, 8]]],
        'vorjahr' => ['name' => 'Heute vor einem Jahr', 'felder' => ['jahre' => ['zahl', 'Anzahl Jahre', 5, 1, 15]]],
        'windrose' => ['name' => 'Windrose', 'felder' => ['tage' => ['wahl', 'Zeitraum', '30', ['1' => '24 Stunden', '7' => '7 Tage', '30' => '30 Tage', '365' => '1 Jahr']]]],
        'regenkalender' => ['name' => 'Jahreskalender (Regen oder Temperatur)', 'felder' => ['wert' => ['wahl', 'Was zeigen?', 'regen', ['regen' => 'Regen', 'temp' => 'Temperatur (Tagesmittel)']], 'jahr' => ['wahl', 'Jahr', 'aktuell', ['aktuell' => 'laufendes Jahr', 'vorjahr' => 'letztes Jahr']]]],
        'streifen' => ['name' => 'Wärmestreifen (Jahresmittel)', 'felder' => ['hoehe' => ['zahl', 'Höhe (Pixel)', 120, 40, 400]]],
        'klima' => ['name' => 'Klimatabelle (Monate im Vergleich)', 'felder' => []],
        'gradtage' => ['name' => 'Heizgradtage, Frost- und Hitzetage', 'felder' => []],
        'garten' => ['name' => 'Garten und Landwirtschaft', 'felder' => []],
        'gefuehlt' => ['name' => 'Gefühlte Temperatur, Wolkenuntergrenze, Schneefallgrenze', 'felder' => []],
        'schneesaison' => ['name' => 'Schneehöhe pro Winter (Sensor und Handmessungen)', 'felder' => ['saisons' => ['zahl', 'Anzahl Winter', 4, 1, 12], 'neuschnee' => ['schalter', 'Neuschnee des aktuellen Winters als Balken zeigen', 1], 'zusammenfassung' => ['schalter', 'Zahlen zum aktuellen Winter zeigen (grösste Höhe, Tage mit Schneedecke …)', 1]]],
        'astro' => ['name' => 'Tageslänge, Dämmerung und Mondphasen', 'felder' => []],
        'archiv' => ['name' => 'Archiv-Kalender (jeden Tag ansehen)', 'felder' => []],
        'monatsbericht' => ['name' => 'Monatsbericht (auch zum Drucken)', 'felder' => []],
        'zeitraffer' => ['name' => 'Webcam-Zeitraffer (Bilder aus einem Ordner)', 'felder' => ['ordner' => ['text', 'Ordner mit den Webcam-Bildern (vom Ordner der Wetter-Webseite aus, z. B. webcam)', 'webcam'], 'anzahl' => ['zahl', 'Anzahl Bilder', 48, 6, 300], 'tempo' => ['zahl', 'Millisekunden pro Bild', 250, 60, 2000]]],
    ];
}

/* ---------------------------------------------------------------- Helfer */
if (!function_exists('ws_s')) { function ws_s($de, $en, $fr) { $l = ws_sprache(); return $l === 'en' ? $en : ($l === 'fr' ? $fr : $de); } }
function ws_n($v, $d = 1) { if ($v === null) return '–'; $l = ws_sprache(); return number_format((float)$v, $d, $l === 'en' ? '.' : ',', $l === 'en' ? ',' : "'"); }
/* Zahlen in der gewählten Einheit (kern/seite.php: ws_umr) – Temperatur, Regen, Wind, Druck */
function ws_nt($c, $d = 1) { return ws_n(ws_umr('t', $c), $d); }
function ws_nr($mm, $d = null) { return ws_n(ws_umr('r', $mm), $d ?? (ws_einheiten()['regen'] === 'in' ? 2 : 1)); }
function ws_nw($kmh) { return ws_n(ws_umr('w', $kmh), ws_einheiten()['wind'] === 'kmh' ? 0 : 1); }
function ws_np($hpa) { $e = ws_einheiten()['druck']; return ws_n(ws_umr('p', $hpa), $e === 'inhg' ? 2 : ($e === 'mmhg' ? 0 : 1)); }
function ws_et() { return ws_einh_text('t'); } function ws_er() { return ws_einh_text('r'); } function ws_ew() { return ws_einh_text('w'); }
function ws_cache_json($name, $ttl, callable $fn)
{
    $f = WS_DATEN . '/cache/' . (ws_station() !== '' ? 'st-' . ws_station() . '-' : '') . preg_replace('/[^a-z0-9_-]/', '', $name) . '.json'; $C = ws_json_lesen($f, null);
    if (is_array($C) && time() - (int)($C['t'] ?? 0) < $ttl) return $C['d'];
    $d = $fn();
    if ($d !== null) ws_json_schreiben($f, ['t' => time(), 'd' => $d]);
    else { ws_json_schreiben($f, ['t' => time() - $ttl + 600, 'd' => is_array($C) ? $C['d'] : null]); return is_array($C) ? $C['d'] : null; }   // Störung: alte Werte behalten, frühestens in 10 Min. neu versuchen
    return $d;
}
function ws_wochentag($ts, $kurz = true)
{
    $W = ['de' => ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'], 'en' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], 'fr' => ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.']];
    $L = ['de' => ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'], 'en' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'], 'fr' => ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi']];
    $l = ws_sprache(); return ($kurz ? $W : $L)[$l][(int)date('w', $ts)] ?? '';
}
function ws_monat_kurz($m)
{
    $K = ['de' => ['Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'], 'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        'fr' => ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.']];
    return $K[ws_sprache()][((int)$m + 11) % 12] ?? '';
}
function ws_station_ll() { $a = ws_zahl(ws_e('station.lat')); $o = ws_zahl(ws_e('station.lon')); return ($a === null || $o === null || ($a == 47.0 && $o == 8.0 && (string)ws_e('station.ort') === 'Musterdorf')) ? null : [$a, $o]; }
function ws_kein_standort() { return ws_admin_eingeloggt_still() ? '<p class="ws-leer">' . ws_s('Bitte im Admin unter «Station & Software» den Standort eintragen.', 'Please enter the location in the admin under «Station & software».', 'Veuillez saisir l\'emplacement dans l\'admin sous « Station et logiciel ».') . '</p>' : ''; }
function ws_zu_wenig() { return !ws_admin_eingeloggt_still() ? '' : '<p class="ws-leer">' . ws_s('Dafür braucht es mehr aufgezeichnete Tage. Alte Messwerte können im Admin unter «Alte Daten übernehmen» eingelesen werden.', 'This needs more recorded days. Old readings can be imported in the admin under «Import old data».', 'Il faut davantage de jours enregistrés. Les anciennes mesures peuvent être importées dans l\'admin sous « Reprendre d\'anciennes données ».') . '</p>'; }
/** Farbe für eine Temperatur (blau – weiss – rot) */
function ws_tfarbe($t, $min = -10, $max = 30)
{
    if ($t === null) return '#e5e7eb';
    $S = [[-15, [49, 54, 149]], [-5, [69, 117, 180]], [0, [116, 173, 209]], [5, [171, 217, 233]], [10, [224, 243, 248]], [15, [254, 224, 144]], [20, [253, 174, 97]], [25, [244, 109, 67]], [30, [215, 48, 39]], [35, [165, 0, 38]]];
    if ($t <= $S[0][0]) $c = $S[0][1]; elseif ($t >= end($S)[0]) $c = end($S)[1];
    else for ($i = 1; $i < count($S); $i++) if ($t <= $S[$i][0]) { $f = ($t - $S[$i - 1][0]) / ($S[$i][0] - $S[$i - 1][0]); $c = []; for ($k = 0; $k < 3; $k++) $c[] = (int)round($S[$i - 1][1][$k] + $f * ($S[$i][1][$k] - $S[$i - 1][1][$k])); break; }
    return sprintf('#%02x%02x%02x', $c[0], $c[1], $c[2]);
}

/** Temperaturfarbe für Schrift (mit der Textfarbe gemischt, damit sie hell und dunkel lesbar bleibt) */
function ws_tstil($t) { return $t === null ? '' : ' style="color:color-mix(in srgb,' . ws_tfarbe($t) . ' 62%,var(--ws-text))"'; }

/* ---------------------------------------------------------------- Wetter-Symbole (WMO-Code) */
function ws_wmo_text($c)
{
    $T = [0 => ['klar', 'clear', 'dégagé'], 1 => ['meist sonnig', 'mostly sunny', 'plutôt ensoleillé'], 2 => ['teils bewölkt', 'partly cloudy', 'partiellement nuageux'], 3 => ['bedeckt', 'overcast', 'couvert'],
        45 => ['Nebel', 'fog', 'brouillard'], 48 => ['Reifnebel', 'freezing fog', 'brouillard givrant'], 51 => ['leichter Niesel', 'light drizzle', 'bruine faible'], 53 => ['Niesel', 'drizzle', 'bruine'], 55 => ['starker Niesel', 'heavy drizzle', 'forte bruine'],
        56 => ['gefrierender Niesel', 'freezing drizzle', 'bruine verglaçante'], 57 => ['gefrierender Niesel', 'freezing drizzle', 'bruine verglaçante'], 61 => ['leichter Regen', 'light rain', 'pluie faible'], 63 => ['Regen', 'rain', 'pluie'], 65 => ['starker Regen', 'heavy rain', 'forte pluie'],
        66 => ['gefrierender Regen', 'freezing rain', 'pluie verglaçante'], 67 => ['gefrierender Regen', 'freezing rain', 'pluie verglaçante'], 71 => ['leichter Schneefall', 'light snow', 'faible neige'], 73 => ['Schneefall', 'snow', 'neige'], 75 => ['starker Schneefall', 'heavy snow', 'forte neige'],
        77 => ['Schneegriesel', 'snow grains', 'neige en grains'], 80 => ['Regenschauer', 'rain showers', 'averses'], 81 => ['Regenschauer', 'rain showers', 'averses'], 82 => ['heftige Schauer', 'violent showers', 'fortes averses'], 85 => ['Schneeschauer', 'snow showers', 'averses de neige'],
        86 => ['Schneeschauer', 'snow showers', 'averses de neige'], 95 => ['Gewitter', 'thunderstorm', 'orage'], 96 => ['Gewitter mit Hagel', 'thunderstorm with hail', 'orage avec grêle'], 99 => ['Gewitter mit Hagel', 'thunderstorm with hail', 'orage avec grêle']];
    $x = $T[(int)$c] ?? ['–', '–', '–']; return ws_s($x[0], $x[1], $x[2]);
}
function ws_wmo_svg($c, $tag = true)
{
    $c = (int)$c;
    $sonne = $tag ? '<g class="ws-i-sonne"><circle cx="24" cy="24" r="9" fill="#fbbf24"/><g stroke="#fbbf24" stroke-width="3" stroke-linecap="round">' . implode('', array_map(function ($a) { $r = deg2rad($a); return '<line x1="' . round(24 + 13 * cos($r), 1) . '" y1="' . round(24 + 13 * sin($r), 1) . '" x2="' . round(24 + 18 * cos($r), 1) . '" y2="' . round(24 + 18 * sin($r), 1) . '"/>'; }, range(0, 315, 45))) . '</g></g>'
        : '<path d="M30 12a12 12 0 1 0 10 18 10 10 0 0 1-10-18z" fill="#cbd5e1"/>';
    $wolke = function ($farbe = '#94a3b8', $dx = 0, $dy = 0) { return '<path transform="translate(' . $dx . ' ' . $dy . ')" d="M20 46h26a10 10 0 0 0 0-20 14 14 0 0 0-27 3 8.5 8.5 0 0 0 1 17z" fill="' . $farbe . '"/>'; };
    $tropfen = function ($n) { $h = ''; for ($i = 0; $i < $n; $i++) $h .= '<line x1="' . (24 + $i * 9) . '" y1="50" x2="' . (21 + $i * 9) . '" y2="58" stroke="#3b82f6" stroke-width="3" stroke-linecap="round"/>'; return $h; };
    $flocken = function ($n) { $h = ''; for ($i = 0; $i < $n; $i++) $h .= '<circle cx="' . (24 + $i * 9) . '" cy="' . (54 + ($i % 2) * 4) . '" r="2.6" fill="#93c5fd"/>'; return $h; };
    $s = '<svg viewBox="0 0 64 64" class="ws-wetter-ico" aria-hidden="true">';
    if ($c === 0) $s .= '<g transform="translate(8 8)">' . $sonne . '</g>';
    elseif ($c <= 2) $s .= $sonne . $wolke($c === 1 ? '#cbd5e1' : '#94a3b8', 6, 4);
    elseif ($c === 3) $s .= $wolke('#cbd5e1', -6, -6) . $wolke('#94a3b8', 4, 2);
    elseif ($c === 45 || $c === 48) $s .= $wolke('#cbd5e1', 0, -6) . '<g stroke="#94a3b8" stroke-width="3" stroke-linecap="round"><line x1="12" y1="48" x2="52" y2="48"/><line x1="16" y1="55" x2="48" y2="55"/></g>';
    elseif ($c >= 51 && $c <= 57) $s .= $wolke('#94a3b8', 0, -6) . $tropfen(2);
    elseif (($c >= 61 && $c <= 67) || ($c >= 80 && $c <= 82)) $s .= ($c >= 80 ? $sonne : '') . $wolke('#64748b', 0, -6) . $tropfen($c === 65 || $c === 82 ? 4 : 3);
    elseif (($c >= 71 && $c <= 77) || $c === 85 || $c === 86) $s .= $wolke('#94a3b8', 0, -6) . $flocken(3);
    elseif ($c >= 95) $s .= $wolke('#475569', 0, -6) . '<path d="M34 42l-8 12h6l-4 10 12-14h-6l4-8z" fill="#facc15"/>';
    else $s .= $wolke();
    return $s . '</svg>';
}

/* ---------------------------------------------------------------- Vorhersage (Open-Meteo, CC BY 4.0) */
function ws_block_prognose($b, $D)
{
    $ll = ws_station_ll(); if (!$ll) return ws_kein_standort();
    $J = ws_cache_json('prognose', 3600, function () use ($ll) {
        $u = ws_openmeteo_url('/v1/forecast', 'latitude=' . $ll[0] . '&longitude=' . $ll[1] . '&timezone=auto&forecast_days=7&wind_speed_unit=kmh'
            . '&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max,wind_speed_10m_max,wind_direction_10m_dominant'
            . '&hourly=temperature_2m,precipitation,weather_code,is_day');
        $J = json_decode((string)ws_holen($u, ['Accept: application/json'], null, 12), true);
        return is_array($J['daily'] ?? null) ? ['daily' => $J['daily'], 'hourly' => $J['hourly'] ?? []] : null;
    });
    if (!$J) return '<p class="ws-leer">' . ws_s('Die Vorhersage ist im Moment nicht erreichbar.', 'The forecast is not available at the moment.', 'La prévision n\'est pas disponible pour le moment.') . '</p>';
    $h = '';
    if (ws_bw($b, 'stunden') && !empty($J['hourly']['time'])) {
        $jetzt = time(); $H = $J['hourly']; $n = 0; $h .= '<div class="ws-prog-stunden">';
        foreach ($H['time'] as $i => $t) { $ts = strtotime($t); if ($ts < $jetzt - 1800 || $n >= 24) continue; if ($n++ % 3) continue;
            $h .= '<div><span>' . date('H', $ts) . ':00</span>' . ws_wmo_svg($H['weather_code'][$i] ?? 0, !empty($H['is_day'][$i])) . '<b>' . ws_nt($H['temperature_2m'][$i] ?? null, 0) . '°</b><small>' . (($H['precipitation'][$i] ?? 0) > 0 ? ws_nr($H['precipitation'][$i]) . ' ' . ws_er() : '&nbsp;') . '</small></div>'; }
        $h .= '</div>';
    }
    $Dy = $J['daily']; $h .= '<div class="ws-prog-tage">';
    foreach (array_slice($Dy['time'], 0, (int)ws_bw($b, 'tage')) as $i => $t) {
        $ts = strtotime($t); $name = $t === date('Y-m-d') ? ws_s('Heute', 'Today', 'Aujourd\'hui') : ($t === date('Y-m-d', strtotime('+1 day')) ? ws_s('Morgen', 'Tomorrow', 'Demain') : ws_wochentag($ts, false));
        $mx = $Dy['temperature_2m_max'][$i] ?? null; $mn = $Dy['temperature_2m_min'][$i] ?? null;
        $h .= '<div class="ws-prog-tag"><b class="ws-prog-name">' . ws_h($name) . '</b><small>' . date('d.m.', $ts) . '</small>' . ws_wmo_svg($Dy['weather_code'][$i] ?? 0) . '<span class="ws-prog-txt">' . ws_h(ws_wmo_text($Dy['weather_code'][$i] ?? 0)) . '</span>'
            . '<span class="ws-prog-t"><b ' . ws_tstil($mx) . '>' . ws_nt($mx, 0) . '°</b> <span ' . ws_tstil($mn) . '>' . ws_nt($mn, 0) . '°</span></span>'
            . '<span class="ws-prog-r">💧 ' . ws_nr($Dy['precipitation_sum'][$i] ?? 0) . ' ' . ws_er() . (isset($Dy['precipitation_probability_max'][$i]) ? ' · ' . (int)$Dy['precipitation_probability_max'][$i] . ' %' : '') . '</span>'
            . '<span class="ws-prog-w">💨 ' . ws_nw($Dy['wind_speed_10m_max'][$i] ?? null) . ' ' . ws_ew() . ' ' . ws_h(ws_himmelsrichtung($Dy['wind_direction_10m_dominant'][$i] ?? null)) . '</span></div>';
    }
    return $h . '</div><p class="ws-quelle">' . ws_s('Vorhersage', 'Forecast', 'Prévision') . ': <a href="https://open-meteo.com/" target="_blank" rel="noopener">Open-Meteo.com</a> (CC BY 4.0) – ' . ws_s('Modelle nationaler Wetterdienste', 'models of national weather services', 'modèles des services météo nationaux') . '</p>';
}

/* ---------------------------------------------------------------- Warnungen (direkt beim amtlichen Dienst) */
function ws_warnungen_holen()
{
    $ll = ws_station_ll(); if (!$ll) return null; [$la, $lo] = $ll; $land = strtoupper((string)ws_e('station.land'));
    if ($land === 'DE') return ws_cache_json('warn-dwd', 600, function () use ($la, $lo) {
        $u = 'https://maps.dwd.de/geoserver/dwd/ows?service=WFS&version=1.0.0&request=GetFeature&typeName=dwd:Warnungen_Gemeinden&outputFormat=application/json&srsName=EPSG:4326&propertyName=EVENT,SEVERITY,HEADLINE,DESCRIPTION,ONSET,EXPIRES&bbox='
            . round($lo - 0.005, 4) . ',' . round($la - 0.005, 4) . ',' . round($lo + 0.005, 4) . ',' . round($la + 0.005, 4);
        $J = json_decode((string)ws_holen($u, [], null, 12), true); if (!is_array($J['features'] ?? null)) return null;
        $S = ['Minor' => 1, 'Moderate' => 2, 'Severe' => 3, 'Extreme' => 4]; $L = []; $schon = [];
        foreach ($J['features'] as $f) { $p = (array)$f['properties']; $k = ($p['HEADLINE'] ?? '') . ($p['ONSET'] ?? ''); if (isset($schon[$k])) continue; $schon[$k] = 1;
            $L[] = ['s' => $S[(string)($p['SEVERITY'] ?? '')] ?? 1, 't' => (string)($p['HEADLINE'] ?? $p['EVENT'] ?? ''), 'x' => (string)($p['DESCRIPTION'] ?? ''), 'von' => strtotime((string)($p['ONSET'] ?? '')) ?: null, 'bis' => strtotime((string)($p['EXPIRES'] ?? '')) ?: null]; }
        return ['q' => 'Deutscher Wetterdienst', 'u' => 'https://www.dwd.de/warnungen', 'l' => $L];
    });
    if ($land === 'AT') return ws_cache_json('warn-geo', 600, function () use ($la, $lo) {   // Abfrage für den Punkt (die Gebietsumrisse von GeoSphere sind in Lambert-Koordinaten)
        $J = json_decode((string)ws_holen('https://warnungen.zamg.at/wsapp/api/getWarningsForCoords?lon=' . $lo . '&lat=' . $la . '&lang=de', [], null, 15), true); if (!is_array($J['properties'] ?? null)) return null;
        $T = [1 => 'Sturm', 2 => 'Regen', 3 => 'Schnee', 4 => 'Glatteis', 5 => 'Gewitter', 6 => 'Hitze', 7 => 'Kälte']; $L = [];
        foreach ((array)($J['properties']['warnings'] ?? []) as $w) { $p = (array)($w['properties'] ?? []); $r = (array)($p['rawinfo'] ?? []); $l = (int)($r['wlevel'] ?? $p['warnstufeid'] ?? 1);
            $L[] = ['s' => $l, 't' => 'Warnung vor ' . ($T[(int)($r['wtype'] ?? $p['warntypid'] ?? 0)] ?? 'Wetter') . ' – ' . ([1 => 'gelb', 2 => 'orange', 3 => 'rot'][$l] ?? $l), 'x' => trim((string)($p['text'] ?? '') . ' ' . (string)($p['empfehlungen'] ?? '')),
                'von' => is_numeric($r['start'] ?? null) ? (int)$r['start'] : null, 'bis' => is_numeric($r['end'] ?? null) ? (int)$r['end'] : null]; }
        return ['q' => 'GeoSphere Austria', 'u' => 'https://warnungen.zamg.at', 'l' => $L];
    });
    if ($land === 'NO') return ws_cache_json('warn-met', 600, function () use ($la, $lo) {
        $J = json_decode((string)ws_holen('https://api.met.no/weatherapi/metalerts/2.0/current.json?lat=' . $la . '&lon=' . $lo . '&lang=en', [], null, 12), true); if (!is_array($J['features'] ?? null)) return null;
        $L = []; foreach ($J['features'] as $f) { $p = (array)$f['properties']; $lv = strtolower((string)($p['awareness_level'] ?? '')); $iv = (array)($f['when']['interval'] ?? []);
            $L[] = ['s' => strpos($lv, 'red') !== false ? 3 : (strpos($lv, 'orange') !== false ? 2 : 1), 't' => (string)($p['title'] ?? $p['event'] ?? ''), 'x' => (string)($p['description'] ?? ''), 'von' => strtotime((string)($iv[0] ?? '')) ?: null, 'bis' => strtotime((string)($iv[1] ?? '')) ?: null]; }
        return ['q' => 'MET Norway', 'u' => 'https://www.met.no/farevarsel', 'l' => $L];
    });
    return ['q' => '', 'u' => '', 'l' => [], 'nicht' => $land];
}
function ws_block_warnungen($b, $D)
{
    $W = ws_warnungen_holen(); if ($W === null) return ws_kein_standort();
    $links = ['CH' => ['MeteoSchweiz', 'https://www.meteoschweiz.admin.ch/wetter/gefahren.html'], 'FR' => ['Météo-France Vigilance', 'https://vigilance.meteofrance.fr/'], 'IT' => ['Protezione Civile', 'https://www.protezionecivile.gov.it/'], 'LI' => ['MeteoSchweiz', 'https://www.meteoschweiz.admin.ch/wetter/gefahren.html']];
    if (!empty($W['nicht'])) { if (!ws_bw($b, 'leer')) return ''; $lk = $links[$W['nicht']] ?? ['MeteoAlarm', 'https://www.meteoalarm.org/'];
        return '<p class="ws-warn-keine">⚠️ ' . ws_s('Für dieses Land gibt es keine frei verwendbaren amtlichen Warnungen. Aktuelle Warnungen finden Sie bei', 'There are no freely usable official warnings for this country. Current warnings are available at', 'Il n\'existe pas d\'alertes officielles librement utilisables pour ce pays. Les alertes actuelles sont disponibles sur') . ' <a href="' . ws_h($lk[1]) . '" target="_blank" rel="noopener">' . ws_h($lk[0]) . '</a>.</p>'; }
    $L = array_values(array_filter((array)$W['l'], function ($w) { return !$w['bis'] || $w['bis'] > time(); }));
    if (!$L) return ws_bw($b, 'leer') ? '<p class="ws-warn-keine">✅ ' . ws_s('Zurzeit keine Warnungen für diesen Ort.', 'No warnings for this location at the moment.', 'Aucune alerte pour ce lieu actuellement.') . ' <small>(' . ws_h($W['q']) . ')</small></p>' : '';
    usort($L, function ($a, $c) { return $c['s'] - $a['s']; });
    $h = '<div class="ws-warnungen">';
    foreach ($L as $w) $h .= '<div class="ws-warn ws-warn-' . (int)$w['s'] . '"><b>' . ws_h($w['t']) . '</b>' . ($w['von'] || $w['bis'] ? '<small>' . ($w['von'] ? ws_h(ws_datum($w['von'])) : '') . ($w['bis'] ? ' – ' . ws_h(ws_datum($w['bis'])) : '') . '</small>' : '') . ($w['x'] !== '' ? '<p>' . ws_h(mb_substr($w['x'], 0, 400)) . '</p>' : '') . '</div>';
    return $h . '</div><p class="ws-quelle">' . ws_s('Quelle', 'Source', 'Source') . ': <a href="' . ws_h($W['u']) . '" target="_blank" rel="noopener">' . ws_h($W['q']) . '</a> (CC BY 4.0)</p>';
}

/* ---------------------------------------------------------------- Wetterbericht in Worten */
function ws_block_bericht($b, $D)
{
    $o = ws_aktuell(); if (empty($o['zeit'])) return '';
    $T = ws_tage(); $h = $T[date('Y-m-d')] ?? null; $s = [];
    $t = $o['temp']; $mx = $h['tmax'] ?? $o['tempMax']; $mn = $h['tmin'] ?? $o['tempMin'];
    if ($t !== null) {
        $c = $mx ?? $t;
        $art = $c < 0 ? ws_s('frostiger', 'frosty', 'glaciale') : ($c < 5 ? ws_s('kalter', 'cold', 'froide') : ($c < 12 ? ws_s('kühler', 'cool', 'fraîche') : ($c < 18 ? ws_s('milder', 'mild', 'douce') : ($c < 25 ? ws_s('warmer', 'warm', 'chaude') : ($c < 30 ? ws_s('sommerlicher', 'summery', 'estivale') : ws_s('heisser', 'hot', 'très chaude'))))));
        $tr = ($o['regenHeute'] ?? 0) >= 1 ? ws_s('nasser', 'wet', 'pluvieuse') : ws_s('trockener', 'dry', 'sèche');
        $s[] = ws_s("Bisher ein $art, $tr Tag", "So far a $art, $tr day", "Jusqu'ici une journée $art et $tr") . ($mx !== null && $mn !== null ? ws_s(' mit Temperaturen zwischen ', ' with temperatures between ', ', avec des températures entre ') . ws_nt($mn) . ws_s(' und ', ' and ', ' et ') . ws_nt($mx) . ' ' . ws_et() : '') . '.';
        $s[] = ws_s('Im Moment sind es ', 'Right now it is ', 'Actuellement, il fait ') . ws_nt($t) . ' ' . ws_et() . (isset($o['feuchte']) && $o['feuchte'] !== null ? ws_s(' bei ', ' with ', ' avec ') . ws_n($o['feuchte'], 0) . ws_s(' % Luftfeuchtigkeit', ' % humidity', ' % d\'humidité') : '') . '.';
    }
    if (($o['regenRate'] ?? 0) > 0) $s[] = ws_s('Es regnet gerade', 'It is raining', 'Il pleut actuellement') . ' (' . ws_nr($o['regenRate']) . ' ' . ws_er() . '/h).';
    elseif (($o['regenHeute'] ?? 0) > 0) $s[] = ws_s('Heute sind bisher ', 'So far today ', 'Aujourd\'hui, il est tombé ') . ws_nr($o['regenHeute']) . ' ' . ws_er() . ws_s(' Regen gefallen.', ' of rain have fallen.', ' de pluie jusqu\'ici.');
    if (($o['wind'] ?? null) !== null) { $w = $o['wind']; $bf = $w < 1 ? 0 : ($w < 6 ? 1 : ($w < 12 ? 2 : ($w < 20 ? 3 : ($w < 29 ? 4 : ($w < 39 ? 5 : ($w < 50 ? 6 : ($w < 62 ? 7 : 8)))))));
        $WT = [ws_s('windstill', 'calm', 'calme'), ws_s('fast windstill', 'almost calm', 'presque calme'), ws_s('ein leichter Wind', 'a light breeze', 'une légère brise'), ws_s('ein schwacher Wind', 'a gentle breeze', 'un vent faible'), ws_s('ein mässiger Wind', 'a moderate wind', 'un vent modéré'), ws_s('ein frischer Wind', 'a fresh wind', 'un vent frais'), ws_s('ein starker Wind', 'a strong wind', 'un vent fort'), ws_s('ein steifer Wind', 'a near gale', 'un grand frais'), ws_s('stürmischer Wind', 'gale-force wind', 'un coup de vent')];
        $ri = ws_himmelsrichtung($o['richtung'] ?? null);
        $s[] = $bf <= 1 ? ws_s('Es ist ', 'It is ', 'Il fait ') . $WT[$bf] . '.' : ws_s('Es weht ', 'There is ', 'Il souffle ') . $WT[$bf] . ($ri !== '' && $ri !== '–' ? ws_s(' aus ', ' from ', ' du ') . $ri : '') . (($o['boe'] ?? null) !== null && $o['boe'] > $w + 10 ? ws_s(', Böen bis ', ', gusts up to ', ', rafales jusqu\'à ') . ws_nw($o['boe']) . ' ' . ws_ew() : '') . '.'; }
    if (($o['druckTendenz'] ?? null) !== null && abs($o['druckTendenz']) >= 1) $s[] = $o['druckTendenz'] > 0 ? ws_s('Der Luftdruck steigt – das Wetter beruhigt sich eher.', 'Pressure is rising – the weather tends to settle.', 'La pression monte – le temps tend à se calmer.') : ws_s('Der Luftdruck fällt – das Wetter wird eher unbeständiger.', 'Pressure is falling – the weather tends to become unsettled.', 'La pression baisse – le temps tend à devenir instable.');
    if (($o['feuchte'] ?? 0) >= 97 && ($o['wind'] ?? 99) < 6) $s[] = ws_s('Bei so hoher Feuchtigkeit und wenig Wind ist Nebel gut möglich.', 'With such high humidity and little wind, fog is quite likely.', 'Avec une humidité si élevée et peu de vent, le brouillard est probable.');
    if (($o['uv'] ?? 0) >= 6) $s[] = ws_s('Die UV-Strahlung ist hoch – Sonnenschutz empfohlen.', 'UV radiation is high – sun protection recommended.', 'Le rayonnement UV est élevé – protection solaire recommandée.');
    return '<p class="ws-bericht">' . ws_h(implode(' ', $s)) . '</p><p class="ws-stand ws-stand-klein" data-ws-stand>' . ws_stand_text($o) . '</p>';
}

/* ---------------------------------------------------------------- Jahresvergleich (SVG) */
function ws_monatswerte()
{
    $M = [];
    foreach (ws_tage() as $d => $x) { $j = (int)substr($d, 0, 4); $m = (int)substr($d, 5, 2); $a = &$M[$j][$m]; $a = $a ?? ['ts' => 0, 'tn' => 0, 'r' => 0, 'rn' => 0, 'n' => 0];
        $a['n']++; if ($x['tmit'] !== null) { $a['ts'] += $x['tmit']; $a['tn']++; } if ($x['regen'] !== null) { $a['r'] += $x['regen']; $a['rn']++; } unset($a); }
    return $M;
}
function ws_block_jahresvergleich($b, $D)
{
    $M = ws_monatswerte(); if (count($M) < 2) return ws_zu_wenig();
    $art = (string)ws_bw($b, 'art'); $jahre = array_slice(array_keys($M), -(int)ws_bw($b, 'jahre')); $R = [];
    foreach ($jahre as $j) for ($m = 1; $m <= 12; $m++) { $a = $M[$j][$m] ?? null; $R[$j][$m] = !$a ? null : ($art === 'regen' ? ($a['rn'] >= 20 ? round(ws_umr('r', $a['r']), 2) : null) : ($a['tn'] >= 10 ? round(ws_umr('t', $a['ts'] / $a['tn']), 1) : null)); }
    $alle = array_filter(array_merge(...array_map('array_values', $R)), function ($v) { return $v !== null; }); if (!$alle) return ws_zu_wenig();
    $rs = ws_einheiten()['regen'] === 'in' ? 2 : 50;   // Rasterschritt Regen (mm oder in)
    $min = $art === 'regen' ? 0 : floor(min($alle) / 5) * 5; $max = ceil(max($alle) / ($art === 'regen' ? $rs : 5)) * ($art === 'regen' ? $rs : 5); if ($max <= $min) $max = $min + 5;
    $W = 720; $H = 260; $l = 44; $r = 70; $o = 12; $u = 28; $x = function ($m) use ($W, $l, $r) { return round($l + ($m - 1) * ($W - $l - $r) / 11, 1); }; $y = function ($v) use ($H, $o, $u, $min, $max) { return round($H - $u - ($H - $o - $u) * ($v - $min) / ($max - $min), 1); };
    $F = ['#94a3b8', '#60a5fa', '#a78bfa', '#34d399', '#fbbf24', '#f97316', '#ef4444', 'var(--ws-akzent)'];
    $s = '<div class="ws-scroll"><svg class="ws-svg ws-svg-breit" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . ws_h(ws_s('Jahresvergleich', 'Year comparison', 'Comparaison annuelle')) . '">';
    $schritt = $art === 'regen' ? max($rs === 2 ? 0.5 : 10, ($max - $min) / 5) : (($max - $min) > 25 ? 10 : 5);
    for ($v = $min; $v <= $max + 0.01; $v += $schritt) $s .= '<line class="ws-svg-gitter" x1="' . $l . '" x2="' . ($W - $r) . '" y1="' . $y($v) . '" y2="' . $y($v) . '"/><text x="' . ($l - 6) . '" y="' . ($y($v) + 4) . '" text-anchor="end">' . ws_n($v, ($art === 'regen' && $rs === 2) ? 1 : 0) . '</text>';
    for ($m = 1; $m <= 12; $m++) $s .= '<text x="' . $x($m) . '" y="' . ($H - 8) . '" text-anchor="middle">' . ws_h(ws_monat_kurz($m)) . '</text>';
    $k = count($jahre); $belegt = [];   // Jahreszahlen am Linienende nicht übereinander schreiben
    foreach ($jahre as $i => $j) { $farbe = $i === $k - 1 ? 'var(--ws-akzent)' : $F[$i % 7]; $pts = []; $letzt = null;
        for ($m = 1; $m <= 12; $m++) if ($R[$j][$m] !== null) { $pts[] = $x($m) . ',' . $y($R[$j][$m]); $letzt = $m; }
        if (!$pts) continue; $ly = $y($R[$j][$letzt]) + 4; $lx = $x($letzt) + 8;
        for ($n = 0; $n < 20; $n++) { $frei = true; foreach ($belegt as [$bx, $by]) if (abs($bx - $lx) < 40 && abs($by - $ly) < 14) { $frei = false; break; } if ($frei) break; $ly += 14; }
        $belegt[] = [$lx, $ly];
        $s .= '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="' . $farbe . '" stroke-width="' . ($i === $k - 1 ? 3.5 : 2) . '" stroke-linejoin="round"/><text x="' . $lx . '" y="' . $ly . '" fill="' . $farbe . '" class="ws-svg-label">' . $j . '</text>'; }
    return $s . '</svg></div><p class="ws-quelle">' . ($art === 'regen' ? ws_s('Regen pro Monat in ', 'Rain per month in ', 'Pluie par mois en ') . ws_er() : ws_s('Monatsmittel der Temperatur in ', 'Monthly mean temperature in ', 'Température moyenne mensuelle en ') . ws_et()) . '</p>';
}

/* ---------------------------------------------------------------- Heute vor einem Jahr */
function ws_block_vorjahr($b, $D)
{
    $T = ws_tage(); $md = date('m-d'); $j0 = (int)date('Y'); $R = [];
    for ($i = 0; $i <= (int)ws_bw($b, 'jahre'); $i++) { $d = ($j0 - $i) . '-' . $md; if (isset($T[$d])) $R[$d] = $T[$d]; }
    if (count($R) < 2) return ws_zu_wenig();
    $h = '<div class="ws-tabelle-rahmen"><table class="ws-tabelle"><thead><tr><th>' . ws_s('Jahr', 'Year', 'Année') . '</th><th>' . ws_s('Höchst', 'High', 'Max.') . '</th><th>' . ws_s('Tiefst', 'Low', 'Min.') . '</th><th>' . ws_s('Regen', 'Rain', 'Pluie') . '</th><th>' . ws_s('Böe', 'Gust', 'Rafale') . '</th></tr></thead><tbody>';
    foreach ($R as $d => $x) $h .= '<tr' . ($d === date('Y-m-d') ? ' class="ws-heute"' : '') . '><th>' . substr($d, 0, 4) . ($d === date('Y-m-d') ? ' (' . ws_s('heute', 'today', 'aujourd\'hui') . ')' : '') . '</th><td ' . ws_tstil($x['tmax']) . '><b>' . ws_nt($x['tmax']) . ' ' . ws_et() . '</b></td><td>' . ws_nt($x['tmin']) . ' ' . ws_et() . '</td><td>' . ws_nr($x['regen']) . ' ' . ws_er() . '</td><td>' . ws_nw($x['bmax']) . ' ' . ws_ew() . '</td></tr>';
    return $h . '</tbody></table></div>';
}

/* ---------------------------------------------------------------- Windrose */
function ws_block_windrose($b, $D)
{
    $tage = (int)ws_bw($b, 'tage');
    $R = ws_cache_json('windrose' . $tage, $tage <= 1 ? 600 : 6 * 3600, function () use ($tage) {
        $K = [5, 15, 30, 50]; $Z = array_fill(0, 16, array_fill(0, 5, 0)); $ruhig = 0; $n = 0; $ab = time() - $tage * 86400;
        for ($t = strtotime(date('Y-m-d', $ab)); $t <= time(); $t += 86400) foreach (ws_tag_zeilen(date('Y-m-d', $t)) as $r) {
            if ($r[0] < $ab || $r[5] === null) continue; $n++;
            if ($r[5] < 1 || $r[7] === null) { $ruhig++; continue; }
            $s = ((int)round($r[7] / 22.5)) % 16; $k = 0; while ($k < 4 && $r[5] >= $K[$k]) $k++; $Z[$s][$k]++;
        }
        return ['z' => $Z, 'ruhig' => $ruhig, 'n' => $n];
    });
    if (!$R || $R['n'] < 20) return ws_zu_wenig();
    $W = 340; $c = $W / 2; $rmax = $c - 34; $max = 0; foreach ($R['z'] as $s) $max = max($max, array_sum($s)); $max = max(1, $max);
    $F = ['#bae6fd', '#38bdf8', '#0284c7', '#1e40af', '#7c3aed'];
    $svg = '<svg class="ws-svg ws-windrose" viewBox="0 0 ' . $W . ' ' . $W . '" role="img" aria-label="' . ws_h(ws_s('Windrose', 'Wind rose', 'Rose des vents')) . '">';
    foreach ([0.25, 0.5, 0.75, 1] as $q) $svg .= '<circle cx="' . $c . '" cy="' . $c . '" r="' . round($rmax * $q, 1) . '" class="ws-svg-gitter" fill="none"/>';
    $RN = ws_sprache() === 'en' ? ['N', 'E', 'S', 'W'] : (ws_sprache() === 'fr' ? ['N', 'E', 'S', 'O'] : ['N', 'O', 'S', 'W']);
    foreach ([0, 90, 180, 270] as $i => $a) { $rr = deg2rad($a - 90); $svg .= '<text x="' . round($c + ($rmax + 18) * cos($rr), 1) . '" y="' . round($c + ($rmax + 18) * sin($rr) + 5, 1) . '" text-anchor="middle" class="ws-svg-label">' . $RN[$i] . '</text>'; }
    foreach ($R['z'] as $s => $kl) { $innen = 0; foreach ($kl as $k => $v) { if (!$v) continue; $aussen = $innen + $v;
        $a1 = deg2rad($s * 22.5 - 90 - 9.5); $a2 = deg2rad($s * 22.5 - 90 + 9.5); $r1 = $rmax * $innen / $max; $r2 = $rmax * $aussen / $max;
        $p = sprintf('M%.1f %.1fL%.1f %.1fA%.1f %.1f 0 0 1 %.1f %.1fL%.1f %.1fA%.1f %.1f 0 0 0 %.1f %.1fZ', $c + $r1 * cos($a1), $c + $r1 * sin($a1), $c + $r2 * cos($a1), $c + $r2 * sin($a1), $r2, $r2, $c + $r2 * cos($a2), $c + $r2 * sin($a2), $c + $r1 * cos($a2), $c + $r1 * sin($a2), $r1, $r1, $c + $r1 * cos($a1), $c + $r1 * sin($a1));
        $svg .= '<path d="' . $p . '" fill="' . $F[$k] . '"><title>' . round($v * 100 / $R['n'], 1) . ' %</title></path>'; $innen = $aussen; } }
    $svg .= '<circle cx="' . $c . '" cy="' . $c . '" r="16" fill="var(--ws-flaeche)" stroke="var(--ws-rand)"/><text x="' . $c . '" y="' . ($c + 4) . '" text-anchor="middle" class="ws-svg-klein">' . round($R['ruhig'] * 100 / $R['n']) . '%</text></svg>';
    $leg = '<p class="ws-legende">'; $g = function ($v) { return ws_n(ws_umr('w', $v), 0); };
    foreach (['< ' . $g(5), $g(5) . '–' . $g(15), $g(15) . '–' . $g(30), $g(30) . '–' . $g(50), '> ' . $g(50)] as $k => $t) $leg .= '<span><i style="background:' . $F[$k] . '"></i>' . $t . ' ' . ws_ew() . '</span>';
    return '<div class="ws-windrose-box">' . $svg . $leg . '<span>' . ws_s('Mitte: windstill', 'centre: calm', 'centre : calme') . '</span></p></div>';
}

/* ---------------------------------------------------------------- Jahreskalender */
function ws_block_regenkalender($b, $D)
{
    $T = ws_tage(); $j = (int)date('Y') - (ws_bw($b, 'jahr') === 'vorjahr' ? 1 : 0); $wert = (string)ws_bw($b, 'wert');
    $erster = strtotime("$j-01-01"); $off = ((int)date('N', $erster) + 6) % 7; $z = 13; $W = 54 * $z + 30; $H = 7 * $z + 26;
    $s = '<div class="ws-scroll"><svg class="ws-svg ws-kalender" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . ws_h(($wert === 'regen' ? ws_s('Regen', 'Rain', 'Pluie') : ws_s('Temperatur', 'Temperature', 'Température')) . ' ' . $j) . '">';
    $da = 0;
    for ($t = $erster; (int)date('Y', $t) === $j; $t = strtotime('+1 day', $t)) {
        $i = (int)date('z', $t) + $off; $wo = intdiv($i, 7); $wt = $i % 7; $d = date('Y-m-d', $t); $x = $T[$d] ?? null;
        if ($wert === 'regen') { $v = $x['regen'] ?? null; $f = $v === null ? '#f1f5f9' : ($v < 0.2 ? '#e0f2fe' : ($v < 2 ? '#93c5fd' : ($v < 5 ? '#3b82f6' : ($v < 15 ? '#1d4ed8' : '#1e3a8a')))); $tip = $v === null ? '' : ws_nr($v) . ' ' . ws_er(); }
        else { $v = $x['tmit'] ?? null; $f = $v === null ? '#f1f5f9' : ws_tfarbe($v); $tip = $v === null ? '' : ws_nt($v) . ' ' . ws_et(); }
        if ($v !== null) $da++;
        $s .= '<rect x="' . (28 + $wo * $z) . '" y="' . (18 + $wt * $z) . '" width="' . ($z - 2) . '" height="' . ($z - 2) . '" rx="2" fill="' . $f . '"><title>' . ws_h(ws_datum($t, false) . ($tip !== '' ? ': ' . $tip : '')) . '</title></rect>';
        if ((int)date('j', $t) === 1) $s .= '<text x="' . (28 + $wo * $z) . '" y="12" class="ws-svg-klein">' . ws_h(ws_monat_kurz((int)date('n', $t))) . '</text>';
    }
    if (!$da) return ws_zu_wenig();
    foreach ([0 => ws_wochentag(strtotime('monday this week')), 2 => ws_wochentag(strtotime('wednesday this week')), 4 => ws_wochentag(strtotime('friday this week'))] as $r => $n) $s .= '<text x="0" y="' . (27 + $r * $z) . '" class="ws-svg-klein">' . ws_h($n) . '</text>';
    $s .= '</svg></div>';
    if ($wert === 'regen') { $sum = 0; $rt = 0; foreach ($T as $d => $x) if ((int)substr($d, 0, 4) === $j && $x['regen'] !== null) { $sum += $x['regen']; if ($x['regen'] >= 1) $rt++; }
        $s .= '<p class="ws-legende"><span><i style="background:#e0f2fe"></i>0</span><span><i style="background:#93c5fd"></i>&lt; ' . ws_nr(2, ws_einheiten()['regen'] === 'in' ? 2 : 0) . '</span><span><i style="background:#3b82f6"></i>&lt; ' . ws_nr(5, ws_einheiten()['regen'] === 'in' ? 2 : 0) . '</span><span><i style="background:#1d4ed8"></i>&lt; ' . ws_nr(15, ws_einheiten()['regen'] === 'in' ? 2 : 0) . '</span><span><i style="background:#1e3a8a"></i>≥ ' . ws_nr(15, ws_einheiten()['regen'] === 'in' ? 2 : 0) . ' ' . ws_er() . '</span> · ' . ws_s('Jahr bisher', 'year so far', 'année jusqu\'ici') . ': <b>' . ws_nr($sum, ws_einheiten()['regen'] === 'in' ? 1 : 0) . ' ' . ws_er() . '</b>, ' . $rt . ' ' . ws_s('Regentage', 'rain days', 'jours de pluie') . '</p>'; }
    return $s;
}

/* ---------------------------------------------------------------- Wärmestreifen */
function ws_block_streifen($b, $D)
{
    $J = []; foreach (ws_tage() as $d => $x) if ($x['tmit'] !== null) { $j = (int)substr($d, 0, 4); $J[$j][0] = ($J[$j][0] ?? 0) + $x['tmit']; $J[$j][1] = ($J[$j][1] ?? 0) + 1; }
    $Y = []; foreach ($J as $j => $v) if ($v[1] >= 300) $Y[$j] = $v[0] / $v[1];
    if (count($Y) < 3) return ws_zu_wenig();
    $mit = array_sum($Y) / count($Y); $n = count($Y); $W = 800; $H = (int)ws_bw($b, 'hoehe'); $bw = $W / $n; $i = 0;
    $s = '<svg class="ws-svg ws-streifen" viewBox="0 0 ' . $W . ' ' . $H . '" preserveAspectRatio="none" role="img" aria-label="' . ws_h(ws_s('Wärmestreifen', 'Warming stripes', 'Bandes de réchauffement')) . '">';
    foreach ($Y as $j => $v) { $f = ws_tfarbe(12.5 + ($v - $mit) * 6, -15, 35); $s .= '<rect x="' . round($i * $bw, 2) . '" y="0" width="' . round($bw + 0.6, 2) . '" height="' . $H . '" fill="' . $f . '"><title>' . $j . ': ' . ws_nt($v) . ' ' . ws_et() . '</title></rect>'; $i++; }
    return $s . '</svg><p class="ws-quelle">' . array_key_first($Y) . ' – ' . array_key_last($Y) . ' · ' . ws_s('Jedes Band ist ein Jahr: blau kühler, rot wärmer als der Durchschnitt aller Jahre', 'Each stripe is one year: blue cooler, red warmer than the average of all years', 'Chaque bande est une année : bleu plus frais, rouge plus chaud que la moyenne') . ' (' . ws_n($mit) . ' °C).</p>';
}

/* ---------------------------------------------------------------- Klimatabelle */
function ws_block_klima($b, $D)
{
    $M = ws_monatswerte(); if (count($M) < 2) return ws_zu_wenig();
    $j0 = (int)date('Y'); $mitT = []; $mitR = [];
    for ($m = 1; $m <= 12; $m++) { $t = []; $r = []; foreach ($M as $j => $x) { if ($j === $j0 && count($M) > 1) continue; $a = $x[$m] ?? null; if ($a && $a['tn'] >= 20) $t[] = $a['ts'] / $a['tn']; if ($a && $a['rn'] >= 25) $r[] = $a['r']; }
        $mitT[$m] = $t ? array_sum($t) / count($t) : null; $mitR[$m] = $r ? array_sum($r) / count($r) : null; }
    $h = '<div class="ws-tabelle-rahmen"><table class="ws-tabelle"><thead><tr><th>' . ws_s('Monat', 'Month', 'Mois') . '</th><th>Ø ' . ws_s('Temperatur', 'Temperature', 'Température') . '</th><th>' . $j0 . '</th><th>±</th><th>Ø ' . ws_s('Regen', 'Rain', 'Pluie') . '</th><th>' . $j0 . '</th><th>%</th></tr></thead><tbody>';
    for ($m = 1; $m <= 12; $m++) { $a = $M[$j0][$m] ?? null; $t = $a && $a['tn'] ? $a['ts'] / $a['tn'] : null; $r = $a ? $a['r'] : null; $dt = $t !== null && $mitT[$m] !== null ? $t - $mitT[$m] : null;
        if ($m > (int)date('n')) { $t = $r = $dt = null; } $lauf = $m === (int)date('n') ? ' *' : '';
        $h .= '<tr><th>' . ws_h(ws_monatsname($m)) . '</th><td>' . ws_nt($mitT[$m]) . ' ' . ws_et() . '</td><td>' . ws_nt($t) . $lauf . '</td><td style="color:' . ($dt === null ? 'inherit' : ($dt >= 0 ? '#dc2626' : '#2563eb')) . '">' . ($dt === null ? '–' : ($dt >= 0 ? '+' : '') . ws_n(ws_umr('td', $dt))) . '</td><td>' . ws_nr($mitR[$m], ws_einheiten()['regen'] === 'in' ? 1 : 0) . ' ' . ws_er() . '</td><td>' . ws_nr($r, ws_einheiten()['regen'] === 'in' ? 1 : 0) . $lauf . '</td><td>' . ($r !== null && $mitR[$m] ? round($r * 100 / $mitR[$m]) . ' %' : '–') . '</td></tr>'; }
    return $h . '</tbody></table></div><p class="ws-quelle">' . ws_s('Ø = Mittel der früheren Jahre', 'Ø = mean of the previous years', 'Ø = moyenne des années précédentes') . ' (' . array_key_first($M) . '–' . (count($M) > 1 ? $j0 - 1 : $j0) . ') · * ' . ws_s('laufender Monat, noch nicht vollständig', 'current month, not yet complete', 'mois en cours, pas encore complet') . '</p>';
}

/* ---------------------------------------------------------------- Gradtage, Frost- und Hitzetage */
function ws_kennzahlen_jahr($j, $bisMd = null)
{
    $K = ['hgt' => 0, 'frost' => 0, 'eis' => 0, 'sommer' => 0, 'hitze' => 0, 'tropen' => 0, 'regentage' => 0, 'regen' => 0, 'tage' => 0];
    foreach (ws_tage() as $d => $x) { if ((int)substr($d, 0, 4) !== $j || ($bisMd && substr($d, 5) > $bisMd)) continue; $K['tage']++;
        if ($x['tmit'] !== null && $x['tmit'] < 12) $K['hgt'] += 20 - $x['tmit'];
        if ($x['tmin'] !== null && $x['tmin'] < 0) $K['frost']++; if ($x['tmax'] !== null && $x['tmax'] < 0) $K['eis']++;
        if ($x['tmax'] !== null && $x['tmax'] >= 25) $K['sommer']++; if ($x['tmax'] !== null && $x['tmax'] >= 30) $K['hitze']++; if ($x['tmin'] !== null && $x['tmin'] >= 20) $K['tropen']++;
        if ($x['regen'] !== null) { $K['regen'] += $x['regen']; if ($x['regen'] >= 1) $K['regentage']++; } }
    return $K;
}
function ws_block_gradtage($b, $D)
{
    $j = (int)date('Y'); $A = ws_kennzahlen_jahr($j); $V = ws_kennzahlen_jahr($j - 1, date('m-d')); $VG = ws_kennzahlen_jahr($j - 1);
    if (!$A['tage']) return ws_zu_wenig();
    $Z = [['hgt', ws_s('Heizgradtage (20/12)', 'Heating degree days (20/12)', 'Degrés-jours de chauffage (20/12)'), 0], ['frost', ws_s('Frosttage (Tiefst unter 0 °C)', 'Frost days (low below 0 °C)', 'Jours de gel (min. < 0 °C)'), 0], ['eis', ws_s('Eistage (Höchst unter 0 °C)', 'Ice days (high below 0 °C)', 'Jours sans dégel (max. < 0 °C)'), 0],
        ['sommer', ws_s('Sommertage (ab 25 °C)', 'Summer days (25 °C or more)', 'Jours d\'été (≥ 25 °C)'), 0], ['hitze', ws_s('Hitzetage (ab 30 °C)', 'Hot days (30 °C or more)', 'Jours de canicule (≥ 30 °C)'), 0], ['tropen', ws_s('Tropennächte (Tiefst ab 20 °C)', 'Tropical nights (low 20 °C or more)', 'Nuits tropicales (min. ≥ 20 °C)'), 0],
        ['regentage', ws_s('Regentage (ab 1 mm)', 'Rain days (1 mm or more)', 'Jours de pluie (≥ 1 mm)'), 0], ['regen', ws_s('Regen (mm)', 'Rain (mm)', 'Pluie (mm)'), 0]];
    $h = '<div class="ws-tabelle-rahmen"><table class="ws-tabelle"><thead><tr><th></th><th>' . $j . ' ' . ws_s('bisher', 'so far', 'jusqu\'ici') . '</th><th>' . ($j - 1) . ' ' . ws_s('bis heute', 'to date', 'à cette date') . '</th><th>' . ($j - 1) . ' ' . ws_s('ganz', 'whole year', 'année entière') . '</th></tr></thead><tbody>';
    foreach ($Z as [$k, $n, $d]) $h .= '<tr><th>' . ws_h($n) . '</th><td><b>' . ws_n($A[$k], $d) . '</b></td><td>' . ($V['tage'] ? ws_n($V[$k], $d) : '–') . '</td><td>' . ($VG['tage'] ? ws_n($VG[$k], $d) : '–') . '</td></tr>';
    return $h . '</tbody></table></div><p class="ws-quelle">' . ws_s('Heizgradtage: Summe von (20 °C − Tagesmittel) an allen Tagen mit einem Mittel unter 12 °C.', 'Heating degree days: sum of (20 °C − daily mean) on all days with a mean below 12 °C.', 'Degrés-jours : somme de (20 °C − moyenne du jour) pour tous les jours dont la moyenne est inférieure à 12 °C.') . '</p>';
}

/* ---------------------------------------------------------------- Garten und Landwirtschaft */
function ws_block_garten($b, $D)
{
    $T = ws_tage(); $j = (int)date('Y'); $gts = 0; $veg = null; $wgt = 0; $letzterFrost = null; $ersterFrost = null; $n = 0;
    foreach ($T as $d => $x) { if ((int)substr($d, 0, 4) !== $j) continue; $n++; $m = (int)substr($d, 5, 2);
        if ($x['tmit'] !== null && $x['tmit'] > 0) { $gts += $x['tmit'] * ($m === 1 ? 0.5 : ($m === 2 ? 0.75 : 1)); if ($veg === null && $gts >= 200) $veg = $d; }
        if ($x['tmit'] !== null) $wgt += max(0, $x['tmit'] - 5);
        if ($x['tmin'] !== null && $x['tmin'] < 0) { if ($m <= 6) $letzterFrost = $d; elseif ($ersterFrost === null) $ersterFrost = $d; } }
    if (!$n) return ws_zu_wenig();
    $kart = function ($titel, $wert, $txt) { return '<div class="ws-kachel"><span>' . ws_h($titel) . '</span><b>' . $wert . '</b><small>' . ws_h($txt) . '</small></div>'; };
    $dat = function ($d) { return $d ? ws_h(ws_datum(strtotime($d), false)) : '–'; };
    return '<div class="ws-kacheln">'
        . $kart(ws_s('Grünlandtemperatursumme', 'Grassland temperature sum', 'Somme des températures (prairies)'), ws_n($gts, 0) . ' °C', $veg ? ws_s('Vegetationsbeginn (200 °C) am ', 'Start of vegetation (200 °C) on ', 'Début de végétation (200 °C) le ') . ws_datum(strtotime($veg), false) : ws_s('Vegetationsbeginn bei 200 °C', 'Vegetation starts at 200 °C', 'La végétation démarre à 200 °C'))
        . $kart(ws_s('Wachstumsgradtage (Basis 5 °C)', 'Growing degree days (base 5 °C)', 'Degrés-jours de croissance (base 5 °C)'), ws_n($wgt, 0), ws_s('seit 1. Januar', 'since 1 January', 'depuis le 1er janvier'))
        . $kart(ws_s('Letzter Frost im Frühling', 'Last spring frost', 'Dernier gel de printemps'), $dat($letzterFrost), ws_s('Tiefstwert unter 0 °C', 'low below 0 °C', 'minimum < 0 °C'))
        . $kart(ws_s('Erster Frost im Herbst', 'First autumn frost', 'Premier gel d\'automne'), $dat($ersterFrost), $letzterFrost && $ersterFrost ? round((strtotime($ersterFrost) - strtotime($letzterFrost)) / 86400) . ' ' . ws_s('frostfreie Tage', 'frost-free days', 'jours sans gel') : '')
        . '</div>';
}

/* ---------------------------------------------------------------- Gefühlte Temperatur und Schätzungen */
function ws_block_gefuehlt($b, $D)
{
    $o = ws_aktuell(); $t = $o['temp']; if ($t === null) return '';
    $v = $o['wind']; $rh = $o['feuchte']; $td = $o['taupunkt']; $hoehe = (int)ws_e('station.hoehe');
    $wc = ($v !== null && $t <= 10 && $v > 4.8) ? 13.12 + 0.6215 * $t - 11.37 * pow($v, 0.16) + 0.3965 * $t * pow($v, 0.16) : null;
    $hi = null; if ($rh !== null && $t >= 26.7 && $rh >= 40) { $F = $t * 9 / 5 + 32; $x = -42.379 + 2.04901523 * $F + 10.14333127 * $rh - 0.22475541 * $F * $rh - 0.00683783 * $F * $F - 0.05481717 * $rh * $rh + 0.00122874 * $F * $F * $rh + 0.00085282 * $F * $rh * $rh - 0.00000199 * $F * $F * $rh * $rh; $hi = ($x - 32) * 5 / 9; }
    $gef = $wc ?? $hi ?? $t;
    $wolke = ($td !== null) ? max(0, ($t - $td) * 125) : null;
    $null = $hoehe + max(-$hoehe, $t / 0.0065); $schnee = max(0, $null - 300);
    $kart = function ($titel, $wert, $txt) { return '<div class="ws-kachel"><span>' . ws_h($titel) . '</span><b>' . $wert . '</b><small>' . ws_h($txt) . '</small></div>'; };
    return '<div class="ws-kacheln">'
        . $kart(ws_s('Gefühlte Temperatur', 'Feels like', 'Température ressentie'), ws_nt($gef) . ' ' . ws_et(), $wc !== null ? ws_s('Windchill', 'wind chill', 'refroidissement éolien') : ($hi !== null ? ws_s('Hitzeindex', 'heat index', 'indice de chaleur') : ws_s('wie gemessen', 'as measured', 'comme mesurée')))
        . ($wolke !== null ? $kart(ws_s('Wolkenuntergrenze (geschätzt)', 'Cloud base (estimated)', 'Base des nuages (estimée)'), ws_n($hoehe + $wolke, 0) . ' m', ws_n($wolke, 0) . ' m ' . ws_s('über der Station', 'above the station', 'au-dessus de la station')) : '')
        . $kart(ws_s('Nullgradgrenze (geschätzt)', 'Freezing level (estimated)', 'Isotherme zéro (estimé)'), ws_n(round($null / 50) * 50, 0) . ' m', ws_s('aus der Bodentemperatur', 'from the ground temperature', 'à partir de la température au sol'))
        . $kart(ws_s('Schneefallgrenze (grob)', 'Snow line (rough)', 'Limite pluie-neige (approx.)'), ws_n(round($schnee / 50) * 50, 0) . ' m', ws_s('etwa 300 m unter der Nullgradgrenze', 'about 300 m below the freezing level', 'environ 300 m sous l\'isotherme zéro'))
        . '</div><p class="ws-quelle">' . ws_s('Schätzungen aus den Bodenwerten der Station – die wirkliche Lage in der Höhe kann deutlich abweichen.', 'Estimates from the station\'s ground values – the real situation aloft may differ considerably.', 'Estimations à partir des valeurs au sol – la situation réelle en altitude peut différer nettement.') . '</p>';
}

/* ---------------------------------------------------------------- Schneehöhe pro Winter */
function ws_block_schneesaison($b, $D)
{
    // Tageswerte: Schneesensor (Aufzeichnung) und Handmessungen (Admin «Schneehöhe», kern/eigene.php) – bei gleichem Tag gilt die Handmessung
    $S = []; $NEU = []; $HAND = []; $tagNr = function ($d, $sa) { return (int)floor((strtotime($d . ' 12:00') - strtotime("$sa-07-01")) / 86400); };
    foreach (ws_tage() as $d => $x) { if ($x['schnee'] === null) continue; $sa = ws_schnee_saison($d); $S[$sa][$tagNr($d, $sa)] = (float)$x['schnee']; }
    foreach (ws_schnee_messungen() as $m) { if (!is_numeric($m['hoehe'] ?? null)) continue; $sa = ws_schnee_saison($m['tag']); $n = $tagNr($m['tag'], $sa); $S[$sa][$n] = (float)$m['hoehe']; $HAND[$sa][$n] = 1; if (isset($m['neu']) && is_numeric($m['neu'])) $NEU[$sa][$n] = (float)$m['neu']; }
    if (!$S) return ws_admin_eingeloggt_still() ? '<p class="ws-leer">' . ws_s('Noch keine Schneehöhe: Sensor «Schneehöhe» unter «Messwerte» einschalten oder im Admin unter «Schneehöhe» von Hand eintragen.', 'No snow depth yet: switch on the «Snow depth» sensor under «Readings» or enter it by hand in the admin under «Snow depth».', 'Pas encore de hauteur de neige : activez le capteur sous « Mesures » ou saisissez-la à la main sous « Hauteur de neige ».') . '</p>' : '';
    ksort($S); $S = array_slice($S, -(int)ws_bw($b, 'saisons'), null, true); $akt = array_key_last($S);
    $vm = max(9, min(12, (int)(ws_e('schnee.von') ?: 10))); $bm = max(3, min(6, (int)(ws_e('schnee.bis') ?: 5)));
    $von = (int)floor((strtotime(sprintf('2001-%02d-01', $vm)) - strtotime('2001-07-01')) / 86400); $bis = (int)floor((strtotime(sprintf('2002-%02d-01', $bm + 1)) - strtotime('2001-07-01')) / 86400) - 1;
    $U = function ($v) { return ws_umr('s', $v); }; $zoll = ws_einheiten()['regen'] === 'in'; $e = ws_einh_text('s');
    $max = $zoll ? 4 : 10; foreach ($S as $v) foreach ($v as $d => $w) if ($d >= $von && $d <= $bis) $max = max($max, $U($w)); $sch = $zoll ? 4 : 10; $max = ceil($max / $sch) * $sch;
    $W = 720; $H = 250; $l = 40; $r = 64; $o = 10; $u = 26;
    $x = function ($d) use ($W, $l, $r, $von, $bis) { return round($l + ($d - $von) * ($W - $l - $r) / max(1, $bis - $von), 1); }; $y = function ($v) use ($H, $o, $u, $max) { return round($H - $u - ($H - $o - $u) * $v / $max, 1); };
    $s = '<div class="ws-scroll"><svg class="ws-svg ws-svg-breit" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . ws_h(ws_s('Schneehöhe pro Winter', 'Snow depth per winter', 'Hauteur de neige par hiver')) . '">';
    for ($i = 0; $i <= 4; $i++) { $v = $max * $i / 4; $s .= '<line class="ws-svg-gitter" x1="' . $l . '" x2="' . ($W - $r) . '" y1="' . $y($v) . '" y2="' . $y($v) . '"/><text x="' . ($l - 6) . '" y="' . ($y($v) + 4) . '" text-anchor="end">' . ws_n($v, 0) . '</text>'; }
    for ($m = $vm; ; $m = $m % 12 + 1) { $d = (int)floor((strtotime((($m >= 7) ? 2001 : 2002) . sprintf('-%02d-01', $m)) - strtotime('2001-07-01')) / 86400); $s .= '<text x="' . ($x($d) + 2) . '" y="' . ($H - 8) . '" class="ws-svg-klein">' . ws_h(ws_monat_kurz($m)) . '</text>'; if ($m === $bm) break; }
    if (!empty(ws_bw($b, 'neuschnee')) && !empty($NEU[$akt])) {   // Neuschnee des aktuellen Winters als Balken
        $bw = max(2, ($W - $l - $r) / max(1, $bis - $von) * 0.8);
        foreach ($NEU[$akt] as $d => $n) if ($d >= $von && $d <= $bis && $n > 0) $s .= '<rect x="' . round($x($d) - $bw / 2, 1) . '" y="' . $y($U($n)) . '" width="' . round($bw, 1) . '" height="' . round($y(0) - $y($U($n)), 1) . '" fill="#93c5fd" opacity=".75"><title>' . ws_h(ws_s('Neuschnee', 'New snow', 'Neige fraîche') . ' ' . ws_n($U($n), $zoll ? 1 : 0) . ' ' . $e) . '</title></rect>';
    }
    $F = ['#94a3b8', '#60a5fa', '#a78bfa', '#34d399', '#fbbf24', '#f97316']; $k = count($S); $i = 0;
    foreach ($S as $sa => $v) { ksort($v); $pts = []; $ld = null; $ist = $sa === $akt;
        $seg = []; $teil = []; $vd = null;   // Lücken über 14 Tage (keine Messung) nicht verbinden
        foreach ($v as $d => $w) if ($d >= $von && $d <= $bis) { if ($vd !== null && $d - $vd > 14) { $seg[] = $teil; $teil = []; } $teil[] = $x($d) . ',' . $y($U($w)); $pts[] = $x($d) . ',' . $y($U($w)); $ld = $d; $vd = $d; }
        if ($teil) $seg[] = $teil;
        $farbe = ++$i === $k ? 'var(--ws-akzent)' : $F[$i % 6];
        if ($ist && count($pts) > 1 && count($seg) === 1) $s .= '<polygon points="' . $x(array_key_first(array_filter($v, function ($dd) use ($von, $bis) { return $dd >= $von && $dd <= $bis; }, ARRAY_FILTER_USE_KEY))) . ',' . $y(0) . ' ' . implode(' ', $pts) . ' ' . $x($ld) . ',' . $y(0) . '" fill="' . $farbe . '" opacity=".14"/>';
        foreach ($seg as $tt) $s .= count($tt) > 1 ? '<polyline points="' . implode(' ', $tt) . '" fill="none" stroke="' . $farbe . '" stroke-width="' . ($ist ? 3 : 1.8) . '" stroke-linejoin="round"/>' : '<circle cx="' . explode(',', $tt[0])[0] . '" cy="' . explode(',', $tt[0])[1] . '" r="2.5" fill="' . $farbe . '"/>';
        if ($pts) $s .= '<text x="' . ($x($ld) + 6) . '" y="' . ($y($U($v[$ld])) + 4) . '" fill="' . $farbe . '" class="ws-svg-label">' . $sa . '/' . substr((string)($sa + 1), 2) . '</text>';
        if ($ist && !empty($HAND[$sa])) foreach ($HAND[$sa] as $d => $_) if ($d >= $von && $d <= $bis) $s .= '<circle cx="' . $x($d) . '" cy="' . $y($U($v[$d])) . '" r="3" fill="var(--ws-flaeche, #fff)" stroke="' . $farbe . '" stroke-width="1.5"><title>' . ws_h(date('d.m.', strtotime("$sa-07-01 +$d days")) . ': ' . ws_n($U($v[$d]), $zoll ? 1 : 0) . ' ' . $e . ' (' . ws_s('Handmessung', 'manual reading', 'mesure manuelle') . ')') . '</title></circle>';
    }
    $s .= '</svg></div>';
    $q = '<p class="ws-quelle">' . ws_s('Schneehöhe', 'Snow depth', 'Hauteur de neige') . ' (' . $e . '), ' . ws_monatsname($vm) . ' – ' . ws_monatsname($bm) . (!empty($HAND) ? ' · ○ ' . ws_s('Handmessung', 'manual reading', 'mesure manuelle') : '') . (!empty(ws_bw($b, 'neuschnee')) && !empty($NEU[$akt]) ? ' · <span style="color:#60a5fa">▮</span> ' . ws_s('Neuschnee', 'new snow', 'neige fraîche') : '') . '</p>';
    if (!empty(ws_bw($b, 'zusammenfassung'))) {   // Zahlen zum aktuellen Winter
        $v = $S[$akt]; $mx = max($v); $mxd = array_search($mx, $v, true); $tage = count(array_filter($v, function ($w) { return $w >= 1; }));
        $mitSchnee = array_keys(array_filter($v, function ($w) { return $w >= 1; })); $dat = function ($d) use ($akt) { return ws_datum(strtotime("$akt-07-01 +$d days"), false); };
        $kart = function ($t, $w) { return '<div class="ws-kachel"><span>' . ws_h($t) . '</span><b>' . $w . '</b></div>'; };
        $q = '<div class="ws-kacheln">' . $kart(ws_s('Winter', 'Winter', 'Hiver'), $akt . '/' . substr((string)($akt + 1), 2))
            . $kart(ws_s('Grösste Schneehöhe', 'Greatest snow depth', 'Hauteur maximale'), ws_n($U($mx), $zoll ? 1 : 0) . ' <small>' . $e . '</small>' . ($mx > 0 ? '<small> · ' . ws_h($dat($mxd)) . '</small>' : ''))
            . $kart(ws_s('Tage mit Schneedecke', 'Days with snow cover', 'Jours avec neige au sol'), (string)$tage)
            . (!empty($NEU[$akt]) ? $kart(ws_s('Neuschnee gesamt', 'Total new snow', 'Neige fraîche totale'), ws_n($U(array_sum($NEU[$akt])), $zoll ? 1 : 0) . ' <small>' . $e . '</small>') : '')
            . ($mitSchnee ? $kart(ws_s('Erster / letzter Schneetag', 'First / last snow day', 'Premier / dernier jour de neige'), '<small>' . ws_h($dat(min($mitSchnee))) . ' – ' . ws_h($dat(max($mitSchnee))) . '</small>') : '') . '</div>' . $q;
    }
    return $s . $q;
}

/* ---------------------------------------------------------------- Astronomie */
function ws_block_astro($b, $D)
{
    $ll = ws_station_ll(); if (!$ll) return ws_kein_standort(); [$la, $lo] = $ll;
    $W = 720; $H = 200; $l = 40; $r = 12; $o = 10; $u = 26; $pts = []; $jahr = (int)date('Y'); $max = 0; $min = 24; $L = [];
    for ($d = 0; $d < 365; $d += 2) { $t = mktime(12, 0, 0, 1, 1 + $d, $jahr); $s = date_sun_info($t, $la, $lo); $dl = (is_int($s['sunset']) && is_int($s['sunrise'])) ? ($s['sunset'] - $s['sunrise']) / 3600 : (($s['sunrise'] === true) ? 24 : 0); $L[$d] = $dl; $max = max($max, $dl); $min = min($min, $dl); }
    $ymin = floor($min) - 1; $ymax = ceil($max) + 1; $x = function ($d) use ($W, $l, $r) { return round($l + $d * ($W - $l - $r) / 364, 1); }; $y = function ($v) use ($H, $o, $u, $ymin, $ymax) { return round($H - $u - ($H - $o - $u) * ($v - $ymin) / ($ymax - $ymin), 1); };
    foreach ($L as $d => $v) $pts[] = $x($d) . ',' . $y($v);
    $heute = (int)date('z'); $sh = date_sun_info(time(), $la, $lo); $dlh = (is_int($sh['sunset']) && is_int($sh['sunrise'])) ? ($sh['sunset'] - $sh['sunrise']) / 3600 : 0;
    $svg = '<div class="ws-scroll"><svg class="ws-svg ws-svg-breit" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . ws_h(ws_s('Tageslänge im Jahr', 'Day length over the year', 'Durée du jour sur l\'année')) . '">';
    for ($v = $ymin; $v <= $ymax; $v += 2) $svg .= '<line class="ws-svg-gitter" x1="' . $l . '" x2="' . ($W - $r) . '" y1="' . $y($v) . '" y2="' . $y($v) . '"/><text x="' . ($l - 6) . '" y="' . ($y($v) + 4) . '" text-anchor="end">' . $v . ' h</text>';
    for ($m = 1; $m <= 12; $m++) $svg .= '<text x="' . $x((int)date('z', mktime(0, 0, 0, $m, 1, $jahr)) + 14) . '" y="' . ($H - 8) . '" text-anchor="middle" class="ws-svg-klein">' . ws_h(ws_monat_kurz($m)) . '</text>';
    $svg .= '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="#f59e0b" stroke-width="3"/><circle cx="' . $x($heute) . '" cy="' . $y($dlh) . '" r="6" fill="var(--ws-akzent)" stroke="#fff" stroke-width="2"/></svg></div>';
    $zeit = function ($t) { return is_int($t) ? date('H:i', $t) : '–'; };
    $syn = 29.530588853; $neu0 = 947182440; $alter = fmod((time() - $neu0) / 86400, $syn); if ($alter < 0) $alter += $syn;
    $naechsterVoll = time() + (fmod(14.765 - $alter + $syn, $syn)) * 86400; $naechsterNeu = time() + ($syn - $alter) * 86400;
    $h = $svg . '<div class="ws-tabelle-rahmen"><table class="ws-tabelle"><tbody>'
        . '<tr><th>' . ws_s('Tageslänge heute', 'Day length today', 'Durée du jour') . '</th><td><b>' . floor($dlh) . ' h ' . sprintf('%02d', round(($dlh - floor($dlh)) * 60)) . ' min</b></td></tr>'
        . '<tr><th>' . ws_s('Sonnenaufgang / -untergang', 'Sunrise / sunset', 'Lever / coucher du soleil') . '</th><td>' . $zeit($sh['sunrise']) . ' / ' . $zeit($sh['sunset']) . '</td></tr>'
        . '<tr><th>' . ws_s('Bürgerliche Dämmerung', 'Civil twilight', 'Crépuscule civil') . '</th><td>' . $zeit($sh['civil_twilight_begin']) . ' / ' . $zeit($sh['civil_twilight_end']) . '</td></tr>'
        . '<tr><th>' . ws_s('Nautische Dämmerung', 'Nautical twilight', 'Crépuscule nautique') . '</th><td>' . $zeit($sh['nautical_twilight_begin']) . ' / ' . $zeit($sh['nautical_twilight_end']) . '</td></tr>'
        . '<tr><th>' . ws_s('Astronomische Dämmerung', 'Astronomical twilight', 'Crépuscule astronomique') . '</th><td>' . $zeit($sh['astronomical_twilight_begin']) . ' / ' . $zeit($sh['astronomical_twilight_end']) . '</td></tr>'
        . '<tr><th>' . ws_s('Nächster Vollmond', 'Next full moon', 'Prochaine pleine lune') . '</th><td>🌕 ' . ws_h(ws_datum((int)$naechsterVoll, false)) . '</td></tr>'
        . '<tr><th>' . ws_s('Nächster Neumond', 'Next new moon', 'Prochaine nouvelle lune') . '</th><td>🌑 ' . ws_h(ws_datum((int)$naechsterNeu, false)) . '</td></tr></tbody></table></div>';
    return $h;
}

/* ---------------------------------------------------------------- Archiv-Kalender */
function ws_block_archiv($b, $D)
{
    $T = ws_tage(); if (!$T) return ws_zu_wenig();
    $seite = preg_replace('/[^a-z0-9-]/', '', (string)($_GET['seite'] ?? 'start')) ?: 'start';
    $tag = preg_match('/^\d{4}-\d\d-\d\d$/', (string)($_GET['tag'] ?? '')) ? (string)$_GET['tag'] : null;
    $mon = preg_match('/^\d{4}-\d\d$/', (string)($_GET['monat'] ?? '')) ? (string)$_GET['monat'] : ($tag ? substr($tag, 0, 7) : date('Y-m'));
    $t0 = strtotime("$mon-01"); $vor = date('Y-m', strtotime('-1 month', $t0)); $nach = date('Y-m', strtotime('+1 month', $t0)); $erster = substr(array_key_first($T), 0, 7);
    $h = '<div class="ws-archiv"><div class="ws-archiv-kopf">' . ($mon > $erster ? '<a href="' . ws_h(ws_link($seite, ['monat' => $vor])) . '" aria-label="' . ws_h(ws_s('voriger Monat', 'previous month', 'mois précédent')) . '">‹</a>' : '<span></span>')
        . '<b>' . ws_h(ws_monatsname((int)date('n', $t0)) . ' ' . date('Y', $t0)) . '</b>' . ($nach <= date('Y-m') ? '<a href="' . ws_h(ws_link($seite, ['monat' => $nach])) . '" aria-label="' . ws_h(ws_s('nächster Monat', 'next month', 'mois suivant')) . '">›</a>' : '<span></span>') . '</div>';
    $h .= '<div class="ws-archiv-raster">';
    for ($i = 1; $i <= 7; $i++) $h .= '<span class="ws-archiv-wt">' . ws_h(ws_wochentag(strtotime("monday this week +" . ($i - 1) . " days"))) . '</span>';
    $h .= str_repeat('<span></span>', ((int)date('N', $t0)) - 1);
    for ($d = 1; $d <= (int)date('t', $t0); $d++) { $dd = sprintf('%s-%02d', $mon, $d); $x = $T[$dd] ?? null;
        $inh = '<em>' . $d . '</em>' . ($x ? '<small ' . ws_tstil($x['tmax']) . '>' . ws_nt($x['tmax'], 0) . '°</small><small>' . ws_nt($x['tmin'], 0) . '°</small>' . ($x['regen'] >= 0.2 ? '<i>💧</i>' : '') : '');
        $h .= $x ? '<a href="' . ws_h(ws_link($seite, ['tag' => $dd])) . '"' . ($dd === $tag ? ' aria-current="date"' : '') . '>' . $inh . '</a>' : '<span class="ws-archiv-leer">' . $inh . '</span>'; }
    $h .= '</div>';
    if ($tag && isset($T[$tag])) { $x = $T[$tag];
        $h .= '<h3>' . ws_h(ws_wochentag(strtotime($tag), false) . ', ' . ws_datum(strtotime($tag), false)) . '</h3><div class="ws-kacheln">';
        foreach ([[ws_s('Höchst', 'High', 'Max.'), $x['tmax'] === null ? null : ws_nt($x['tmax']), ws_et()], [ws_s('Tiefst', 'Low', 'Min.'), $x['tmin'] === null ? null : ws_nt($x['tmin']), ws_et()], [ws_s('Mittel', 'Mean', 'Moyenne'), $x['tmit'] === null ? null : ws_nt($x['tmit']), ws_et()], [ws_s('Regen', 'Rain', 'Pluie'), $x['regen'] === null ? null : ws_nr($x['regen']), ws_er()], [ws_s('Böe', 'Gust', 'Rafale'), $x['bmax'] === null ? null : ws_nw($x['bmax']), ws_ew()], [ws_s('Luftdruck', 'Pressure', 'Pression'), $x['pmax'] !== null ? ws_np($x['pmin']) . ' – ' . ws_np($x['pmax']) : null, ws_einh_text('p')]] as $k)
            $h .= '<div class="ws-kachel"><span>' . ws_h($k[0]) . '</span><b>' . ($k[1] === null ? '–' : $k[1]) . ' <small>' . $k[2] . '</small></b></div>';
        $h .= '</div>';
        if (ws_tag_zeilen($tag)) $h .= '<div class="wu-diagramm" data-verlauf="' . ws_h(ws_station_url('verlauf.php?tag=' . $tag)) . '" data-art="temperatur" data-stunden="24" data-titel="' . ws_h(ws_s('Temperatur', 'Temperature', 'Température')) . '" data-vorlage="' . ws_h($D['diagramme']) . '" data-fuss="0" data-sprache="' . ws_sprache() . '" data-hoehe="240"></div>'
            . (ws_sensor('regen') ? '<div class="wu-diagramm" data-verlauf="' . ws_h(ws_station_url('verlauf.php?tag=' . $tag)) . '" data-art="regen" data-stunden="24" data-titel="' . ws_h(ws_s('Regen pro Stunde', 'Rain per hour', 'Pluie par heure')) . '" data-vorlage="' . ws_h($D['diagramme']) . '" data-fuss="0" data-sprache="' . ws_sprache() . '" data-hoehe="180"></div>' : ''); }
    return $h . '</div>';
}

/* ---------------------------------------------------------------- Monatsbericht */
function ws_block_monatsbericht($b, $D)
{
    $T = ws_tage(); if (!$T) return ws_zu_wenig();
    $seite = preg_replace('/[^a-z0-9-]/', '', (string)($_GET['seite'] ?? 'start')) ?: 'start';
    $mon = preg_match('/^\d{4}-\d\d$/', (string)($_GET['monat'] ?? '')) ? (string)$_GET['monat'] : date('Y-m'); $t0 = strtotime("$mon-01");
    $Z = array_filter($T, function ($d) use ($mon) { return strncmp($d, $mon, 7) === 0; }, ARRAY_FILTER_USE_KEY);
    $vor = date('Y-m', strtotime('-1 month', $t0)); $nach = date('Y-m', strtotime('+1 month', $t0));
    $h = '<div class="ws-monatsbericht"><div class="ws-archiv-kopf"><a href="' . ws_h(ws_link($seite, ['monat' => $vor])) . '">‹</a><b>' . ws_h(ws_monatsname((int)date('n', $t0)) . ' ' . date('Y', $t0)) . '</b>' . ($nach <= date('Y-m') ? '<a href="' . ws_h(ws_link($seite, ['monat' => $nach])) . '">›</a>' : '<span></span>')
        . '<button type="button" class="ws-knopf ws-drucken" onclick="window.print()">🖨 ' . ws_s('Drucken', 'Print', 'Imprimer') . '</button></div>';
    if (!$Z) return $h . ws_zu_wenig() . '</div>';
    $h .= '<div class="ws-tabelle-rahmen"><table class="ws-tabelle ws-tabelle-eng"><thead><tr><th>' . ws_s('Tag', 'Day', 'Jour') . '</th><th>' . ws_s('Höchst', 'High', 'Max.') . '</th><th>' . ws_s('Tiefst', 'Low', 'Min.') . '</th><th>' . ws_s('Mittel', 'Mean', 'Moy.') . '</th><th>' . ws_s('Feuchte', 'Hum.', 'Hum.') . '</th><th>' . ws_s('Regen', 'Rain', 'Pluie') . '</th><th>' . ws_s('Böe', 'Gust', 'Rafale') . '</th><th>' . ws_s('Druck', 'Pres.', 'Pres.') . '</th></tr></thead><tbody>';
    $A = ['tmax' => [], 'tmin' => [], 'tmit' => [], 'fmit' => [], 'regen' => [], 'bmax' => [], 'pmax' => []];
    foreach ($Z as $d => $x) { foreach ($A as $k => $_) if ($x[$k] !== null) $A[$k][] = $x[$k];
        $h .= '<tr><th>' . ws_h(ws_wochentag(strtotime($d)) . ' ' . (int)substr($d, 8)) . '</th><td ' . ws_tstil($x['tmax']) . '><b>' . ws_nt($x['tmax']) . '</b></td><td>' . ws_nt($x['tmin']) . '</td><td>' . ws_nt($x['tmit']) . '</td><td>' . ws_n($x['fmit'], 0) . '</td><td>' . ws_nr($x['regen']) . '</td><td>' . ws_nw($x['bmax']) . '</td><td>' . ws_np($x['pmax']) . '</td></tr>'; }
    $mit = function ($a) { return $a ? array_sum($a) / count($a) : null; };
    $h .= '</tbody><tfoot><tr><th>Ø / Σ</th><td>' . ws_nt($mit($A['tmax'])) . '</td><td>' . ws_nt($mit($A['tmin'])) . '</td><td><b>' . ws_nt($mit($A['tmit'])) . '</b></td><td>' . ws_n($mit($A['fmit']), 0) . '</td><td><b>' . ws_nr(array_sum($A['regen'])) . '</b></td><td>' . ws_nw($A['bmax'] ? max($A['bmax']) : null) . '</td><td></td></tr></tfoot></table></div>';
    $K = ['frost' => 0, 'sommer' => 0, 'regentage' => 0]; foreach ($Z as $x) { if ($x['tmin'] !== null && $x['tmin'] < 0) $K['frost']++; if ($x['tmax'] !== null && $x['tmax'] >= 25) $K['sommer']++; if ($x['regen'] !== null && $x['regen'] >= 1) $K['regentage']++; }
    $h .= '<p class="ws-quelle">' . ws_s('Höchstwert', 'Highest', 'Maximum') . ' ' . ws_nt($A['tmax'] ? max($A['tmax']) : null) . ' ' . ws_et() . ' · ' . ws_s('Tiefstwert', 'Lowest', 'Minimum') . ' ' . ws_nt($A['tmin'] ? min($A['tmin']) : null) . ' ' . ws_et() . ' · ' . $K['frost'] . ' ' . ws_s('Frosttage', 'frost days', 'jours de gel') . ' · ' . $K['sommer'] . ' ' . ws_s('Sommertage', 'summer days', 'jours d\'été') . ' · ' . $K['regentage'] . ' ' . ws_s('Regentage', 'rain days', 'jours de pluie') . ' · ' . ws_h(ws_tx(ws_e('station.titel'))) . '</p>';
    return $h . '</div>';
}

/* ---------------------------------------------------------------- Webcam-Zeitraffer */
function ws_block_zeitraffer($b, $D)
{
    $o = trim(str_replace('\\', '/', (string)ws_bw($b, 'ordner')), '/');
    if ($o === '' || ws_enthaelt($o, '..') || preg_match('#^(daten|kern|assets|designs)(/|$)#', $o) || !preg_match('#^[A-Za-z0-9._/-]+$#', $o)) return '';
    $dir = WS_PAKET . '/' . $o; if (!is_dir($dir)) return ws_admin_eingeloggt_still() ? '<p class="ws-leer">' . ws_s('Der Ordner «%s» wurde nicht gefunden. Lassen Sie Ihre Webcam-Software die Bilder mit Datum im Namen dorthin hochladen.', 'The folder «%s» was not found. Let your webcam software upload pictures with the date in the name there.', 'Le dossier « %s » est introuvable. Faites envoyer les images avec la date dans le nom par votre logiciel de webcam.') . '</p>' : '';
    $L = glob($dir . '/*.{jpg,jpeg,png,webp,JPG,JPEG}', GLOB_BRACE) ?: [];
    usort($L, function ($a, $c) { return filemtime($a) <=> filemtime($c); });
    $L = array_slice($L, -(int)ws_bw($b, 'anzahl')); if (count($L) < 2) return '';
    $bilder = array_map(function ($f) use ($o) { return ['u' => WS_URL . $o . '/' . rawurlencode(basename($f)) . '?v=' . filemtime($f), 't' => date('d.m. H:i', filemtime($f))]; }, $L);
    ws_skript_dazu('wetter-bloecke.js');
    return '<div class="ws-zeitraffer" data-ws-zeitraffer="' . ws_h(json_encode(['b' => $bilder, 'ms' => (int)ws_bw($b, 'tempo')], JSON_UNESCAPED_SLASHES)) . '"><div class="ws-zr-bild"><img src="' . ws_h(end($bilder)['u']) . '" alt="' . ws_h(ws_s('Webcam-Zeitraffer', 'Webcam time-lapse', 'Accéléré de la webcam')) . '"><span class="ws-zr-zeit">' . ws_h(end($bilder)['t']) . '</span></div>'
        . '<div class="ws-zr-leiste"><button type="button" class="ws-knopf" data-zr-los>▶</button><input type="range" min="0" max="' . (count($bilder) - 1) . '" value="' . (count($bilder) - 1) . '" aria-label="' . ws_h(ws_s('Bild', 'Picture', 'Image')) . '"></div></div>';
}
