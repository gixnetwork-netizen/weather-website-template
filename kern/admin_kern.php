<?php
/**
 * WWV · kern/admin_kern.php – Anmeldung, Sicherheit, Gerüst des Admins, Speichern, Bilder, Sicherung
 * © 2026 Manuel Marmillod · https://marmillod.email
 */

/* ---------- Zugang ---------- */
function ws_zugang() { return ws_json_lesen(WS_DATEN . '/zugang.json', []); }
function ws_zugang_vorhanden() { $z = ws_zugang(); return !empty($z['benutzer']) && !empty($z['hash']); }
function ws_token() { if (empty($_SESSION['ws_token'])) $_SESSION['ws_token'] = bin2hex(random_bytes(16)); return $_SESSION['ws_token']; }
function ws_token_ok() { return !empty($_POST['ws_token']) && hash_equals((string)($_SESSION['ws_token'] ?? ''), (string)$_POST['ws_token']); }
function ws_token_feld() { return '<input type="hidden" name="ws_token" value="' . ws_h(ws_token()) . '">'; }

/** Anmeldeversuche begrenzen: höchstens 6 Fehlversuche pro 15 Minuten und Adresse */
function ws_login_sperre($fehler = false)
{
    $f = WS_DATEN . '/cache/login-' . md5((string)($_SERVER['REMOTE_ADDR'] ?? '')) . '.json';
    $J = ws_json_lesen($f, ['n' => 0, 't' => 0]);
    if (time() - (int)$J['t'] > 900) $J = ['n' => 0, 't' => time()];
    if ($fehler) { $J['n']++; $J['t'] = $J['t'] ?: time(); ws_json_schreiben($f, $J); }
    return (int)$J['n'] >= 6;
}

function ws_admin_mini_seite($titel, $inhalt)
{
    echo '<!doctype html><html lang="' . ws_sprache() . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
        . '<title>' . ws_h($titel) . ' – WWV</title><link rel="stylesheet" href="' . ws_h(WS_URL) . 'assets/admin.css?v=' . WS_VERSION . '"></head><body class="a-anmelde">'
        . '<main class="a-mini-box"><p class="a-mini-marke"><img src="' . ws_h(WS_URL) . 'assets/symbol.svg" alt="" width="40" height="40"> <b>WWV</b></p>' . $inhalt
        . '<p class="a-mini-sprachen">' . implode(' · ', array_map(function ($k, $n) { return '<a href="?sprache=' . $k . '">' . $n . '</a>'; }, array_keys(WS_SPRACHEN), WS_SPRACHEN)) . '</p>'
        . '<p class="a-klein">© <a href="https://marmillod.email" target="_blank" rel="noopener">Manuel Marmillod</a></p></main></body></html>';
}

function ws_admin_einrichten()
{
    $fehler = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ws_token_ok()) {
        $b = trim((string)($_POST['benutzer'] ?? '')); $p = (string)($_POST['passwort'] ?? ''); $p2 = (string)($_POST['passwort2'] ?? '');
        if (!preg_match('/^[A-Za-z0-9._@-]{3,40}$/', $b)) $fehler = ws_t('Benutzername: 3 bis 40 Zeichen, nur Buchstaben, Zahlen und . _ @ -');
        elseif (strlen($p) < 8) $fehler = ws_t('Das Passwort muss mindestens 8 Zeichen lang sein.');
        elseif ($p !== $p2) $fehler = ws_t('Die beiden Passwörter sind nicht gleich.');
        elseif (!is_writable(WS_DATEN) && !@mkdir(WS_DATEN, 0775, true)) $fehler = ws_t('Der Ordner «daten» ist nicht beschreibbar. Bitte im FTP-Programm die Rechte auf 755 oder 775 setzen.');
        else {
            if (ws_json_schreiben(WS_DATEN . '/zugang.json', ['benutzer' => $b, 'hash' => password_hash($p, PASSWORD_DEFAULT), 'seit' => date('c')])) {
                if (!is_file(WS_DATEN . '/einstellungen.json')) ws_json_schreiben(WS_DATEN . '/einstellungen.json', ['sprachen' => ['admin' => ws_sprache()]]);
                session_regenerate_id(true); $_SESSION['ws_admin'] = $b; header('Location: admin.php?bereich=uebersicht&willkommen=1'); exit;
            }
            $fehler = ws_t('Die Datei daten/zugang.json konnte nicht geschrieben werden. Bitte die Schreibrechte des Ordners «daten» prüfen.');
        }
    }
    $schreib = is_writable(WS_DATEN) ? '' : '<p class="a-fehler">' . ws_t('Achtung: Der Ordner «daten» ist nicht beschreibbar. Bitte im FTP-Programm die Rechte auf 755 oder 775 setzen.') . '</p>';
    ws_admin_mini_seite(ws_t('Einrichten'), '<h1>' . ws_t('Willkommen!') . '</h1><p>' . ws_t('Legen Sie zuerst Benutzername und Passwort für den Admin fest. Danach führt Sie die Übersicht Schritt für Schritt durch die Einrichtung.') . '</p>'
        . $schreib . ($fehler ? '<p class="a-fehler" role="alert">' . ws_h($fehler) . '</p>' : '')
        . '<form method="post" class="a-form">' . ws_token_feld()
        . '<label>' . ws_t('Benutzername') . '<input name="benutzer" required autocomplete="username" value="' . ws_h($_POST['benutzer'] ?? 'admin') . '"></label>'
        . '<label>' . ws_t('Passwort (mindestens 8 Zeichen)') . '<input type="password" name="passwort" required minlength="8" autocomplete="new-password"></label>'
        . '<label>' . ws_t('Passwort wiederholen') . '<input type="password" name="passwort2" required minlength="8" autocomplete="new-password"></label>'
        . '<button class="a-knopf">' . ws_t('Zugang anlegen') . '</button></form>');
}

function ws_admin_login()
{
    $fehler = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $b = trim((string)($_POST['benutzer'] ?? '')); $p = (string)($_POST['passwort'] ?? '');
        if (!ws_token_ok()) $fehler = ws_t('Die Sitzung ist abgelaufen. Bitte noch einmal versuchen.');
        elseif (ws_login_sperre()) $fehler = ws_t('Zu viele Fehlversuche. Bitte 15 Minuten warten.');
        else {
            $ok = false;
            if (WS_DEMO) $ok = $b === 'demo' && $p === 'demo';
            else { $z = ws_zugang(); $ok = hash_equals((string)($z['benutzer'] ?? ''), $b) && password_verify($p, (string)($z['hash'] ?? '')); }
            $rolle = 'admin'; if (!$ok && !WS_DEMO && function_exists('ws_weitere_login') && ($r = ws_weitere_login($b, $p)) !== null) { $ok = true; $rolle = $r; }   // weitere Benutzer (kern/admin_mehr.php)
            ws_login_merken($b, $ok);   // Login-Protokoll (kern/extras2.php)
            if ($ok) {
                session_regenerate_id(true); $_SESSION['ws_admin'] = $b; $_SESSION['ws_rolle'] = $rolle;
                if (WS_DEMO) { $_SESSION['ws_demo'][WS_DEMO]['t'] = time(); }
                header('Location: admin.php'); exit;
            }
            ws_login_sperre(true); usleep(600000);
            $fehler = ws_t('Benutzername oder Passwort stimmt nicht.');
        }
    }
    ws_admin_mini_seite(ws_t('Anmelden'), '<h1>' . ws_t('Anmelden') . '</h1>'
        . (WS_DEMO ? '<p class="a-hinweis">' . ws_t('Demo: Benutzername %s, Passwort %s. Ihre Änderungen sieht nur Ihr Browser, nach einer Stunde ist alles wieder wie vorher.', '<b>demo</b>', '<b>demo</b>') . '</p>' : '')
        . ($fehler ? '<p class="a-fehler" role="alert">' . ws_h($fehler) . '</p>' : '')
        . '<form method="post" class="a-form">' . ws_token_feld()
        . '<label>' . ws_t('Benutzername') . '<input name="benutzer" required autocomplete="username" value="' . (WS_DEMO ? 'demo' : '') . '"></label>'
        . '<label>' . ws_t('Passwort') . '<input type="password" name="passwort" required autocomplete="current-password" value="' . (WS_DEMO ? 'demo' : '') . '"></label>'
        . '<button class="a-knopf">' . ws_t('Anmelden') . '</button></form>'
        . '<p><a class="a-knopf2 a-live-knopf" href="index.php" target="_blank" rel="noopener">👁 ' . ws_s('Webseite live ansehen', 'View the website live', 'Voir le site en direct') . '</a></p>'
        . (WS_DEMO ? '<h2 class="a-live-titel">' . ws_s('Alle 13 Designs live – mit den echten Daten der Wetterstation Uesslingen', 'All 13 designs live – with real data from the Uesslingen weather station', 'Les 13 designs en direct – avec les vraies données de la station d\'Uesslingen') . '</h2>' . ws_live_designs_html(true) : '')
        . '<p><a href="index.php">← ' . ws_t('zur Webseite') . '</a></p>');
}

/**
 * Live-Ansicht in allen Designs (06.12.2026): Knöpfe, die die Webseite im gewählten Design in einem neuen Fenster öffnen.
 * $demoSeiten = true: auf die Demo-Seiten demo-1 … demo-13 verlinken (Login-Seite der Demo), sonst index.php?design=… (zeigt eigene Änderungen ohne zu speichern).
 */
function ws_live_designs_html($demoSeiten = false)
{
    if (!function_exists('ws_designs')) require_once WS_KERN . '/designs.php';
    $o = '';
    $nr = defined('WS_DEMO_DESIGNS') ? array_flip(WS_DEMO_DESIGNS) : [];
    foreach (ws_designs() as $k => $d) {
        if (!is_file(WS_PAKET . "/designs/$k/layout.php")) continue;
        $href = $demoSeiten && isset($nr[$k]) ? '../demo-' . $nr[$k] . '/' : 'index.php?design=' . rawurlencode($k);
        $F = (array)$d['farben'];
        $o .= '<a class="a-live-design" href="' . ws_h($href) . '" target="_blank" rel="noopener" style="--k:' . ws_h($F['kopf'] ?? '#334155') . ';--a:' . ws_h($F['akzent'] ?? '#2563eb') . '"><i aria-hidden="true"></i>' . (int)$d['nr'] . '. ' . ws_h(ws_tx($d['name'])) . '</a>';
    }
    return '<div class="a-live-designs">' . $o . '</div>';
}

/* ---------- Gerüst ---------- */
function ws_admin_bereiche()
{
    return [
        'uebersicht' => ['🏠', ws_t('Übersicht')], 'stationen' => ['📍', ws_s('Stationen', 'Stations', 'Stations')], 'station' => ['📡', ws_t('Station & Software')], 'messwerte' => ['🌡️', ws_t('Messwerte')], 'eigene' => ['🧪', ws_s('Eigene Sensoren', 'Own sensors', 'Capteurs propres')], 'schnee' => ['❄️', ws_s('Schneehöhe', 'Snow depth', 'Hauteur de neige')],
        'design' => ['🎨', ws_t('Design & Farben')], 'seiten' => ['🧩', ws_t('Seiten & Menü')], 'texte' => ['✏️', ws_t('Texte')], 'bilder' => ['🖼️', ws_t('Bilder')],
        'news' => ['📰', ws_t('News')], 'gaestebuch' => ['📖', ws_s('Gästebuch', 'Guestbook', 'Livre d\'or') . (function_exists('ws_gb_neu_anzahl') && ($gbn = ws_gb_neu_anzahl()) ? ' (' . $gbn . ')' : '')], 'besucher' => ['📊', ws_t('Besucher')], 'kontakt' => ['✉️', ws_t('Kontakt')], 'freigabe' => ['🔓', ws_t('Datenfreigabe')], 'senden' => ['📤', ws_s('Daten weitersenden', 'Send data on', 'Transmettre les données')], 'sprachen' => ['🌐', ws_t('Sprachen')],
        'import' => ['📥', ws_t('Alte Daten übernehmen')], 'versionen' => ['🕘', ws_s('Frühere Stände', 'Earlier versions', 'Versions antérieures')], 'sicherheit' => ['🔒', ws_t('Sicherheit & Sicherung')], 'aktualisieren' => ['🔄', ws_t('Aktualisieren')], 'hilfe' => ['❓', ws_t('Anleitung')],
    ];
}

function ws_admin_seite($B, array $BEREICHE, $MELDUNG)
{
    $titel = $BEREICHE[$B][1];
    echo '<!doctype html><html lang="' . ws_sprache() . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
        . '<title>' . ws_h($titel) . ' – Admin – ' . ws_h(ws_titel()) . '</title><link rel="icon" href="' . ws_h(WS_URL) . 'assets/symbol.svg" type="image/svg+xml">'
        . '<link rel="stylesheet" href="' . ws_h(WS_URL) . 'assets/admin.css?v=' . WS_VERSION . '"></head><body>';
    echo '<div class="a-rahmen"><aside class="a-seite" id="a-seite"><a class="a-marke" href="admin.php"><img src="' . ws_h(WS_URL) . 'assets/symbol.svg" alt="" width="32" height="32"><span><b>WWV</b><small>' . ws_h(ws_titel()) . '</small></span></a><nav><ul>';
    foreach ($BEREICHE as $k => $b) echo '<li><a href="admin.php?bereich=' . $k . '"' . ($k === $B ? ' aria-current="page"' : '') . '><span aria-hidden="true">' . $b[0] . '</span> ' . ws_h($b[1]) . '</a></li>';
    echo '</ul></nav><div class="a-seite-fuss"><a href="index.php" target="_blank" rel="noopener">↗ ' . ws_t('Webseite ansehen') . '</a><a href="admin.php?abmelden=1">⎋ ' . ws_t('Abmelden') . '</a>'
        . '<a href="https://wetter-uesslingen.ch/?s=community&amp;k=wwv" target="_blank" rel="noopener">💬 ' . ws_s('Fragen? Forum', 'Questions? Forum', 'Questions ? Forum') . '</a>'
        . '<span class="a-klein">WWV ' . WS_VERSION . ' · © <a href="https://marmillod.email" target="_blank" rel="noopener">Manuel Marmillod</a></span></div></aside>';
    echo '<div class="a-haupt"><header class="a-leiste"><button class="a-menueknopf" type="button" aria-controls="a-seite" aria-expanded="false" onclick="document.body.classList.toggle(\'a-nav-offen\');this.setAttribute(\'aria-expanded\',document.body.classList.contains(\'a-nav-offen\'))">☰</button>'
        . '<h1>' . ws_h($titel) . '</h1><div class="a-leiste-rechts"><a class="a-liveknopf" href="index.php" target="_blank" rel="noopener" title="' . ws_h(ws_t('Webseite ansehen')) . '">👁 ' . ws_s('Live', 'Live', 'En direct') . '</a><button type="button" class="a-hilfeknopf" aria-expanded="false" aria-controls="a-hilfe" onclick="var h=document.getElementById(\'a-hilfe\');h.hidden=!h.hidden;this.setAttribute(\'aria-expanded\',!h.hidden)">❓ ' . ws_t('Hilfe') . '</button>'
        . '<span class="a-sprachen">' . implode('', array_map(function ($k) use ($B) { return '<a href="admin.php?bereich=' . $B . '&amp;sprache=' . $k . '"' . (ws_sprache() === $k ? ' aria-current="true"' : '') . '>' . strtoupper($k) . '</a>'; }, array_keys(WS_SPRACHEN))) . '</span></div></header>';
    if (WS_DEMO) echo '<div class="a-demo"><span>' . ws_t('Demo-Modus: Ihre Änderungen sieht nur Ihr Browser (eine Stunde lang). Hochladen, Passwort und Sicherung sind gesperrt.') . '</span>' . ws_demo_reset_html()
        . '<details class="a-demo-live"' . ($B === 'uebersicht' ? ' open' : '') . '><summary>👁 ' . ws_s('Live ansehen – in jedem der 13 Designs (mit Ihren Änderungen)', 'View live – in each of the 13 designs (with your changes)', 'Voir en direct – dans chacun des 13 designs (avec vos modifications)') . '</summary>' . ws_live_designs_html(false) . '</details></div>';
    echo '<aside id="a-hilfe" class="a-hilfe" hidden>' . ws_hilfe_html($B) . '</aside>';
    if ($MELDUNG) echo '<p class="' . ($MELDUNG[0] ? 'a-ok' : 'a-fehler') . '" role="status">' . ws_h($MELDUNG[1]) . '</p>';
    echo '<main class="a-inhalt">';
    if (ws_mehrere_stationen() && in_array($B, ['station', 'messwerte', 'import', 'uebersicht', 'senden', 'eigene', 'schnee'], true)) echo ws_admin_stationsleiste($B);   // welche Station wird bearbeitet? (kern/mehrstation.php)
    $fn = 'ws_bereich_' . $B; $fn();
    echo '</main></div></div>';
    echo '<script>window.WS_ADMIN=' . json_encode(['token' => ws_token(), 'sprache' => ws_sprache(), 'url' => WS_URL, 'bilderUrl' => WS_BILDER_URL, 'texte' => ws_admin_js_texte()], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>'
        . '<script src="' . ws_h(WS_URL) . 'assets/admin.js?v=' . WS_VERSION . '" defer></script></body></html>';
}

function ws_admin_js_texte()
{
    return ['laden' => ws_t('Wird geprüft …'), 'ok' => ws_t('Es kommen Werte an:'), 'fehler' => ws_t('Problem:'), 'nachOben' => ws_t('nach oben'), 'nachUnten' => ws_t('nach unten'),
        'loeschen' => ws_t('Löschen'), 'wirklich' => ws_t('Wirklich löschen?'), 'link' => ws_t('Adresse des Links (https://…)'), 'bild' => ws_t('Bild aus der Bildersammlung wählen'),
        'gespeichert' => ws_t('Gespeichert'), 'ungespeichert' => ws_t('Es gibt ungespeicherte Änderungen.'), 'stationen' => ws_t('Gefundene Stationen:'), 'keine' => ws_t('Keine gefunden.'),
        'einstellungen' => ws_t('Einstellungen'), 'schliessen' => ws_t('Schliessen'), 'kopiert' => ws_t('Kopiert'),
        'imp' => ['keine' => ws_t('Noch keine Dateien. Laden Sie Dateien hoch oder kopieren Sie sie per FTP in den Ordner daten/import.'), 'laedt' => ws_t('Wird hochgeladen …'), 'hoch_ok' => ws_t('%s Dateien hochgeladen.'),
            'pruefe' => ws_t('Datei wird untersucht …'), 'format' => ws_t('Erkannt'), 'zeitraum' => ws_t('Zeitraum'), 'abstand' => ws_t('Messabstand'), 'zeilen' => ws_t('Zeilen (ungefähr)'),
            'spalte' => ws_t('Spalte in der Datei'), 'einheit_datei' => ws_t('Einheit'), 'wird' => ws_t('wird übernommen als'), 'einheit' => ws_t('umrechnen von'), 'vorschau' => ws_t('Vorschau: so werden die ersten Zeilen übernommen'),
            'datum' => ws_t('Reihenfolge im Datum'), 'dezimal' => ws_t('Dezimalzeichen'), 'regen' => ws_t('Regen in der Datei'), 'regen_auto' => ws_t('automatisch (erkannt: %s)'),
            'r_intervall' => ws_t('Menge seit der letzten Messung'), 'r_tag' => ws_t('Tagessumme (Zähler, um Mitternacht auf 0)'), 'r_gesamt' => ws_t('Gesamtzähler (läuft immer weiter)'),
            'speichern' => ws_t('Zuordnung speichern'), 'gespeichert' => ws_t('Zuordnung gespeichert – gilt für alle Dateien mit diesen Spalten.'), 'loeschen' => ws_t('Löschen'), 'alle' => ws_t('Alle Dateien übernehmen'),
            'dateien' => ws_t('%s Dateien, zusammen %s'), 'start' => ws_t('Übernehmen wird vorbereitet …'), 'lauf' => ws_t('%s %% · Datei %s · %s Werte · %s Tage neu'), 'fertig' => ws_t('Fertig: %s Werte aus %s Tagen übernommen (%s bis %s). %s Tage mit eigenen Messwerten wurden nicht verändert.'),
            'letzter' => ws_t('Letzter Import: %s – %s Tage.'), 'rueck' => ws_t('Diesen Import rückgängig machen'), 'rueck_ok' => ws_t('Rückgängig gemacht.'), 'wirklich_rueck' => ws_t('Alle Tage dieses Imports wieder entfernen?'),
            'unterbrochen' => ws_t('Ein Import wurde unterbrochen (Datei %s von %s). «Jetzt übernehmen» macht dort weiter.'), 'fehler' => ws_t('Fehler:'), 'gestoppt' => ws_t('Angehalten. «Jetzt übernehmen» macht weiter.'),
            'demo' => ws_t('Demo: Beispieldatei aus WsWin'), 'f_wswin' => 'WsWin', 'f_cumulus' => 'Cumulus', 'f_csv' => ws_t('CSV mit Kopfzeile'), 'komma' => ws_t('Komma (12,5)'), 'punkt' => ws_t('Punkt (12.5)'),
            'tmj' => ws_t('Tag.Monat.Jahr'), 'mtj' => ws_t('Monat/Tag/Jahr'), 'jmt' => ws_t('Jahr-Monat-Tag'), 'min' => ws_t('Min.'), 'neu_starten' => ws_t('Einen unterbrochenen Import verwerfen und neu beginnen?')]];
}

/* ---------- kleine JSON-Abfragen ---------- */
function ws_admin_aktion($a)
{
    header('Content-Type: application/json; charset=utf-8');
    if (($_SERVER['HTTP_X_WS_TOKEN'] ?? '') !== ($_SESSION['ws_token'] ?? '-')) { http_response_code(403); echo '{"fehler":"token"}'; return; }
    if ($a === 'test') {                                                            // Datenquelle mit den Werten aus dem Formular testen (ohne zu speichern)
        $Q = json_decode((string)file_get_contents('php://input'), true) ?: [];
        if (!WS_DEMO && $Q) { $E = ws_station_einstellungen_umleiten(ws_doc('einstellungen'), function ($E) use ($Q) { $E['quelle'] = ws_mischen((array)$E['quelle'], array_intersect_key($Q, ['art' => 1, 'datei' => 1, 'passkey' => 1, 'api' => 1])); return $E; }); ws_test_ueberschreiben($E); @unlink(WS_DATEN . '/cache/api-' . preg_replace('/[^a-z]/', '', (string)($Q['art'] ?? '')) . '.json'); }
        $o = ws_aktuell(true);
        $felder = []; foreach (WS_FELDER as $k) if ($k !== 'zeit' && $o[$k] !== null) $felder[$k] = $o[$k];
        $E = ws_json_lesen(ws_station_dir() . '/empfang.json', []);
        echo json_encode(['ok' => !empty($felder) && empty($o['fehler']), 'fehler' => $o['fehler'] ?? null, 'zeit' => $o['zeit'] ? ws_datum($o['zeit']) : null, 'veraltet' => $o['veraltet'], 'werte' => $felder,
            'empfang' => $E ? ['zeit' => !empty($E['zeit']) ? ws_datum((int)$E['zeit']) : null, 'kennung' => $E['kennung'] ?? '', 'geraet' => $E['geraet'] ?? '', 'abgelehnt' => $E['abgelehnt'] ?? ''] : null], JSON_UNESCAPED_UNICODE);
        return;
    }
    if (strpos($a, 'import_') === 0) {                                              // alte Daten übernehmen (kern/import.php)
        echo json_encode($a === 'import_hochladen' ? ws_import_hochladen() : ws_import_aktion($a), JSON_UNESCAPED_UNICODE); return;
    }
    if ($a === 'sicherung_laden') {                                                 // automatische Sicherung herunterladen
        $f = basename((string)($_GET['datei'] ?? '')); $p = WS_DATEN . '/sicherungen/' . $f;
        if (WS_DEMO || !preg_match('/^wwv-[0-9a-z.-]+\.zip$/', $f) || !is_file($p)) { http_response_code(404); echo '{}'; return; }
        header_remove('Content-Type'); header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="' . $f . '"'); header('Content-Length: ' . filesize($p)); readfile($p); return;
    }
    if ($a === 'davis') {                                                           // WeatherLink: Stationen des Kontos auflisten
        $Q = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $J = json_decode((string)ws_holen('https://api.weatherlink.com/v2/stations?api-key=' . rawurlencode((string)($Q['schluessel'] ?? '')), ['X-Api-Secret: ' . (string)($Q['geheim'] ?? '')]), true);
        $L = []; foreach ((array)($J['stations'] ?? []) as $s) $L[] = ['id' => (string)($s['station_id'] ?? ''), 'name' => (string)($s['station_name'] ?? '')];
        echo json_encode(['stationen' => $L], JSON_UNESCAPED_UNICODE); return;
    }
    http_response_code(404); echo '{}';
}
/** für den Test: Einstellungen im Speicher ersetzen, ohne sie zu speichern */
function ws_test_ueberschreiben(array $E) { $GLOBALS['ws_test_einstellungen'] = $E; }

/* ---------- Speichern ---------- */
function ws_admin_speichern()
{
    if (!ws_token_ok()) return [false, ws_t('Die Sitzung ist abgelaufen. Bitte die Seite neu laden und noch einmal speichern.')];
    $was = (string)($_POST['speichern'] ?? '');
    if (function_exists('ws_rolle') && ws_rolle() !== 'admin' && !ws_darf(ws_speichern_bereich($was))) return [false, ws_s('Dafür hat Ihr Zugang keine Berechtigung.', 'Your login has no permission for this.', 'Votre accès n\'a pas cette autorisation.')];
    $fn = 'ws_speichern_' . preg_replace('/[^a-z_]/', '', $was);
    if (!function_exists($fn)) return [false, ws_t('Unbekannte Aktion.')];
    try { return $fn(); } catch (Throwable $e) { return [false, ws_t('Fehler beim Speichern: %s', $e->getMessage())]; }
}
function ws_einstellungen_setzen(callable $aendern)
{
    $E = ws_doc('einstellungen'); $E = ws_station_einstellungen_umleiten($E, $aendern);   // weitere Station: station/quelle/sensoren in stationen[id]
    return ws_doc_speichern('einstellungen', $E);
}
function ws_ok($t = null) { return [true, $t ?: ws_t('Gespeichert.')]; }
function ws_nichtok() { return [false, ws_t('Konnte nicht speichern. Ist der Ordner «daten» beschreibbar?')]; }
/** mehrsprachiges Feld aus dem Formular: name[de], name[en], name[fr] */
function ws_post_ml($name, $html = false)
{
    $x = (array)($_POST[$name] ?? []); $r = [];
    foreach (array_keys(WS_SPRACHEN) as $l) { $v = trim((string)($x[$l] ?? '')); $r[$l] = $html ? ws_html_bereinigen($v) : mb_substr(strip_tags($v), 0, 2000); }
    return $r;
}

/* ---------- HTML aus dem Editor bereinigen (nur erlaubte Tags und Attribute) ---------- */
function ws_html_bereinigen($html)
{
    $html = trim((string)$html); if ($html === '') return '';
    $erlaubt = ['p' => [], 'br' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'ul' => [], 'ol' => [], 'li' => [],
        'a' => ['href', 'target', 'rel', 'title'], 'img' => ['src', 'alt', 'width', 'height', 'loading'], 'blockquote' => [], 'hr' => [], 'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => [], 'span' => [], 'div' => [], 'small' => [], 'sub' => [], 'sup' => [], 'code' => [], 'pre' => []];
    if (!class_exists('DOMDocument')) return strip_tags($html, '<' . implode('><', array_keys($erlaubt)) . '>');
    $doc = new DOMDocument(); libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="ws-wurzel">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $wurzel = $doc->getElementById('ws-wurzel'); if (!$wurzel) return '';
    $gut = function ($u) { $u = trim((string)$u); return $u === '' || preg_match('#^(https?://|mailto:|tel:|/|\./|\.\./|\#|index\.php|bilder/|[a-z0-9._-]+\.(php|html?|jpe?g|png|webp|gif|pdf)(\?|$|\#))#i', $u) && !preg_match('#^\s*(javascript|data|vbscript):#i', $u); };
    $gang = function (DOMNode $n) use (&$gang, $erlaubt, $gut) {
        for ($i = $n->childNodes->length - 1; $i >= 0; $i--) {
            $c = $n->childNodes->item($i);
            if ($c instanceof DOMComment) { $n->removeChild($c); continue; }
            if (!($c instanceof DOMElement)) continue;
            $tag = strtolower($c->nodeName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'svg', 'math', 'link', 'meta'], true)) { $n->removeChild($c); continue; }
            $gang($c);
            if (!isset($erlaubt[$tag])) { while ($c->firstChild) $n->insertBefore($c->firstChild, $c); $n->removeChild($c); continue; }
            for ($j = $c->attributes->length - 1; $j >= 0; $j--) {
                $a = $c->attributes->item($j); $an = strtolower($a->nodeName);
                if (!in_array($an, $erlaubt[$tag], true) || (in_array($an, ['href', 'src'], true) && !$gut($a->nodeValue))) $c->removeAttribute($a->nodeName);
            }
            if ($tag === 'a' && $c->getAttribute('target') === '_blank') $c->setAttribute('rel', 'noopener');
            if ($tag === 'a' && $c->hasAttribute('target') && $c->getAttribute('target') !== '_blank') $c->removeAttribute('target');
        }
    };
    $gang($wurzel);
    $out = ''; foreach ($wurzel->childNodes as $c) $out .= $doc->saveHTML($c);
    return trim($out);
}

/* ---------- Bilder ---------- */
function ws_bild_hochladen(array $datei)
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus können keine Bilder hochgeladen werden.')];
    if (($datei['error'] ?? 1) !== UPLOAD_ERR_OK) return [false, ws_t('Hochladen fehlgeschlagen (Datei zu gross? Höchstens %s).', ini_get('upload_max_filesize'))];
    $info = @getimagesize($datei['tmp_name']); $typen = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($typen[$info[2]])) return [false, ws_t('Nur Bilder im Format JPG, PNG, WebP oder GIF.')];
    if (!is_dir(WS_BILDER) && !@mkdir(WS_BILDER, 0775, true)) return [false, ws_t('Der Ordner «bilder» ist nicht beschreibbar.')];
    $basis = ws_id(pathinfo((string)$datei['name'], PATHINFO_FILENAME)) ?: 'bild'; $endung = $typen[$info[2]];
    $name = substr($basis, 0, 50) . '.' . $endung; $i = 2; while (is_file(WS_BILDER . '/' . $name)) $name = substr($basis, 0, 46) . '-' . $i++ . '.' . $endung;
    $ziel = WS_BILDER . '/' . $name;
    // grosse Fotos verkleinern (höchstens 2000 Pixel), falls GD vorhanden
    if (function_exists('imagecreatefromstring') && max($info[0], $info[1]) > 2000 && $endung !== 'gif') {
        $img = @imagecreatefromstring((string)file_get_contents($datei['tmp_name']));
        if ($img) {
            $f = 2000 / max($info[0], $info[1]); $neu = imagecreatetruecolor((int)($info[0] * $f), (int)($info[1] * $f));
            if ($endung === 'png' || $endung === 'webp') { imagealphablending($neu, false); imagesavealpha($neu, true); }
            imagecopyresampled($neu, $img, 0, 0, 0, 0, imagesx($neu), imagesy($neu), $info[0], $info[1]);
            $ok = $endung === 'png' ? imagepng($neu, $ziel, 8) : ($endung === 'webp' && function_exists('imagewebp') ? imagewebp($neu, $ziel, 82) : imagejpeg($neu, $ziel, 85));
            imagedestroy($img); imagedestroy($neu);
            if ($ok) return [true, $name];
        }
    }
    return @move_uploaded_file($datei['tmp_name'], $ziel) ? [true, $name] : [false, ws_t('Das Bild konnte nicht gespeichert werden.')];
}
function ws_bilder_liste() { return (array)(ws_doc('bilder')['liste'] ?? []); }
function ws_bild_auswahl($name, $wert, $leer = true)
{
    $h = '<select name="' . ws_h($name) . '">' . ($leer ? '<option value="">– ' . ws_t('kein Bild') . ' –</option>' : '');
    foreach (ws_bilder_liste() as $b) $h .= '<option value="' . ws_h($b['datei']) . '"' . ($b['datei'] === $wert ? ' selected' : '') . '>' . ws_h($b['datei'] . (ws_tx($b['titel'] ?? '') !== '' ? ' – ' . ws_tx($b['titel']) : '')) . '</option>';
    return $h . '</select>';
}

/* ---------- Formular-Bausteine ---------- */
function ws_f_text($name, $label, $wert, $zusatz = '', $hinweis = '')
{
    return '<label class="a-feld"><span>' . ws_h($label) . '</span><input name="' . ws_h($name) . '" value="' . ws_h((string)$wert) . '" ' . $zusatz . '>' . ($hinweis !== '' ? '<small>' . $hinweis . '</small>' : '') . '</label>';
}
/** mehrsprachiges Eingabefeld mit Reitern DE / EN / FR */
/** eingeschaltete Sprachen für Textfelder im Admin – Standardsprache zuerst */
function ws_ml_sprachen()
{
    $a = array_values(array_intersect(array_keys(WS_SPRACHEN), (array)ws_e('sprachen.aktiv'))) ?: ['de'];
    $s = (string)ws_e('sprachen.standard');
    if (in_array($s, $a, true)) $a = array_values(array_unique(array_merge([$s], $a)));
    return $a;
}
/** mehrsprachiges Feld: nur die eingeschalteten Sprachen sichtbar (bei einer Sprache ohne Reiter); ausgeschaltete bleiben als versteckte Felder erhalten */
function ws_f_ml($name, $label, $werte, $art = 'text', $hinweis = '')
{
    $an = ws_ml_sprachen(); $mehr = count($an) > 1;
    $h = '<div class="a-feld a-ml" data-ml><span>' . ws_h($label) . '</span>';
    if ($mehr) { $h .= '<div class="a-ml-reiter" role="tablist">'; foreach ($an as $i => $l) $h .= '<button type="button" role="tab" data-l="' . $l . '"' . ($i === 0 ? ' aria-selected="true"' : '') . '>' . strtoupper($l) . '</button>'; $h .= '</div>'; }
    foreach (WS_SPRACHEN as $l => $n) {
        $v = (string)(is_array($werte) ? ($werte[$l] ?? '') : ($l === 'de' ? $werte : ''));
        $nm = ws_h($name . '[' . $l . ']');
        if (!in_array($l, $an, true)) { $h .= '<input type="hidden" name="' . $nm . '" value="' . ws_h($v) . '">'; continue; }
        $vers = $l === $an[0] ? '' : ' hidden';
        if ($art === 'editor') $h .= '<div class="a-ml-teil" data-l="' . $l . '"' . $vers . '><div class="a-editor" data-editor><textarea name="' . $nm . '" rows="8">' . ws_h($v) . '</textarea></div></div>';
        elseif ($art === 'textarea') $h .= '<div class="a-ml-teil" data-l="' . $l . '"' . $vers . '><textarea name="' . $nm . '" rows="4" lang="' . $l . '">' . ws_h($v) . '</textarea></div>';
        else $h .= '<div class="a-ml-teil" data-l="' . $l . '"' . $vers . '><input name="' . $nm . '" value="' . ws_h($v) . '" lang="' . $l . '"></div>';
    }
    return $h . ($hinweis !== '' ? '<small>' . $hinweis . '</small>' : '') . '</div>';
}
function ws_f_schalter($name, $label, $an, $hinweis = '')
{
    return '<label class="a-schalter"><input type="checkbox" name="' . ws_h($name) . '" value="1"' . ($an ? ' checked' : '') . '><span>' . ws_h($label) . ($hinweis !== '' ? '<small>' . $hinweis . '</small>' : '') . '</span></label>';
}
function ws_f_wahl($name, $label, array $optionen, $wert, $hinweis = '')
{
    $h = '<label class="a-feld"><span>' . ws_h($label) . '</span><select name="' . ws_h($name) . '">';
    foreach ($optionen as $k => $n) $h .= '<option value="' . ws_h($k) . '"' . ((string)$k === (string)$wert ? ' selected' : '') . '>' . ws_h($n) . '</option>';
    return $h . '</select>' . ($hinweis !== '' ? '<small>' . $hinweis . '</small>' : '') . '</label>';
}
function ws_formular_anfang($was, $mehrteilig = false) { return '<form method="post" class="a-karte-form"' . ($mehrteilig ? ' enctype="multipart/form-data"' : '') . '>' . ws_token_feld() . '<input type="hidden" name="speichern" value="' . ws_h($was) . '">'; }
function ws_speichern_knopf($t = null) { return '<div class="a-knopfleiste"><button class="a-knopf" type="submit">💾 ' . ws_h($t ?: ws_t('Speichern')) . '</button></div>'; }
