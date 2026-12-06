<?php
/**
 * WWV · kern/senden.php – Messwerte an Wetternetze weitersenden (Weather Underground, WOW, PWSweather, Weathercloud, CWOP, eigene Adresse)
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Gesendet wird direkt von Ihrem Webspace an das Netz – nie über wetter-uesslingen.ch.
 * Ausgelöst bei jeder neuen Aufzeichnung (höchstens alle 5 Minuten), jedes Netz in seinem eigenen Takt.
 * Zugangsdaten und Status: daten/senden.json (bei weiteren Stationen daten/stationen/<id>/senden.json) – geschützt durch daten/.htaccess.
 */

/** die Netze: Felder, Takt (Sekunden) und Anmelde-Adresse */
function ws_senden_netze()
{
    return [
        'wunderground' => ['name' => 'Weather Underground', 'takt' => 300, 'id' => ws_s('Stations-ID (z. B. IUESSL12)', 'Station ID (e.g. IUESSL12)', 'ID de la station (p. ex. IUESSL12)'), 'key' => ws_s('Stations-Schlüssel (Station Key)', 'Station key', 'Clé de la station (Station Key)'),
            'url' => 'https://www.wunderground.com/member/devices', 'text' => ws_s('Gerät unter «My Devices» anlegen; ID und Schlüssel stehen dort.', 'Create a device under «My Devices»; ID and key are shown there.', 'Créer un appareil sous « My Devices » ; ID et clé y figurent.')],
        'wow' => ['name' => 'WOW (Weather Observations Website)', 'takt' => 300, 'id' => ws_s('Site-ID', 'Site ID', 'ID du site'), 'key' => ws_s('Authentifizierungs-Schlüssel (selbst gewählt)', 'Authentication key (chosen by you)', 'Clé d\'authentification (choisie par vous)'),
            'url' => 'https://wow.meteo.be/', 'text' => ws_s('Das frühere WOW des britischen Met Office wird seit 2026 vom belgischen Wetterdienst (KMI/IRM) weitergeführt. Dort neu registrieren – die Site-ID kommt per E-Mail.', 'The former WOW of the UK Met Office has been continued by the Belgian weather service (RMI) since 2026. Register there – the site ID comes by e-mail.', 'L\'ancien WOW du Met Office britannique est repris depuis 2026 par l\'IRM belge. S\'y inscrire – l\'ID du site arrive par e-mail.')],
        'pwsweather' => ['name' => 'PWSweather', 'takt' => 300, 'id' => ws_s('Stations-ID', 'Station ID', 'ID de la station'), 'key' => ws_s('API-Schlüssel', 'API key', 'Clé API'),
            'url' => 'https://www.pwsweather.com/', 'text' => ws_s('Station anlegen; Stations-ID und API-Schlüssel stehen in den Stationseinstellungen.', 'Create a station; station ID and API key are in the station settings.', 'Créer une station ; ID et clé API figurent dans ses réglages.')],
        'weathercloud' => ['name' => 'Weathercloud', 'takt' => 600, 'id' => ws_s('Weathercloud-ID', 'Weathercloud ID', 'ID Weathercloud'), 'key' => ws_s('Schlüssel (Key)', 'Key', 'Clé (Key)'),
            'url' => 'https://weathercloud.net/', 'text' => ws_s('Gerät anlegen, als Verbindung «API» wählen; ID und Key werden angezeigt. Im Gratis-Konto alle 10 Minuten.', 'Create a device, choose «API» as connection; ID and key are shown. Every 10 minutes with a free account.', 'Créer un appareil, choisir « API » ; ID et clé s\'affichent. Toutes les 10 minutes en compte gratuit.')],
        'cwop' => ['name' => 'CWOP / NOAA (APRS)', 'takt' => 600, 'id' => ws_s('CWOP-Kennung (z. B. GW1234) oder Rufzeichen', 'CWOP ID (e.g. GW1234) or call sign', 'Identifiant CWOP (p. ex. GW1234) ou indicatif'), 'key' => ws_s('APRS-Passcode (nur bei Rufzeichen, sonst leer)', 'APRS passcode (call signs only, otherwise empty)', 'Code APRS (indicatifs seulement, sinon vide)'),
            'url' => 'https://www.findu.com/citizenweather/cw_form.html', 'text' => ws_s('Kennung kostenlos beantragen. Gesendet wird über APRS-IS (cwop.aprs.net, Port 14580) – manche Gratis-Webspaces sperren diesen Port.', 'Apply for an ID for free. Data goes via APRS-IS (cwop.aprs.net, port 14580) – some free web spaces block this port.', 'Demander un identifiant gratuit. Envoi via APRS-IS (cwop.aprs.net, port 14580) – certains hébergements gratuits bloquent ce port.')],
        'eigen' => ['name' => ws_s('Eigene Adresse (Wunderground-Format)', 'Own address (Wunderground format)', 'Adresse propre (format Wunderground)'), 'takt' => 300, 'id' => 'ID', 'key' => ws_s('Passwort / Schlüssel', 'Password / key', 'Mot de passe / clé'),
            'url' => '', 'text' => ws_s('Für Netze, die das verbreitete Wunderground-Format annehmen: die Adresse bis und mit «?» eintragen, z. B. https://beispiel.org/weatherstation/updateweatherstation.php', 'For networks that accept the common Wunderground format: enter the address up to and including «?», e.g. https://example.org/weatherstation/updateweatherstation.php', 'Pour les réseaux qui acceptent le format Wunderground : saisir l\'adresse jusqu\'au « ? », p. ex. https://exemple.org/weatherstation/updateweatherstation.php')],
    ];
}

function ws_senden_datei() { return ws_station_dir() . '/senden.json'; }
function ws_senden_lesen() { return ws_json_lesen(ws_senden_datei(), []); }
/** sendet diese Station an irgendein Netz? */
function ws_senden_an() { foreach ((array)(ws_senden_lesen()['netze'] ?? []) as $n) if (!empty($n['an'])) return true; return false; }

/** nach einer neuen Aufzeichnung: fällige Netze bedienen (kurze Zeitlimits, damit die Seite nicht wartet) */
function ws_senden(array $o, $sofort = false, $nur = '')
{
    if (WS_DEMO || empty($o['zeit']) || !empty($o['veraltet']) || time() - (int)$o['zeit'] > 900) return [];
    $f = ws_senden_datei(); if (!is_file($f)) return [];
    $fh = @fopen($f . '.lock', 'c'); if (!$fh) return [];
    if (!flock($fh, LOCK_EX | LOCK_NB)) { fclose($fh); return []; }   // läuft schon (anderer Aufruf)
    $C = ws_senden_lesen(); $N = ws_senden_netze(); $R = [];
    foreach ((array)($C['netze'] ?? []) as $k => $c) {
        if (!isset($N[$k]) || empty($c['an']) || trim((string)($c['id'] ?? '')) === '' || ($nur !== '' && $nur !== $k)) continue;
        $st = (array)($C['status'][$k] ?? []);
        if (!$sofort && time() - (int)($st['zeit'] ?? 0) < $N[$k]['takt'] - 20) continue;
        if (!$sofort && !empty($st['fehler_seit']) && (int)($st['fehler_n'] ?? 0) >= 5 && time() - (int)$st['zeit'] < 3600) continue;   // nach 5 Fehlern nur noch stündlich versuchen
        try { [$ok, $text] = ws_senden_netz($k, $c, $o); } catch (Throwable $e) { $ok = false; $text = $e->getMessage(); }
        $text = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string)$text))), 0, 160);
        $C['status'][$k] = ['zeit' => time(), 'ok' => $ok ? 1 : 0, 'text' => $text, 'letzt_ok' => $ok ? time() : (int)($st['letzt_ok'] ?? 0),
            'fehler_n' => $ok ? 0 : (int)($st['fehler_n'] ?? 0) + 1, 'fehler_seit' => $ok ? 0 : ((int)($st['fehler_seit'] ?? 0) ?: time())];
        $R[$k] = [$ok, $text];
    }
    if ($R) ws_json_schreiben($f, $C);
    flock($fh, LOCK_UN); fclose($fh);
    return $R;
}

/* ---------- Umrechnen ---------- */
function ws_s_f($c) { return $c === null ? null : round($c * 9 / 5 + 32, 1); }
function ws_s_mph($kmh) { return $kmh === null ? null : round($kmh / 1.609344, 1); }
function ws_s_inhg($hpa) { return $hpa === null ? null : round($hpa * 0.0295299830714, 3); }
function ws_s_in($mm) { return $mm === null ? null : round($mm / 25.4, 3); }
function ws_s_v($o, $k) { return isset($o[$k]) && is_numeric($o[$k]) ? (float)$o[$k] : null; }

/** gemeinsame Felder im Wunderground-/WOW-Format (US-Einheiten) */
function ws_senden_wu_felder(array $o)
{
    $v = function ($k) use ($o) { return ws_s_v($o, $k); };
    $F = ['dateutc' => gmdate('Y-m-d H:i:s', (int)$o['zeit']), 'tempf' => ws_s_f($v('temp')), 'humidity' => $v('feuchte') === null ? null : (int)round($v('feuchte')),
        'dewptf' => ws_s_f($v('taupunkt')), 'baromin' => ws_s_inhg($v('druck')), 'windspeedmph' => ws_s_mph($v('wind')), 'windgustmph' => ws_s_mph($v('boe')),
        'winddir' => $v('richtung') === null ? null : (int)round($v('richtung')) % 360, 'rainin' => ws_s_in($v('regenRate')), 'dailyrainin' => ws_s_in($v('regenHeute')),
        'solarradiation' => $v('solar'), 'UV' => $v('uv'), 'softwaretype' => 'WWV ' . WS_VERSION];
    if (!ws_e('sensoren.wind')) unset($F['windspeedmph'], $F['windgustmph'], $F['winddir']);
    if (!ws_e('sensoren.regen')) unset($F['rainin'], $F['dailyrainin']);
    if (!ws_e('sensoren.solar')) unset($F['solarradiation']);
    if (!ws_e('sensoren.uv')) unset($F['UV']);
    return array_filter($F, function ($x) { return $x !== null; });
}

/** eine Web-Adresse abrufen → [HTTP-Code, Antwort] */
function ws_senden_http($url, $timeout = 6)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => $timeout, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'WWV/' . WS_VERSION . ' (Wetter-Webseite-Vorlage)']);
        $r = curl_exec($ch); $c = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $e = curl_error($ch); curl_close($ch);
        return [$c, $r === false ? $e : (string)$r];
    }
    $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'ignore_errors' => true, 'header' => "User-Agent: WWV/" . WS_VERSION . "\r\n"]]);
    $r = @file_get_contents($url, false, $ctx); $c = 0;
    foreach ((array)($http_response_header ?? []) as $h) if (preg_match('#^HTTP/\S+ (\d{3})#', $h, $m)) $c = (int)$m[1];
    return [$c, $r === false ? 'keine Verbindung' : (string)$r];
}

/** an ein Netz senden → [ok, Antworttext] */
function ws_senden_netz($k, array $c, array $o)
{
    $id = trim((string)$c['id']); $key = (string)($c['key'] ?? '');
    if ($k === 'cwop') return ws_senden_cwop($id, $key, $o);
    if ($k === 'weathercloud') {
        $z = function ($x, $f = 10) { return $x === null ? null : (int)round($x * $f); };
        $v = function ($n) use ($o) { return ws_s_v($o, $n); };
        $q = array_filter(['wid' => $id, 'key' => $key, 'ver' => 'WWV ' . WS_VERSION, 'type' => 481, 'time' => gmdate('Ymd His', (int)$o['zeit']),
            'temp' => $z($v('temp')), 'dew' => $z($v('taupunkt')), 'hum' => $v('feuchte') === null ? null : (int)round($v('feuchte')), 'bar' => $z($v('druck')),
            'wspd' => ws_e('sensoren.wind') ? $z($v('wind') === null ? null : $v('wind') / 3.6) : null, 'wspdhi' => ws_e('sensoren.wind') ? $z($v('boe') === null ? null : $v('boe') / 3.6) : null,
            'wdir' => ws_e('sensoren.wind') && $v('richtung') !== null ? (int)round($v('richtung')) % 360 : null,
            'rain' => ws_e('sensoren.regen') ? $z($v('regenHeute')) : null, 'rainrate' => ws_e('sensoren.regen') ? $z($v('regenRate')) : null,
            'solarrad' => ws_e('sensoren.solar') ? $z($v('solar')) : null, 'uvi' => ws_e('sensoren.uv') ? $z($v('uv')) : null], function ($x) { return $x !== null; });
        [$code, $t] = ws_senden_http('http://api.weathercloud.net/v01/set?' . http_build_query($q));
        return [$code === 200 && !preg_match('/^(400|401|429|500)\b|invalid|error/i', trim($t)), $code === 200 ? ($t !== '' ? $t : 'OK') : "HTTP $code $t"];
    }
    $F = ws_senden_wu_felder($o);
    if ($k === 'wow') { $url = 'https://wow.meteo.be/api/v2/send?'; $q = ['siteid' => $id, 'siteAuthenticationKey' => $key] + $F; }
    else {
        $url = ['wunderground' => 'https://weatherstation.wunderground.com/weatherstation/updateweatherstation.php?', 'pwsweather' => 'https://pwsupdate.pwsweather.com/api/v1/submitwx?'][$k] ?? (string)($c['url'] ?? '');
        if (!preg_match('#^https?://[^\s<>"]+$#i', $url)) return [false, ws_s('Adresse fehlt oder ist ungültig.', 'Address missing or invalid.', 'Adresse manquante ou invalide.')];
        if (!preg_match('/[?&]$/', $url)) $url .= strpos($url, '?') === false ? '?' : '&';
        $q = ['ID' => $id, 'PASSWORD' => $key, 'action' => 'updateraw'] + $F;
    }
    [$code, $t] = ws_senden_http($url . http_build_query($q));
    $ok = $code >= 200 && $code < 300 && !preg_match('/invalid|unauthori[sz]ed|error|fail|denied|forbidden/i', $t);
    return [$ok, ($code ? "HTTP $code " : '') . ($t !== '' ? $t : 'OK')];
}

/** CWOP: ein APRS-Wetterpaket über APRS-IS */
function ws_senden_cwop($id, $pass, array $o)
{
    $id = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $id));
    $lat = ws_zahl(ws_e('station.lat')); $lon = ws_zahl(ws_e('station.lon'));
    if ($id === '' || $lat === null || $lon === null) return [false, ws_s('Kennung oder Standort (Breite/Länge) fehlt.', 'ID or location (latitude/longitude) missing.', 'Identifiant ou emplacement manquant.')];
    $pos = function ($g, $breite) {
        $a = abs($g); $d = (int)floor($a); $m = ($a - $d) * 60;
        return $breite ? sprintf('%02d%05.2f%s', $d, $m, $g >= 0 ? 'N' : 'S') : sprintf('%03d%05.2f%s', $d, $m, $g >= 0 ? 'E' : 'W');
    };
    $v = function ($k) use ($o) { return ws_s_v($o, $k); };
    $n = function ($x, $len) { if ($x === null) return str_repeat('.', $len); $x = (int)round($x); return $x < 0 ? '-' . str_pad((string)abs($x), $len - 1, '0', STR_PAD_LEFT) : str_pad((string)min($x, (int)str_repeat('9', $len)), $len, '0', STR_PAD_LEFT); };
    $wind = ws_e('sensoren.wind');
    $hum = $v('feuchte'); $hum = $hum === null ? '..' : ((int)round($hum) >= 100 ? '00' : sprintf('%02d', max(1, (int)round($hum))));
    $paket = $id . '>APRS,TCPIP*:@' . gmdate('dHi', (int)$o['zeit']) . 'z' . $pos($lat, true) . '/' . $pos($lon, false) . '_'
        . ($wind ? $n($v('richtung') === null ? null : ((int)round($v('richtung')) % 360 ?: 360), 3) : '...') . '/' . ($wind ? $n(ws_s_mph($v('wind')), 3) : '...')
        . 'g' . ($wind ? $n(ws_s_mph($v('boe')), 3) : '...') . 't' . $n(ws_s_f($v('temp')), 3)
        . (ws_e('sensoren.regen') ? 'r' . $n($v('regenRate') === null ? null : $v('regenRate') / 25.4 * 100, 3) . 'P' . $n($v('regenHeute') === null ? null : $v('regenHeute') / 25.4 * 100, 3) : '')
        . 'h' . $hum . 'b' . $n($v('druck') === null ? null : $v('druck') * 10, 5) . 'eWWV';
    $host = defined('WS_CWOP_SERVER') ? WS_CWOP_SERVER : 'cwop.aprs.net';   // zum Testen änderbar
    $s = @fsockopen($host, 14580, $en, $es, 5);
    if (!$s) return [false, $host . ':14580 – ' . ($es ?: ws_s('keine Verbindung (Port gesperrt?)', 'no connection (port blocked?)', 'pas de connexion (port bloqué ?)'))];
    stream_set_timeout($s, 5);
    @fgets($s, 512);   // Begrüssung des Servers
    fwrite($s, 'user ' . $id . ' pass ' . (trim($pass) !== '' ? preg_replace('/[^0-9\-]/', '', $pass) : '-1') . ' vers WWV ' . WS_VERSION . "\r\n");
    $antw = (string)@fgets($s, 512);
    fwrite($s, $paket . "\r\n"); usleep(300000); fclose($s);
    return [stripos($antw, 'unverified') !== false || stripos($antw, 'verified') !== false || stripos($antw, 'logresp') !== false, trim($antw) . ' · ' . $paket];
}

/* ---------- Admin ---------- */
function ws_bereich_senden()
{
    $C = ws_senden_lesen(); $N = ws_senden_netze();
    echo '<section class="a-karte"><h2>📤 ' . ws_s('Messwerte an Wetternetze weitersenden', 'Send readings to weather networks', 'Envoyer les mesures aux réseaux météo') . '</h2><p>'
        . ws_s('Ihre Webseite kann die Messwerte selbst an bekannte Wetternetze schicken – direkt von Ihrem Webspace aus, ohne zusätzliches Programm. Gesendet wird bei jeder neuen Aufzeichnung (höchstens alle 5 Minuten, Weathercloud und CWOP alle 10 Minuten). Damit das auch nachts klappt, sollte ein Cronjob alle 5 Minuten <code>daten.php</code> aufrufen (siehe Anleitung «Aufzeichnung und Cronjob»).',
            'Your website can send the readings to well-known weather networks by itself – directly from your web space, without an extra program. Data is sent with every new recording (at most every 5 minutes, Weathercloud and CWOP every 10 minutes). For this to work at night too, a cron job should call <code>daten.php</code> every 5 minutes (see guide «Recording and cron job»).',
            'Votre site peut envoyer lui-même les mesures à des réseaux météo connus – directement depuis votre hébergement, sans programme supplémentaire. L\'envoi a lieu à chaque nouvel enregistrement (au plus toutes les 5 minutes, Weathercloud et CWOP toutes les 10 minutes). Pour que cela fonctionne aussi la nuit, une tâche cron devrait appeler <code>daten.php</code> toutes les 5 minutes.')
        . '</p><p class="a-klein">' . ws_s('Sendet Ihre Wettersoftware schon selbst an ein Netz, dieses hier nicht auch noch einschalten – sonst kommen die Werte doppelt an. Schlüssel werden nur hier gespeichert (daten/senden.json, von aussen gesperrt) und nie angezeigt; leer lassen = bisherigen behalten.',
            'If your weather software already sends to a network, do not switch it on here as well – otherwise the values arrive twice. Keys are stored only here (daten/senden.json, blocked from outside) and never displayed; leave empty = keep the current one.',
            'Si votre logiciel météo envoie déjà à un réseau, ne l\'activez pas ici aussi – sinon les valeurs arrivent en double. Les clés sont enregistrées seulement ici (daten/senden.json, bloqué de l\'extérieur) et jamais affichées ; vide = garder l\'actuelle.') . '</p>'
        . '<p class="a-klein">💡 ' . ws_s('<b>AWEKAS:</b> Für AWEKAS gibt es keine offen beschriebene Sende-Schnittstelle. Viele Wetterprogramme haben das Senden an AWEKAS aber eingebaut – zum Beispiel <b>WsWin</b>: dort in den Einstellungen für das Internet AWEKAS einschalten und Benutzername und Passwort von awekas.at eintragen. Auf der Seite «Datennutzung» können Sie AWEKAS trotzdem als Netz aufführen (Bereich «Datenfreigabe»).',
            '<b>AWEKAS:</b> there is no openly documented upload interface for AWEKAS. But many weather programs have sending to AWEKAS built in – for example <b>WsWin</b>: switch on AWEKAS in its internet settings and enter your awekas.at user name and password. You can still list AWEKAS as a network on the «Data use» page (area «Data sharing»).',
            '<b>AWEKAS :</b> il n\'existe pas d\'interface d\'envoi documentée publiquement pour AWEKAS. Mais beaucoup de logiciels météo l\'ont intégrée – par exemple <b>WsWin</b> : y activer AWEKAS dans les réglages Internet et saisir le nom d\'utilisateur et le mot de passe d\'awekas.at. Vous pouvez quand même indiquer AWEKAS comme réseau sur la page « Utilisation des données » (domaine « Partage des données »).') . '</p></section>';
    echo ws_formular_anfang('senden');
    foreach ($N as $k => $n) {
        $c = (array)($C['netze'][$k] ?? []); $st = (array)($C['status'][$k] ?? []);
        $stat = '';
        if (!empty($st['zeit'])) $stat = '<p class="' . (!empty($st['ok']) ? 'a-gut' : 'a-warn') . '">' . (!empty($st['ok']) ? '✅ ' : '⚠️ ') . ws_h(ws_datum((int)$st['zeit'])) . ' – ' . ws_h((string)($st['text'] ?? '')) . '</p>'
            . (empty($st['ok']) && !empty($st['letzt_ok']) ? '<p class="a-klein">' . ws_s('Zuletzt erfolgreich:', 'Last successful:', 'Dernier succès :') . ' ' . ws_h(ws_datum((int)$st['letzt_ok'])) . '</p>' : '');
        echo '<section class="a-karte"><h2>' . ws_h($n['name']) . '</h2><p class="a-klein" style="overflow-wrap:anywhere">' . ws_h($n['text']) . ($n['url'] ? ' <a href="' . ws_h($n['url']) . '" target="_blank" rel="noopener">' . ws_h(parse_url($n['url'], PHP_URL_HOST)) . ' ↗</a>' : '') . '</p>'
            . ws_f_schalter("n[$k][an]", ws_s('Senden eingeschaltet', 'Sending switched on', 'Envoi activé'), !empty($c['an']))
            . '<div class="a-zwei">' . ws_f_text("n[$k][id]", $n['id'], $c['id'] ?? '', 'maxlength="80" autocomplete="off"')
            . ws_f_text("n[$k][key]", $n['key'], '', 'type="password" maxlength="200" autocomplete="new-password" placeholder="' . ws_h(!empty($c['key']) ? '•••••••• ' . ws_s('(gespeichert)', '(saved)', '(enregistrée)') : '') . '"') . '</div>'
            . ($k === 'eigen' ? ws_f_text("n[$k][url]", ws_s('Adresse', 'Address', 'Adresse'), $c['url'] ?? '', 'maxlength="300" placeholder="https://…/updateweatherstation.php?"') : '')
            . $stat . '</section>';
    }
    echo '<div class="a-knopfleiste"><button class="a-knopf" type="submit">💾 ' . ws_t('Speichern') . '</button> <button class="a-knopf2" type="submit" name="testen" value="1">📤 ' . ws_s('Speichern und jetzt testweise senden', 'Save and send a test now', 'Enregistrer et envoyer un test maintenant') . '</button></div></form>';
}
function ws_speichern_senden()
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    $C = ws_senden_lesen(); $N = ws_senden_netze(); $P = (array)($_POST['n'] ?? []);
    foreach ($N as $k => $n) {
        $p = (array)($P[$k] ?? []); $alt = (array)($C['netze'][$k] ?? []);
        $neu = ['an' => !empty($p['an']) ? 1 : 0, 'id' => mb_substr(trim(strip_tags((string)($p['id'] ?? ''))), 0, 80),
            'key' => (string)($p['key'] ?? '') !== '' ? mb_substr(trim((string)$p['key']), 0, 200) : (string)($alt['key'] ?? '')];
        if ($k === 'eigen') { $u = trim((string)($p['url'] ?? '')); $neu['url'] = preg_match('#^https?://[^\s<>"]+$#i', $u) ? $u : ''; }
        if ($neu['id'] === '') $neu['an'] = 0;
        if ($neu['id'] !== (string)($alt['id'] ?? '')) unset($C['status'][$k]);
        $C['netze'][$k] = $neu;
    }
    if (!ws_json_schreiben(ws_senden_datei(), $C)) return ws_nichtok();
    if (!empty($_POST['testen'])) {
        $o = ws_aktuell();
        if (empty($o['zeit']) || !empty($o['veraltet'])) return [false, ws_s('Gespeichert. Test nicht möglich: Es gibt keine aktuellen Messwerte.', 'Saved. Test not possible: there are no current readings.', 'Enregistré. Test impossible : pas de mesures actuelles.')];
        $R = ws_senden($o, true);
        if (!$R) return [true, ws_s('Gespeichert. Kein Netz eingeschaltet.', 'Saved. No network switched on.', 'Enregistré. Aucun réseau activé.')];
        $t = []; $alle = true; foreach ($R as $k => $r) { $t[] = $N[$k]['name'] . ': ' . ($r[0] ? 'OK' : ws_s('Fehler', 'error', 'erreur') . ' – ' . $r[1]); $alle = $alle && $r[0]; }
        return [$alle, implode(' · ', $t)];
    }
    return ws_ok();
}
