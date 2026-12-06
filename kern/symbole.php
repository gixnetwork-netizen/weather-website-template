<?php
/**
 * WWV · kern/symbole.php – Symbole (Icons) für Menü, Messwerte und Blocktitel
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * 32 selbst gezeichnete Symbole (SVG, 24×24) in 7 Sets: Linie, Fein, Kräftig, Zweifarbig, Kreis, Kachel und Emoji.
 * Im Admin unter «Design → Symbole» wählt man das Set für die ganze Seite, und unter «Seiten & Menü» für jeden Menüpunkt
 * ein eigenes Symbol und – falls gewünscht – ein eigenes Set. Alles ohne fremde Dateien, keine Verbindung zu anderen Servern.
 */
const WS_SYMBOLE = [
    'haus' => ['M3 11 12 4l9 7', 'M5 10v10h5v-6h4v6h5V10'],
    'thermometer' => ['M10 14.5V5a2 2 0 1 1 4 0v9.5a4 4 0 1 1-4 0Z', 'M12 17.5v-7'],
    'grafik' => ['M3 3v18h18', 'm7 15 4-5 3 3 5-7'],
    'statistik' => ['M4 21h16', 'M6 18v-6', 'M10 18V7', 'M14 18V9', 'M18 18v-4'],
    'zeitung' => ['M4 5h13v14H6a2 2 0 0 1-2-2Z', 'M17 9h3v8a2 2 0 0 1-2 2', 'M7 9h7', 'M7 12h7', 'M7 15h4'],
    'antenne' => ['M12 11v10', 'M9 21h6', 'M12 8.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Z', 'M8.5 6.5a5 5 0 0 0 0 7', 'M15.5 6.5a5 5 0 0 1 0 7', 'M5.6 3.6a9 9 0 0 0 0 12.8', 'M18.4 3.6a9 9 0 0 1 0 12.8'],
    'daten' => ['M12 4v11', 'm7 10 5 5 5-5', 'M5 20h14'],
    'brief' => ['M3 6h18v12H3Z', 'm3 7 9 6 9-6'],
    'info' => ['M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z', 'M12 11v5', 'M12 8h.01'],
    'foto' => ['M4 6h16v13H4Z', 'm4 16 5-5 4 4 3-3 4 4', 'M15.5 9.5h.01'],
    'kamera' => ['M3 7h4l2-2h6l2 2h4v12H3Z', 'M12 9.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z'],
    'sonne' => ['M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z', 'M12 2v2', 'M12 20v2', 'm4.9 4.9 1.4 1.4', 'm17.7 17.7 1.4 1.4', 'M2 12h2', 'M20 12h2', 'm4.9 19.1 1.4-1.4', 'm17.7 6.3 1.4-1.4'],
    'wolke' => ['M7 18h10a4 4 0 0 0 .6-7.96A6 6 0 0 0 6.1 11 3.5 3.5 0 0 0 7 18Z'],
    'regen' => ['M7 14h10a3.5 3.5 0 0 0 .5-6.96A5.5 5.5 0 0 0 6.6 8 3 3 0 0 0 7 14Z', 'm8 17-1 3', 'm12 17-1 3', 'm16 17-1 3'],
    'wind' => ['M3 8h11a3 3 0 1 0-3-3', 'M3 12h16a3 3 0 1 1-3 3', 'M3 16h7'],
    'schnee' => ['M12 2v20', 'm4 7 16 10', 'M20 7 4 17', 'm9 3.5 3 2.5 3-2.5', 'm9 20.5 3-2.5 3 2.5'],
    'blitz' => ['M13 2 4 14h7l-1 8 9-12h-7Z'],
    'mond' => ['M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5Z'],
    'tropfen' => ['M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11Z'],
    'barometer' => ['M12 21a9 9 0 1 1 0-18 9 9 0 0 1 0 18Z', 'm12 12 3.5-4', 'M12 12h.01', 'M8 17h8'],
    'kompass' => ['M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z', 'm15.5 8.5-2 5-5 2 2-5Z'],
    'kalender' => ['M4 6h16v14H4Z', 'M4 10h16', 'M8 3v4', 'M16 3v4'],
    'karte' => ['M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2Z', 'M9 4v14', 'M15 6v14'],
    'stern' => ['m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9Z'],
    'herz' => ['M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z'],
    'link' => ['M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1', 'M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1'],
    'uhr' => ['M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z', 'M12 7v5l3 2'],
    'buch' => ['M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2Z', 'M4 19V5', 'M8 7h7'],
    'schild' => ['M12 3 20 6v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6Z', 'm9 12 2 2 4-4'],
    'berg' => ['m3 20 6-10 4 6 2-3 6 7Z', 'm8 12 1.5 2'],
    'auge' => ['M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z', 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z'],
    'frage' => ['M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z', 'M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.7', 'M12 17h.01'],
];
const WS_SYMBOLE_EMOJI = ['haus' => '🏠', 'thermometer' => '🌡️', 'grafik' => '📈', 'statistik' => '📊', 'zeitung' => '📰', 'antenne' => '📡', 'daten' => '💾', 'brief' => '✉️', 'info' => 'ℹ️',
    'foto' => '🖼️', 'kamera' => '📷', 'sonne' => '☀️', 'wolke' => '☁️', 'regen' => '🌧️', 'wind' => '💨', 'schnee' => '❄️', 'blitz' => '⚡', 'mond' => '🌙', 'tropfen' => '💧', 'barometer' => '⏲️',
    'kompass' => '🧭', 'kalender' => '📅', 'karte' => '🗺️', 'stern' => '⭐', 'herz' => '❤️', 'link' => '🔗', 'uhr' => '🕒', 'buch' => '📖', 'schild' => '🛡️', 'berg' => '⛰️', 'auge' => '👁️', 'frage' => '❓'];

/** Namen der Symbole für die Auswahl im Admin */
function ws_symbol_namen()
{
    $N = ['haus' => ['Haus', 'House', 'Maison'], 'thermometer' => ['Thermometer', 'Thermometer', 'Thermomètre'], 'grafik' => ['Kurve', 'Line chart', 'Courbe'], 'statistik' => ['Balken', 'Bar chart', 'Barres'],
        'zeitung' => ['Zeitung', 'Newspaper', 'Journal'], 'antenne' => ['Station / Antenne', 'Station / antenna', 'Station / antenne'], 'daten' => ['Herunterladen', 'Download', 'Télécharger'], 'brief' => ['Brief', 'Letter', 'Lettre'],
        'info' => ['Info', 'Info', 'Info'], 'foto' => ['Bild', 'Picture', 'Image'], 'kamera' => ['Kamera', 'Camera', 'Caméra'], 'sonne' => ['Sonne', 'Sun', 'Soleil'], 'wolke' => ['Wolke', 'Cloud', 'Nuage'],
        'regen' => ['Regen', 'Rain', 'Pluie'], 'wind' => ['Wind', 'Wind', 'Vent'], 'schnee' => ['Schnee', 'Snow', 'Neige'], 'blitz' => ['Blitz', 'Lightning', 'Éclair'], 'mond' => ['Mond', 'Moon', 'Lune'],
        'tropfen' => ['Tropfen', 'Drop', 'Goutte'], 'barometer' => ['Barometer', 'Barometer', 'Baromètre'], 'kompass' => ['Kompass', 'Compass', 'Boussole'], 'kalender' => ['Kalender', 'Calendar', 'Calendrier'],
        'karte' => ['Karte', 'Map', 'Carte'], 'stern' => ['Stern', 'Star', 'Étoile'], 'herz' => ['Herz', 'Heart', 'Cœur'], 'link' => ['Link', 'Link', 'Lien'], 'uhr' => ['Uhr', 'Clock', 'Horloge'],
        'buch' => ['Buch', 'Book', 'Livre'], 'schild' => ['Schild / Lizenz', 'Shield / licence', 'Bouclier / licence'], 'berg' => ['Berg', 'Mountain', 'Montagne'], 'auge' => ['Auge', 'Eye', 'Œil'], 'frage' => ['Frage', 'Question', 'Question']];
    $i = ['de' => 0, 'en' => 1, 'fr' => 2][ws_sprache()] ?? 0; $o = [];
    foreach ($N as $k => $v) $o[$k] = $v[$i];
    return $o;
}

/** die 7 Sets (+ «keine») */
function ws_symbol_sets()
{
    return ['linie' => ws_t('Linie'), 'fein' => ws_t('Fein'), 'kraeftig' => ws_t('Kräftig'), 'duo' => ws_t('Zweifarbig'), 'kreis' => ws_t('Kreis'), 'kachel' => ws_t('Kachel'), 'emoji' => ws_t('Emoji'), 'aus' => ws_t('Keine Symbole')];
}

/** Standard-Symbole: Seiten nach ihrer Kennung, Messgrössen und Blöcke nach ihrer Art */
const WS_SYMBOL_SEITE = ['start' => 'haus', 'aktuell' => 'thermometer', 'grafiken' => 'grafik', 'statistik' => 'statistik', 'news' => 'zeitung', 'station' => 'antenne', 'daten' => 'daten', 'kontakt' => 'brief', 'impressum' => 'info', 'bilder' => 'foto', 'galerie' => 'foto', 'webcam' => 'kamera', 'klima' => 'berg', 'archiv' => 'kalender'];
const WS_SYMBOL_WERT = ['temp' => 'thermometer', 'taupunkt' => 'tropfen', 'feuchte' => 'tropfen', 'druck' => 'barometer', 'druckTendenz' => 'barometer', 'wind' => 'wind', 'boe' => 'wind', 'richtung' => 'kompass',
    'regenHeute' => 'regen', 'regenRate' => 'regen', 'solar' => 'sonne', 'uv' => 'sonne', 'schnee' => 'schnee', 'tempInnen' => 'haus', 'feuchteInnen' => 'haus'];
const WS_SYMBOL_BLOCK = ['instrumente' => 'barometer', 'werte' => 'thermometer', 'tageswerte' => 'kalender', 'diagramm' => 'grafik', 'diagrammwahl' => 'grafik', 'rekorde' => 'stern', 'monate' => 'statistik',
    'sonne' => 'sonne', 'bild' => 'foto', 'galerie' => 'foto', 'webcam' => 'kamera', 'news' => 'zeitung', 'stationsinfo' => 'antenne', 'kontakt' => 'brief', 'freigabe' => 'schild',
    'prognose' => 'wolke', 'warnungen' => 'blitz', 'bericht' => 'buch', 'jahresvergleich' => 'grafik', 'vorjahr' => 'kalender', 'windrose' => 'kompass', 'regenkalender' => 'regen', 'streifen' => 'thermometer',
    'klima' => 'berg', 'gradtage' => 'statistik', 'garten' => 'herz', 'gefuehlt' => 'thermometer', 'schneesaison' => 'schnee', 'astro' => 'mond', 'archiv' => 'kalender', 'monatsbericht' => 'buch', 'zeitraffer' => 'kamera', 'landkarte' => 'karte', 'stationen' => 'antenne', 'gaestebuch' => 'buch', 'suche' => 'auge'];

/** Einstellungen der Symbole (mit Standardwerten) */
function ws_symbol_einst()
{
    $S = (array)ws_e('design.symbole');
    return $S + ['set' => 'linie', 'menue' => 1, 'werte' => 1, 'titel' => 0, 'farbe' => 'akzent'];
}

/** ein Symbol als HTML; $set = null → Set der Seite */
function ws_symbol($name, $set = null, $klasse = '')
{
    if ($set === null || $set === '') $set = (string)ws_symbol_einst()['set'];
    if ($set === 'aus' || !isset(WS_SYMBOLE[$name])) return '';
    $k = 'ws-sym ws-sym-' . $set . ($klasse !== '' ? ' ' . $klasse : '');
    if ($set === 'emoji') return '<span class="' . ws_h($k) . '" aria-hidden="true">' . WS_SYMBOLE_EMOJI[$name] . '</span>';
    $sw = ['fein' => '1.3', 'kraeftig' => '2.8', 'duo' => '1.8'][$set] ?? '2';
    $p = '';
    foreach (WS_SYMBOLE[$name] as $i => $d) $p .= '<path d="' . $d . '"' . ($set === 'duo' && $i === 0 ? ' fill="currentColor" fill-opacity=".2"' : '') . '/>';
    return '<span class="' . ws_h($k) . '" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $sw . '" stroke-linecap="round" stroke-linejoin="round" focusable="false">' . $p . '</svg></span>';
}

/** Symbol eines Menüpunkts: eigenes (Admin) oder Standard nach Seitenkennung; '-' = keines */
function ws_symbol_seite(array $s)
{
    $sym = (string)($s['symbol'] ?? '');
    if ($sym === '-') return '';
    if ($sym === '') $sym = WS_SYMBOL_SEITE[$s['id'] ?? ''] ?? (!empty($s['url']) ? 'link' : 'stern');
    return ws_symbol($sym, (string)($s['symbolset'] ?? ''), 'ws-sym-menue');
}

/** CSS-Farbe der Symbole */
function ws_symbol_css()
{
    $f = (string)ws_symbol_einst()['farbe'];
    $v = $f === 'text' ? 'currentColor' : ($f === 'akzent' || !preg_match('/^#[0-9a-fA-F]{3,8}$/', $f) ? 'var(--ws-akzent)' : $f);
    return ':root{--ws-symfarbe:' . $v . ';}';
}
