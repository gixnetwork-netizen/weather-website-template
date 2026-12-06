<?php
/**
 * WWV · kern/seite.php – Seiten, Menü und Blöcke für die Besucherseite
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Jede Seite besteht aus Blöcken (Instrumente, Diagramm, Werte, Text, Bild, Galerie, News …). Reihenfolge, Breite und
 * Einstellungen jedes Blocks werden im Admin unter «Seiten & Menü» festgelegt (ziehen zum Verschieben).
 */
require_once WS_KERN . '/designs.php';
require_once WS_KERN . '/bloecke_extra.php';
require_once WS_KERN . '/wetter_bloecke.php';
require_once WS_KERN . '/nutzung.php';
require_once WS_KERN . '/wetterkarte.php';
require_once WS_KERN . '/darstellung.php';
require_once WS_KERN . '/extras.php';
require_once WS_KERN . '/karte.php';
require_once WS_KERN . '/besucher.php';

/** Blocktypen mit Namen (für den Admin) */
function ws_blocktypen()
{
    return [
        'begruessung' => 'Begrüssung mit aktueller Temperatur', 'instrumente' => 'Instrumente', 'werte' => 'Aktuelle Werte', 'tageswerte' => 'Heute: Höchst- und Tiefstwerte',
        'diagramm' => 'Diagramm', 'diagrammwahl' => 'Zeitraum-Auswahl für Diagramme', 'rekorde' => 'Rekorde', 'monate' => 'Monatswerte', 'sonne' => 'Sonne und Mond',
        'text' => 'Text (Editor)', 'bild' => 'Bild', 'galerie' => 'Bildergalerie', 'webcam' => 'Webcam-Bild', 'news' => 'News', 'stationsinfo' => 'Angaben zur Station',
        'kontakt' => 'Kontaktformular', 'freigabe' => 'Datennutzung und Lizenz', 'html' => 'Eigener HTML-Code',
    ] + array_map(function ($x) { return $x['name']; }, ws_bloecke_extra());
}

/** Messgrössen: Schlüssel in daten.php, Name, Einheit, Nachkommastellen, Sensor-Schalter */
function ws_messgroessen()
{
    $E = ws_einheiten(); $w = $E['wind'];
    $we = ws_einh_text('w'); $te = ws_einh_text('t'); $pe = ws_einh_text('p'); $re = ws_einh_text('r');
    $pst = $E['druck'] === 'inhg' ? 2 : ($E['druck'] === 'mmhg' ? 0 : 1); $rst = $E['regen'] === 'in' ? 2 : 1;
    return [
        'temp' => [ws_t('Temperatur'), $te, 1, 'temp'], 'taupunkt' => [ws_t('Taupunkt'), $te, 1, 'taupunkt'], 'feuchte' => [ws_t('Luftfeuchte'), '%', 0, 'feuchte'],
        'druck' => [ws_t('Luftdruck'), $pe, $pst, 'druck'], 'druckTendenz' => [ws_t('Drucktendenz'), $pe, $pst + ($E['druck'] === 'mmhg' ? 1 : 0), 'druck'],
        'wind' => [ws_t('Wind'), $we, $w === 'kmh' ? 0 : 1, 'wind'], 'boe' => [ws_t('Böen'), $we, $w === 'kmh' ? 0 : 1, 'boe'], 'richtung' => [ws_t('Windrichtung'), '°', 0, 'richtung'],
        'regenHeute' => [ws_t('Regen heute'), $re, $rst, 'regen'], 'regenRate' => [ws_t('Regenrate'), $re . '/h', $rst, 'regenrate'],
        'solar' => [ws_t('Sonnenstrahlung'), 'W/m²', 0, 'solar'], 'uv' => [ws_t('UV-Index'), '', 1, 'uv'], 'schnee' => [ws_t('Schneehöhe'), ws_einh_text('s'), $E['regen'] === 'in' ? 1 : 0, 'schnee'],
        'tempInnen' => [ws_t('Temperatur innen'), $te, 1, 'innen'], 'feuchteInnen' => [ws_t('Feuchte innen'), '%', 0, 'innen'],
    ];
}
/* ---------- Einheiten: Standard im Admin, Besucher können zwischen metrisch und imperial umschalten (?einheiten=m|i – ohne Cookie) ---------- */
/** gewählte Umschaltung des Besuchers: 'm', 'i' oder '' (= Standard) */
function ws_einheiten_wahl()
{
    if (!ws_e('einheiten_besucher')) return '';
    $q = (string)($_GET['einheiten'] ?? ''); return in_array($q, ['m', 'i'], true) ? $q : '';
}
/** System des Admin-Standards: 'i' bei °F, sonst 'm' */
function ws_einheiten_standard_system() { return (string)ws_e('einheiten.temp') === 'f' ? 'i' : 'm'; }
/** wirksame Einheiten ['temp' => c|f, 'wind' => kmh|ms|kn|mph, 'druck' => hpa|inhg|mmhg, 'regen' => mm|in] */
function ws_einheiten()
{
    $E = (array)ws_e('einheiten') + ['temp' => 'c', 'wind' => 'kmh', 'druck' => 'hpa', 'regen' => 'mm'];
    $E = ['temp' => in_array($E['temp'], ['c', 'f'], true) ? $E['temp'] : 'c', 'wind' => in_array($E['wind'], ['kmh', 'ms', 'kn', 'mph'], true) ? $E['wind'] : 'kmh',
        'druck' => in_array($E['druck'], ['hpa', 'inhg', 'mmhg'], true) ? $E['druck'] : 'hpa', 'regen' => in_array($E['regen'], ['mm', 'in'], true) ? $E['regen'] : 'mm'];
    $w = ws_einheiten_wahl();
    if ($w === 'i') $E = ['temp' => 'f', 'wind' => 'mph', 'druck' => 'inhg', 'regen' => 'in'];
    elseif ($w === 'm') $E = ['temp' => 'c', 'wind' => in_array($E['wind'], ['ms', 'kn'], true) ? $E['wind'] : 'kmh', 'druck' => $E['druck'] === 'mmhg' ? 'mmhg' : 'hpa', 'regen' => 'mm'];
    return $E;
}
/** Einheit als Text: t = Temperatur, w = Wind, p = Druck, r = Regen, s = Schnee */
function ws_einh_text($art)
{
    $E = ws_einheiten();
    switch ($art) {
        case 't': return $E['temp'] === 'f' ? '°F' : '°C';
        case 'w': return ['kmh' => 'km/h', 'ms' => 'm/s', 'kn' => 'kn', 'mph' => 'mph'][$E['wind']];
        case 'p': return ['hpa' => 'hPa', 'inhg' => 'inHg', 'mmhg' => 'mmHg'][$E['druck']];
        case 'r': return $E['regen'] === 'in' ? 'in' : 'mm';
        case 's': return $E['regen'] === 'in' ? 'in' : 'cm';
    }
    return '';
}
/** Wert aus der Grundeinheit (°C, km/h, hPa, mm, cm) umrechnen: t, td (Temperatur-Differenz), w, p, pd (Druck-Differenz), r, s */
function ws_umr($art, $v)
{
    if ($v === null || !is_numeric($v)) return $v === null ? null : $v;
    $v = (float)$v; $E = ws_einheiten();
    switch ($art) {
        case 't': return $E['temp'] === 'f' ? $v * 9 / 5 + 32 : $v;
        case 'td': return $E['temp'] === 'f' ? $v * 9 / 5 : $v;
        case 'w': return $E['wind'] === 'ms' ? $v / 3.6 : ($E['wind'] === 'kn' ? $v / 1.852 : ($E['wind'] === 'mph' ? $v / 1.609344 : $v));
        case 'p': case 'pd': return $E['druck'] === 'inhg' ? $v * 0.0295299830714 : ($E['druck'] === 'mmhg' ? $v * 0.750061683 : $v);
        case 'r': return $E['regen'] === 'in' ? $v / 25.4 : $v;
        case 's': return $E['regen'] === 'in' ? $v / 2.54 : $v;
    }
    return $v;
}
/** zu welcher Umrechnung gehört ein Messwert-Schlüssel? */
function ws_umr_art($k)
{
    return ['temp' => 't', 'taupunkt' => 't', 'tempInnen' => 't', 'tempMax' => 't', 'tempMin' => 't', 'wind' => 'w', 'boe' => 'w', 'druck' => 'p', 'druckTendenz' => 'pd',
        'regenHeute' => 'r', 'regenRate' => 'r', 'schnee' => 's'][$k] ?? '';
}
/** Umschalter °C / °F für Besucher (im Kopf neben der Sprachwahl) */
function ws_einheiten_knopf_html()
{
    if (!ws_e('einheiten_besucher')) return '';
    $akt = ws_einheiten()['temp'] === 'f' ? 'i' : 'm'; $std = ws_einheiten_standard_system();
    $h = '<nav class="ws-sprachen ws-einheitenwahl" aria-label="' . ws_h(ws_s('Einheiten', 'Units', 'Unités')) . '" data-ws-einheiten-std="' . $std . '">';
    foreach (['m' => ['°C', ws_s('Metrisch: °C, km/h, hPa, mm', 'Metric: °C, km/h, hPa, mm', 'Métrique : °C, km/h, hPa, mm')], 'i' => ['°F', ws_s('Imperial: °F, mph, inHg, in', 'Imperial: °F, mph, inHg, in', 'Impérial : °F, mph, inHg, in')]] as $k => $x) {
        $q = $_GET; unset($q['einheiten']); if ($k !== $std) $q['einheiten'] = $k;
        $q = array_filter($q, function ($v) { return is_string($v); });
        $h .= '<a href="index.php' . ($q ? '?' . ws_h(http_build_query($q)) : '') . '" data-ws-einheiten="' . $k . '" title="' . ws_h($x[1]) . '"' . ($akt === $k ? ' aria-current="true"' : '') . '>' . $x[0] . '</a>';
    }
    return $h . '</nav>';
}
function ws_sensor($k) { $S = (array)ws_e('sensoren'); return !empty($S[$k]); }
function ws_wind_umrechnen($kmh) { return ws_umr('w', $kmh); }
function ws_fmt($k, $v)
{
    $M = ws_messgroessen(); if ($v === null || !isset($M[$k])) return '–';
    if (($a = ws_umr_art($k)) !== '') $v = ws_umr($a, $v);
    $s = number_format((float)$v, $M[$k][2], ws_sprache() === 'en' ? '.' : ',', ws_sprache() === 'en' ? ',' : "\u{2009}");
    return trim($s . ($M[$k][1] !== '' ? ($M[$k][1] === '%' || $M[$k][1] === '°' ? '' : "\u{202F}") . $M[$k][1] : ''));
}
function ws_himmelsrichtung($g)
{
    if ($g === null) return '';
    $R = ws_sprache() === 'de' ? ['N', 'NNO', 'NO', 'ONO', 'O', 'OSO', 'SO', 'SSO', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW']
        : (ws_sprache() === 'fr' ? ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSO', 'SO', 'OSO', 'O', 'ONO', 'NO', 'NNO'] : ['N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSW', 'SW', 'WSW', 'W', 'WNW', 'NW', 'NNW']);
    return $R[(int)round(fmod((float)$g + 360, 360) / 22.5) % 16];
}

/* ---------- Seiten und Menü ---------- */
function ws_seiten() { return (array)(ws_doc('seiten')['seiten'] ?? []); }
function ws_seite_finden($id) { foreach (ws_seiten() as $s) if (($s['id'] ?? '') === $id) return $s; return null; }
/** Menüpunkte: [['id','titel','link','aktiv','unter'=>[...]], …] – Unterseiten über 'eltern' */
function ws_menue($aktiv)
{
    $L = []; $kinder = [];
    foreach (ws_seiten() as $s) {
        if (empty($s['menue'])) continue;
        if (($s['id'] ?? '') === 'kontakt' && !ws_kontakt_aktiv()) continue;
        if (($s['id'] ?? '') === 'news' && !ws_doc('news')['beitraege']) continue;
        $p = ['id' => $s['id'], 'titel' => ws_tx($s['titel']), 'link' => !empty($s['url']) ? (string)$s['url'] : ws_link($s['id']), 'aktiv' => $s['id'] === $aktiv, 'extern' => !empty($s['url']), 'unter' => [], 'symbol' => ws_symbol_seite($s)];
        if (!empty($s['eltern'])) $kinder[$s['eltern']][] = $p; else $L[] = $p;
    }
    foreach ($L as &$p) { $p['unter'] = $kinder[$p['id']] ?? []; foreach ($p['unter'] as $u) if ($u['aktiv']) $p['aktiv'] = true; }
    return $L;
}
function ws_menue_html($aktiv, $klasse = 'ws-menue')
{
    $h = '<ul class="' . ws_h($klasse) . '">';
    foreach (ws_menue($aktiv) as $p) {
        $h .= '<li' . ($p['unter'] ? ' class="hat-unter"' : '') . '><a href="' . ws_h($p['link']) . '"' . ($p['aktiv'] ? ' aria-current="page"' : '') . ($p['extern'] ? ' target="_blank" rel="noopener"' : '') . '>' . (!empty(ws_symbol_einst()['menue']) ? $p['symbol'] : '') . '<span class="ws-menue-text">' . ws_h($p['titel']) . '</span></a>';
        if ($p['unter']) { $h .= '<ul>'; foreach ($p['unter'] as $u) $h .= '<li><a href="' . ws_h($u['link']) . '"' . ($u['aktiv'] ? ' aria-current="page"' : '') . '>' . (!empty(ws_symbol_einst()['menue']) ? $u['symbol'] : '') . '<span class="ws-menue-text">' . ws_h($u['titel']) . '</span></a></li>'; $h .= '</ul>'; }
        $h .= '</li>';
    }
    return $h . '</ul>';
}
function ws_sprachwahl_html()
{
    $aktiv = array_values(array_intersect((array)ws_e('sprachen.aktiv'), array_keys(WS_SPRACHEN)));
    if (count($aktiv) < 2) return ws_einheiten_knopf_html();
    $seite = (string)($_GET['seite'] ?? 'start'); $h = '<nav class="ws-sprachen" aria-label="Sprache · Language · Langue">';
    foreach ($aktiv as $l) {
        $q = ['lang' => $l]; if ($seite !== 'start') $q = ['seite' => $seite] + $q; if (isset($_GET['beitrag'])) $q['beitrag'] = (string)$_GET['beitrag'];
        if (ws_station() !== '') $q['station'] = ws_station(); if (ws_einheiten_wahl() !== '') $q['einheiten'] = ws_einheiten_wahl();
        $h .= '<a href="index.php?' . ws_h(http_build_query($q)) . '" hreflang="' . $l . '" lang="' . $l . '"' . (ws_sprache() === $l ? ' aria-current="true"' : '') . '>' . strtoupper($l) . '</a>';
    }
    return $h . '</nav>' . ws_einheiten_knopf_html();
}
function ws_titel() { return ws_tx(ws_e_haupt('station.titel')); }   // Name der Webseite (Hauptstation)
/** Untertitel im Kopf: bei einer weiteren Station deren Name und Ort (kern/mehrstation.php) */
function ws_untertitel() { if (ws_station() === '') return ws_tx(ws_e('station.untertitel')); $o = trim((string)ws_e('station.ort')); $t = ws_tx(ws_e('station.titel')); return '📍 ' . $t . ($o !== '' && mb_stripos($t, $o) === false ? ' – ' . $o : ''); }
function ws_logo_html($klasse = 'ws-logo')
{
    $l = (string)ws_e('design.logo');
    return $l !== '' ? '<img class="' . ws_h($klasse) . '" src="' . ws_h(ws_bild_url($l)) . '" alt="">' : '';
}
function ws_bild_url($datei) { return preg_match('#^https?://#', (string)$datei) ? (string)$datei : (WS_BILDER_URL . rawurlencode(basename((string)$datei))); }
/** Relative Adresse zur absoluten Pfadangabe machen (für url() in CSS-Variablen, die sonst vom Stylesheet aus gelesen werden) */
function ws_abs_url($u)
{
    $u = (string)$u; if ($u === '' || preg_match('#^(https?:)?/#', $u) || strpos($u, 'data:') === 0) return $u;
    $d = rtrim(str_replace('\\', '/', dirname(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) . 'x')), '/');
    $teile = []; foreach (explode('/', $d . '/' . $u) as $t) { if ($t === '..') array_pop($teile); elseif ($t !== '.' && $t !== '') $teile[] = $t; }
    return '/' . implode('/', $teile);
}
function ws_kopfbild_url() { $k = (string)ws_e('design.kopfbild'); return $k !== '' ? ws_bild_url($k) : ''; }

/** Fusszeile mit Copyright (der Hinweis auf Manuel Marmillod bleibt stehen – siehe LIZENZ.txt) */
function ws_fuss_html()
{
    $eig = ws_tx(ws_e('fuss'));
    $links = [];
    foreach (['impressum', 'daten'] as $id) { $s = ws_seite_finden($id); if ($s) $links[] = '<a href="' . ws_h(ws_link($id)) . '">' . ws_h(ws_tx($s['titel'])) . '</a>'; }
    $h = '<div class="ws-fuss-innen">';
    $h .= '<p class="ws-fuss-station">© ' . date('Y') . ' ' . ws_h(ws_titel()) . ((string)ws_e('station.ort') !== '' ? ' · ' . ws_h(ws_e('station.ort')) : '') . ($eig !== '' ? ' · ' . ws_h($eig) : '') . '</p>';
    if (ws_darst_wert('rss') && !empty(ws_doc('news')['beitraege'])) $links[] = '<a href="' . ws_h(ws_station_url('rss.php')) . '">RSS</a>';
    if ($links) $h .= '<p class="ws-fuss-links">' . implode(' · ', $links) . '</p>';
    $h .= ws_modus_knopf_html();   // Hell/Dunkel für Besucher (kern/extras.php)
    $h .= '<p class="ws-copyright">' . 'Wetter-Webseite-Vorlage · © <a href="https://marmillod.email" target="_blank" rel="noopener">Manuel Marmillod</a></p>';
    return $h . '</div>';
}

/* ---------- Blöcke ---------- */
function ws_bloecke_html(array $seite, $D)
{
    $h = ws_station_umschalter_html((string)($seite['id'] ?? 'start')) . '<div class="ws-bloecke">';   // mehrere Stationen: Umschalter (kern/mehrstation.php)
    foreach ((array)($seite['bloecke'] ?? []) as $i => $b) {
        if (!empty($b['aus'])) continue;
        $inhalt = ws_block_rendern($b, $D, $i);
        if ($inhalt === '') continue;
        $br = in_array($b['breite'] ?? '', ['halb', 'drittel', 'zweidrittel'], true) ? $b['breite'] : 'voll';
        $titel = isset($b['titel']) ? ws_tx($b['titel']) : '';
        $h .= '<section class="ws-block ws-b-' . ws_h($b['typ'] ?? '') . ' ws-br-' . $br . '"' . (!empty($b['id']) ? ' id="' . ws_h($b['id']) . '"' : '') . '>';
        if ($titel !== '') {
            $sym = !empty(ws_symbol_einst()['titel']) ? (string)($b['symbol'] ?? (WS_SYMBOL_BLOCK[$b['typ'] ?? ''] ?? '')) : '';
            $h .= '<h2 class="ws-block-titel">' . ($sym !== '' && $sym !== '-' ? ws_symbol($sym, null, 'ws-sym-titel') : '') . ws_h($titel) . '</h2>';
        }
        $h .= $inhalt . '</section>';
    }
    return $h . '</div>';
}

function ws_block_rendern(array $b, $D, $nr = 0)
{
    $typ = (string)($b['typ'] ?? ''); $fn = 'ws_block_' . $typ;
    return function_exists($fn) ? (string)$fn($b, $D, $nr) : '';
}

function ws_instr_vorlage($b, $D) { $v = (string)($b['vorlage'] ?? ''); if ($v === '') $v = (string)ws_e('design.instrumente'); return $v !== '' ? $v : $D['instrumente']; }
function ws_farben_attr($b) { $f = array_filter((array)($b['farben'] ?? []), function ($x) { return is_string($x) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $x); }); return $f ? ' data-farben="' . ws_h(json_encode($f)) . '"' : ''; }

function ws_block_begruessung($b, $D)
{
    $o = ws_aktuell(); $H = ws_tage(); $heute = $H[date('Y-m-d')] ?? null;
    $h = '<div class="ws-gruss">';
    $h .= '<div class="ws-gruss-ort"><span class="ws-gruss-titel">' . ws_h(ws_tx(ws_e('station.titel'))) . '</span>';
    if ((string)ws_e('station.ort') !== '') $h .= '<span class="ws-gruss-sub">' . ws_h(ws_e('station.ort')) . ((int)ws_e('station.hoehe') ? ' · ' . (int)ws_e('station.hoehe') . ' m ü. M.' : '') . '</span>';
    $h .= '</div>';
    if (ws_sensor('temp')) {
        $h .= '<div class="ws-gruss-temp"><span data-ws="temp" data-ws-ohne="1">' . ws_h(ws_fmt('temp', $o['temp'])) . '</span></div>';
        if ($heute && $heute['tmax'] !== null) $h .= '<div class="ws-gruss-maxmin"><span class="ws-max">▲ <b>' . ws_h(ws_fmt('temp', $heute['tmax'])) . '</b></span> <span class="ws-min">▼ <b>' . ws_h(ws_fmt('temp', $heute['tmin'])) . '</b></span></div>';
    }
    $teile = [];
    if (ws_sensor('feuchte')) $teile[] = '<span>' . ws_t('Feuchte') . ' <b data-ws="feuchte">' . ws_h(ws_fmt('feuchte', $o['feuchte'])) . '</b></span>';
    if (ws_sensor('wind')) $teile[] = '<span>' . ws_t('Wind') . ' <b data-ws="wind">' . ws_h(ws_fmt('wind', $o['wind'])) . '</b> <b data-ws="richtungText">' . ws_h(ws_himmelsrichtung($o['richtung'])) . '</b></span>';
    if (ws_sensor('druck')) $teile[] = '<span>' . ws_t('Luftdruck') . ' <b data-ws="druck">' . ws_h(ws_fmt('druck', $o['druck'])) . '</b></span>';
    if (ws_sensor('regen')) $teile[] = '<span>' . ws_t('Regen heute') . ' <b data-ws="regenHeute">' . ws_h(ws_fmt('regenHeute', $o['regenHeute'])) . '</b></span>';
    if ($teile) $h .= '<div class="ws-gruss-werte">' . implode('', $teile) . '</div>';
    $h .= '<div class="ws-stand" data-ws-stand>' . ws_stand_text($o) . '</div>';
    $txt = ws_tx(ws_e('station.beschreibung')); if ($txt !== '') $h .= '<p class="ws-gruss-text">' . nl2br(ws_h($txt)) . '</p>';
    return $h . '</div>';
}
function ws_stand_text($o)
{
    if (!empty($o['fehler']) && empty($o['zeit'])) return '<span class="ws-alt">' . ws_t('Zurzeit keine Messwerte') . '</span>';
    return ws_t('Stand') . ' ' . ws_h(ws_datum($o['zeit'])) . ($o['veraltet'] ? ' <span class="ws-alt">' . ws_t('Daten veraltet') . '</span>' : '');
}

function ws_block_instrumente($b, $D)
{
    $karte = ['temp' => 'temp', 'feuchte' => 'feuchte', 'druck' => 'druck', 'wind' => 'wind', 'richtung' => 'richtung', 'regen' => 'regen', 'solar' => 'solar', 'uv' => 'uv'];
    $liste = array_filter(explode(',', (string)($b['anzeige'] ?? 'temp,feuchte,druck,wind,richtung,regen,solar,uv')), function ($k) use ($karte) { $k = trim($k); return isset($karte[$k]) && ws_sensor($karte[$k]); });
    if (!$liste) return '';
    $w = ws_einheiten()['wind'];
    return '<div class="wu-instrumente" data-daten="' . ws_h(ws_station_url('daten.php')) . '" data-vorlage="' . ws_h(ws_instr_vorlage($b, $D)) . '" data-anzeige="' . ws_h(implode(',', array_map('trim', $liste))) . '" data-titel="" data-fuss="0"'
        . ' data-wind="' . $w . '" data-einheiten="' . ws_h(json_encode(ws_einheiten())) . '" data-sprache="' . ws_sprache() . '" data-intervall="' . max(15, (int)ws_e('intervall')) . '" data-breite="' . max(110, (int)($b['groesse'] ?? 140)) . '"' . ws_farben_attr($b) . '></div>';
}

function ws_block_werte($b, $D)
{
    $o = ws_aktuell(); $M = ws_messgroessen(); $kurz = ($b['stil'] ?? 'tabelle') === 'kurz';
    $wahl = $kurz ? ['temp', 'taupunkt', 'feuchte', 'druck', 'wind', 'boe', 'regenHeute', 'regenRate', 'solar', 'uv', 'schnee'] : array_keys($M);
    $h = '<div class="ws-werte ' . ($kurz ? 'ws-werte-kurz' : 'ws-werte-tabelle') . '">';
    foreach ($wahl as $k) {
        if (!isset($M[$k]) || (!ws_sensor($M[$k][3]) && !($k === 'schnee' && !empty($o['schneeHand'])))) continue;
        if ($k === 'schnee' && !empty($o['schneeHand'])) { $h .= '<div class="ws-wert ws-w-schnee"><span class="ws-wert-name">' . (!empty(ws_symbol_einst()['werte']) ? ws_symbol(WS_SYMBOL_WERT['schnee'] ?? 'schnee', null, 'ws-sym-wert') : '') . ws_h($M[$k][0]) . '</span><span class="ws-wert-zahl">' . ws_h(ws_fmt('schnee', $o['schnee'])) . ' <small>(' . ws_h(ws_s('Handmessung', 'manual reading', 'mesure manuelle') . ' ' . date('H:i', (int)$o['schneeHand'])) . ')</small></span></div>'; continue; }
        $sy = !empty(ws_symbol_einst()['werte']) ? ws_symbol(WS_SYMBOL_WERT[$k] ?? 'stern', null, 'ws-sym-wert') : '';
        if ($k === 'richtung') { $h .= '<div class="ws-wert"><span class="ws-wert-name">' . $sy . ws_h($M[$k][0]) . '</span><span class="ws-wert-zahl"><b data-ws="richtung">' . ws_h(ws_fmt('richtung', $o['richtung'])) . '</b> <small data-ws="richtungText">' . ws_h(ws_himmelsrichtung($o['richtung'])) . '</small></span></div>'; continue; }
        $h .= '<div class="ws-wert ws-w-' . ws_h($k) . '"><span class="ws-wert-name">' . $sy . ws_h($M[$k][0]) . '</span><span class="ws-wert-zahl" data-ws="' . ws_h($k) . '">' . ws_h(ws_fmt($k, $o[$k])) . '</span></div>';
    }
    foreach (ws_eigene() as $id => $s) {   // eigene Sensoren (kern/eigene.php)
        if (empty($s['an']) || (isset($s['anzeigen']) && empty($s['anzeigen']))) continue;
        $sy = !empty(ws_symbol_einst()['werte']) ? ws_symbol('stern', null, 'ws-sym-wert') : '';
        $h .= '<div class="ws-wert ws-w-eigen"><span class="ws-wert-name">' . $sy . ws_h(ws_eigen_name($s)) . '</span><span class="ws-wert-zahl" data-ws="e:' . ws_h($id) . '"' . ws_eigen_attr($s) . '>' . ws_h(ws_eigen_fmt($s, $o['eigene'][$id] ?? null)) . '</span></div>';
    }
    return $h . '</div><p class="ws-stand ws-stand-klein" data-ws-stand>' . ws_stand_text($o) . '</p>';
}

function ws_block_tageswerte($b, $D)
{
    $T = ws_tage(); $h0 = $T[date('Y-m-d')] ?? null; $g = $T[date('Y-m-d', time() - 86400)] ?? null;
    if (!$h0 && !$g) return '';
    $zeile = function ($name, $k, $mk) use ($h0, $g) { return '<tr><th>' . ws_h($name) . '</th><td>' . ws_h($h0 ? ws_fmt($mk, $h0[$k]) : '–') . '</td><td>' . ws_h($g ? ws_fmt($mk, $g[$k]) : '–') . '</td></tr>'; };
    $h = '<div class="ws-tabelle-rahmen"><table class="ws-tabelle"><thead><tr><th></th><th>' . ws_t('Heute') . '</th><th>' . ws_t('Gestern') . '</th></tr></thead><tbody>';
    if (ws_sensor('temp')) { $h .= $zeile(ws_t('Höchsttemperatur'), 'tmax', 'temp') . $zeile(ws_t('Tiefsttemperatur'), 'tmin', 'temp') . $zeile(ws_t('Tagesmittel'), 'tmit', 'temp'); }
    if (ws_sensor('regen')) $h .= $zeile(ws_t('Regen'), 'regen', 'regenHeute');
    if (ws_sensor('boe') || ws_sensor('wind')) $h .= $zeile(ws_t('Stärkste Böe'), 'bmax', 'boe');
    if (ws_sensor('druck')) { $h .= $zeile(ws_t('Höchster Luftdruck'), 'pmax', 'druck') . $zeile(ws_t('Tiefster Luftdruck'), 'pmin', 'druck'); }
    if (ws_sensor('solar')) $h .= $zeile(ws_t('Höchste Sonnenstrahlung'), 'smax', 'solar');
    if (ws_sensor('uv')) $h .= $zeile(ws_t('Höchster UV-Index'), 'uvmax', 'uv');
    return $h . '</tbody></table></div>';
}

function ws_block_diagramm($b, $D, $nr = 0)
{
    $art = (string)($b['art'] ?? 'temperatur');
    $need = ['temperatur' => 'temp', 'feuchte' => 'feuchte', 'druck' => 'druck', 'wind' => 'wind', 'regen' => 'regen', 'solar' => 'solar', 'uv' => 'uv', 'richtung' => 'richtung'];
    $eig = '';
    if (preg_match('/^e\d{1,2}$/', $art)) {   // eigener Sensor (kern/eigene.php)
        $S = ws_eigene(); $s = $S[$art] ?? null; if (!$s || empty($s['an'])) return '';
        $eig = ' data-eigen="' . ws_h($art) . '" data-name="' . ws_h(ws_eigen_name($s)) . '" data-einheit="' . ws_h((string)($s['einheit'] ?? '')) . '" data-st="' . max(0, min(3, (int)($s['st'] ?? 1))) . '"';
        $art = 'eigen';
    } elseif (!isset($need[$art]) || !ws_sensor($need[$art])) return '';
    $st = (int)($b['stunden'] ?? 24);
    if (isset($_GET['zeitraum']) && in_array((int)$_GET['zeitraum'], [24, 48, 168, 720, 8760], true)) $st = (int)$_GET['zeitraum'];
    $v = (string)($b['vorlage'] ?? ''); if ($v === '') $v = (string)ws_e('design.instrumente'); if ($v === '' || $v === 'kacheln') $v = $D['diagramme'];
    if (!in_array($v, ['klassisch', 'nacht', 'messing', 'glas', 'modern'], true)) $v = $D['diagramme'];
    return '<div class="wu-diagramm" data-verlauf="' . ws_h(ws_station_url('verlauf.php')) . '" data-art="' . ws_h($art) . '"' . $eig . ' data-stunden="' . $st . '" data-vorlage="' . ws_h($v) . '" data-fuss="0" data-sprache="' . ws_sprache() . '"'
        . ' data-hoehe="' . max(160, (int)($b['hoehe'] ?? 260)) . '"' . (!empty($b['typ2']) ? ' data-typ="' . ws_h($b['typ2']) . '"' : '') . ws_farben_attr($b) . '></div>';
}

function ws_block_diagrammwahl($b, $D)
{
    $z = (int)($_GET['zeitraum'] ?? 0);
    $W = [24 => ws_t('24 Stunden'), 48 => ws_t('2 Tage'), 168 => ws_t('7 Tage'), 720 => ws_t('30 Tage'), 8760 => ws_t('1 Jahr')];
    $h = '<nav class="ws-zeitraum" aria-label="' . ws_h(ws_t('Zeitraum')) . '">';
    foreach ($W as $k => $n) $h .= '<a href="' . ws_h(ws_link((string)($_GET['seite'] ?? 'grafiken'), ['zeitraum' => $k])) . '"' . ($z === $k ? ' aria-current="true"' : '') . '>' . ws_h($n) . '</a>';
    return $h . '</nav>';
}

function ws_block_rekorde($b, $D)
{
    $S = ws_statistik(); if (!$S) return '<p class="ws-leer">' . ws_t('Die Statistik entsteht von selbst, sobald ein paar Tage aufgezeichnet sind.') . '</p>';
    $R = $S['rekorde'];
    $zeile = function ($name, $x, $mk) { return $x ? '<tr><th>' . ws_h($name) . '</th><td><b>' . ws_h(ws_fmt($mk, $x[0])) . '</b></td><td>' . ws_h(ws_datum(strtotime($x[1]), false)) . '</td></tr>' : ''; };
    $h = '<p class="ws-klein">' . ws_t('Seit Beginn der Aufzeichnung am %s (%s Tage).', ws_h(ws_datum(strtotime($R['erster']), false)), (string)$R['tage']) . '</p>';
    $h .= '<div class="ws-tabelle-rahmen"><table class="ws-tabelle"><tbody>';
    if (ws_sensor('temp')) $h .= $zeile(ws_t('Höchste Temperatur'), $R['tmax'], 'temp') . $zeile(ws_t('Tiefste Temperatur'), $R['tmin'], 'temp');
    if (ws_sensor('regen')) $h .= $zeile(ws_t('Meister Regen an einem Tag'), $R['regen'], 'regenHeute');
    if (ws_sensor('wind') || ws_sensor('boe')) $h .= $zeile(ws_t('Stärkste Böe'), $R['bmax'], 'boe');
    if (ws_sensor('druck')) $h .= $zeile(ws_t('Höchster Luftdruck'), $R['pmax'], 'druck') . $zeile(ws_t('Tiefster Luftdruck'), $R['pmin'], 'druck');
    if (ws_sensor('solar')) $h .= $zeile(ws_t('Höchste Sonnenstrahlung'), $R['smax'], 'solar');
    if (ws_sensor('uv')) $h .= $zeile(ws_t('Höchster UV-Index'), $R['uvmax'], 'uv');
    return $h . '</tbody></table></div>';
}

function ws_block_monate($b, $D)
{
    $S = ws_statistik(); if (!$S || !$S['monate']) return '';
    $h = '<div class="ws-tabelle-rahmen"><table class="ws-tabelle ws-tabelle-zahlen"><thead><tr><th>' . ws_t('Monat') . '</th>';
    if (ws_sensor('temp')) $h .= '<th>' . ws_t('Mittel') . '</th><th>' . ws_t('Max') . '</th><th>' . ws_t('Min') . '</th><th title="' . ws_h(ws_t('Tage mit Tiefstwert unter 0 °C')) . '">' . ws_t('Frosttage') . '</th><th title="' . ws_h(ws_t('Tage mit Höchstwert ab 25 °C')) . '">' . ws_t('Sommertage') . '</th>';
    if (ws_sensor('regen')) $h .= '<th>' . ws_t('Regen') . '</th><th title="' . ws_h(ws_t('Tage mit mindestens 1 mm')) . '">' . ws_t('Regentage') . '</th>';
    if (ws_sensor('wind') || ws_sensor('boe')) $h .= '<th>' . ws_t('Böe max') . '</th>';
    $h .= '</tr></thead><tbody>';
    foreach (array_slice($S['monate'], 0, (int)($b['anzahl'] ?? 24), true) as $m => $a) {
        $h .= '<tr><th>' . ws_h(ws_monatsname((int)substr($m, 5, 2)) . ' ' . substr($m, 0, 4)) . '</th>';
        if (ws_sensor('temp')) $h .= '<td>' . ws_h($a['tn'] ? ws_fmt('temp', $a['tsum'] / $a['tn']) : '–') . '</td><td>' . ws_h(ws_fmt('temp', $a['tmax'])) . '</td><td>' . ws_h(ws_fmt('temp', $a['tmin'])) . '</td><td>' . (int)$a['frost'] . '</td><td>' . (int)$a['sommer'] . '</td>';
        if (ws_sensor('regen')) $h .= '<td>' . ws_h(ws_fmt('regenHeute', $a['regen'])) . '</td><td>' . (int)$a['rtage'] . '</td>';
        if (ws_sensor('wind') || ws_sensor('boe')) $h .= '<td>' . ws_h(ws_fmt('boe', $a['bmax'])) . '</td>';
        $h .= '</tr>';
    }
    return $h . '</tbody></table></div>';
}

function ws_block_sonne($b, $D)
{
    $la = (float)ws_e('station.lat'); $lo = (float)ws_e('station.lon');
    if (!$la && !$lo) return '';
    $S = date_sun_info(time(), $la, $lo); $f = function ($t) { return is_int($t) && $t > 1 ? date('H:i', $t) : '–'; };
    $dauer = is_int($S['sunrise']) && is_int($S['sunset']) ? $S['sunset'] - $S['sunrise'] : 0;
    // Mondphase (Näherung nach Conway, genau genug für die Anzeige)
    $syn = 29.530588853; $alter = fmod((time() - 947182440) / 86400, $syn); if ($alter < 0) $alter += $syn;
    $ph = (int)floor(($alter / $syn) * 8 + 0.5) % 8;
    $namen = [ws_t('Neumond'), ws_t('zunehmende Sichel'), ws_t('erstes Viertel'), ws_t('zunehmender Mond'), ws_t('Vollmond'), ws_t('abnehmender Mond'), ws_t('letztes Viertel'), ws_t('abnehmende Sichel')];
    $sym = ['🌑', '🌒', '🌓', '🌔', '🌕', '🌖', '🌗', '🌘'];
    return '<div class="ws-sonne"><div><span class="ws-sym" aria-hidden="true">🌅</span><span>' . ws_t('Sonnenaufgang') . '</span><b>' . $f($S['sunrise']) . '</b></div>'
        . '<div><span class="ws-sym" aria-hidden="true">🌇</span><span>' . ws_t('Sonnenuntergang') . '</span><b>' . $f($S['sunset']) . '</b></div>'
        . '<div><span class="ws-sym" aria-hidden="true">☀️</span><span>' . ws_t('Tageslänge') . '</span><b>' . ($dauer ? floor($dauer / 3600) . ' h ' . sprintf('%02d', floor($dauer % 3600 / 60)) . ' min' : '–') . '</b></div>'
        . '<div><span class="ws-sym" aria-hidden="true">' . $sym[$ph] . '</span><span>' . ws_t('Mond') . '</span><b>' . ws_h($namen[$ph]) . '</b></div></div>';
}

function ws_block_text($b, $D) { $t = ws_tx($b['inhalt'] ?? ''); return $t === '' ? '' : '<div class="ws-text">' . $t . '</div>'; }   // im Admin bereinigt gespeichert
function ws_block_html($b, $D) { $t = (string)($b['code'] ?? ''); return $t === '' ? '' : '<div class="ws-html">' . $t . '</div>'; }

function ws_block_bild($b, $D)
{
    $d = (string)($b['datei'] ?? ''); if ($d === '') return '';
    $u = ws_tx($b['unterschrift'] ?? '');
    return '<figure class="ws-bild"><img src="' . ws_h(ws_bild_url($d)) . '" alt="' . ws_h($u) . '" loading="lazy">' . ($u !== '' ? '<figcaption>' . ws_h($u) . '</figcaption>' : '') . '</figure>';
}
function ws_block_galerie($b, $D)
{
    $L = (array)(ws_doc('bilder')['liste'] ?? []); $album = (string)($b['album'] ?? '');
    $L = array_values(array_filter($L, function ($x) use ($album) { return empty($x['versteckt']) && ($album === '' || ($x['album'] ?? '') === $album); }));
    if (!$L) return '';
    $h = '<div class="ws-galerie">';
    foreach ($L as $x) { $t = ws_tx($x['titel'] ?? ''); $h .= '<a href="' . ws_h(ws_bild_url($x['datei'])) . '" class="ws-galerie-bild" data-ws-gross><img src="' . ws_h(ws_bild_url($x['datei'])) . '" alt="' . ws_h($t) . '" loading="lazy">' . ($t !== '' ? '<span>' . ws_h($t) . '</span>' : '') . '</a>'; }
    return $h . '</div>';
}
function ws_block_webcam($b, $D)
{
    $u = (string)($b['url'] ?? ''); if ($u === '') return '';
    $s = max(30, (int)($b['sekunden'] ?? 60));
    return '<figure class="ws-webcam"><img src="' . ws_h($u) . '" alt="' . ws_h(ws_t('Webcam')) . '" data-ws-webcam="' . $s . '" loading="lazy"><figcaption>' . ws_h(ws_tx($b['unterschrift'] ?? '') ?: ws_t('Webcam – wird automatisch erneuert')) . '</figcaption></figure>';
}

function ws_block_news($b, $D)
{
    $N = (array)(ws_doc('news')['beitraege'] ?? []);
    $N = array_values(array_filter($N, function ($x) { return empty($x['entwurf']) && (int)($x['zeit'] ?? 0) <= time(); }));
    usort($N, function ($a, $c) { return (int)$c['zeit'] - (int)$a['zeit']; });
    $einzel = (string)($_GET['beitrag'] ?? '');
    if ($einzel !== '' && ($_GET['seite'] ?? '') === 'news') {
        foreach ($N as $x) if (($x['id'] ?? '') === $einzel)
            return '<article class="ws-news-voll"><h2>' . ws_h(ws_tx($x['titel'])) . '</h2><p class="ws-klein">' . ws_h(ws_datum((int)$x['zeit'], false)) . '</p>'
                . (!empty($x['bild']) ? '<img class="ws-news-bild" src="' . ws_h(ws_bild_url($x['bild'])) . '" alt="">' : '') . '<div class="ws-text">' . ws_tx($x['text']) . '</div>'
                . '<p><a href="' . ws_h(ws_link('news')) . '">← ' . ws_t('Alle News') . '</a></p></article>';
    }
    if (!$N) return ($_GET['seite'] ?? '') === 'news' ? '<p class="ws-leer">' . ws_t('Noch keine News.') . '</p>' : '';
    $h = '<div class="ws-news">';
    foreach (array_slice($N, 0, max(1, (int)($b['anzahl'] ?? 3))) as $x) {
        $txt = trim(preg_replace('/\s+/', ' ', strip_tags(ws_tx($x['text']))));
        $kurz = mb_strlen($txt) > 220 ? mb_substr($txt, 0, 210) . ' …' : $txt;
        $h .= '<article class="ws-news-eintrag">' . (!empty($x['bild']) ? '<img src="' . ws_h(ws_bild_url($x['bild'])) . '" alt="" loading="lazy">' : '') . '<div><p class="ws-klein">' . ws_h(ws_datum((int)$x['zeit'], false)) . '</p>'
            . '<h3><a href="' . ws_h(ws_link('news', ['beitrag' => $x['id']])) . '">' . ws_h(ws_tx($x['titel'])) . '</a></h3><p>' . ws_h($kurz) . '</p></div></article>';
    }
    return $h . '</div>';
}

function ws_block_stationsinfo($b, $D)
{
    require_once WS_KERN . '/stationen.php';
    $E = (array)ws_e('station'); $Q = (array)ws_e('quelle'); $z = [];
    $z[ws_t('Standort')] = trim(($E['ort'] ?? '') . (!empty($E['region']) ? ', ' . $E['region'] : '') . (!empty($E['land']) ? ' (' . $E['land'] . ')' : ''));
    if (!empty($E['hoehe'])) $z[ws_t('Höhe')] = (int)$E['hoehe'] . ' m ü. M.';
    if (!empty($E['lat'])) $z[ws_t('Koordinaten')] = number_format((float)$E['lat'], 4, '.', '') . ' / ' . number_format((float)$E['lon'], 4, '.', '');
    $hw = ws_station_name($Q['hersteller'] ?? '', $Q['modell'] ?? ''); if ($hw !== '') $z[ws_t('Wetterstation')] = $hw;
    $sw = ws_software_name($Q['software'] ?? ''); if ($sw !== '') $z[ws_t('Software')] = $sw;
    if (!empty($E['seit'])) $z[ws_t('In Betrieb seit')] = $E['seit'];
    if (!empty($E['betreiber'])) $z[ws_t('Betreiber')] = $E['betreiber'];
    $h = '<div class="ws-tabelle-rahmen"><table class="ws-tabelle"><tbody>';
    foreach ($z as $k => $v) if ($v !== '') $h .= '<tr><th>' . ws_h($k) . '</th><td>' . ws_h($v) . '</td></tr>';
    return $h . '</tbody></table></div>';
}

function ws_kontakt_aktiv() { return (int)ws_e('kontakt.aktiv') === 1 && filter_var((string)ws_e('kontakt.email'), FILTER_VALIDATE_EMAIL); }
function ws_block_kontakt($b, $D)
{
    if (!ws_kontakt_aktiv()) return '<p class="ws-leer">' . ws_t('Das Kontaktformular ist noch nicht eingerichtet.') . '</p>';
    $m = $GLOBALS['ws_kontakt_meldung'] ?? null; $alt = $GLOBALS['ws_kontakt_alt'] ?? [];
    $h = '';
    if ($m) $h .= '<p class="ws-meldung ' . ($m[0] ? 'ws-ok' : 'ws-fehler') . '" role="status">' . ws_h($m[1]) . '</p>';
    if ($m && $m[0]) return $h;
    $h .= '<form class="ws-formular" method="post" action="' . ws_h(ws_link('kontakt')) . '#kontakt">'
        . '<input type="hidden" name="ws_kontakt" value="1"><input type="hidden" name="ws_zeit" value="' . time() . '">'
        . '<p class="ws-honig" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>'
        . '<p><label for="ws-k-name">' . ws_t('Ihr Name') . '</label><input id="ws-k-name" name="name" required maxlength="100" autocomplete="name" value="' . ws_h($alt['name'] ?? '') . '"></p>'
        . '<p><label for="ws-k-mail">' . ws_t('Ihre E-Mail-Adresse') . '</label><input id="ws-k-mail" type="email" name="email" required maxlength="150" autocomplete="email" value="' . ws_h($alt['email'] ?? '') . '"></p>'
        . '<p><label for="ws-k-text">' . ws_t('Nachricht') . '</label><textarea id="ws-k-text" name="text" required rows="7" maxlength="5000">' . ws_h($alt['text'] ?? '') . '</textarea></p>'
        . '<p><button type="submit" class="ws-knopf">' . ws_t('Nachricht senden') . '</button></p>'
        . '<p class="ws-klein">' . ws_t('Ihre Angaben werden nur per E-Mail an den Betreiber geschickt und nicht gespeichert.') . '</p></form>';
    return $h;
}

/** Kontaktformular verarbeiten (vor der Ausgabe aufrufen) */
function ws_kontakt_verarbeiten()
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || empty($_POST['ws_kontakt'])) return;
    $name = trim((string)($_POST['name'] ?? '')); $mail = trim((string)($_POST['email'] ?? '')); $text = trim((string)($_POST['text'] ?? ''));
    $GLOBALS['ws_kontakt_alt'] = ['name' => $name, 'email' => $mail, 'text' => $text];
    $fehler = null;
    if (!ws_kontakt_aktiv()) $fehler = ws_t('Das Kontaktformular ist noch nicht eingerichtet.');
    elseif (!empty($_POST['website']) || time() - (int)($_POST['ws_zeit'] ?? 0) < 4) $fehler = ws_t('Die Nachricht konnte nicht gesendet werden.');
    elseif ($name === '' || $text === '' || !filter_var($mail, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $name . $mail)) $fehler = ws_t('Bitte Name, eine gültige E-Mail-Adresse und eine Nachricht eingeben.');
    elseif (substr_count(strtolower($text), 'http') > 3) $fehler = ws_t('Bitte höchstens drei Links in der Nachricht.');
    if (!$fehler) {
        $sp = WS_DATEN . '/cache/kontakt-' . md5((string)($_SERVER['REMOTE_ADDR'] ?? '')) . '.txt';             // höchstens 3 Nachrichten pro Stunde und Absender
        $n = is_file($sp) && time() - filemtime($sp) < 3600 ? (int)file_get_contents($sp) : 0;
        if ($n >= 3) $fehler = ws_t('Sie haben schon mehrere Nachrichten geschickt. Bitte später noch einmal versuchen.');
        elseif (WS_DEMO) { $GLOBALS['ws_kontakt_meldung'] = [true, ws_t('Demo: Die Nachricht wurde nicht wirklich verschickt. Auf Ihrer eigenen Seite kommt sie per E-Mail an.')]; return; }
        else {
            if (!is_dir(dirname($sp))) @mkdir(dirname($sp), 0775, true);
            @file_put_contents($sp, (string)($n + 1));
            $host = preg_replace('/[^a-z0-9.\-]/i', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
            $betreff = '=?UTF-8?B?' . base64_encode((string)ws_e('kontakt.betreff') . ' – ' . $name) . '?=';
            $kopf = "From: WWV <noreply@$host>\r\nReply-To: $mail\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
            $inhalt = "$text\n\n-- \n$name <$mail>\n" . ws_titel() . ' · ' . date('d.m.Y H:i');
            if (@mail((string)ws_e('kontakt.email'), $betreff, $inhalt, $kopf)) { $GLOBALS['ws_kontakt_meldung'] = [true, ws_t('Danke! Ihre Nachricht wurde gesendet.')]; return; }
            $fehler = ws_t('Die Nachricht konnte nicht gesendet werden. Der Webserver verschickt keine E-Mails.');
        }
    }
    $GLOBALS['ws_kontakt_meldung'] = [false, $fehler];
}

function ws_block_freigabe($b, $D)
{
    require_once WS_KERN . '/freigabe.php';
    return ws_freigabe_html();
}

/* ---------- gemeinsame Teile für alle Designs ---------- */
/** <head>-Inhalt: Titel, Beschreibung, Stylesheets, Farben */
function ws_html_kopf($D, $SEITE)
{
    $titel = ws_tx($SEITE['titel'] ?? '') ; $st = ws_titel() . (ws_station() !== '' ? ' (' . ws_tx(ws_e('station.titel')) . ')' : '');
    $t = ($SEITE['id'] ?? '') === 'start' ? $st . (ws_tx(ws_e_haupt('station.untertitel')) !== '' ? ' – ' . ws_tx(ws_e_haupt('station.untertitel')) : '') : $titel . ' – ' . $st;
    $besch = ws_tx(ws_e('station.beschreibung')) ?: ws_t('Aktuelle Messwerte der Wetterstation %s: Temperatur, Wind, Regen, Luftdruck – live, mit Grafiken und Statistik.', ws_titel());
    $v = '?v=' . WS_VERSION;
    $h = '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">' . ws_modus_kopf_js() . ws_einheiten_kopf_js() . ws_pwa_kopf()
        . '<title>' . ws_h($t) . '</title><meta name="description" content="' . ws_h(mb_substr(strip_tags($besch), 0, 160)) . '">'
        . '<meta name="generator" content="WWV ' . WS_VERSION . ' – © Manuel Marmillod, marmillod.email">'
        . '<meta property="og:title" content="' . ws_h($t) . '"><meta property="og:type" content="website">'
        . (ws_kopfbild_url() !== '' ? '<meta property="og:image" content="' . ws_h(ws_kopfbild_url()) . '">' : '')
        . '<meta name="theme-color" content="' . ws_h(preg_match('/^#/', $D['farben']['kopf']) ? (string)(ws_e('design.farben.kopf') ?: $D['farben']['kopf']) : '#1e3a8a') . '">'
        . (ws_favicon_url() !== '' ? '<link rel="icon" href="' . ws_h(ws_favicon_url()) . '">' : '<link rel="icon" href="' . ws_h(WS_URL) . 'assets/symbol.svg" type="image/svg+xml">')
        . '<link rel="stylesheet" href="' . ws_h(WS_URL) . 'assets/basis.css' . $v . '"><link rel="stylesheet" href="' . ws_h(WS_URL) . 'designs/' . ws_h($D['key']) . '/design.css' . $v . '">'
        . '<style>' . ws_farben($D) . ws_symbol_css() . ws_darstellung_css() . '</style>';
    $aktiv = array_values(array_intersect((array)ws_e('sprachen.aktiv'), array_keys(WS_SPRACHEN)));
    if (count($aktiv) > 1) foreach ($aktiv as $l) $h .= '<link rel="alternate" hreflang="' . $l . '" href="index.php?' . ws_h(http_build_query(($SEITE['id'] ?? 'start') !== 'start' ? ['seite' => $SEITE['id'], 'lang' => $l] : ['lang' => $l])) . '">';
    return $h;
}
function ws_html_attr($D) { $m = (string)ws_e('design.modus'); return ' lang="' . ws_sprache() . '" class="ws-design-' . ws_h($D['key']) . ' ws-modus-' . ws_h($m ?: 'auto') . (WS_DEMO ? ' ws-demo' : '') . '"' . (function_exists('ws_anim_attr') ? ws_anim_attr() : ''); }
/** Skripte am Seitenende */
function ws_html_ende($D)
{
    $v = '?v=' . WS_VERSION; $u = ws_h(WS_URL);
    $conf = ['daten' => ws_station_url('daten.php'), 'sprache' => ws_sprache(), 'intervall' => max(15, (int)ws_e('intervall')), 'wind' => ws_einheiten()['wind'], 'einh' => ws_einheiten(),
        'texte' => ['stand' => ws_t('Stand'), 'alt' => ws_t('Daten veraltet'), 'keine' => ws_t('Zurzeit keine Messwerte'), 'schliessen' => ws_t('Schliessen'), 'menue' => ws_t('Menü')]];
    $h = '<script>window.WS_CONF=' . json_encode($conf, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>'
        . '<script src="' . $u . 'assets/instrumente.js' . $v . '" defer></script><script src="' . $u . 'assets/diagramme.js' . $v . '" defer></script>'
        . '<script src="' . $u . 'assets/wwv.js' . $v . '" defer></script>' . ws_wettereffekt_html();
    foreach (array_keys((array)($GLOBALS['ws_skripte'] ?? [])) as $s) $h .= '<script src="' . $u . 'assets/' . ws_h($s) . $v . '" defer></script>';
    if (WS_DEMO) {
        $wahl = '';
        if (defined('WS_DEMO_DESIGNS')) {
            $DS = ws_designs();
            foreach (WS_DEMO_DESIGNS as $n => $k) if (isset($DS[$k])) $wahl .= '<option value="../demo-' . $n . '/"' . ($n === WS_DEMO ? ' selected' : '') . '>' . $n . '. ' . ws_h(ws_tx($DS[$k]['name'])) . '</option>';
            $wahl = ' · <label>' . ws_s('Design', 'Design', 'Design') . ': <select onchange="location.href=this.value" aria-label="' . ws_h(ws_s('Design wählen', 'Choose design', 'Choisir le design')) . '">' . $wahl . '</select></label>';
        }
        $h .= '<div class="ws-demo-band" role="note">' . ws_t('Demo der Homepage-Vorlage «Wetter-Webseite-Vorlage» mit echten Live-Daten der Wetterstation Uesslingen') . $wahl . ' · <a href="admin.php">' . ws_t('Admin ausprobieren') . '</a> (demo / demo) · <a href="../">' . ws_t('alle 13 Designs') . '</a></div>';
    }
    return $h;
}
