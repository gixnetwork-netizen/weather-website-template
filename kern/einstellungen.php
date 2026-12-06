<?php
/**
 * WWV · kern/einstellungen.php – alle Einstellungen in JSON-Dateien im Ordner daten/ (kein MySQL)
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 *   daten/einstellungen.json   Station, Datenquelle, Messgrössen, Einheiten, Design, Sprachen, Kontakt, Datenfreigabe
 *   daten/seiten.json          Seiten, Menü und Blöcke (Seiten-Editor)
 *   daten/news.json            News-Beiträge
 *   daten/zugang.json          Benutzername und Passwort-Hash des Admins
 * Demo-Seiten (WS_DEMO): Änderungen landen nur in der Sitzung des Besuchers und verfallen nach einer Stunde.
 */

/** Werkseinstellungen */
function ws_standard($name)
{
    if ($name === 'einstellungen') return [
        'station' => [
            'titel' => ['de' => 'Wetterstation Musterdorf', 'en' => 'Musterdorf Weather Station', 'fr' => 'Station météo de Musterdorf'],
            'untertitel' => ['de' => 'Aktuelles Wetter, live gemessen', 'en' => 'Current weather, measured live', 'fr' => 'La météo actuelle, mesurée en direct'],
            'ort' => 'Musterdorf', 'region' => '', 'land' => 'CH', 'lat' => 47.0, 'lon' => 8.0, 'hoehe' => 450, 'betreiber' => '',
            'seit' => '', 'beschreibung' => ['de' => '', 'en' => '', 'fr' => ''],
        ],
        'quelle' => ['art' => 'cumulus', 'datei' => 'realtime.txt', 'passkey' => '', 'hersteller' => '', 'modell' => '', 'software' => '',
            'api' => ['schluessel' => '', 'geheim' => '', 'station' => '', 'token' => '', 'refresh' => '', 'mac' => '', 'appkey' => '']],
        'sensoren' => ['temp' => 1, 'feuchte' => 1, 'taupunkt' => 1, 'druck' => 1, 'wind' => 1, 'boe' => 1, 'richtung' => 1, 'regen' => 1, 'regenrate' => 1,
            'solar' => 1, 'uv' => 1, 'schnee' => 0, 'innen' => 0],
        'einheiten' => ['temp' => 'c', 'wind' => 'kmh', 'druck' => 'hpa', 'regen' => 'mm'], 'einheiten_besucher' => 1, 'eigene' => [], 'schnee' => ['hand_aktuell' => 1, 'von' => 10, 'bis' => 5],
        'zeitzone' => 'Europe/Zurich', 'veraltet_minuten' => 30, 'intervall' => 60,
        'design' => ['name' => 'kacheln', 'farben' => [], 'instrumente' => '', 'logo' => '', 'kopfbild' => '', 'modus' => 'auto', 'breite' => 'normal'],
        'sprachen' => ['aktiv' => ['de', 'en', 'fr'], 'standard' => 'de', 'admin' => 'de'],
        'kontakt' => ['email' => '', 'betreff' => 'Nachricht über die Wetterseite', 'aktiv' => 1],
        'freigabe' => ['lizenz' => 'cc-by-4.0', 'name' => '', 'json' => 1, 'csv' => 1, 'cors' => 0, 'netzwerke' => [], 'hinweis' => ['de' => '', 'en' => '', 'fr' => '']],
        'nutzung' => ['art' => '', 'akzeptiert' => 0, 'version' => 0],   // kern/nutzung.php
        'texte' => ['de' => [], 'en' => [], 'fr' => []],
        'fuss' => ['de' => '', 'en' => '', 'fr' => ''],
        'aufzeichnung' => 1,
        'darstellung' => ['schrift' => '', 'titelschrift' => '', 'rundung' => '', 'hintergrund' => '', 'abdunkeln' => 0, 'animation' => '', 'wetter' => 'aus', 'favicon' => ''],   // kern/darstellung.php
        'wartung' => ['an' => 0, 'text' => ['de' => '', 'en' => '', 'fr' => '']], 'alarm' => ['an' => 0, 'minuten' => 60, 'email' => ''],
        'stationen' => [], 'stationen_umschalter' => 1,   // weitere Stationen (kern/mehrstation.php)
        'besucher' => ['an' => 1],
    ];
    if ($name === 'seiten') return ws_seiten_standard();
    if ($name === 'news') return ['beitraege' => []];
    if ($name === 'bilder') return ['liste' => []];
    return [];
}

/** rekursiv zusammenführen: gespeicherte Werte über die Werkseinstellungen (Listen werden ganz ersetzt) */
function ws_mischen(array $a, array $b)
{
    foreach ($b as $k => $v) {
        if (is_array($v) && isset($a[$k]) && is_array($a[$k]) && array_keys($v) !== range(0, count($v) - 1) && array_keys($a[$k]) !== range(0, count($a[$k]) - 1)) $a[$k] = ws_mischen($a[$k], $v);
        else $a[$k] = $v;
    }
    return $a;
}

/** ein Dokument (einstellungen, seiten, news, bilder) lesen – Demo: mit den Änderungen aus der Sitzung */
function ws_doc($name)
{
    static $C = [];
    if (isset($C[$name])) return $C[$name];
    $d = ws_json_lesen(WS_DATEN . "/$name.json", []);
    $std = ws_standard($name);
    $x = $name === 'seiten' && !empty($d['seiten']) ? $d : ws_mischen($std, $d);
    if (WS_DEMO && function_exists('ws_demo_vorgabe')) { $v = ws_demo_vorgabe($name); if ($v) $x = $name === 'einstellungen' ? ws_mischen($x, $v) : $v; }
    if (WS_DEMO) { $o = ws_demo_overlay(); if (isset($o[$name])) $x = $name === 'einstellungen' ? ws_mischen($x, $o[$name]) : $o[$name]; }
    return $C[$name] = $x;
}
function ws_doc_speichern($name, array $daten)
{
    if (WS_DEMO) { ws_sitzung(); $_SESSION['ws_demo'][WS_DEMO]['docs'][$name] = $daten; $_SESSION['ws_demo'][WS_DEMO]['t'] = $_SESSION['ws_demo'][WS_DEMO]['t'] ?? time(); return true; }
    ws_version_merken($name);                                                    // alten Stand aufheben (Admin → Versionen: rückgängig machen)
    return ws_json_schreiben(WS_DATEN . "/$name.json", $daten);
}
/** Vor jedem Speichern den bisherigen Stand in daten/versionen/ ablegen (je Dokument die letzten 30, höchstens einer pro Minute) */
function ws_version_merken($name)
{
    if (!in_array($name, ['einstellungen', 'seiten', 'news', 'bilder'], true)) return;
    $f = WS_DATEN . "/$name.json"; if (!is_file($f)) return;
    $d = WS_DATEN . '/versionen'; if (!is_dir($d) && !@mkdir($d, 0775, true)) return;
    if (!is_file("$d/.htaccess")) @file_put_contents("$d/.htaccess", "Require all denied\nDeny from all\n");
    $L = glob("$d/$name-*.json") ?: []; rsort($L);
    if ($L && filemtime($L[0]) > time() - 60 && md5_file($L[0]) !== md5_file($f)) @unlink($L[0]);   // mehrmals in derselben Minute: nur den ältesten Stand behalten
    elseif ($L && filemtime($L[0]) > time() - 60) return;
    @copy($f, "$d/$name-" . date('Ymd-His') . '.json');
    $L = glob("$d/$name-*.json") ?: []; rsort($L); foreach (array_slice($L, 30) as $alt) @unlink($alt);
}
/** Demo: Änderungen der Sitzung (nach 60 Minuten weg) */
function ws_demo_overlay()
{
    ws_sitzung_falls_da();
    if (session_status() !== PHP_SESSION_ACTIVE) return [];
    $o = $_SESSION['ws_demo'][WS_DEMO] ?? null;
    if (!$o) return [];
    if (time() - (int)($o['t'] ?? 0) > 3600) { unset($_SESSION['ws_demo'][WS_DEMO]); return []; }
    return (array)($o['docs'] ?? []);
}

/** Einstellung mit Punkt-Pfad lesen: ws_e('station.ort') */
function ws_e($pfad = null)
{
    $E = $GLOBALS['ws_test_einstellungen'] ?? ws_doc('einstellungen');      // Admin «Daten jetzt testen»: noch nicht gespeicherte Werte
    $st = (string)($GLOBALS['ws_st'] ?? '');                                     // weitere Station (kern/mehrstation.php): eigene station/quelle/sensoren
    if ($pfad === null) { if ($st !== '') { $C = ws_station_cfg($st, $E); foreach (WS_ST_TEILE as $t) $E[$t] = $C[$t]; } return $E; }
    if ($st !== '' && in_array(strtok($pfad, '.'), WS_ST_TEILE, true)) $E = ws_station_cfg($st, $E);
    foreach (explode('.', $pfad) as $k) { if (!is_array($E) || !array_key_exists($k, $E)) return null; $E = $E[$k]; }
    return $E;
}

/** Seiten, die mit Version 1.3 dazukamen (für Neuinstallationen sichtbar, bei Updates zuerst ausgeblendet – kern/aktualisieren.php) */
function ws_seiten_neu_13($menue = 1)
{
    $T = function ($de, $en, $fr) { return ['de' => $de, 'en' => $en, 'fr' => $fr]; };
    return [
        ['id' => 'klima', 'titel' => $T('Klima', 'Climate', 'Climat'), 'menue' => $menue, 'eltern' => 'statistik', 'bloecke' => [
            ['typ' => 'jahresvergleich', 'titel' => $T('Jahre im Vergleich', 'Years compared', 'Années comparées')],
            ['typ' => 'regenkalender', 'titel' => $T('Regen im Jahr', 'Rain over the year', 'Pluie sur l\'année')],
            ['typ' => 'klima', 'titel' => $T('Klimatabelle', 'Climate table', 'Tableau climatique')],
            ['typ' => 'gradtage', 'titel' => $T('Kennzahlen des Jahres', 'Key figures of the year', 'Chiffres clés de l\'année')],
            ['typ' => 'windrose', 'titel' => $T('Woher der Wind weht', 'Where the wind comes from', 'D\'où vient le vent')],
            ['typ' => 'vorjahr', 'titel' => $T('Heute vor einem Jahr', 'This day in past years', 'Ce jour les années passées')],
            ['typ' => 'garten', 'titel' => $T('Garten und Natur', 'Garden and nature', 'Jardin et nature')],
            ['typ' => 'streifen', 'titel' => $T('Wärmestreifen', 'Warming stripes', 'Bandes de réchauffement')],
        ]],
        ['id' => 'archiv', 'titel' => $T('Archiv', 'Archive', 'Archives'), 'menue' => $menue, 'eltern' => 'statistik', 'bloecke' => [
            ['typ' => 'archiv', 'titel' => $T('Jeden Tag ansehen', 'Look at any day', 'Consulter chaque jour')],
            ['typ' => 'monatsbericht', 'titel' => $T('Monatsbericht', 'Monthly report', 'Rapport mensuel')],
        ]],
    ];
}

/** Standard-Seiten (jede Seite = Liste von Blöcken; alles im Admin änderbar) */
function ws_seiten_standard()
{
    $T = function ($de, $en, $fr) { return ['de' => $de, 'en' => $en, 'fr' => $fr]; };
    return ['seiten' => [
        ['id' => 'start', 'titel' => $T('Übersicht', 'Overview', 'Aperçu'), 'menue' => 1, 'system' => 1, 'bloecke' => [
            ['typ' => 'warnungen', 'leer' => 0],
            ['typ' => 'begruessung'],
            ['typ' => 'bericht'],
            ['typ' => 'instrumente', 'anzeige' => 'temp,feuchte,druck,wind,richtung,regen,solar,uv'],
            ['typ' => 'werte', 'stil' => 'kurz'],
            ['typ' => 'diagramm', 'art' => 'temperatur', 'stunden' => 24],
            ['typ' => 'diagramm', 'art' => 'wind', 'stunden' => 24],
            ['typ' => 'prognose', 'titel' => $T('Vorhersage', 'Forecast', 'Prévisions')],
            ['typ' => 'news', 'anzahl' => 3],
        ]],
        ['id' => 'aktuell', 'titel' => $T('Aktuelle Werte', 'Current conditions', 'Valeurs actuelles'), 'menue' => 1, 'system' => 1, 'bloecke' => [
            ['typ' => 'werte', 'stil' => 'tabelle'],
            ['typ' => 'tageswerte'],
            ['typ' => 'gefuehlt', 'titel' => $T('Gefühlt und geschätzt', 'Felt and estimated', 'Ressenti et estimé')],
            ['typ' => 'sonne'],
            ['typ' => 'astro', 'titel' => $T('Sonne und Mond', 'Sun and moon', 'Soleil et lune')],
        ]],
        ['id' => 'grafiken', 'titel' => $T('Grafiken', 'Charts', 'Graphiques'), 'menue' => 1, 'system' => 1, 'bloecke' => [
            ['typ' => 'diagrammwahl'],
            ['typ' => 'diagramm', 'art' => 'temperatur', 'stunden' => 48],
            ['typ' => 'diagramm', 'art' => 'feuchte', 'stunden' => 48],
            ['typ' => 'diagramm', 'art' => 'druck', 'stunden' => 48],
            ['typ' => 'diagramm', 'art' => 'wind', 'stunden' => 48],
            ['typ' => 'diagramm', 'art' => 'regen', 'stunden' => 48],
            ['typ' => 'diagramm', 'art' => 'solar', 'stunden' => 48],
        ]],
        ['id' => 'statistik', 'titel' => $T('Statistik', 'Statistics', 'Statistiques'), 'menue' => 1, 'system' => 1, 'bloecke' => [
            ['typ' => 'rekorde'],
            ['typ' => 'monate'],
        ]],
        ...ws_seiten_neu_13(),
        ['id' => 'news', 'titel' => $T('News', 'News', 'Actualités'), 'menue' => 1, 'system' => 1, 'bloecke' => [['typ' => 'news', 'anzahl' => 20]]],
        ['id' => 'station', 'titel' => $T('Die Station', 'The station', 'La station'), 'menue' => 1, 'system' => 1, 'bloecke' => [
            ['typ' => 'stationsinfo'],
            ['typ' => 'text', 'inhalt' => $T('<p>Hier können Sie Ihre Station vorstellen: Standort, Geräte, Geschichte. Diesen Text ändern Sie im Admin unter «Seiten & Menü».</p>',
                '<p>Introduce your station here: location, equipment, history. You can change this text in the admin under «Pages & menu».</p>',
                '<p>Présentez ici votre station : emplacement, appareils, histoire. Modifiez ce texte dans l\'admin sous « Pages et menu ».</p>')],
            ['typ' => 'landkarte'],
            ['typ' => 'galerie'],
        ]],
        ['id' => 'daten', 'titel' => $T('Datennutzung', 'Data use', 'Utilisation des données'), 'menue' => 0, 'system' => 1, 'bloecke' => [['typ' => 'freigabe']]],
        ['id' => 'kontakt', 'titel' => $T('Kontakt', 'Contact', 'Contact'), 'menue' => 1, 'system' => 1, 'bloecke' => [['typ' => 'kontakt']]],
        ['id' => 'impressum', 'titel' => $T('Impressum', 'Legal notice', 'Mentions légales'), 'menue' => 0, 'system' => 1, 'bloecke' => [
            ['typ' => 'text', 'inhalt' => $T('<h2>Impressum</h2><p>Verantwortlich für diese Webseite:<br>Vorname Name<br>Strasse Nr.<br>PLZ Ort</p>',
                '<h2>Legal notice</h2><p>Responsible for this website:<br>First name Last name<br>Street No.<br>Postcode Town</p>',
                '<h2>Mentions légales</h2><p>Responsable de ce site :<br>Prénom Nom<br>Rue n°<br>NPA Localité</p>')],
            ['typ' => 'datenschutz', 'titel' => $T('Datenschutz', 'Privacy', 'Protection des données')],
        ]],
    ]];
}
