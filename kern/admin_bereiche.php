<?php
/**
 * WWV · kern/admin_bereiche.php – die Bereiche des Admins (Anzeige und Speichern)
 * © 2026 Manuel Marmillod · https://marmillod.email
 */

/* =========================================================== Übersicht */
function ws_bereich_uebersicht()
{
    $o = ws_aktuell(true); $E = ws_e(); $T = ws_tage();
    $haken = function ($ok, $text, $link, $was) { return '<li class="' . ($ok ? 'a-erledigt' : 'a-offen') . '"><span aria-hidden="true">' . ($ok ? '✅' : '⬜') . '</span> <a href="admin.php?bereich=' . $link . '">' . ws_h($text) . '</a>' . ($ok ? '' : '<small>' . ws_h($was) . '</small>') . '</li>'; };
    $std = ws_standard('einstellungen');
    $impr = ws_seite_finden('impressum'); $imprOk = $impr && !ws_enthaelt(json_encode($impr['bloecke'] ?? []), 'Vorname Name');
    if (!empty($_GET['willkommen'])) echo '<div class="a-karte a-willkommen"><h2>🎉 ' . ws_t('Geschafft – der Admin ist eingerichtet!') . '</h2><p>' . ws_t('Arbeiten Sie die Liste unten von oben nach unten ab. Zu jedem Bereich gibt es oben rechts den Knopf «Hilfe».') . '</p></div>';
    echo ws_rolle() === 'admin' ? ws_assistent_html() : '';   // Einrichtungs-Assistent (kern/admin_mehr.php)
    echo '<div class="a-raster">';
    echo '<section class="a-karte"><h2>' . ws_t('Einrichtung Schritt für Schritt') . '</h2><ol class="a-checkliste">'
        . $haken(WS_DEMO || ws_zugang_vorhanden(), ws_t('Zugang mit eigenem Passwort'), 'sicherheit', ws_t('Benutzername und Passwort festlegen'))
        . $haken(ws_tx($E['station']['titel']) !== ws_tx($std['station']['titel']), ws_t('Name und Standort der Station'), 'station', ws_t('Titel, Ort, Höhe und Koordinaten eintragen'))
        . $haken(!empty($E['quelle']['hersteller']), ws_t('Wetterstation und Software gewählt'), 'station', ws_t('Hersteller, Modell und Datenweg wählen'))
        . $haken(!empty($o['zeit']) && empty($o['fehler']) && !$o['veraltet'], ws_t('Es kommen aktuelle Messwerte an'), 'station', ws_t('Anleitung zum Datenweg befolgen und testen'))
        . $haken(true, ws_t('Messgrössen passend eingestellt'), 'messwerte', '')
        . $haken((string)$E['design']['name'] !== '' && is_file(WS_DATEN . '/einstellungen.json'), ws_t('Design gewählt'), 'design', ws_t('eines der 13 Designs wählen'))
        . $haken($imprOk, ws_t('Impressum ausgefüllt'), 'seiten', ws_t('Seite «Impressum» mit Ihren Angaben ergänzen (in vielen Ländern Pflicht)'))
        . $haken(ws_kontakt_aktiv(), ws_t('Kontaktformular eingerichtet'), 'kontakt', ws_t('E-Mail-Adresse eintragen (freiwillig)'))
        . $haken(!empty(ws_doc('news')['beitraege']), ws_t('Erste News geschrieben'), 'news', ws_t('freiwillig'))
        . '</ol></section>';
    echo '<section class="a-karte"><h2>' . ws_t('Messwerte jetzt') . '</h2>';
    if (!empty($o['zeit'])) echo '<p class="a-gross">' . ws_h(ws_fmt('temp', $o['temp'])) . '</p><p>' . ws_t('Stand') . ' ' . ws_h(ws_datum($o['zeit'])) . ($o['veraltet'] ? ' <span class="a-warn">' . ws_t('veraltet') . '</span>' : ' <span class="a-gut">' . ws_t('aktuell') . '</span>') . '</p>';
    if (!empty($o['fehler'])) echo '<p class="a-fehler">' . ws_h($o['fehler']) . '</p>';
    echo '<p class="a-klein">' . ws_t('Datenweg') . ': ' . ws_h(ws_datenwege()[$E['quelle']['art']]['name'] ?? $E['quelle']['art']) . '</p>';
    echo '<p class="a-klein">' . ws_t('Aufgezeichnete Tage') . ': ' . count($T) . ($T ? ' (' . ws_t('seit') . ' ' . ws_h(ws_datum(strtotime((string)array_key_first($T)), false)) . ')' : '') . '</p></section>';
    $w = function ($d) { return is_writable($d) ? '<span class="a-gut">✓</span>' : '<span class="a-warn">✗ ' . ws_t('nicht beschreibbar') . '</span>'; };
    echo '<section class="a-karte"><h2>' . ws_t('Webspace') . '</h2><table class="a-tabelle"><tr><th>PHP</th><td>' . PHP_VERSION . (version_compare(PHP_VERSION, '7.4', '<') ? ' <span class="a-warn">' . ws_t('zu alt, mindestens 7.4') . '</span>' : ' <span class="a-gut">✓</span>') . '</td></tr>'
        . '<tr><th>' . ws_t('Ordner') . ' daten/</th><td>' . $w(WS_DATEN) . '</td></tr><tr><th>' . ws_t('Ordner') . ' bilder/</th><td>' . $w(WS_BILDER) . '</td></tr>'
        . '<tr><th>cURL</th><td>' . (function_exists('curl_init') ? '<span class="a-gut">✓</span>' : '<span class="a-warn">' . ws_t('fehlt – Abholen bei Herstellern geht nur mit allow_url_fopen') . '</span>') . '</td></tr>'
        . '<tr><th>GD</th><td>' . (function_exists('imagecreatefromstring') ? '<span class="a-gut">✓</span>' : '<span class="a-klein">' . ws_t('fehlt – grosse Fotos werden nicht verkleinert') . '</span>') . '</td></tr>'
        . '<tr><th>mail()</th><td>' . (function_exists('mail') ? '<span class="a-gut">✓</span>' : '<span class="a-warn">' . ws_t('fehlt – Kontaktformular geht nicht') . '</span>') . '</td></tr></table></section>';
    echo '<section class="a-karte"><h2>' . ws_t('Schnellzugriff') . '</h2><p class="a-knoepfe"><a class="a-knopf2" href="admin.php?bereich=news&amp;neu=1">📰 ' . ws_t('News schreiben') . '</a><a class="a-knopf2" href="admin.php?bereich=bilder">🖼️ ' . ws_t('Bilder hochladen') . '</a><a class="a-knopf2" href="admin.php?bereich=seiten">🧩 ' . ws_t('Seiten bearbeiten') . '</a><a class="a-knopf2" href="admin.php?bereich=design">🎨 ' . ws_t('Design wechseln') . '</a></p></section>';
    echo '</div>';
}

/* =========================================================== Station & Software */
function ws_bereich_station()
{
    $E = ws_e(); $S = (array)$E['station']; $Q = (array)$E['quelle']; $A = (array)($Q['api'] ?? []);
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http'; $host = (string)($_SERVER['HTTP_HOST'] ?? 'www.ihre-seite.ch');
    $pfad = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/admin.php'))), '/') . '/';
    $U = ['basis' => "$proto://$host$pfad", 'host' => preg_replace('/:\d+$/', '', $host), 'pfad' => $pfad];
    echo ws_formular_anfang('station');
    echo '<section class="a-karte"><h2>' . ws_t('Ihre Station') . '</h2><div class="a-zwei">'
        . ws_f_ml('titel', ws_t('Name der Webseite / Station'), $S['titel']) . ws_f_ml('untertitel', ws_t('Untertitel'), $S['untertitel'])
        . ws_f_text('ort', ws_t('Ort'), $S['ort'], 'maxlength="80"') . ws_f_text('region', ws_t('Region / Kanton / Bundesland'), $S['region'], 'maxlength="80"')
        . ws_f_text('land', ws_t('Land (Kürzel, z. B. CH, DE, AT)'), $S['land'], 'maxlength="3"') . ws_f_text('hoehe', ws_t('Höhe über Meer (m)'), $S['hoehe'], 'type="number" min="-500" max="9000"')
        . ws_f_text('lat', ws_t('Breitengrad (z. B. 47.5853)'), $S['lat'], 'inputmode="decimal"', ws_t('Für Sonnenaufgang und -untergang. Tipp: Rechtsklick in einer Online-Karte zeigt die Koordinaten.'))
        . ws_f_text('lon', ws_t('Längengrad (z. B. 8.8408)'), $S['lon'], 'inputmode="decimal"')
        . ws_f_text('betreiber', ws_t('Betreiber (Ihr Name, freiwillig)'), $S['betreiber'], 'maxlength="80"') . ws_f_text('seit', ws_t('In Betrieb seit (z. B. 2015)'), $S['seit'], 'maxlength="30"')
        . '</div>'
        . '<div class="a-standortkarte" data-standortkarte="' . ws_h(json_encode(['leaflet' => WS_URL . 'assets/leaflet/', 'hoehe_ok' => ws_dienst_erlaubt('openmeteo'), 'texte' => ['suchen' => ws_t('Ort oder Adresse suchen …'), 'los' => ws_t('Suchen'), 'nichts' => ws_t('Nichts gefunden.'), 'hoehe' => ws_t('Höhe laut Höhenmodell: %s m – übernommen.'), 'laden' => ws_t('Karte zum Anklicken öffnen'), 'hinweis' => ws_t('Klicken Sie auf den genauen Standort der Station (oder ziehen Sie die Markierung). Breitengrad, Längengrad und Höhe werden eingetragen. Die Karte kommt von OpenStreetMap, die Höhe von Open-Meteo, die Suche von Nominatim (OpenStreetMap).')]], JSON_UNESCAPED_UNICODE)) . '"><button type="button" class="a-knopf2" data-standort-laden>🗺️ ' . ws_t('Standort auf der Karte wählen') . '</button></div>'
        . ws_f_ml('beschreibung', ws_t('Kurze Beschreibung (Startseite und Suchmaschinen)'), $S['beschreibung'], 'textarea') . '</section>'
        . '<script src="' . ws_h(WS_URL) . 'assets/admin-karte.js?v=' . WS_VERSION . '" defer></script>';

    // Assistent
    $H = ws_hersteller(); $SW = ws_software(); $WG = ws_datenwege();
    $katalog = []; foreach ($H as $hk => $h) { $m = []; foreach ($h['modelle'] as $mk => $x) $m[$mk] = ['name' => $x['name'], 'wege' => $x['wege'], 'sensoren' => ws_sensor_satz($x['sensoren']), 'text' => isset($x['text']) ? ws_tx($x['text']) : '']; $katalog[$hk] = ['name' => $h['name'], 'modelle' => $m]; }
    $wegNamen = []; foreach ($SW as $k => $s) $wegNamen[$k] = ['name' => $s['name'], 'art' => $s['art'], 'datei' => $s['datei'] ?? '', 'gruppe' => $WG[$s['art']]['gruppe'] ?? 'datei'];
    echo '<section class="a-karte" id="assistent"><h2>' . ws_t('Wetterstation und Software') . '</h2><p>' . ws_t('Wählen Sie Hersteller, Modell und den Weg, auf dem die Daten auf Ihren Webspace kommen. Darunter erscheint die passende Anleitung.') . '</p>'
        . '<div class="a-drei">'
        . '<label class="a-feld"><span>1. ' . ws_t('Hersteller') . '</span><select name="hersteller" id="a-hersteller"><option value="">– ' . ws_t('bitte wählen') . ' –</option>' . implode('', array_map(function ($k) use ($H, $Q) { return '<option value="' . $k . '"' . ($Q['hersteller'] === $k ? ' selected' : '') . '>' . ws_h($H[$k]['name']) . '</option>'; }, array_keys($H))) . '</select></label>'
        . '<label class="a-feld"><span>2. ' . ws_t('Modell') . '</span><select name="modell" id="a-modell" data-wert="' . ws_h($Q['modell']) . '"></select></label>'
        . '<label class="a-feld"><span>3. ' . ws_t('Datenweg / Software') . '</span><select name="software" id="a-software" data-wert="' . ws_h($Q['software']) . '"></select></label></div>'
        . '<p id="a-modelltext" class="a-hinweis" hidden></p>'
        . ws_f_schalter('sensoren_uebernehmen', ws_s('Anzeigen passend zu diesem Modell einstellen', 'Set up the displays to match this model', 'Régler les affichages selon ce modèle'), empty($Q['hersteller']),
            ws_s('Ihre Messdaten bleiben unverändert. Der Haken stellt beim Speichern nur ein, welche Anzeigen auf der Webseite erscheinen (z. B. Wind, UV, Sonne) – passend zu den Sensoren dieses Modells. Danach können Sie jeden Wert einzeln ein- und ausschalten: unter <a href="admin.php?bereich=messwerte">«Messwerte»</a>, Zusatzsensoren unter <a href="admin.php?bereich=eigene">«Eigene Sensoren»</a>.',
                'Your readings stay unchanged. When saving, the tick only sets which displays appear on the website (e.g. wind, UV, sun) – matching the sensors of this model. Afterwards you can switch every value on or off individually: under <a href="admin.php?bereich=messwerte">«Readings»</a>, extra sensors under <a href="admin.php?bereich=eigene">«Own sensors»</a>.',
                'Vos mesures restent inchangées. À l\'enregistrement, la case règle seulement quels affichages apparaissent sur le site (p. ex. vent, UV, soleil) – selon les capteurs de ce modèle. Ensuite, chaque valeur s\'active ou se désactive séparément : sous <a href="admin.php?bereich=messwerte">« Mesures »</a>, les capteurs supplémentaires sous <a href="admin.php?bereich=eigene">« Capteurs propres »</a>.'))
        . '<script type="application/json" id="a-katalog">' . json_encode(['hersteller' => $katalog, 'wege' => $wegNamen], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
    echo '<div id="a-anleitungen">';
    foreach ($SW as $k => $s) echo '<div class="a-anleitung" data-weg="' . $k . '" hidden><h3>' . ws_t('Anleitung') . ': ' . ws_h($s['name']) . '</h3>' . ws_anleitung($k, $U) . '</div>';
    echo '</div>';
    // Felder je Datenweg
    echo '<div class="a-wegfelder">'
        . '<div data-gruppe="datei">' . ws_f_text('datei', ws_t('Datendatei (Name oder Pfad vom Ordner der WWV aus, oder ganze Adresse)'), $Q['datei'], 'id="a-datei" placeholder="realtime.txt"', ws_t('Beispiele: %s · %s · %s', '<code>realtime.txt</code>', '<code>../wetter/awekas.txt</code>', '<code>https://…/clientraw.txt</code>')) . '</div>'
        . '<div data-gruppe="push">' . ws_f_text('passkey', ws_t('Kennung der Station (freiwillig, PASSKEY / ID)'), $Q['passkey'], 'autocomplete="off"', ws_t('Leer = jede Station wird angenommen. Die zuletzt empfangene Kennung zeigt der Test.')) . '<p class="a-klein">' . ws_t('Empfangsadresse') . ': <code>' . ws_h($U['basis'] . 'empfang.php') . '</code></p></div>'
        . '<div data-gruppe="api" class="a-zwei">'
        . ws_f_text('api[schluessel]', ws_t('API-Key / Client-ID'), $A['schluessel'] ?? '', 'autocomplete="off" data-api="schluessel"')
        . '<label class="a-feld"><span>' . ws_t('API-Secret / Client-Secret') . '</span><input type="password" name="api[geheim]" value="' . ws_h($A['geheim'] ?? '') . '" autocomplete="off" data-api="geheim"></label>'
        . ws_f_text('api[station]', ws_t('Stations-ID'), $A['station'] ?? '', 'autocomplete="off" data-api="station"')
        . ws_f_text('api[token]', ws_t('Zugangs-Token (Tempest)'), $A['token'] ?? '', 'autocomplete="off" data-api="token"')
        . ws_f_text('api[refresh]', ws_t('Refresh-Token (Netatmo)'), $A['refresh'] ?? '', 'autocomplete="off" data-api="refresh"')
        . ws_f_text('api[appkey]', ws_t('Application-Key (Ambient, Ecowitt)'), $A['appkey'] ?? '', 'autocomplete="off" data-api="appkey"')
        . ws_f_text('api[mac]', ws_t('MAC-Adresse (Ambient, Ecowitt)'), $A['mac'] ?? '', 'autocomplete="off" data-api="mac"')
        . '<p><button type="button" class="a-knopf2" id="a-davis-suchen" hidden>🔎 ' . ws_t('Stationen suchen') . '</button></p></div>'
        . '</div>';
    echo '<p><button type="button" class="a-knopf2" id="a-test">🧪 ' . ws_t('Daten jetzt testen') . '</button></p><div id="a-testergebnis" aria-live="polite"></div>';
    echo '</section>' . ws_speichern_knopf() . '</form>';
}
function ws_speichern_station()
{
    $SW = ws_software(); $sw = (string)($_POST['software'] ?? '');
    $H = ws_hersteller(); $hk = (string)($_POST['hersteller'] ?? ''); $mk = (string)($_POST['modell'] ?? '');
    $num = function ($k, $min, $max) { $x = ws_zahl($_POST[$k] ?? null); return $x === null ? 0 : max($min, min($max, $x)); };
    $ok = ws_einstellungen_setzen(function ($E) use ($SW, $sw, $H, $hk, $mk, $num) {
        $E['station'] = array_merge((array)$E['station'], ['titel' => ws_post_ml('titel'), 'untertitel' => ws_post_ml('untertitel'), 'beschreibung' => ws_post_ml('beschreibung'),
            'ort' => mb_substr(trim((string)($_POST['ort'] ?? '')), 0, 80), 'region' => mb_substr(trim((string)($_POST['region'] ?? '')), 0, 80), 'land' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)($_POST['land'] ?? '')), 0, 3)),
            'hoehe' => (int)$num('hoehe', -500, 9000), 'lat' => round($num('lat', -90, 90), 5), 'lon' => round($num('lon', -180, 180), 5),
            'betreiber' => mb_substr(trim((string)($_POST['betreiber'] ?? '')), 0, 80), 'seit' => mb_substr(trim((string)($_POST['seit'] ?? '')), 0, 30)]);
        $Q = (array)$E['quelle'];
        $Q['hersteller'] = isset($H[$hk]) ? $hk : ''; $Q['modell'] = isset($H[$hk]['modelle'][$mk]) ? $mk : ''; $Q['software'] = isset($SW[$sw]) ? $sw : '';
        if (isset($SW[$sw])) $Q['art'] = $SW[$sw]['art'];
        $Q['datei'] = mb_substr(trim((string)($_POST['datei'] ?? '')), 0, 300) ?: (string)($SW[$sw]['datei'] ?? $Q['datei']);
        $Q['passkey'] = mb_substr(trim((string)($_POST['passkey'] ?? '')), 0, 100);
        $A = []; foreach (['schluessel', 'geheim', 'station', 'token', 'refresh', 'appkey', 'mac'] as $k) $A[$k] = mb_substr(trim((string)($_POST['api'][$k] ?? '')), 0, 300);
        $Q['api'] = $A; $E['quelle'] = $Q;
        if (!empty($_POST['sensoren_uebernehmen']) && isset($H[$hk]['modelle'][$mk])) {
            $satz = ws_sensor_satz($H[$hk]['modelle'][$mk]['sensoren']); $S = [];
            foreach (array_keys(ws_standard('einstellungen')['sensoren']) as $k) $S[$k] = in_array($k, $satz, true) ? 1 : 0;
            $E['sensoren'] = $S;
        }
        return $E;
    });
    if ($ok) foreach (glob(WS_DATEN . '/cache/api-*.json') ?: [] as $f) @unlink($f);
    return $ok ? ws_ok() : ws_nichtok();
}

/* =========================================================== Messwerte */
function ws_bereich_messwerte()
{
    $E = ws_e(); $S = (array)$E['sensoren']; $o = ws_aktuell(true);
    $namen = ['temp' => ws_t('Temperatur'), 'feuchte' => ws_t('Luftfeuchte'), 'taupunkt' => ws_t('Taupunkt'), 'druck' => ws_t('Luftdruck'), 'wind' => ws_t('Wind'), 'boe' => ws_t('Böen'),
        'richtung' => ws_t('Windrichtung'), 'regen' => ws_t('Regen'), 'regenrate' => ws_t('Regenrate'), 'solar' => ws_t('Sonnenstrahlung'), 'uv' => ws_t('UV-Index'), 'schnee' => ws_t('Schneehöhe'), 'innen' => ws_t('Innenwerte (Temperatur, Feuchte)')];
    $feld = ['temp' => 'temp', 'feuchte' => 'feuchte', 'taupunkt' => 'taupunkt', 'druck' => 'druck', 'wind' => 'wind', 'boe' => 'boe', 'richtung' => 'richtung', 'regen' => 'regenHeute', 'regenrate' => 'regenRate', 'solar' => 'solar', 'uv' => 'uv', 'schnee' => 'schnee', 'innen' => 'tempInnen'];
    echo ws_formular_anfang('messwerte') . '<section class="a-karte"><h2>' . ws_t('Welche Messgrössen hat Ihre Station?') . '</h2><p>' . ws_t('Ausgeschaltete Messgrössen verschwinden überall: Instrumente, Werte, Diagramme und Statistik. Rechts sehen Sie, ob die Software gerade einen Wert liefert.') . '</p><div class="a-schalterliste">';
    foreach ($namen as $k => $n) { $x = $o[$feld[$k]] ?? null; echo ws_f_schalter("sensoren[$k]", $n, !empty($S[$k]), $x !== null ? '✓ ' . ws_t('liefert gerade') . ' ' . ws_h((string)$x) : '– ' . ws_t('kein Wert')); }
    echo '</div></section><section class="a-karte"><h2>' . ws_t('Einheiten und Zeiten') . '</h2><div class="a-zwei">'
        . ws_f_wahl('einheiten[temp]', ws_t('Temperatur'), ['c' => '°C', 'f' => '°F'], $E['einheiten']['temp'] ?? 'c')
        . ws_f_wahl('einheiten[wind]', ws_t('Wind'), ['kmh' => 'km/h', 'ms' => 'm/s', 'kn' => ws_t('Knoten (kn)'), 'mph' => 'mph'], $E['einheiten']['wind'])
        . ws_f_wahl('einheiten[druck]', ws_t('Luftdruck'), ['hpa' => 'hPa', 'inhg' => 'inHg', 'mmhg' => 'mmHg'], $E['einheiten']['druck'] ?? 'hpa')
        . ws_f_wahl('einheiten[regen]', ws_t('Regen'), ['mm' => 'mm (' . ws_s('Schnee in cm', 'snow in cm', 'neige en cm') . ')', 'in' => 'in (' . ws_s('Schnee in in', 'snow in in', 'neige en in') . ')'], $E['einheiten']['regen'] ?? 'mm', ws_s('Die Station liefert in jeder Einheit – umgerechnet wird nur für die Anzeige. Gespeichert wird immer in °C, km/h, hPa und mm.', 'The station may deliver in any unit – conversion is for display only. Data is always stored in °C, km/h, hPa and mm.', 'La station peut livrer dans n\'importe quelle unité – la conversion ne sert qu\'à l\'affichage. Stockage toujours en °C, km/h, hPa et mm.'))
        . ws_f_wahl('zeitzone', ws_t('Zeitzone der Station'), array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers()), $E['zeitzone'])
        . ws_f_text('intervall', ws_t('Werte auf der Seite erneuern alle … Sekunden'), $E['intervall'], 'type="number" min="15" max="600"')
        . ws_f_text('veraltet_minuten', ws_t('«Daten veraltet» anzeigen nach … Minuten'), $E['veraltet_minuten'], 'type="number" min="5" max="1440"')
        . '</div>' . ws_f_schalter('einheiten_besucher', ws_s('Besucher dürfen zwischen °C und °F umschalten (metrisch / imperial)', 'Visitors may switch between °C and °F (metric / imperial)', 'Les visiteurs peuvent basculer entre °C et °F (métrique / impérial)'), !empty($E['einheiten_besucher']), ws_s('Kleiner Umschalter «°C | °F» oben neben der Sprachwahl. Der Browser merkt sich die Wahl (ohne Cookie).', 'Small «°C | °F» switch at the top next to the language choice. The browser remembers the choice (no cookie).', 'Petit sélecteur « °C | °F » en haut à côté du choix de langue. Le navigateur s\'en souvient (sans cookie).'))
        . ws_f_schalter('aufzeichnung', ws_t('Messwerte aufzeichnen (für Diagramme, Statistik und Rekorde)'), !empty($E['aufzeichnung']), ws_t('Alle 5 Minuten eine Zeile in daten/verlauf/ (etwa 8 MB pro Jahr). Ohne Besucher: Cronjob auf daten.php einrichten, siehe Anleitung.'))
        . '</section>' . ws_speichern_knopf() . '</form>';
}
function ws_speichern_messwerte()
{
    $ok = ws_einstellungen_setzen(function ($E) {
        $S = []; foreach (array_keys(ws_standard('einstellungen')['sensoren']) as $k) $S[$k] = !empty($_POST['sensoren'][$k]) ? 1 : 0;
        $E['sensoren'] = $S;
        $w = (string)($_POST['einheiten']['wind'] ?? 'kmh'); $E['einheiten']['wind'] = in_array($w, ['kmh', 'ms', 'kn', 'mph'], true) ? $w : 'kmh';
        $x = (string)($_POST['einheiten']['temp'] ?? 'c'); $E['einheiten']['temp'] = in_array($x, ['c', 'f'], true) ? $x : 'c';
        $x = (string)($_POST['einheiten']['druck'] ?? 'hpa'); $E['einheiten']['druck'] = in_array($x, ['hpa', 'inhg', 'mmhg'], true) ? $x : 'hpa';
        $x = (string)($_POST['einheiten']['regen'] ?? 'mm'); $E['einheiten']['regen'] = in_array($x, ['mm', 'in'], true) ? $x : 'mm';
        $E['einheiten_besucher'] = !empty($_POST['einheiten_besucher']) ? 1 : 0;
        $z = (string)($_POST['zeitzone'] ?? ''); if (in_array($z, DateTimeZone::listIdentifiers(), true)) $E['zeitzone'] = $z;
        $E['intervall'] = max(15, min(600, (int)($_POST['intervall'] ?? 60))); $E['veraltet_minuten'] = max(5, min(1440, (int)($_POST['veraltet_minuten'] ?? 30)));
        $E['aufzeichnung'] = !empty($_POST['aufzeichnung']) ? 1 : 0;
        return $E;
    });
    return $ok ? ws_ok() : ws_nichtok();
}

/* =========================================================== Design */
function ws_bereich_design()
{
    $E = ws_e(); $Dg = (array)$E['design']; $DS = ws_designs(); $aktiv = (string)$Dg['name'];
    echo ws_formular_anfang('design') . '<section class="a-karte"><h2>' . ws_t('Design wählen') . '</h2><p>' . ws_t('Jedes Design hat einen eigenen Aufbau und ein eigenes Menü. Ihre Inhalte bleiben beim Wechseln erhalten. «Vorschau» öffnet Ihre Seite im neuen Design, ohne es zu speichern.') . ' ' . ws_s('Ein Klick auf ein Design zeigt es sofort unten in der Vorschau – mit Ihren eigenen Werten.', 'Clicking a design shows it right away in the preview below – with your own readings.', 'Un clic sur un design l’affiche aussitôt dans l’aperçu ci-dessous – avec vos propres valeurs.') . '</p><div class="a-designs">';
    foreach ($DS as $k => $d) {
        $fertig = is_file(WS_PAKET . "/designs/$k/layout.php"); $F = $d['farben'];
        echo '<label class="a-design' . ($fertig ? '' : ' a-design-bald') . '"><input type="radio" name="design" value="' . $k . '"' . ($aktiv === $k ? ' checked' : '') . ($fertig ? '' : ' disabled') . '>'
            . (is_file(WS_PAKET . "/assets/vorschau/$k.jpg")                                    // echtes Bild des Designs (Bildschirmfoto der Demo)
                ? '<span class="a-design-bild a-design-foto"><img src="' . ws_h(WS_URL) . 'assets/vorschau/' . $k . '.jpg?v=' . WS_VERSION . '" alt="' . ws_h(ws_s('Bildschirmfoto des Designs', 'Screenshot of the design', 'Capture du design')) . '" loading="lazy" width="640" height="430"></span>'
                : '<span class="a-design-bild" style="--g:' . ws_h($F['grund']) . ';--k:' . ws_h($F['kopf']) . ';--a:' . ws_h($F['akzent']) . ';--f:' . ws_h($F['flaeche']) . ';--t:' . ws_h($F['text']) . '" data-menue="' . ws_h($d['menue']) . '"><i></i><i></i><i></i><i></i></span>')
            . '<b>' . (int)$d['nr'] . '. ' . ws_h(ws_tx($d['name'])) . '</b><small>' . ws_h(ws_tx($d['text'])) . '</small>'
            . ($fertig ? '<a href="index.php?design=' . $k . '" target="_blank" rel="noopener">👁 ' . ws_t('Vorschau') . '</a>' : '<em>' . ws_t('folgt bald') . '</em>') . '</label>';
    }
    echo '</div></section>';
    $D = $DS[$aktiv] ?? $DS['kacheln']; $F = array_merge($D['farben'], array_filter((array)$Dg['farben']));
    $fn = ['akzent' => ws_t('Akzent (Knöpfe, Links, Hervorhebungen)'), 'grund' => ws_t('Hintergrund der Seite'), 'flaeche' => ws_t('Hintergrund der Kästen'), 'text' => ws_t('Schrift'),
        'leise' => ws_t('Schrift leise (Nebentexte)'), 'rand' => ws_t('Linien und Ränder'), 'kopf' => ws_t('Kopf / Menü'), 'kopftext' => ws_t('Schrift im Kopf / Menü')];
    echo '<section class="a-karte"><h2>' . ws_t('Farben') . '</h2><p>' . ws_t('Die Farben gelten für das gewählte Design. «Zurücksetzen» stellt die Farben des Designs wieder her.') . '</p><div class="a-farben">';
    foreach ($fn as $k => $n) { $v = (string)($F[$k] ?? '#000000'); $hex = preg_match('/^#[0-9a-f]{6}$/i', $v) ? $v : '#888888';
        echo '<label class="a-farbe"><input type="color" value="' . ws_h($hex) . '" data-farbe-fuer="farbe-' . $k . '"><input type="text" name="farben[' . $k . ']" id="farbe-' . $k . '" value="' . ws_h($v) . '" data-standard="' . ws_h($D['farben'][$k]) . '" pattern="#[0-9a-fA-F]{3,8}|rgba?\(.*\)"><span>' . ws_h($n) . '</span></label>'; }
    echo '</div><p><button type="button" class="a-knopf2" id="a-farben-zurueck">↺ ' . ws_t('Farben zurücksetzen') . '</button></p></section>';
    // Symbole (Nr. 454): ganzes Set wählen, wo sie erscheinen, Farbe – einzelne Menüpunkte unter «Seiten & Menü»
    $SY = ws_symbol_einst(); $probe = ['haus', 'thermometer', 'grafik', 'statistik', 'zeitung', 'antenne', 'brief', 'sonne', 'regen', 'wind', 'schnee', 'kamera'];
    echo '<section class="a-karte"><h2>' . ws_t('Symbole (Icons)') . '</h2><p>' . ws_t('Wählen Sie ein Set für die ganze Webseite. Jeder Menüpunkt kann unter «Seiten & Menü» zusätzlich ein eigenes Symbol und ein eigenes Set bekommen.') . '</p><div class="a-symsets">';
    foreach (ws_symbol_sets() as $k => $n) {
        echo '<label class="a-symset"><input type="radio" name="sym_set" value="' . $k . '"' . ($SY['set'] === $k ? ' checked' : '') . '><b>' . ws_h($n) . '</b><span class="a-symset-probe">';
        if ($k === 'aus') echo '<em>' . ws_t('nur Text') . '</em>'; else foreach ($probe as $p) echo ws_symbol($p, $k);
        echo '</span></label>';
    }
    $fw = (string)$SY['farbe'];
    echo '</div><div class="a-schalterliste">' . ws_f_schalter('sym_menue', ws_t('Symbole im Menü'), !empty($SY['menue'])) . ws_f_schalter('sym_werte', ws_t('Symbole bei den Messwerten'), !empty($SY['werte'])) . ws_f_schalter('sym_titel', ws_t('Symbole bei den Blocktiteln'), !empty($SY['titel'])) . '</div>'
        . '<div class="a-zwei">' . ws_f_wahl('sym_farbe', ws_t('Farbe der Symbole'), ['akzent' => ws_t('Akzentfarbe'), 'text' => ws_t('wie die Schrift'), 'eigen' => ws_t('eigene Farbe')], in_array($fw, ['akzent', 'text'], true) ? $fw : 'eigen')
        . '<label class="a-farbe"><input type="color" value="' . ws_h(preg_match('/^#[0-9a-f]{6}$/i', $fw) ? $fw : '#2563eb') . '" data-farbe-fuer="sym-eigen"><input type="text" name="sym_eigen" id="sym-eigen" value="' . ws_h(preg_match('/^#/', $fw) ? $fw : '') . '" placeholder="#2563eb"><span>' . ws_t('eigene Farbe') . '</span></label></div></section>';
    $iv = ['' => ws_t('wie das Design'), 'klassisch' => ws_t('Klassisch (Zeiger, hell)'), 'nacht' => ws_t('Nacht (Zeiger, dunkel, leuchtend)'), 'messing' => ws_t('Messing (Nostalgie)'), 'glas' => ws_t('Glas (über Bildern)'), 'modern' => ws_t('Modern (Bögen)'), 'kacheln' => ws_t('Kacheln (Zahlen und Balken)')];
    echo '<section class="a-karte"><h2>' . ws_t('Instrumente, Logo und Bilder') . '</h2><div class="a-zwei">'
        . ws_f_wahl('instrumente', ws_t('Aussehen der Instrumente und Diagramme'), $iv, $Dg['instrumente'], ws_t('Einzelne Blöcke können unter «Seiten & Menü» ein eigenes Aussehen und eigene Farben bekommen.'))
        . ws_f_wahl('modus', ws_t('Hell / Dunkel'), ['auto' => ws_t('automatisch (wie das Gerät des Besuchers)'), 'hell' => ws_t('immer hell'), 'dunkel' => ws_t('immer dunkel')], $Dg['modus'])
        . '<label class="a-feld"><span>' . ws_t('Logo (aus der Bildersammlung)') . '</span>' . ws_bild_auswahl('logo', (string)$Dg['logo']) . '</label>'
        . '<label class="a-feld"><span>' . ws_t('Titelbild (Design «Alpin» und Vorschaubild für soziale Netzwerke)') . '</span>' . ws_bild_auswahl('kopfbild', (string)$Dg['kopfbild']) . '</label>'
        . '</div><p class="a-klein">' . ws_t('Bilder laden Sie unter «Bilder» hoch.') . '</p></section>' . ws_speichern_knopf() . '</form>';
    echo ws_logo_farben_admin_html() . ws_vorschau_html() . ws_darstellung_admin_html();   // Live-Vorschau (kern/admin_mehr.php) · Schrift, Ecken, Hintergrund, Animationen, eigenes CSS, Design weitergeben (kern/darstellung.php)
}
function ws_speichern_design()
{
    $DS = ws_designs(); $n = (string)($_POST['design'] ?? 'kacheln'); if (!isset($DS[$n])) $n = 'kacheln';
    $ok = ws_einstellungen_setzen(function ($E) use ($DS, $n) {
        $alt = (string)$E['design']['name'];
        $F = []; foreach (array_keys($DS[$n]['farben']) as $k) { $v = trim((string)($_POST['farben'][$k] ?? '')); if ($v !== '' && preg_match('/^(#[0-9a-fA-F]{3,8}|rgba?\([\d\s.,%]+\))$/', $v) && strtolower($v) !== strtolower($DS[$n]['farben'][$k])) $F[$k] = $v; }
        if ($alt !== $n) $F = [];                                                // neues Design: mit seinen eigenen Farben beginnen
        $iv = (string)($_POST['instrumente'] ?? ''); $m = (string)($_POST['modus'] ?? 'auto');
        $E['design'] = array_merge((array)$E['design'], ['name' => $n, 'farben' => $F, 'instrumente' => in_array($iv, ['', 'klassisch', 'nacht', 'messing', 'glas', 'modern', 'kacheln'], true) ? $iv : '',
            'modus' => in_array($m, ['auto', 'hell', 'dunkel'], true) ? $m : 'auto', 'logo' => basename((string)($_POST['logo'] ?? '')), 'kopfbild' => basename((string)($_POST['kopfbild'] ?? ''))]);
        $set = (string)($_POST['sym_set'] ?? 'linie'); if (!isset(ws_symbol_sets()[$set])) $set = 'linie';
        $fa = (string)($_POST['sym_farbe'] ?? 'akzent'); $eig = trim((string)($_POST['sym_eigen'] ?? ''));
        if ($fa === 'eigen') $fa = preg_match('/^#[0-9a-fA-F]{3,8}$/', $eig) ? $eig : 'akzent';
        $E['design']['symbole'] = ['set' => $set, 'menue' => !empty($_POST['sym_menue']) ? 1 : 0, 'werte' => !empty($_POST['sym_werte']) ? 1 : 0, 'titel' => !empty($_POST['sym_titel']) ? 1 : 0, 'farbe' => in_array($fa, ['akzent', 'text'], true) || $fa[0] === '#' ? $fa : 'akzent'];
        return $E;
    });
    return $ok ? ws_ok() : ws_nichtok();
}

/* =========================================================== Seiten & Menü */
function ws_bereich_seiten()
{
    $id = (string)($_GET['seite'] ?? '');
    if ($id !== '' && ($s = ws_seite_finden($id))) { ws_seite_editor($s); return; }
    $L = ws_seiten();
    echo ws_formular_anfang('seiten_liste') . '<section class="a-karte"><h2>' . ws_t('Seiten und Menü') . '</h2><p>' . ws_t('Ziehen Sie die Seiten in die gewünschte Reihenfolge (oder mit den Pfeilen). «Im Menü» blendet den Menüpunkt ein oder aus; Unterseiten erscheinen im Menü unter ihrer Hauptseite.') . '</p>'
        . '<ul class="a-sortierbar a-seitenliste" data-sortierbar>';
    foreach ($L as $s) {
        $sid = (string)$s['id']; $opt = '<option value="">– ' . ws_t('Hauptmenü') . ' –</option>';
        foreach ($L as $p) if ($p['id'] !== $sid && empty($p['eltern'])) $opt .= '<option value="' . ws_h($p['id']) . '"' . (($s['eltern'] ?? '') === $p['id'] ? ' selected' : '') . '>' . ws_h(ws_tx($p['titel'])) . '</option>';
        echo '<li class="a-zeile" draggable="true" data-id="' . ws_h($sid) . '"><span class="a-griff" aria-hidden="true">⠿</span><input type="hidden" name="ordnung[]" value="' . ws_h($sid) . '">'
            . '<span class="a-zeile-titel"><b>' . ws_h(ws_tx($s['titel'])) . '</b><small>' . (!empty($s['url']) ? '🔗 ' . ws_h($s['url']) : 'index.php' . ($sid !== 'start' ? '?seite=' . ws_h($sid) : '')) . (!empty($s['system']) ? ' · ' . ws_t('Standardseite') : '') . '</small></span>'
            . '<label class="a-mini"><input type="checkbox" name="menue[' . ws_h($sid) . ']" value="1"' . (!empty($s['menue']) ? ' checked' : '') . '> ' . ws_t('Im Menü') . '</label>'
            . '<label class="a-mini">' . ws_t('unter') . ' <select name="eltern[' . ws_h($sid) . ']">' . $opt . '</select></label>'
            . '<label class="a-mini"><span class="a-sym-vorschau">' . ws_symbol_seite($s) . '</span><select name="symbol[' . ws_h($sid) . ']" aria-label="' . ws_h(ws_t('Symbol')) . '">' . ws_symbol_optionen((string)($s['symbol'] ?? '')) . '</select></label>'
            . '<span class="a-zeile-knoepfe"><button type="button" class="a-pfeil" data-hoch aria-label="' . ws_h(ws_t('nach oben')) . '">▲</button><button type="button" class="a-pfeil" data-runter aria-label="' . ws_h(ws_t('nach unten')) . '">▼</button>'
            . (empty($s['url']) ? '<a class="a-knopf2" href="admin.php?bereich=seiten&amp;seite=' . ws_h($sid) . '">✏️ ' . ws_t('Bearbeiten') . '</a>' : '')
            . (empty($s['system']) ? '<button class="a-knopf2 a-gefahr" type="submit" name="loeschen" value="' . ws_h($sid) . '" data-bestaetigen>🗑 ' . ws_t('Löschen') . '</button>' : '') . '</span></li>';
    }
    echo '</ul>' . ws_speichern_knopf(ws_t('Reihenfolge und Menü speichern')) . '</section></form>';
    echo ws_formular_anfang('seite_neu') . '<section class="a-karte"><h2>' . ws_t('Neue Seite oder Menüpunkt') . '</h2><div class="a-zwei">' . ws_f_ml('titel', ws_t('Titel der Seite'), ['de' => '', 'en' => '', 'fr' => ''])
        . ws_seitenvorlage_wahl_html() . ws_f_text('url', ws_t('Oder: Link auf eine andere Adresse (freiwillig)'), '', 'placeholder="https://…"', ws_t('Leer lassen für eine eigene Seite mit Blöcken.')) . '</div>'
        . ws_speichern_knopf(ws_t('Seite anlegen')) . '</section></form>';
    echo ws_impressum_admin_html();   // Impressum-Assistent (kern/extras2.php)
}
function ws_speichern_seiten_liste()
{
    $D = ws_doc('seiten'); $L = (array)$D['seiten'];
    if (!empty($_POST['loeschen'])) {
        $L = array_values(array_filter($L, function ($s) { return !($s['id'] === $_POST['loeschen'] && empty($s['system'])); }));
        foreach ($L as &$s) if (($s['eltern'] ?? '') === $_POST['loeschen']) $s['eltern'] = ''; unset($s);
        $D['seiten'] = $L; return ws_doc_speichern('seiten', $D) ? ws_ok(ws_t('Seite gelöscht.')) : ws_nichtok();
    }
    $nach = []; foreach ($L as $s) $nach[$s['id']] = $s;
    $neu = [];
    foreach ((array)($_POST['ordnung'] ?? []) as $id) if (isset($nach[$id])) { $s = $nach[$id]; $s['menue'] = !empty($_POST['menue'][$id]) ? 1 : 0; $e = (string)($_POST['eltern'][$id] ?? ''); $s['eltern'] = isset($nach[$e]) && $e !== $id ? $e : ''; if (isset($_POST['symbol'][$id])) ws_symbol_setzen($s, (string)$_POST['symbol'][$id], $s['symbolset'] ?? ''); $neu[] = $s; unset($nach[$id]); }
    foreach ($nach as $s) $neu[] = $s;
    $D['seiten'] = $neu;
    return ws_doc_speichern('seiten', $D) ? ws_ok() : ws_nichtok();
}
function ws_speichern_seite_neu()
{
    $T = ws_post_ml('titel'); $titel = ws_tx($T);
    if ($titel === '') return [false, ws_t('Bitte einen Titel eingeben.')];
    $D = ws_doc('seiten'); $ids = array_column((array)$D['seiten'], 'id');
    $id = ws_id($titel) ?: 'seite'; $b = $id; $i = 2; while (in_array($id, $ids, true) || in_array($id, ['admin', '404'], true)) $id = $b . '-' . $i++;
    $url = trim((string)($_POST['url'] ?? ''));
    $V = ws_seitenvorlagen(); $vk = (string)($_POST['vorlage'] ?? 'leer'); if (!isset($V[$vk])) $vk = 'leer';
    $s = ['id' => $id, 'titel' => $T, 'menue' => 1, 'bloecke' => $V[$vk][1]];   // Seitenvorlage (kern/admin_mehr.php)
    if ($url !== '') { if (!preg_match('#^(https?://|mailto:|/|[a-z0-9._-]+\.(php|html?))#i', $url)) return [false, ws_t('Die Adresse muss mit https:// beginnen.')]; $s['url'] = $url; $s['bloecke'] = []; }
    $D['seiten'][] = $s;
    if (!ws_doc_speichern('seiten', $D)) return ws_nichtok();
    if ($url === '') { header('Location: admin.php?bereich=seiten&seite=' . rawurlencode($id) . '&neu=1'); exit; }
    return ws_ok(ws_t('Menüpunkt angelegt.'));
}

/** Block-Editor einer Seite */
function ws_seite_editor(array $s)
{
    echo '<p><a href="admin.php?bereich=seiten">← ' . ws_t('alle Seiten') . '</a> · <a href="' . ws_h(ws_link($s['id'])) . '" target="_blank" rel="noopener">↗ ' . ws_t('Seite ansehen') . '</a></p>';
    echo '<form method="post" class="a-karte-form" id="a-blockformular">' . ws_token_feld() . '<input type="hidden" name="speichern" value="seite"><input type="hidden" name="id" value="' . ws_h($s['id']) . '"><input type="hidden" name="bloecke_json" id="a-bloecke-json"><input type="hidden" name="dup" id="a-dup" value="">';
    echo '<section class="a-karte">' . ws_f_ml('titel', ws_t('Titel der Seite'), $s['titel']) . ws_f_schalter('versteckt', ws_t('Seite verstecken (nur für angemeldete Admins sichtbar)'), !empty($s['versteckt'])) . '</section>';
    echo '<section class="a-karte"><h2>' . ws_t('Symbol im Menü') . '</h2>' . ws_symbol_wahl_html('symbol', (string)($s['symbol'] ?? ''), (string)($s['symbolset'] ?? ''), $s) . '</section>';
    echo '<section class="a-karte"><h2>' . ws_t('Blöcke dieser Seite') . '</h2><p>' . ws_t('Ziehen Sie die Blöcke in die gewünschte Reihenfolge. Mit «Breite» stellen Sie mehrere Blöcke nebeneinander (halb + halb, drei Drittel …). Ein Klick auf «Einstellungen» öffnet die Möglichkeiten des Blocks.') . '</p>';
    echo '<div class="a-bloecke" data-sortierbar data-bloecke>';
    foreach ((array)($s['bloecke'] ?? []) as $b) echo ws_block_karte($b);
    echo '</div><div class="a-neuerblock"><label class="a-feld"><span>' . ws_t('Block hinzufügen') . '</span><select id="a-blocktyp"><option value="">– ' . ws_t('Art wählen') . ' –</option>';
    foreach (ws_blocktypen() as $k => $n) echo '<option value="' . $k . '">' . ws_h(ws_t($n)) . '</option>';
    echo '</select></label><button type="button" class="a-knopf2" id="a-block-dazu">➕ ' . ws_t('Hinzufügen') . '</button></div>';
    foreach (array_keys(ws_blocktypen()) as $k) echo '<template data-vorlage="' . $k . '">' . ws_block_karte(['typ' => $k], true) . '</template>';
    echo '</section>' . ws_speichern_knopf(ws_t('Seite speichern')) . '</form>';
    echo '<script type="application/json" id="a-bilderliste">' . json_encode(array_values(array_map(function ($b) { return ['datei' => $b['datei'], 'titel' => ws_tx($b['titel'] ?? '')]; }, ws_bilder_liste())), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
}
function ws_block_karte(array $b, $neu = false)
{
    $typ = (string)($b['typ'] ?? 'text'); $T = ws_blocktypen(); if (!isset($T[$typ])) return '';
    $f = function ($k, $label, $inhalt) { return '<label class="a-feld"><span>' . ws_h($label) . '</span>' . $inhalt . '</label>'; };
    $sel = function ($k, array $opt, $wert) { $h = '<select data-k="' . $k . '">'; foreach ($opt as $o => $n) $h .= '<option value="' . ws_h($o) . '"' . ((string)$o === (string)$wert ? ' selected' : '') . '>' . ws_h($n) . '</option>'; return $h . '</select>'; };
    $inp = function ($k, $wert, $zus = '') { return '<input data-k="' . $k . '" value="' . ws_h((string)$wert) . '" ' . $zus . '>'; };
    $ml = function ($k, $label, $werte, $editor = false) {
        // nur die eingeschalteten Sprachen (Standardsprache zuerst); ausgeschaltete bleiben unsichtbar erhalten (Nr. 454)
        $an = ws_ml_sprachen(); $mehr = count($an) > 1;
        $h = '<div class="a-feld a-ml" data-ml><span>' . ws_h($label) . '</span>';
        if ($mehr) { $h .= '<div class="a-ml-reiter" role="tablist">'; foreach ($an as $i => $l) $h .= '<button type="button" role="tab" data-l="' . $l . '"' . ($i === 0 ? ' aria-selected="true"' : '') . '>' . strtoupper($l) . '</button>'; $h .= '</div>'; }
        foreach (WS_SPRACHEN as $l => $n) {
            $v = (string)(is_array($werte) ? ($werte[$l] ?? '') : '');
            if (!in_array($l, $an, true)) { $h .= '<input type="hidden" data-k="' . $k . '" data-l="' . $l . '" value="' . ws_h($v) . '">'; continue; }
            $h .= '<div class="a-ml-teil" data-l="' . $l . '"' . ($l === $an[0] ? '' : ' hidden') . '>' . ($editor ? '<div class="a-editor" data-editor><textarea data-k="' . $k . '" data-l="' . $l . '" rows="8">' . ws_h($v) . '</textarea></div>' : '<input data-k="' . $k . '" data-l="' . $l . '" value="' . ws_h($v) . '">') . '</div>';
        }
        return $h . '</div>';
    };
    $vorl = ['' => ws_t('wie im Design eingestellt'), 'klassisch' => 'Klassisch', 'nacht' => 'Nacht', 'messing' => 'Messing', 'glas' => 'Glas', 'modern' => 'Modern', 'kacheln' => 'Kacheln'];
    $farben = function ($keys) use ($b) {
        $h = '<div class="a-blockfarben"><span>' . ws_t('Eigene Farben (leer = Standard)') . '</span>';
        foreach ($keys as $k => $n) { $v = (string)($b['farben'][$k] ?? ''); $h .= '<label><input type="color" value="' . ws_h($v ?: '#888888') . '" data-farbe-zu><input data-k="farben" data-unter="' . $k . '" value="' . ws_h($v) . '" placeholder="#…" size="8"> ' . ws_h($n) . '</label>'; }
        return $h . '</div>';
    };
    $einst = '';
    switch ($typ) {
        case 'instrumente':
            $an = array_map('trim', explode(',', (string)($b['anzeige'] ?? 'temp,feuchte,druck,wind,richtung,regen,solar,uv')));
            $einst .= '<div class="a-feld"><span>' . ws_t('Welche Instrumente, in welcher Reihenfolge') . '</span><ul class="a-sortierbar a-chips" data-sortierbar data-k="anzeige" data-liste>';
            $alle = ['temp' => ws_t('Temperatur'), 'feuchte' => ws_t('Luftfeuchte'), 'druck' => ws_t('Luftdruck'), 'wind' => ws_t('Wind'), 'richtung' => ws_t('Windrichtung'), 'regen' => ws_t('Regen'), 'solar' => ws_t('Sonnenstrahlung'), 'uv' => ws_t('UV-Index')];
            $reihe = array_unique(array_merge(array_values(array_intersect($an, array_keys($alle))), array_keys($alle)));
            foreach ($reihe as $k) $einst .= '<li draggable="true" class="a-chip"><label><input type="checkbox" value="' . $k . '"' . (in_array($k, $an, true) ? ' checked' : '') . '> ' . ws_h($alle[$k]) . '</label><button type="button" class="a-pfeil" data-hoch>‹</button><button type="button" class="a-pfeil" data-runter>›</button></li>';
            $einst .= '</ul></div>' . $f('vorlage', ws_t('Aussehen'), $sel('vorlage', $vorl, $b['vorlage'] ?? '')) . $f('groesse', ws_t('Mindestbreite eines Instruments (Pixel)'), $inp('groesse', $b['groesse'] ?? 140, 'type="number" min="110" max="400"'))
                . $farben(['grund' => ws_t('Hintergrund'), 'karte' => ws_t('Kärtchen'), 'zeiger' => ws_t('Zeiger'), 'wert' => ws_t('Zahlen'), 'text' => ws_t('Schrift')]);
            break;
        case 'werte': $einst .= $f('stil', ws_t('Darstellung'), $sel('stil', ['kurz' => ws_t('Kärtchen'), 'tabelle' => ws_t('Tabelle mit allen Werten')], $b['stil'] ?? 'kurz')); break;
        case 'diagramm':
            $einst .= $f('art', ws_t('Messgrösse'), $sel('art', ['temperatur' => ws_t('Temperatur und Taupunkt'), 'feuchte' => ws_t('Luftfeuchte'), 'druck' => ws_t('Luftdruck'), 'wind' => ws_t('Wind und Böen'), 'regen' => ws_t('Regen'), 'solar' => ws_t('Sonnenstrahlung'), 'uv' => ws_t('UV-Index'), 'richtung' => ws_t('Windrichtung')] + array_map(function ($s) { return '🧪 ' . ws_eigen_name($s); }, ws_eigene()), $b['art'] ?? 'temperatur'))
                . $f('stunden', ws_t('Zeitraum'), $sel('stunden', [24 => ws_t('24 Stunden'), 48 => ws_t('2 Tage'), 168 => ws_t('7 Tage'), 720 => ws_t('30 Tage'), 8760 => ws_t('1 Jahr')], $b['stunden'] ?? 24))
                . $f('typ2', ws_t('Art der Darstellung'), $sel('typ2', ['' => ws_t('automatisch'), 'linie' => ws_t('Linie'), 'flaeche' => ws_t('Fläche'), 'balken' => ws_t('Balken')], $b['typ2'] ?? ''))
                . $f('hoehe', ws_t('Höhe (Pixel)'), $inp('hoehe', $b['hoehe'] ?? 260, 'type="number" min="160" max="700"')) . $f('vorlage', ws_t('Aussehen'), $sel('vorlage', $vorl, $b['vorlage'] ?? ''))
                . $farben(['f1' => ws_t('Linie 1'), 'f2' => ws_t('Linie 2'), 'grund' => ws_t('Hintergrund'), 'text' => ws_t('Schrift')]);
            break;
        case 'monate': case 'news': $einst .= $f('anzahl', ws_t('Anzahl'), $inp('anzahl', $b['anzahl'] ?? ($typ === 'news' ? 3 : 24), 'type="number" min="1" max="100"')); break;
        case 'text': $einst .= $ml('inhalt', ws_t('Text'), $b['inhalt'] ?? [], true); break;
        case 'bild': $einst .= $f('datei', ws_t('Bild'), str_replace('<select name="datei"', '<select data-k="datei"', ws_bild_auswahl('datei', (string)($b['datei'] ?? '')))) . $ml('unterschrift', ws_t('Bildunterschrift'), $b['unterschrift'] ?? []); break;
        case 'galerie': $einst .= $f('album', ws_t('Nur Bilder aus diesem Album (leer = alle)'), $inp('album', $b['album'] ?? '')); break;
        case 'webcam': $einst .= $f('url', ws_t('Adresse des Webcam-Bildes'), $inp('url', $b['url'] ?? '', 'placeholder="webcam.jpg oder https://…"')) . $f('sekunden', ws_t('Erneuern alle … Sekunden'), $inp('sekunden', $b['sekunden'] ?? 60, 'type="number" min="30" max="3600"')) . $ml('unterschrift', ws_t('Bildunterschrift'), $b['unterschrift'] ?? []); break;
        case 'html': $einst .= $f('code', ws_t('HTML-Code (z. B. Einbettung eines Videos oder einer Karte)'), '<textarea data-k="code" rows="6" spellcheck="false">' . ws_h((string)($b['code'] ?? '')) . '</textarea>'); break;
        default: $einst .= ws_extra_felder_html($typ, $b, $f, $sel, $inp, $ml);           // weitere Blockarten (kern/bloecke_extra.php)
    }
    $einst .= '<div class="a-zwei">' . $ml('titel', ws_t('Überschrift über dem Block (freiwillig)'), $b['titel'] ?? []) . $f('breite', ws_t('Breite'), $sel('breite', ['voll' => ws_t('ganze Breite'), 'zweidrittel' => ws_t('zwei Drittel'), 'halb' => ws_t('halbe Breite'), 'drittel' => ws_t('ein Drittel')], $b['breite'] ?? 'voll')) . '</div>';
    $zus = '';
    if ($typ === 'diagramm') $zus = ucfirst((string)($b['art'] ?? 'temperatur')) . ', ' . ((int)($b['stunden'] ?? 24) >= 48 ? round((int)($b['stunden'] ?? 24) / 24) . ' ' . ws_t('Tage') : ((int)($b['stunden'] ?? 24)) . ' h');
    elseif ($typ === 'text') $zus = mb_substr(trim(strip_tags(ws_tx($b['inhalt'] ?? ''))), 0, 60);
    elseif ($typ === 'bild') $zus = (string)($b['datei'] ?? '');
    elseif ($typ === 'instrumente') $zus = count(array_filter(explode(',', (string)($b['anzeige'] ?? 'temp,feuchte,druck,wind,richtung,regen,solar,uv')))) . ' ' . ws_t('Instrumente');
    elseif (isset($b['titel'])) $zus = ws_tx($b['titel']);
    return '<div class="a-block" draggable="true" data-typ="' . $typ . '"><div class="a-block-kopf"><span class="a-griff" aria-hidden="true">⠿</span><b>' . ws_h(ws_t($T[$typ])) . ($zus !== '' ? ' <small class="a-klein">– ' . ws_h($zus) . '</small>' : '') . '</b>'
        . '<label class="a-mini"><input type="checkbox" data-k="aus"' . (!empty($b['aus']) ? ' checked' : '') . '> ' . ws_t('ausblenden') . '</label>'
        . '<span class="a-zeile-knoepfe"><button type="button" class="a-pfeil" data-hoch aria-label="' . ws_h(ws_t('nach oben')) . '">▲</button><button type="button" class="a-pfeil" data-runter aria-label="' . ws_h(ws_t('nach unten')) . '">▼</button>'
        . '<button type="button" class="a-knopf2" data-einst aria-expanded="' . ($neu ? 'true' : 'false') . '">⚙ ' . ws_t('Einstellungen') . '</button><button type="button" class="a-knopf2" data-dup title="' . ws_h(ws_s('Block verdoppeln (Kopie darunter, wird gleich gespeichert)', 'Duplicate block (copy below, saved right away)', 'Dupliquer le bloc (copie en dessous, enregistrée aussitôt)')) . '">⧉</button><button type="button" class="a-knopf2 a-gefahr" data-weg>🗑</button></span></div>'
        . '<div class="a-block-einst"' . ($neu ? '' : ' hidden') . '>' . $einst . '</div></div>';
}
function ws_speichern_seite()
{
    $D = ws_doc('seiten'); $id = (string)($_POST['id'] ?? '');
    $J = json_decode((string)($_POST['bloecke_json'] ?? ''), true); if (!is_array($J)) return [false, ws_t('Die Blöcke konnten nicht gelesen werden.')];
    $T = ws_blocktypen(); $B = [];
    foreach ($J as $x) {
        $typ = (string)($x['typ'] ?? ''); if (!isset($T[$typ])) continue;
        $b = ['typ' => $typ];
        if (!empty($x['aus'])) $b['aus'] = 1;
        $br = (string)($x['breite'] ?? 'voll'); if (in_array($br, ['halb', 'drittel', 'zweidrittel'], true)) $b['breite'] = $br;
        if (!empty($x['titel']) && is_array($x['titel'])) { $t = []; foreach (array_keys(WS_SPRACHEN) as $l) $t[$l] = mb_substr(strip_tags((string)($x['titel'][$l] ?? '')), 0, 200); if (array_filter($t)) $b['titel'] = $t; }
        $farben = []; foreach ((array)($x['farben'] ?? []) as $fk => $fv) if (preg_match('/^[a-z0-9]{1,10}$/', (string)$fk) && preg_match('/^#[0-9a-fA-F]{3,8}$/', (string)$fv)) $farben[$fk] = $fv;
        if ($farben) $b['farben'] = $farben;
        switch ($typ) {
            case 'instrumente': $b['anzeige'] = implode(',', array_intersect((array)($x['anzeige'] ?? []), ['temp', 'feuchte', 'druck', 'wind', 'richtung', 'regen', 'solar', 'uv'])); $b['vorlage'] = preg_replace('/[^a-z]/', '', (string)($x['vorlage'] ?? '')); $b['groesse'] = max(110, min(400, (int)($x['groesse'] ?? 140))); break;
            case 'werte': $b['stil'] = ($x['stil'] ?? '') === 'tabelle' ? 'tabelle' : 'kurz'; break;
            case 'diagramm': $b['art'] = preg_replace('/[^a-z0-9]/', '', (string)($x['art'] ?? 'temperatur')); $b['stunden'] = in_array((int)($x['stunden'] ?? 24), [24, 48, 168, 720, 8760], true) ? (int)$x['stunden'] : 24;
                $b['typ2'] = in_array($x['typ2'] ?? '', ['linie', 'flaeche', 'balken'], true) ? $x['typ2'] : ''; $b['hoehe'] = max(160, min(700, (int)($x['hoehe'] ?? 260))); $b['vorlage'] = preg_replace('/[^a-z]/', '', (string)($x['vorlage'] ?? '')); break;
            case 'monate': case 'news': $b['anzahl'] = max(1, min(100, (int)($x['anzahl'] ?? 3))); break;
            case 'text': $t = []; foreach (array_keys(WS_SPRACHEN) as $l) $t[$l] = ws_html_bereinigen((string)($x['inhalt'][$l] ?? '')); $b['inhalt'] = $t; break;
            case 'bild': $b['datei'] = basename((string)($x['datei'] ?? '')); $b['unterschrift'] = array_map(function ($v) { return mb_substr(strip_tags((string)$v), 0, 300); }, array_intersect_key((array)($x['unterschrift'] ?? []), WS_SPRACHEN)); break;
            case 'galerie': $b['album'] = mb_substr(strip_tags((string)($x['album'] ?? '')), 0, 60); break;
            case 'webcam': $u = trim((string)($x['url'] ?? '')); $b['url'] = preg_match('#^(https?://|[a-z0-9._/-]+\.(jpe?g|png|webp|gif)(\?.*)?$)#i', $u) ? $u : ''; $b['sekunden'] = max(30, min(3600, (int)($x['sekunden'] ?? 60)));
                $b['unterschrift'] = array_map(function ($v) { return mb_substr(strip_tags((string)$v), 0, 300); }, array_intersect_key((array)($x['unterschrift'] ?? []), WS_SPRACHEN)); break;
            case 'html': $b['code'] = mb_substr((string)($x['code'] ?? ''), 0, 20000); break;           // nur der angemeldete Admin kann das eintragen
            default: $b += ws_extra_speichern($typ, $x);
        }
        $B[] = $b;
    }
    $dup = isset($_POST['dup']) && $_POST['dup'] !== '' ? (int)$_POST['dup'] : -1;   // «Block verdoppeln»: Kopie direkt darunter
    if ($dup >= 0 && isset($B[$dup])) array_splice($B, $dup + 1, 0, [$B[$dup]]);
    $gef = false;
    foreach ($D['seiten'] as &$s) if ($s['id'] === $id) { $s['bloecke'] = $B; $s['titel'] = ws_post_ml('titel'); if (!empty($_POST['versteckt'])) $s['versteckt'] = 1; else unset($s['versteckt']); if (isset($_POST['symbol'])) ws_symbol_setzen($s, (string)$_POST['symbol'], (string)($_POST['symbolset'] ?? '')); $gef = true; }
    unset($s);
    if (!$gef) return [false, ws_t('Seite nicht gefunden.')];
    return ws_doc_speichern('seiten', $D) ? ws_ok() : ws_nichtok();
}

/* =========================================================== Texte */
/** alle Texte der Besucherseite (aus den Programmdateien gesammelt) */
function ws_seitentexte()
{
    $L = [];
    foreach (array_merge([WS_KERN . '/seite.php', WS_KERN . '/freigabe.php'], glob(WS_PAKET . '/designs/*/layout.php') ?: []) as $f)
        if (preg_match_all("/ws_t\\('((?:[^'\\\\]|\\\\.)*)'/", (string)file_get_contents($f), $m)) foreach ($m[1] as $t) $L[stripslashes($t)] = 1;
    $L = array_keys($L); sort($L, SORT_NATURAL | SORT_FLAG_CASE);
    return $L;
}
function ws_bereich_texte()
{
    $E = ws_e(); $aktiv = array_values(array_intersect((array)$E['sprachen']['aktiv'], array_keys(WS_SPRACHEN))) ?: ['de'];
    static $U = null; if ($U === null) $U = require WS_KERN . '/sprache_texte.php';
    echo ws_formular_anfang('texte') . '<section class="a-karte"><h2>' . ws_t('Fusszeile') . '</h2>' . ws_f_ml('fuss', ws_t('Eigener Text in der Fusszeile (freiwillig)'), $E['fuss']) . '<p class="a-klein">' . ws_t('Der Hinweis «Homepage-Vorlage WWV · © Manuel Marmillod» bleibt stehen (siehe LIZENZ.txt).') . '</p></section>';
    echo '<section class="a-karte"><h2>' . ws_t('Alle Texte der Webseite') . '</h2><p>' . ws_t('Links der Standardtext, rechts Ihr eigener Text. Leer lassen = Standard. Titel, Untertitel und Beschreibung der Station ändern Sie unter «Station & Software», Seitentitel und Texte der Seiten unter «Seiten & Menü».') . '</p>'
        . '<p><input type="search" class="a-suche" placeholder="🔎 ' . ws_h(ws_t('Text suchen …')) . '" data-filter="#a-textliste tr"></p><div class="a-tabelle-rahmen"><table class="a-tabelle a-texte" id="a-textliste"><thead><tr><th>' . ws_t('Standardtext') . '</th>';
    foreach ($aktiv as $l) echo '<th>' . WS_SPRACHEN[$l] . '</th>';
    echo '</tr></thead><tbody>';
    foreach (ws_seitentexte() as $i => $t) {
        echo '<tr><td><input type="hidden" name="schluessel[' . $i . ']" value="' . ws_h($t) . '"><span>' . ws_h($t) . '</span></td>';
        foreach ($aktiv as $l) { $std = $l === 'de' ? $t : (string)($U[$t][$l === 'en' ? 0 : 1] ?? $t); echo '<td><input name="text[' . $l . '][' . $i . ']" value="' . ws_h((string)($E['texte'][$l][$t] ?? '')) . '" placeholder="' . ws_h($std) . '" aria-label="' . ws_h($t . ' – ' . WS_SPRACHEN[$l]) . '"></td>'; }
        echo '</tr>';
    }
    echo '</tbody></table></div></section>' . ws_speichern_knopf() . '</form>';
}
function ws_speichern_texte()
{
    $ok = ws_einstellungen_setzen(function ($E) {
        $E['fuss'] = ws_post_ml('fuss');
        $K = (array)($_POST['schluessel'] ?? []); $X = ['de' => [], 'en' => [], 'fr' => []];
        foreach (array_keys(WS_SPRACHEN) as $l) foreach ((array)($_POST['text'][$l] ?? []) as $i => $v) { $v = trim(strip_tags((string)$v)); if ($v !== '' && isset($K[$i])) $X[$l][(string)$K[$i]] = mb_substr($v, 0, 500); }
        foreach (array_keys(WS_SPRACHEN) as $l) if (!isset($_POST['text'][$l])) $X[$l] = (array)($E['texte'][$l] ?? []);   // nicht angezeigte Sprachen behalten
        $E['texte'] = $X;
        return $E;
    });
    return $ok ? ws_ok() : ws_nichtok();
}

/* =========================================================== Bilder */
function ws_bereich_bilder()
{
    echo ws_formular_anfang('bilder_hoch', true) . '<section class="a-karte"><h2>' . ws_t('Bilder hochladen') . '</h2><p>' . ws_t('JPG, PNG, WebP oder GIF. Grosse Fotos werden automatisch auf höchstens 2000 Pixel verkleinert. Sie können mehrere Bilder auf einmal wählen.') . '</p>'
        . '<label class="a-hochladen"><input type="file" name="bilder[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple><span>📤 ' . ws_t('Bilder wählen oder hierher ziehen') . '</span></label>'
        . ws_f_text('album', ws_t('Album (freiwillig, z. B. «Winter 2026»)'), '', 'maxlength="60"') . ws_speichern_knopf(ws_t('Hochladen')) . '</section></form>';
    $L = ws_bilder_liste();
    echo ws_formular_anfang('bilder') . '<section class="a-karte"><h2>' . ws_t('Bildersammlung') . ' (' . count($L) . ')</h2>';
    if (!$L) echo '<p class="a-klein">' . ws_t('Noch keine Bilder.') . '</p>';
    echo '<div class="a-bilder" data-sortierbar>';
    foreach ($L as $i => $b) {
        echo '<div class="a-bild" draggable="true"><input type="hidden" name="reihe[]" value="' . ws_h($b['datei']) . '"><img src="' . ws_h(ws_bild_url($b['datei'])) . '" alt="" loading="lazy">'
            . ws_f_ml('titel_' . $i, ws_t('Titel'), $b['titel'] ?? []) . ws_f_text('album_' . $i, ws_t('Album'), $b['album'] ?? '', 'maxlength="60"')
            . '<div class="a-bild-fuss">' . ws_f_schalter('versteckt_' . $i, ws_t('nicht in der Galerie'), !empty($b['versteckt']))
            . '<button type="button" class="a-knopf2" data-kopieren="' . ws_h(ws_bild_url($b['datei'])) . '">📋 ' . ws_t('Adresse') . '</button>'
            . '<button class="a-knopf2 a-gefahr" name="loeschen" value="' . ws_h($b['datei']) . '" data-bestaetigen>🗑</button></div>' . ws_bild_werkzeug_html($b['datei']) . '<small>' . ws_h($b['datei']) . '</small></div>';
    }
    echo '</div></section>' . ($L ? ws_speichern_knopf() : '') . '</form>';
}
function ws_speichern_bilder_hoch()
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus können keine Bilder hochgeladen werden.')];
    $F = $_FILES['bilder'] ?? null; if (!$F || !is_array($F['name'])) return [false, ws_t('Keine Datei gewählt.')];
    $D = ws_doc('bilder'); $n = 0; $fehler = [];
    foreach ($F['name'] as $i => $name) {
        if ($name === '') continue;
        $r = ws_bild_hochladen(['name' => $name, 'tmp_name' => $F['tmp_name'][$i], 'error' => $F['error'][$i]]);
        if ($r[0]) { $D['liste'][] = ['datei' => $r[1], 'titel' => ['de' => '', 'en' => '', 'fr' => ''], 'album' => mb_substr(trim(strip_tags((string)($_POST['album'] ?? ''))), 0, 60)]; $n++; } else $fehler[] = $name . ': ' . $r[1];
    }
    if ($n && !ws_doc_speichern('bilder', $D)) return ws_nichtok();
    return $fehler ? [false, implode(' · ', $fehler)] : ws_ok(ws_t('%s Bild(er) hochgeladen.', (string)$n));
}
function ws_speichern_bilder()
{
    if (!empty($_POST['bild_tun'])) { [$t, $d] = array_pad(explode('|', (string)$_POST['bild_tun'], 2), 2, ''); return ws_bild_bearbeiten($t, $d); }   // drehen/zuschneiden (kern/admin_mehr.php)
    $D = ws_doc('bilder'); $L = (array)$D['liste'];
    if (!empty($_POST['loeschen'])) {
        $d = basename((string)$_POST['loeschen']);
        $D['liste'] = array_values(array_filter($L, function ($b) use ($d) { return $b['datei'] !== $d; }));
        if (!WS_DEMO && is_file(WS_BILDER . '/' . $d)) @unlink(WS_BILDER . '/' . $d);
        return ws_doc_speichern('bilder', $D) ? ws_ok(ws_t('Bild gelöscht.')) : ws_nichtok();
    }
    $nach = []; foreach ($L as $i => $b) { $b['titel'] = ws_post_ml('titel_' . $i); $b['album'] = mb_substr(trim(strip_tags((string)($_POST['album_' . $i] ?? ''))), 0, 60); if (!empty($_POST['versteckt_' . $i])) $b['versteckt'] = 1; else unset($b['versteckt']); $nach[$b['datei']] = $b; }
    $neu = []; foreach ((array)($_POST['reihe'] ?? []) as $d) if (isset($nach[$d])) { $neu[] = $nach[$d]; unset($nach[$d]); }
    $D['liste'] = array_merge($neu, array_values($nach));
    return ws_doc_speichern('bilder', $D) ? ws_ok() : ws_nichtok();
}

/* =========================================================== News */
function ws_bereich_news()
{
    $N = (array)(ws_doc('news')['beitraege'] ?? []); usort($N, function ($a, $b) { return (int)$b['zeit'] - (int)$a['zeit']; });
    $id = (string)($_GET['beitrag'] ?? ''); $x = null; foreach ($N as $n) if ($n['id'] === $id) $x = $n;
    if ($x || !empty($_GET['neu'])) {
        $x = $x ?: ['id' => '', 'zeit' => time(), 'titel' => [], 'text' => [], 'bild' => '', 'entwurf' => 0];
        echo '<p><a href="admin.php?bereich=news">← ' . ws_t('alle News') . '</a></p>' . ws_formular_anfang('news') . '<input type="hidden" name="id" value="' . ws_h($x['id']) . '"><section class="a-karte">'
            . ws_f_ml('titel', ws_t('Titel'), $x['titel']) . ws_f_ml('text', ws_t('Text'), $x['text'], 'editor')
            . '<div class="a-zwei"><label class="a-feld"><span>' . ws_t('Datum und Zeit') . '</span><input type="datetime-local" name="zeit" value="' . date('Y-m-d\TH:i', (int)$x['zeit']) . '"><small>' . ws_t('Ein Datum in der Zukunft = der Beitrag erscheint erst dann.') . '</small></label>'
            . '<label class="a-feld"><span>' . ws_t('Bild (aus der Bildersammlung)') . '</span>' . ws_bild_auswahl('bild', (string)$x['bild']) . '</label></div>'
            . ws_f_schalter('entwurf', ws_t('Entwurf (noch nicht veröffentlichen)'), !empty($x['entwurf'])) . '</section>' . ws_speichern_knopf() . '</form>';
        echo '<script type="application/json" id="a-bilderliste">' . json_encode(array_values(array_map(function ($b) { return ['datei' => $b['datei'], 'titel' => ws_tx($b['titel'] ?? '')]; }, ws_bilder_liste())), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
        return;
    }
    echo '<section class="a-karte"><p><a class="a-knopf" href="admin.php?bereich=news&amp;neu=1">➕ ' . ws_t('Neuer Beitrag') . '</a></p>';
    if (!$N) echo '<p class="a-klein">' . ws_t('Noch keine News. Sobald es einen Beitrag gibt, erscheint der Menüpunkt «News».') . '</p>';
    else { echo ws_formular_anfang('news_weg') . '<table class="a-tabelle"><thead><tr><th>' . ws_t('Datum') . '</th><th>' . ws_t('Titel') . '</th><th></th></tr></thead><tbody>';
        foreach ($N as $n) echo '<tr><td>' . ws_h(ws_datum((int)$n['zeit'], false)) . (!empty($n['entwurf']) ? ' <span class="a-warn">' . ws_t('Entwurf') . '</span>' : ((int)$n['zeit'] > time() ? ' <span class="a-warn">' . ws_t('geplant') . '</span>' : '')) . '</td><td><a href="admin.php?bereich=news&amp;beitrag=' . ws_h($n['id']) . '">' . ws_h(ws_tx($n['titel'])) . '</a></td><td><button class="a-knopf2 a-gefahr" name="loeschen" value="' . ws_h($n['id']) . '" data-bestaetigen>🗑</button></td></tr>';
        echo '</tbody></table></form>'; }
    echo '</section>';
}
function ws_speichern_news()
{
    $D = ws_doc('news'); $id = (string)($_POST['id'] ?? ''); $T = ws_post_ml('titel');
    if (ws_tx($T) === '') return [false, ws_t('Bitte einen Titel eingeben.')];
    $t = strtotime((string)($_POST['zeit'] ?? '')) ?: time();
    $x = ['id' => $id ?: (substr(ws_id(ws_tx($T)), 0, 40) ?: 'news') . '-' . substr(md5(uniqid('', true)), 0, 5), 'zeit' => $t, 'titel' => $T, 'text' => ws_post_ml('text', true), 'bild' => basename((string)($_POST['bild'] ?? '')), 'entwurf' => !empty($_POST['entwurf']) ? 1 : 0];
    $gef = false; foreach ($D['beitraege'] as &$n) if ($n['id'] === $id && $id !== '') { $n = $x; $gef = true; } unset($n);
    if (!$gef) $D['beitraege'][] = $x;
    if (!ws_doc_speichern('news', $D)) return ws_nichtok();
    header('Location: admin.php?bereich=news&gespeichert=1'); exit;
}
function ws_speichern_news_weg()
{
    $D = ws_doc('news'); $id = (string)($_POST['loeschen'] ?? '');
    $D['beitraege'] = array_values(array_filter((array)$D['beitraege'], function ($n) use ($id) { return $n['id'] !== $id; }));
    return ws_doc_speichern('news', $D) ? ws_ok(ws_t('Beitrag gelöscht.')) : ws_nichtok();
}

/* =========================================================== Kontakt */
function ws_bereich_kontakt()
{
    $K = (array)ws_e('kontakt');
    echo ws_formular_anfang('kontakt') . '<section class="a-karte"><h2>' . ws_t('Kontaktformular') . '</h2><p>' . ws_t('Sobald eine gültige E-Mail-Adresse eingetragen ist, erscheint der Menüpunkt «Kontakt» mit einem Formular. Nachrichten werden nur per E-Mail an Sie geschickt, nicht gespeichert. Schutz vor Spam: verstecktes Feld, Mindestzeit und höchstens 3 Nachrichten pro Stunde und Absender.') . '</p>'
        . ws_f_text('email', ws_t('Ihre E-Mail-Adresse (Empfänger)'), $K['email'], 'type="email" maxlength="150" autocomplete="email"', ws_t('Wird auf der Webseite nicht angezeigt.'))
        . ws_f_text('betreff', ws_t('Betreff der E-Mails'), $K['betreff'], 'maxlength="120"') . ws_f_schalter('aktiv', ws_t('Kontaktformular eingeschaltet'), !empty($K['aktiv']))
        . '<p class="a-klein">' . ws_t('Kommt keine E-Mail an? Manche Gratis-Webspaces verschicken keine E-Mails (PHP-Funktion mail()). Dann den Spam-Ordner prüfen oder den Anbieter fragen.') . '</p>'
        . '</section>' . ws_speichern_knopf() . '</form>';
}
function ws_speichern_kontakt()
{
    $m = trim((string)($_POST['email'] ?? ''));
    if ($m !== '' && !filter_var($m, FILTER_VALIDATE_EMAIL)) return [false, ws_t('Die E-Mail-Adresse ist ungültig.')];
    $ok = ws_einstellungen_setzen(function ($E) use ($m) { $E['kontakt'] = ['email' => $m, 'betreff' => mb_substr(trim(strip_tags((string)($_POST['betreff'] ?? ''))), 0, 120), 'aktiv' => !empty($_POST['aktiv']) ? 1 : 0]; return $E; });
    return $ok ? ws_ok() : ws_nichtok();
}

/* =========================================================== Datenfreigabe */
function ws_bereich_freigabe()
{
    echo ws_nutzung_admin_html() . ws_karte_admin_html();   // kern/nutzung.php, kern/wetterkarte.php
    echo '<section class="a-karte"><h2>🧰 ' . ws_s('Einbinden, RSS und Kiosk', 'Embed, RSS and kiosk', 'Intégrer, RSS et kiosque') . '</h2>'
        . '<p>' . ws_s('<b>Widget:</b> Ein kleines Wetter-Fenster für andere Webseiten (Verein, Gemeinde, Freunde). Diesen Code dort einfügen:', '<b>Widget:</b> a small weather window for other websites (club, municipality, friends). Paste this code there:', '<b>Widget :</b> une petite fenêtre météo pour d\'autres sites (association, commune, amis). Collez ce code :') . '</p>'
        . '<textarea class="a-code" rows="3" readonly onclick="this.select()">' . ws_h(ws_widget_code()) . '</textarea><p class="a-klein">' . ws_s('Dunkle Variante: widget.php?stil=dunkel · bestimmte Station: widget.php?station=…', 'Dark variant: widget.php?stil=dunkel · specific station: widget.php?station=…', 'Variante sombre : widget.php?stil=dunkel · station précise : widget.php?station=…') . ' · <a href="widget.php" target="_blank" rel="noopener">' . ws_s('ansehen', 'view', 'voir') . '</a></p>'
        . '<p>' . ws_s('<b>Kiosk:</b> Vollbild mit grossen Werten und Uhr – für einen Fernseher, ein Tablet an der Wand oder das Schaufenster. Bei mehreren Stationen wechselt die Anzeige alle 30 Sekunden.', '<b>Kiosk:</b> full screen with large values and a clock – for a TV, a wall tablet or a shop window. With several stations it switches every 30 seconds.', '<b>Kiosque :</b> plein écran avec grandes valeurs et horloge – pour un téléviseur, une tablette murale ou une vitrine. Avec plusieurs stations, l\'affichage change toutes les 30 secondes.') . ' <a href="kiosk.php" target="_blank" rel="noopener">kiosk.php</a></p>'
        . '<p>' . ws_s('<b>RSS:</b> News und aktuelles Wetter für Feed-Reader:', '<b>RSS:</b> news and current weather for feed readers:', '<b>RSS :</b> actualités et météo pour les lecteurs de flux :') . ' <a href="rss.php" target="_blank" rel="noopener">rss.php</a></p></section>';
    $F = (array)ws_e('freigabe');
    echo ws_formular_anfang('freigabe') . '<section class="a-karte"><h2>' . ws_t('Unter welchen Bedingungen dürfen andere Ihre Messwerte nutzen?') . '</h2><p>' . ws_t('Das Ergebnis erscheint auf der Seite «Datennutzung» (Link in der Fusszeile). Grundlage sind unsere «Lizenzvorlagen für Wetterdaten».') . '</p><div class="a-lizenzen">';
    foreach (ws_lizenzen() as $k => $l) echo '<label class="a-lizenz"><input type="radio" name="lizenz" value="' . $k . '"' . (($F['lizenz'] ?? '') === $k ? ' checked' : '') . '><b>' . ws_h(is_array($l['name']) ? ws_tx($l['name']) : $l['name']) . '</b><small>' . ws_h(ws_tx($l['text'])) . '</small></label>';
    echo '</div>' . ws_f_text('name', ws_t('Name für die Quellenangabe (leer = Name der Station)'), $F['name'] ?? '', 'maxlength="120"')
        . ws_f_schalter('json', ws_t('Aktuelle Werte und Verlauf als JSON anbieten (daten.php, verlauf.php)'), !empty($F['json']))
        . ws_f_schalter('csv', ws_t('Tageswerte und Tagesdateien als CSV zum Herunterladen anbieten'), !empty($F['csv']))
        . ws_f_schalter('cors', ws_t('Andere Webseiten dürfen die JSON-Daten direkt im Browser abrufen (CORS)'), !empty($F['cors']), ws_t('Nur nötig, wenn jemand Ihre Werte auf seiner Seite live einbinden möchte.'))
        . '<p class="a-klein">🧑‍💻 ' . ws_s('Für Entwickler gibt es eine Beschreibung aller Felder, Einheiten und Adressen mit Beispiel-Code:', 'For developers there is a description of all fields, units and addresses with example code:', 'Pour les développeurs, une description de tous les champs, unités et adresses avec exemple de code :') . ' <a href="api.php" target="_blank" rel="noopener">api.php</a></p>'
        . '</section><section class="a-karte"><h2>' . ws_t('An welche Wetternetze schickt Ihre Station auch?') . '</h2><div class="a-schalterliste">';
    foreach (ws_netzwerke() as $k => $n) echo ws_f_schalter('netzwerke[' . $k . ']', $n, in_array($k, (array)($F['netzwerke'] ?? []), true));
    echo '</div>' . ws_f_ml('hinweis', ws_t('Eigener Hinweis (freiwillig)'), $F['hinweis'] ?? [], 'textarea') . '</section>' . ws_speichern_knopf() . '</form>';
}
function ws_speichern_freigabe()
{
    $L = ws_lizenzen(); $N = ws_netzwerke();
    $ok = ws_einstellungen_setzen(function ($E) use ($L, $N) {
        $l = (string)($_POST['lizenz'] ?? 'cc-by-4.0');
        $E['freigabe'] = ['lizenz' => isset($L[$l]) ? $l : 'cc-by-4.0', 'name' => mb_substr(trim(strip_tags((string)($_POST['name'] ?? ''))), 0, 120), 'json' => !empty($_POST['json']) ? 1 : 0,
            'csv' => !empty($_POST['csv']) ? 1 : 0, 'cors' => !empty($_POST['cors']) ? 1 : 0, 'netzwerke' => array_values(array_intersect(array_keys((array)($_POST['netzwerke'] ?? [])), array_keys($N))), 'hinweis' => ws_post_ml('hinweis')];
        return $E;
    });
    return $ok ? ws_ok() : ws_nichtok();
}

/* =========================================================== Sprachen */
function ws_bereich_sprachen()
{
    $S = (array)ws_e('sprachen'); $akt = (array)$S['aktiv'];
    echo ws_formular_anfang('sprachen') . '<section class="a-karte"><h2>' . ws_t('Sprachen der Webseite') . '</h2>'
        . '<p>' . ws_t('Sie bestimmen selbst, in welchen Sprachen Ihre Webseite erscheint: nur Deutsch, nur Englisch, nur Französisch oder zwei bzw. alle drei. Bei nur einer Sprache gibt es keine Sprachwahl auf der Webseite und im Admin nur ein Textfeld pro Text – Sie müssen nichts doppelt führen.') . '</p>'
        . '<div class="a-schnell" role="group" aria-label="' . ws_h(ws_t('Schnellwahl')) . '">';
    foreach (['de' => ws_t('Nur Deutsch'), 'en' => ws_t('Nur Englisch'), 'fr' => ws_t('Nur Französisch'), 'de,en' => 'DE + EN', 'de,fr' => 'DE + FR', 'de,en,fr' => ws_t('Alle drei')] as $k => $n)
        echo '<button type="button" class="a-knopf2" data-sprachen="' . $k . '"' . (implode(',', $akt) === $k ? ' aria-pressed="true"' : '') . '>' . ws_h($n) . '</button>';
    echo '</div><div class="a-schalterliste">';
    foreach (WS_SPRACHEN as $l => $n) echo ws_f_schalter('aktiv[' . $l . ']', $n, in_array($l, $akt, true));
    echo '</div><div class="a-zwei">' . ws_f_wahl('standard', ws_t('Standardsprache'), WS_SPRACHEN, $S['standard'], ws_t('Erscheint zuerst. Fehlt bei einem Text eine Übersetzung, wird dieser Text gezeigt.')) . ws_f_wahl('admin', ws_t('Sprache des Admins'), WS_SPRACHEN, $S['admin'] ?? 'de') . '</div>'
        . '<p class="a-klein">' . ws_t('Ausgeschaltete Sprachen gehen nicht verloren: bereits eingetragene Übersetzungen bleiben gespeichert und erscheinen wieder, sobald Sie die Sprache einschalten.') . '</p></section>' . ws_speichern_knopf() . '</form>';
}
function ws_speichern_sprachen()
{
    $a = array_values(array_intersect(array_keys(WS_SPRACHEN), array_keys((array)($_POST['aktiv'] ?? [])))); if (!$a) $a = ['de'];
    $s = (string)($_POST['standard'] ?? 'de'); if (!in_array($s, $a, true)) $s = $a[0];
    $ad = (string)($_POST['admin'] ?? 'de'); if (!isset(WS_SPRACHEN[$ad])) $ad = 'de';
    $ok = ws_einstellungen_setzen(function ($E) use ($a, $s, $ad) { $E['sprachen'] = ['aktiv' => $a, 'standard' => $s, 'admin' => $ad]; return $E; });
    if ($ok) $_SESSION['ws_admin_sprache'] = $ad;
    return $ok ? ws_ok() : ws_nichtok();
}

/* =========================================================== Sicherheit & Sicherung */
function ws_bereich_sicherheit()
{
    $z = ws_zugang();
    echo ws_formular_anfang('passwort') . '<section class="a-karte"><h2>' . ws_t('Benutzername und Passwort ändern') . '</h2>' . (WS_DEMO ? '<p class="a-hinweis">' . ws_t('Im Demo-Modus gesperrt.') . '</p>' : '')
        . '<div class="a-zwei">' . ws_f_text('benutzer', ws_t('Benutzername'), WS_DEMO ? 'demo' : ($z['benutzer'] ?? ''), 'autocomplete="username" maxlength="40"')
        . '<label class="a-feld"><span>' . ws_t('Bisheriges Passwort') . '</span><input type="password" name="alt" autocomplete="current-password" required></label>'
        . '<label class="a-feld"><span>' . ws_t('Neues Passwort (mindestens 8 Zeichen)') . '</span><input type="password" name="neu" autocomplete="new-password" minlength="8"></label>'
        . '<label class="a-feld"><span>' . ws_t('Neues Passwort wiederholen') . '</span><input type="password" name="neu2" autocomplete="new-password" minlength="8"></label></div>'
        . '<p class="a-klein">' . ws_t('Passwort vergessen? Per FTP die Datei daten/zugang.json löschen – beim nächsten Aufruf von admin.php legen Sie einen neuen Zugang an. Alle anderen Einstellungen bleiben erhalten.') . '</p></section>' . ws_speichern_knopf() . '</form>';
    echo '<section class="a-karte"><h2>' . ws_t('Sicherung') . '</h2><p>' . ws_t('Lädt alle Einstellungen, Seiten, News, Messwerte und Bilder als ZIP-Datei herunter. Bewahren Sie die Datei gut auf – z. B. vor einem Umzug auf einen anderen Webspace.') . '</p>'
        . '<form method="post">' . ws_token_feld() . '<input type="hidden" name="speichern" value="sicherung"><button class="a-knopf2"' . (WS_DEMO ? ' disabled' : '') . '>⬇️ ' . ws_t('Sicherung herunterladen') . '</button></form>'
        . '<h3>' . ws_t('Sicherung zurückspielen') . '</h3><form method="post" enctype="multipart/form-data">' . ws_token_feld() . '<input type="hidden" name="speichern" value="zurueck"><input type="file" name="zip" accept=".zip"> <button class="a-knopf2" data-bestaetigen' . (WS_DEMO ? ' disabled' : '') . '>⬆️ ' . ws_t('Zurückspielen') . '</button><p class="a-klein">' . ws_t('Überschreibt die vorhandenen Einstellungen und Daten mit denen aus der ZIP-Datei. Der Zugang (Passwort) bleibt.') . '</p></form></section>';
    echo ws_sicherheit_admin_html() . ws_benutzer_admin_html() . ws_betrieb_admin_html();   // weitere Benutzer (kern/admin_mehr.php) · Wartungsmodus, E-Mail bei Ausfall (kern/darstellung.php)
}
function ws_speichern_passwort()
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    $z = ws_zugang();
    if (!password_verify((string)($_POST['alt'] ?? ''), (string)($z['hash'] ?? ''))) return [false, ws_t('Das bisherige Passwort stimmt nicht.')];
    $b = trim((string)($_POST['benutzer'] ?? '')); if (!preg_match('/^[A-Za-z0-9._@-]{3,40}$/', $b)) return [false, ws_t('Benutzername: 3 bis 40 Zeichen, nur Buchstaben, Zahlen und . _ @ -')];
    $n = (string)($_POST['neu'] ?? '');
    if ($n !== '') { if (strlen($n) < 8) return [false, ws_t('Das Passwort muss mindestens 8 Zeichen lang sein.')]; if ($n !== (string)($_POST['neu2'] ?? '')) return [false, ws_t('Die beiden Passwörter sind nicht gleich.')]; $z['hash'] = password_hash($n, PASSWORD_DEFAULT); }
    $z['benutzer'] = $b; $_SESSION['ws_admin'] = $b;
    return ws_json_schreiben(WS_DATEN . '/zugang.json', $z) ? ws_ok() : ws_nichtok();
}
function ws_speichern_sicherung()
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    if (!class_exists('ZipArchive')) return [false, ws_t('Der Webspace kann keine ZIP-Dateien erstellen. Laden Sie stattdessen die Ordner «daten» und «bilder» per FTP herunter.')];
    $tmp = tempnam(sys_get_temp_dir(), 'wsz'); $Z = new ZipArchive(); if ($Z->open($tmp, ZipArchive::OVERWRITE) !== true) return [false, ws_t('ZIP konnte nicht erstellt werden.')];
    $add = function ($dir, $pre) use ($Z) { $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)); foreach ($it as $f) { $rel = substr($f->getPathname(), strlen($dir) + 1); $rr = str_replace('\\', '/', $rel); if (ws_beginnt($rr, 'cache/') || ws_beginnt($rr, 'sicherungen/') || ws_beginnt($rr, 'import/') || basename($rel) === 'zugang.json') continue; $Z->addFile($f->getPathname(), $pre . str_replace('\\', '/', $rel)); } };
    if (is_dir(WS_DATEN)) $add(WS_DATEN, 'daten/'); if (is_dir(WS_BILDER)) $add(WS_BILDER, 'bilder/');
    $Z->close();
    header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="wwv-sicherung-' . date('Y-m-d') . '.zip"'); header('Content-Length: ' . filesize($tmp));
    readfile($tmp); @unlink($tmp); exit;
}
function ws_speichern_zurueck()
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    if (!class_exists('ZipArchive') || empty($_FILES['zip']['tmp_name'])) return [false, ws_t('Keine ZIP-Datei erhalten.')];
    $Z = new ZipArchive(); if ($Z->open($_FILES['zip']['tmp_name']) !== true) return [false, ws_t('Die Datei ist keine gültige ZIP-Datei.')];
    $n = 0;
    for ($i = 0; $i < $Z->numFiles; $i++) {
        $name = str_replace('\\', '/', (string)$Z->getNameIndex($i));
        if (ws_enthaelt($name, '..') || substr($name, -1) === '/') continue;
        if (preg_match('#^daten/((verlauf/)?[A-Za-z0-9._-]+\.(json|csv|txt))$#', $name, $m) && basename($m[1]) !== 'zugang.json') $ziel = WS_DATEN . '/' . $m[1];
        elseif (preg_match('#^bilder/([A-Za-z0-9._-]+\.(jpe?g|png|webp|gif))$#i', $name, $m)) $ziel = WS_BILDER . '/' . $m[1];
        else continue;
        if (!is_dir(dirname($ziel))) @mkdir(dirname($ziel), 0775, true);
        if (@file_put_contents($ziel, $Z->getFromIndex($i)) !== false) $n++;
    }
    $Z->close();
    return ws_ok(ws_t('%s Dateien zurückgespielt.', (string)$n));
}

/* =========================================================== Anleitung */
function ws_bereich_hilfe() { echo ws_anleitung_admin_html(); }

/* =========================================================== Symbole – Helfer für Seitenliste und Seiten-Editor (Nr. 454) */
function ws_symbol_optionen($wert)
{
    $h = '<option value="">' . ws_h(ws_t('automatisch')) . '</option><option value="-"' . ($wert === '-' ? ' selected' : '') . '>' . ws_h(ws_t('kein Symbol')) . '</option>';
    foreach (ws_symbol_namen() as $k => $n) $h .= '<option value="' . $k . '"' . ($wert === $k ? ' selected' : '') . '>' . WS_SYMBOLE_EMOJI[$k] . ' ' . ws_h($n) . '</option>';
    return $h;
}
function ws_symbol_setzen(array &$s, $sym, $set)
{
    if ($sym === '' ) unset($s['symbol']); elseif ($sym === '-' || isset(WS_SYMBOLE[$sym])) $s['symbol'] = $sym;
    if ($set === '' || !isset(ws_symbol_sets()[$set])) unset($s['symbolset']); else $s['symbolset'] = $set;
}
/** sichtbare Auswahl: alle 32 Symbole im gewählten Set, dazu «automatisch», «kein Symbol» und ein eigenes Set für diesen Menüpunkt */
function ws_symbol_wahl_html($name, $wert, $set, array $seite)
{
    $zeige = $set !== '' ? $set : (string)ws_symbol_einst()['set']; if ($zeige === 'aus') $zeige = 'linie';
    $auto = WS_SYMBOL_SEITE[$seite['id'] ?? ''] ?? (!empty($seite['url']) ? 'link' : 'stern');
    $h = '<p class="a-klein">' . ws_t('Automatisch passt das Symbol zur Seite. Klicken Sie ein anderes an, um es zu ersetzen.') . '</p><div class="a-symbolwahl" role="radiogroup" aria-label="' . ws_h(ws_t('Symbol im Menü')) . '">';
    $h .= '<label title="' . ws_h(ws_t('automatisch')) . '"><input type="radio" name="' . ws_h($name) . '" value=""' . ($wert === '' ? ' checked' : '') . '><span>' . ws_symbol($auto, $zeige) . '<small>' . ws_t('automatisch') . '</small></span></label>';
    $h .= '<label title="' . ws_h(ws_t('kein Symbol')) . '"><input type="radio" name="' . ws_h($name) . '" value="-"' . ($wert === '-' ? ' checked' : '') . '><span><i class="a-sym-kein">∅</i><small>' . ws_t('kein Symbol') . '</small></span></label>';
    foreach (ws_symbol_namen() as $k => $n) $h .= '<label title="' . ws_h($n) . '"><input type="radio" name="' . ws_h($name) . '" value="' . $k . '"' . ($wert === $k ? ' checked' : '') . '><span>' . ws_symbol($k, $zeige) . '<small>' . ws_h($n) . '</small></span></label>';
    $sets = ['' => ws_t('wie die ganze Webseite')] + ws_symbol_sets(); unset($sets['aus']);
    return $h . '</div>' . ws_f_wahl($name . 'set', ws_t('Set für diesen Menüpunkt'), $sets, $set, ws_t('Nach dem Speichern zeigt die Auswahl die Symbole im gewählten Set.'));
}
