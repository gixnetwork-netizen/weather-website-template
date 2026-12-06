<?php
/**
 * WWV · kern/wetterkarte.php – Teilnahme an der Wetterkarte und Webcam-Karte von wetter-uesslingen.ch
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Die WWV ist kostenlos. Einzige Bedingung (LIZENZ.txt, Punkt 8): wetter-uesslingen.ch darf die Wetterdaten der Station,
 * den Standort und – falls vorhanden – das Webcam-Bild in vernünftigen Abständen abrufen und auf seinen Karten zeigen
 * (mit Quelle und Link auf diese Seite; Webcam-Bilder werden nur eingeblendet, nicht kopiert).
 *
 * Damit wetter-uesslingen.ch die Seite überhaupt kennt, meldet sie sich höchstens einmal am Tag (und nach Änderungen am
 * Standort oder an der Webcam) kurz an. Gesendet wird NUR: Adresse der Seite, Name der Station, Ort, Land, Koordinaten, Höhe,
 * gewünschte Genauigkeit des Standorts, Messgrössen, Webcam-Adressen, Sprache und Version – nie Daten von Besuchern,
 * nie E-Mail-Adressen oder Passwörter. Die Messwerte selbst holt wetter-uesslingen.ch danach über daten.php ab.
 */
const WS_KARTE_ZIEL = 'https://wetter-uesslingen.ch/wwv-melden.php';

/** Öffentliche Adresse des Paketordners (z. B. https://meine-wetterseite.ch/) – nur bei Aufruf von index.php/daten.php im Paketordner */
function ws_karte_basis()
{
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '' || !preg_match('/^[a-z0-9.-]+(:\d+)?$/', $host)) return '';
    $h = preg_replace('/:\d+$/', '', $host);
    if ($h === 'localhost' || substr($h, -6) === '.local' || substr($h, -5) === '.test' || substr($h, -10) === '.localhost' || filter_var($h, FILTER_VALIDATE_IP)) return '';
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
    $pfad = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
    return ($https ? 'https' : 'http') . '://' . $host . rtrim($pfad, '/') . '/';
}

/** Was übermittelt wird (auch im Admin unter «Datennutzung» zu sehen) */
function ws_karte_meta($basis = null)
{
    $basis = $basis ?? ws_karte_basis();
    $ll = [ws_zahl(ws_e('station.lat')), ws_zahl(ws_e('station.lon'))];
    $genau = 'genau'; $cams = []; $richtung = null; $winkel = null;
    foreach ((array)(ws_doc('seiten')['seiten'] ?? []) as $s) foreach ((array)($s['bloecke'] ?? []) as $b) {
        if (($b['typ'] ?? '') === 'landkarte') { $g = (string)($b['genau'] ?? 'genau'); $genau = in_array($g, ['genau', 'ungefaehr', 'ort'], true) ? $g : 'genau';
            if (!empty($b['webcam'])) { $richtung = (int)($b['richtung'] ?? 180); $winkel = (int)($b['winkel'] ?? 70); } }
        if (($b['typ'] ?? '') === 'webcam' && trim((string)($b['url'] ?? '')) !== '' && count($cams) < 4) {
            $u = trim((string)$b['url']);
            if (!preg_match('#^https?://#i', $u) && $basis !== '') $u = $basis . ltrim($u, '/');
            if (preg_match('#^https?://#i', $u)) $cams[] = ['bild' => $u, 'name' => mb_substr(ws_tx($b['titel'] ?? '') ?: ws_tx($b['unterschrift'] ?? ''), 0, 80), 'sekunden' => max(30, (int)($b['sekunden'] ?? 60))];
        }
    }
    if ($cams && $richtung !== null) { $cams[0]['richtung'] = $richtung; $cams[0]['winkel'] = $winkel; }
    if (ws_station() !== '') $cams = [];                                                 // Webcam-Blöcke gehören zur Hauptstation
    $sens = []; foreach ((array)ws_e('sensoren') as $k => $v) if ($v) $sens[] = (string)$k;
    return ['wwv' => WS_VERSION, 'url' => $basis, 'daten' => $basis !== '' ? $basis . 'daten.php' : '',
        'titel' => mb_substr((string)ws_tx(ws_e('station.titel')), 0, 100), 'ort' => mb_substr((string)ws_e('station.ort'), 0, 80), 'region' => mb_substr((string)ws_e('station.region'), 0, 80),
        'land' => strtoupper(substr((string)ws_e('station.land'), 0, 2)), 'lat' => $ll[0], 'lon' => $ll[1], 'hoehe' => ws_zahl(ws_e('station.hoehe')), 'genau' => $genau,
        'sensoren' => $sens, 'webcams' => $cams, 'sprache' => (string)(((array)ws_e('sprachen.aktiv'))[0] ?? 'de'), 'zeitzone' => date_default_timezone_get(),
        'sid' => ws_station(), 'stationen' => ws_station() === '' ? ws_karte_weitere($basis) : []];
}
/** weitere Stationen derselben Seite (kern/mehrstation.php): je Standort und Abrufadresse daten.php?wwv=1&station=… */
function ws_karte_weitere($basis)
{
    $L = []; $alt = ws_station();
    foreach (array_keys(ws_stationen()) as $id) {
        if ($id === '') continue; ws_station_setzen($id);
        $lat = ws_zahl(ws_e('station.lat')); $lon = ws_zahl(ws_e('station.lon')); if ($lat === null || $lon === null) continue;
        $sens = []; foreach ((array)ws_e('sensoren') as $k => $v) if ($v) $sens[] = (string)$k;
        $L[] = ['sid' => $id, 'titel' => mb_substr((string)ws_tx(ws_e('station.titel')), 0, 100), 'ort' => mb_substr((string)ws_e('station.ort'), 0, 80), 'region' => mb_substr((string)ws_e('station.region'), 0, 80),
            'land' => strtoupper(substr((string)ws_e('station.land'), 0, 2)), 'lat' => $lat, 'lon' => $lon, 'hoehe' => ws_zahl(ws_e('station.hoehe')), 'sensoren' => $sens];
    }
    ws_station_setzen($alt);
    return array_slice($L, 0, WS_ST_MAX);
}

/** Höchstens einmal am Tag (oder nach Änderungen) anmelden – nach der Ausgabe der Seite, damit kein Besucher warten muss */
function ws_karte_melden_spaeter()
{
    if (WS_DEMO || !is_dir(WS_DATEN) || !is_writable(WS_DATEN)) return;
    if (function_exists('ws_nutzung_noetig') && ws_nutzung_noetig()) return;   // erst nach der Zustimmung im Admin (kern/nutzung.php)
    $alt = ws_station(); ws_station_setzen(''); try { ws_karte_melden_haupt(); } finally { ws_station_setzen($alt); }
}
function ws_karte_melden_haupt()
{
    $ll = [ws_zahl(ws_e('station.lat')), ws_zahl(ws_e('station.lon'))];
    if ($ll[0] === null || $ll[1] === null || ((float)$ll[0] == 47.0 && (float)$ll[1] == 8.0 && (string)ws_e('station.ort') === 'Musterdorf')) return;   // Standort noch nicht eingetragen
    $basis = ws_karte_basis(); if ($basis === '') return;
    $f = WS_DATEN . '/wetterkarte.json'; $S = ws_json_lesen($f, []);
    $M = ws_karte_meta($basis); $hash = md5(json_encode($M));
    $faellig = time() - (int)($S['versucht'] ?? 0) > 86400 || (($S['hash'] ?? '') !== $hash && time() - (int)($S['versucht'] ?? 0) > 600);
    if (!$faellig) return;
    $S['versucht'] = time(); ws_json_schreiben($f, $S);   // sofort merken: auch bei vielen gleichzeitigen Aufrufen nur eine Anmeldung
    register_shutdown_function(function () use ($f, $M, $hash) {
        if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
        $r = ws_holen(WS_KARTE_ZIEL, ['Content-Type: application/json'], json_encode($M, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 6);
        $J = $r !== null ? json_decode($r, true) : null;
        $S = ws_json_lesen($f, []); $S['hash'] = $hash; $S['meta'] = $M;
        if (is_array($J) && !empty($J['ok'])) { $S['gemeldet'] = time(); $S['antwort'] = mb_substr((string)($J['text'] ?? ''), 0, 300); $S['fehler'] = ''; }
        else $S['fehler'] = 'HTTP ' . (int)($GLOBALS['ws_http'] ?? 0);
        ws_json_schreiben($f, $S);
    });
}

/** Admin-Karte: Bedingung und was übermittelt wird */
function ws_karte_admin_html()
{
    $S = ws_json_lesen(WS_DATEN . '/wetterkarte.json', []); $alt = ws_station(); ws_station_setzen(''); $M = ws_karte_meta(ws_karte_basis() ?: '(Adresse Ihrer Webseite)'); ws_station_setzen($alt);
    $zeile = function ($k, $v) { return '<tr><th>' . ws_h($k) . '</th><td>' . ws_h(is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string)$v) . '</td></tr>'; };
    $h = '<section class="a-karte"><h2>🗺️ ' . ws_t('Wetterkarte von wetter-uesslingen.ch') . '</h2><p>' . ws_t('Die Wetter-Webseite-Vorlage ist kostenlos. Einzige Bedingung: wetter-uesslingen.ch darf die Wetterdaten Ihrer Station, den eingetragenen Standort und – falls vorhanden – Ihr Webcam-Bild in vernünftigen Abständen (laufend, in der Regel alle 5–10 Minuten) abrufen und auf seiner Wetterkarte und Webcam-Karte zeigen, immer mit Quellenangabe und Link auf Ihre Seite. Webcam-Bilder werden nicht kopiert, sondern direkt von Ihrer Seite eingeblendet. Die Wetterwerte werden laufend abgeholt, Ihre Seite meldet sich zusätzlich etwa einmal am Tag an – Daten Ihrer Besucher werden nie übermittelt.') . '</p>'
        . '<p class="a-klein">' . ws_t('Status') . ': ' . (!empty($S['gemeldet']) ? '✅ ' . ws_t('angemeldet am %s', ws_datum((int)$S['gemeldet'])) : (!empty($S['fehler']) ? '⏳ ' . ws_t('noch nicht erreicht (%s) – neuer Versuch automatisch', $S['fehler']) : '⏳ ' . ws_t('wird beim nächsten Seitenaufruf angemeldet, sobald der Standort eingetragen ist'))) . '</p>'
        . '<details><summary>' . ws_t('Genau diese Angaben werden übermittelt') . '</summary><div class="a-tabelle-rahmen"><table class="a-tabelle">';
    foreach (['url' => ws_t('Adresse der Seite'), 'titel' => ws_t('Name der Station'), 'ort' => ws_t('Ort'), 'region' => ws_t('Region'), 'land' => ws_t('Land'), 'lat' => ws_t('Breitengrad'), 'lon' => ws_t('Längengrad'), 'hoehe' => ws_t('Höhe'), 'genau' => ws_t('Genauigkeit des Standorts'), 'sensoren' => ws_t('Messgrössen'), 'webcams' => ws_t('Webcams'), 'stationen' => ws_s('weitere Stationen', 'further stations', 'autres stations'), 'wwv' => ws_t('Version')] as $k => $n) $h .= $zeile($n, $M[$k] ?? '');
    return $h . '</table></div><p class="a-klein">' . ws_t('Die Genauigkeit richtet sich nach Ihrer Einstellung im Block «Karte mit dem Standort» (genau, ungefähr oder nur der Ort) – so zeigt auch wetter-uesslingen.ch den Standort.') . '</p></details>'
        . '<p class="a-klein">' . ws_t('Webspace, Domain und Betrieb Ihrer Seite liegen bei Ihnen. Es gibt keine Werbung und keine Weitergabe an Dritte. Viel Freude mit Ihrer Wetter-Webseite-Vorlage!') . '</p></section>';
}
