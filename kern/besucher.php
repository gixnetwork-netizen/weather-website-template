<?php
/**
 * WWV · kern/besucher.php – Besucherstatistik ohne Cookies und ohne fremde Dienste
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Datenschutz:
 *  - keine Cookies, kein localStorage, nichts im Browser des Besuchers
 *  - IP-Adressen werden NIE gespeichert. Für «verschiedene Besucher pro Tag» wird aus IP + Browser + einem zufälligen
 *    Tagesschlüssel ein kurzer Kennwert gebildet (8 Zeichen). Der Tagesschlüssel wird jeden Tag neu erzeugt und der alte
 *    gelöscht – darum lässt sich der Kennwert nicht zurückrechnen und Besucher können nicht über Tage verfolgt werden.
 *    Nach Ende des Tages werden auch die Kennwerte gelöscht; es bleibt nur die Anzahl.
 *  - Gespeichert wird nur: Anzahl Aufrufe und Besucher, aufgerufene Seite, Herkunft (nur der Name der verweisenden Webseite),
 *    Geräteart, Browser-Familie, Sprache des Browsers und die Stunde.
 *  - Bots, Vorschau-Aufrufe und der angemeldete Admin werden nicht gezählt.
 * Dateien: daten/besucher/JJJJ-MM-TT.json, live.json, summen.json, schluessel.json
 */
function ws_besucher_dir() { return WS_DATEN . '/besucher'; }
function ws_besucher_an() { return (bool)ws_e('besucher.an'); }

const WS_BOTS = '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|embedly|quora link|whatsapp|telegram|discord|preview|monitor|uptime|pingdom|curl|wget|python|java\/|httpclient|okhttp|go-http|headless|lighthouse|scrapy|axios|node-fetch|feedfetcher|dataprovider|semrush|ahrefs|mj12|yandex|baidu|petalbot|bytespider|gptbot|claudebot|ccbot|amazonbot|applebot|duckduckbot/i';

/** einen Seitenaufruf zählen (aus index.php) */
function ws_besucher_zaehlen($seite)
{
    if (WS_DEMO || !ws_besucher_an() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || isset($_GET['design'])) return;
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match(WS_BOTS, $ua) || ws_admin_eingeloggt_still()) return;
    if (isset($_SERVER['HTTP_PURPOSE']) || isset($_SERVER['HTTP_X_PURPOSE']) || strtolower((string)($_SERVER['HTTP_SEC_PURPOSE'] ?? '')) === 'prefetch') return;   // Vorladen
    $d = ws_besucher_dir(); if (!is_dir($d) && !@mkdir($d, 0775, true)) return;
    if (!is_file("$d/.htaccess")) @file_put_contents("$d/.htaccess", "Require all denied\nDeny from all\n");
    $tag = date('Y-m-d');
    $kenn = substr(hash('sha256', ws_besucher_schluessel($tag) . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $ua), 0, 8);
    // Herkunft: nur der Name der Webseite, eigene Seite und Suchmaschinen zusammengefasst
    $ref = ''; $r = (string)($_SERVER['HTTP_REFERER'] ?? '');
    if ($r !== '') { $h = strtolower((string)parse_url($r, PHP_URL_HOST)); $eigen = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($h !== '' && $h !== $eigen) { $h = preg_replace('/^(www|m|l|lm)\./', '', $h);
            if (preg_match('/(^|\.)google\./', $h)) $h = 'Google'; elseif (preg_match('/bing\.com$/', $h)) $h = 'Bing'; elseif (preg_match('/duckduckgo\.com$/', $h)) $h = 'DuckDuckGo';
            elseif (preg_match('/(^|\.)(facebook|fb)\.(com|me)$/', $h)) $h = 'Facebook'; elseif (preg_match('/(^|\.)instagram\.com$/', $h)) $h = 'Instagram'; elseif (preg_match('/ecosia\.org$/', $h)) $h = 'Ecosia';
            $ref = mb_substr($h, 0, 60); } }
    $ger = preg_match('/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $ua) ? 'tablet' : (preg_match('/mobi|iphone|ipod|android|phone/i', $ua) ? 'handy' : 'computer');
    $br = preg_match('/edg\//i', $ua) ? 'Edge' : (preg_match('/opr\/|opera/i', $ua) ? 'Opera' : (preg_match('/firefox|fxios/i', $ua) ? 'Firefox' : (preg_match('/samsungbrowser/i', $ua) ? 'Samsung Internet' : (preg_match('/chrome|crios/i', $ua) ? 'Chrome' : (preg_match('/safari/i', $ua) ? 'Safari' : 'andere')))));
    $spr = strtolower(substr((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 0, 2)); if (!preg_match('/^[a-z]{2}$/', $spr)) $spr = '?';
    $f = "$d/$tag.json"; $fh = @fopen($f, 'c+'); if (!$fh) return;
    if (flock($fh, LOCK_EX)) {
        $J = json_decode((string)stream_get_contents($fh), true); if (!is_array($J)) $J = ['a' => 0, 'b' => [], 's' => [], 'r' => [], 'g' => [], 'w' => [], 'l' => [], 'h' => array_fill(0, 24, 0)];
        $neu = !isset($J['b'][$kenn]);
        $J['a']++; $J['b'][$kenn] = 1; $seite = substr(preg_replace('/[^a-z0-9-]/', '', (string)$seite), 0, 40) ?: 'start';
        $J['s'][$seite] = ($J['s'][$seite] ?? 0) + 1; $J['h'][(int)date('G')]++;
        if ($neu) { if ($ref !== '') $J['r'][$ref] = ($J['r'][$ref] ?? 0) + 1; $J['g'][$ger] = ($J['g'][$ger] ?? 0) + 1; $J['w'][$br] = ($J['w'][$br] ?? 0) + 1; $J['l'][$spr] = ($J['l'][$spr] ?? 0) + 1; }
        foreach (['s', 'r'] as $k) if (count($J[$k]) > 300) { arsort($J[$k]); $J[$k] = array_slice($J[$k], 0, 250, true); }
        ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($J)); flock($fh, LOCK_UN);
    }
    fclose($fh);
    // «gerade online»: Kennwert → Zeit (nur 5 Minuten aufbewahrt)
    $lf = "$d/live.json"; $L = ws_json_lesen($lf, []); $L[$kenn] = time(); $L = array_filter($L, function ($t) { return $t > time() - 300; });
    @file_put_contents($lf, json_encode($L), LOCK_EX);
}
/** zufälliger Tagesschlüssel – der alte wird jeden Tag ersetzt */
function ws_besucher_schluessel($tag)
{
    $f = ws_besucher_dir() . '/schluessel.json'; $S = ws_json_lesen($f, []);
    if (($S['tag'] ?? '') !== $tag) { $S = ['tag' => $tag, 's' => bin2hex(random_bytes(16))]; ws_json_schreiben($f, $S); }
    return (string)$S['s'];
}
/** ein Tag (vergangene Tage werden dabei «eingedampft»: Kennwerte gelöscht, nur die Anzahl bleibt) */
function ws_besucher_tag($tag)
{
    $f = ws_besucher_dir() . "/$tag.json"; if (!is_file($f)) return null;
    $J = json_decode((string)@file_get_contents($f), true); if (!is_array($J)) return null;
    if (isset($J['b'])) { $J['bn'] = count($J['b']); if ($tag < date('Y-m-d')) { unset($J['b']); @file_put_contents($f, json_encode($J), LOCK_EX); } else unset($J['b']); }
    return $J;
}
/** Summen seit Beginn (vergangene Tage zwischengespeichert) */
function ws_besucher_summen()
{
    $f = ws_besucher_dir() . '/summen.json'; $S = ws_json_lesen($f, ['bis' => '', 'besucher' => 0, 'aufrufe' => 0, 'seit' => '']);
    $heute = date('Y-m-d'); $neu = false;
    foreach (glob(ws_besucher_dir() . '/2*.json') ?: [] as $df) {
        $t = basename($df, '.json'); if ($t <= $S['bis'] || $t >= $heute) continue;
        $J = ws_besucher_tag($t); if (!$J) continue;
        $S['besucher'] += (int)($J['bn'] ?? 0); $S['aufrufe'] += (int)($J['a'] ?? 0); if ($S['seit'] === '' || $t < $S['seit']) $S['seit'] = $t; $S['bis'] = max($S['bis'], $t); $neu = true;
    }
    if ($neu) ws_json_schreiben($f, $S);
    $H = ws_besucher_tag($heute);
    if ($H && $S['seit'] === '') $S['seit'] = $heute;
    $S['heute_besucher'] = (int)($H['bn'] ?? 0); $S['heute_aufrufe'] = (int)($H['a'] ?? 0);
    $S['besucher_ges'] = $S['besucher'] + $S['heute_besucher']; $S['aufrufe_ges'] = $S['aufrufe'] + $S['heute_aufrufe'];
    return $S;
}
function ws_besucher_live() { return count(array_filter(ws_json_lesen(ws_besucher_dir() . '/live.json', []), function ($t) { return $t > time() - 300; })); }
/** Zeitraum zusammenfassen: Tage → Reihe + Ranglisten */
function ws_besucher_zeitraum($tage)
{
    $R = ['reihe' => [], 's' => [], 'r' => [], 'g' => [], 'w' => [], 'l' => [], 'h' => array_fill(0, 24, 0), 'a' => 0, 'b' => 0];
    for ($i = $tage - 1; $i >= 0; $i--) {
        $t = date('Y-m-d', strtotime("-$i days")); $J = ws_besucher_tag($t);
        $R['reihe'][] = [$t, (int)($J['bn'] ?? 0), (int)($J['a'] ?? 0)];
        if (!$J) continue;
        $R['a'] += (int)$J['a']; $R['b'] += (int)($J['bn'] ?? 0);
        foreach (['s', 'r', 'g', 'w', 'l'] as $k) foreach ((array)($J[$k] ?? []) as $n => $v) $R[$k][$n] = ($R[$k][$n] ?? 0) + $v;
        foreach ((array)($J['h'] ?? []) as $h => $v) $R['h'][$h] += $v;
    }
    foreach (['s', 'r', 'g', 'w', 'l'] as $k) arsort($R[$k]);
    return $R;
}
/** Monate des laufenden und letzten Jahres */
function ws_besucher_monate()
{
    $M = [];
    foreach (glob(ws_besucher_dir() . '/2*.json') ?: [] as $df) { $t = basename($df, '.json'); $J = ws_besucher_tag($t); if (!$J) continue; $m = substr($t, 0, 7); $M[$m][0] = ($M[$m][0] ?? 0) + (int)($J['bn'] ?? 0); $M[$m][1] = ($M[$m][1] ?? 0) + (int)($J['a'] ?? 0); }
    ksort($M); return array_slice($M, -24, null, true);
}

/* ---------- Block «Besucherzähler» ---------- */
function ws_block_zaehler($b, $D)
{
    if (!ws_besucher_an()) return ws_admin_eingeloggt_still() ? '<p class="ws-leer">' . ws_t('Die Besucherstatistik ist ausgeschaltet (Admin → Besucher).') . '</p>' : '';
    $S = ws_besucher_summen(); $art = (string)ws_bw($b, 'art'); $n = function ($x) { return number_format((int)$x, 0, '.', "'"); };
    $seit = $S['seit'] ? ws_datum(strtotime($S['seit']), false) : ws_datum(time(), false);
    $Z = [];
    if ($art === 'besucher' || $art === 'alle') $Z[] = ['🧑', $n($S['besucher_ges']), ws_t('Besucher seit %s', $seit)];
    if ($art === 'aufrufe' || $art === 'alle') $Z[] = ['📄', $n($S['aufrufe_ges']), ws_t('Seitenaufrufe seit %s', $seit)];
    if ($art === 'heute' || $art === 'alle') $Z[] = ['☀️', $n($S['heute_besucher']), ws_t('Besucher heute')];
    $h = '<div class="ws-zaehler">';
    foreach ($Z as $z) $h .= '<div><b>' . $z[1] . '</b><span>' . ws_h($z[2]) . '</span></div>';
    return $h . '</div>';
}

/* ---------- Block «Datenschutzerklärung» – passt sich den eingeschalteten Funktionen an ---------- */
function ws_block_datenschutz($b, $D)
{
    $typen = []; foreach (ws_seiten() as $s) foreach ((array)($s['bloecke'] ?? []) as $x) if (empty($x['aus'])) $typen[(string)($x['typ'] ?? '')] = $x;
    $v = trim(ws_tx($b['verantwortlich'] ?? ''));
    $wer = $v !== '' ? $v : trim((string)ws_e('station.betreiber') . ((string)ws_e('station.ort') !== '' ? ', ' . ws_e('station.ort') : ''));
    $L = function ($de, $en, $fr) { $l = ws_sprache(); return $l === 'en' ? $en : ($l === 'fr' ? $fr : $de); };
    $h = '<div class="ws-datenschutz">';
    $h .= '<h3>' . $L('Verantwortlich', 'Controller', 'Responsable') . '</h3><p>' . ws_h($wer !== '' ? $wer : ws_titel()) . '</p>';
    $h .= '<h3>' . $L('Grundsatz', 'Principle', 'Principe') . '</h3><p>' . $L('Diese Webseite setzt für Besucher keine Cookies und bindet keine Werbung, keine Schriften und keine Analysedienste anderer Firmen ein. Nur wer sich im Verwaltungsbereich anmeldet, erhält ein technisch nötiges Sitzungs-Cookie.', 'This website sets no cookies for visitors and embeds no advertising, fonts or analytics services from other companies. Only people who log in to the administration area receive a technically necessary session cookie.', 'Ce site ne dépose aucun cookie pour les visiteurs et n\'intègre ni publicité, ni polices, ni services d\'analyse d\'autres entreprises. Seules les personnes qui se connectent à l\'administration reçoivent un cookie de session techniquement nécessaire.') . '</p>';
    $h .= '<h3>' . $L('Server-Protokolle', 'Server logs', 'Journaux du serveur') . '</h3><p>' . $L('Der Anbieter des Webspace kann beim Aufruf technische Daten (z. B. IP-Adresse, Zeit, aufgerufene Datei) in Protokolldateien speichern. Das liegt in seiner Verantwortung; Näheres steht in seiner Datenschutzerklärung.', 'The web space provider may store technical data (e.g. IP address, time, requested file) in log files. This is the provider\'s responsibility; details are in its privacy policy.', 'L\'hébergeur peut enregistrer des données techniques (p. ex. adresse IP, heure, fichier demandé) dans des journaux. Cela relève de sa responsabilité ; les détails figurent dans sa politique de confidentialité.') . '</p>';
    if (ws_besucher_an()) $h .= '<h3>' . $L('Besucherstatistik', 'Visitor statistics', 'Statistiques de visites') . '</h3><p>' . $L('Wir zählen Seitenaufrufe auf diesem Server – ohne Cookies und ohne fremde Dienste. Ihre IP-Adresse wird nicht gespeichert: Für die Zahl der Besucher pro Tag wird daraus zusammen mit einem täglich neu erzeugten Zufallsschlüssel ein kurzer Kennwert gebildet, der am Ende des Tages gelöscht wird. Gespeichert bleiben nur Zahlen (Aufrufe, Seiten, Herkunftsseite, Geräteart, Browser, Sprache).', 'We count page views on this server – without cookies and without third-party services. Your IP address is not stored: to count visitors per day, a short code is derived from it together with a random key that is renewed every day; the code is deleted at the end of the day. Only numbers are kept (views, pages, referring site, device type, browser, language).', 'Nous comptons les pages vues sur ce serveur – sans cookies ni services tiers. Votre adresse IP n\'est pas enregistrée : pour compter les visiteurs par jour, un court code en est dérivé avec une clé aléatoire renouvelée chaque jour ; ce code est effacé en fin de journée. Seuls des chiffres sont conservés (pages vues, pages, site d\'origine, type d\'appareil, navigateur, langue).') . '</p>';
    if (isset($typen['gaestebuch'])) $h .= '<h3>' . $L('Gästebuch', 'Guestbook', 'Livre d\'or') . '</h3><p>' . $L('Für einen Eintrag speichern wir Name, Ort (freiwillig), Text und Zeit – keine IP-Adresse. Einträge erscheinen erst nach unserer Freigabe; wir löschen sie auf Wunsch.', 'For an entry we store name, place (optional), text and time – no IP address. Entries appear only after our approval; we delete them on request.', 'Pour un message, nous enregistrons le nom, le lieu (facultatif), le texte et l\'heure – pas d\'adresse IP. Les messages n\'apparaissent qu\'après validation ; nous les supprimons sur demande.') . '</p>';
    if (ws_darst_wert('modus_knopf')) $h .= '<h3>' . $L('Hell oder dunkel', 'Light or dark', 'Clair ou sombre') . '</h3><p>' . $L('Wählen Sie «hell» oder «dunkel», merkt sich Ihr Browser das selbst (lokaler Speicher, kein Cookie); wir erfahren davon nichts.', 'If you choose «light» or «dark», your browser remembers it itself (local storage, no cookie); we learn nothing about it.', 'Si vous choisissez « clair » ou « sombre », votre navigateur s\'en souvient (stockage local, pas de cookie) ; nous n\'en savons rien.') . '</p>';
    if (isset($typen['landkarte'])) $h .= '<h3>' . $L('Karte', 'Map', 'Carte') . '</h3><p>' . $L('Die Karte wird erst geladen, wenn Sie auf «Karte laden» klicken. Dann ruft Ihr Browser Kartenbilder von OpenStreetMap (OpenStreetMap Foundation, Grossbritannien) bzw. OpenTopoMap ab' . (!empty($typen['landkarte']['radar']) ? ' und Radarbilder vom Deutschen Wetterdienst' : '') . '; dabei wird Ihre IP-Adresse an diese Server übertragen. Wählen Sie «immer laden», merkt sich das nur Ihr Browser.', 'The map is only loaded when you click «Load map». Your browser then retrieves map tiles from OpenStreetMap (OpenStreetMap Foundation, UK) or OpenTopoMap' . (!empty($typen['landkarte']['radar']) ? ' and radar images from the German Weather Service (DWD)' : '') . '; your IP address is transmitted to these servers. If you choose «always load», only your browser remembers this.', 'La carte n\'est chargée que lorsque vous cliquez sur « Charger la carte ». Votre navigateur récupère alors des images d\'OpenStreetMap (OpenStreetMap Foundation, Royaume-Uni) ou d\'OpenTopoMap' . (!empty($typen['landkarte']['radar']) ? ' et des images radar du Service météorologique allemand (DWD)' : '') . ' ; votre adresse IP est transmise à ces serveurs. Si vous choisissez « toujours charger », seul votre navigateur s\'en souvient.') . '</p>';
    if (isset($typen['kontakt']) && ws_kontakt_aktiv()) $h .= '<h3>' . $L('Kontaktformular', 'Contact form', 'Formulaire de contact') . '</h3><p>' . $L('Was Sie im Kontaktformular eingeben, wird per E-Mail an uns geschickt und nur zur Beantwortung Ihrer Nachricht verwendet. Es wird auf dieser Webseite nicht gespeichert.', 'What you enter in the contact form is sent to us by e-mail and used only to answer your message. It is not stored on this website.', 'Ce que vous saisissez dans le formulaire de contact nous est envoyé par e-mail et sert uniquement à répondre à votre message. Rien n\'est enregistré sur ce site.') . '</p>';
    if (isset($typen['webcam']) || isset($typen['prognose']) || isset($typen['warnungen'])) $h .= '<h3>' . $L('Wetterdaten anderer Anbieter', 'Weather data from other providers', 'Données météo d\'autres fournisseurs') . '</h3><p>' . $L('Vorhersagen, Warnungen oder Webcam-Bilder anderer Anbieter holt unser Server selbst ab; dabei werden keine Daten über Sie weitergegeben.', 'Our server fetches forecasts, warnings or webcam pictures from other providers itself; no data about you is passed on.', 'Notre serveur récupère lui-même prévisions, alertes ou images de webcam d\'autres fournisseurs ; aucune donnée vous concernant n\'est transmise.') . '</p>';
    $h .= '<h3>' . $L('Ihre Rechte', 'Your rights', 'Vos droits') . '</h3><p>' . $L('Sie können jederzeit Auskunft über gespeicherte Daten verlangen sowie deren Berichtigung oder Löschung. Schreiben Sie uns dazu über das Kontaktformular oder die Adresse im Impressum.', 'You can ask at any time for information about stored data and for its correction or deletion. Please write to us via the contact form or the address in the legal notice.', 'Vous pouvez à tout moment demander des informations sur les données enregistrées ainsi que leur rectification ou suppression. Écrivez-nous via le formulaire de contact ou l\'adresse des mentions légales.') . '</p>';
    return $h . '</div>';
}
