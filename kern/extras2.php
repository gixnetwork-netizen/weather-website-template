<?php
/**
 * WWV · kern/extras2.php – App zum Installieren (PWA), Login-Protokoll,
 * Sicherheits-Check, Impressum-Assistent, Farben aus dem Logo, Demo zurücksetzen
 * © 2026 Manuel Marmillod · https://marmillod.email
 */

/* ---------------------------------------------------------------- App zum Installieren (PWA) */
function ws_pwa_kopf()
{
    $D = ws_design(); $f = (string)(ws_e('design.farben.kopf') ?: $D['farben']['kopf']);
    return '<link rel="manifest" href="' . ws_h(WS_URL) . 'manifest.php"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="' . ws_h(mb_substr(ws_titel(), 0, 30)) . '">'
        . '<link rel="apple-touch-icon" href="' . ws_h(ws_favicon_url() ?: WS_URL . 'assets/symbol.svg') . '">';
}

/* ---------------------------------------------------------------- Login-Protokoll und Sicherheits-Check */
function ws_login_merken($benutzer, $ok)
{
    if (WS_DEMO) return;
    $f = WS_DATEN . '/login.json'; $L = ws_json_lesen($f, []);
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? ''); $kurz = strpos($ip, ':') !== false ? implode(':', array_slice(explode(':', $ip), 0, 3)) . ':…' : preg_replace('/\.\d+$/', '.…', $ip);   // nur gekürzt
    $L[] = ['t' => time(), 'u' => mb_substr((string)$benutzer, 0, 40), 'ok' => $ok ? 1 : 0, 'ip' => $kurz, 'ua' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 90)];
    ws_json_schreiben($f, array_slice($L, -60));
}
function ws_sicherheit_admin_html()
{
    $L = array_reverse(ws_json_lesen(WS_DATEN . '/login.json', [])); $z = ws_zugang(); $C = [];
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $C[] = [$https, ws_s('Verbindung verschlüsselt (HTTPS)', 'Connection encrypted (HTTPS)', 'Connexion chiffrée (HTTPS)'), ws_s('Beim Anbieter ein kostenloses Zertifikat (Let\'s Encrypt) einschalten.', 'Switch on a free certificate (Let\'s Encrypt) at your provider.', 'Activez un certificat gratuit (Let\'s Encrypt) chez votre hébergeur.')];
    $C[] = [is_file(WS_DATEN . '/.htaccess'), ws_s('Ordner «daten» ist gegen Aufrufe geschützt', 'The «daten» folder is protected', 'Le dossier « daten » est protégé'), ws_s('Datei daten/.htaccess fehlt – aus dem Paket neu hochladen. Bei nginx-Servern den Ordner in der Server-Einstellung sperren.', 'daten/.htaccess is missing – upload it again from the package. On nginx servers block the folder in the server settings.', 'daten/.htaccess manque – téléversez-le à nouveau. Sur nginx, bloquez le dossier dans la configuration.')];
    $C[] = [!in_array(strtolower((string)($z['benutzer'] ?? '')), ['admin', 'administrator', 'root', 'test', 'user'], true), ws_s('Kein leicht zu erratender Benutzername', 'No easily guessed user name', 'Pas de nom d\'utilisateur facile à deviner'), ws_s('Unter «Benutzername und Passwort ändern» einen eigenen Namen wählen.', 'Choose your own name under «Change user name and password».', 'Choisissez votre propre nom sous « Modifier nom et mot de passe ».')];
    $C[] = [version_compare(PHP_VERSION, '8.1', '>='), sprintf(ws_s('Aktuelle PHP-Version (%s)', 'Current PHP version (%s)', 'Version PHP actuelle (%s)'), PHP_VERSION), ws_s('Beim Anbieter PHP 8.2 oder neuer einstellen – ältere Versionen bekommen keine Sicherheits-Updates mehr.', 'Set PHP 8.2 or newer at your provider – older versions no longer get security updates.', 'Réglez PHP 8.2 ou plus récent – les versions anciennes ne reçoivent plus de correctifs.')];
    $fehl = count(array_filter($L, function ($x) { return empty($x['ok']) && time() - (int)$x['t'] < 86400; }));
    $C[] = [$fehl < 10, sprintf(ws_s('Fehlversuche in den letzten 24 Stunden: %s', 'Failed attempts in the last 24 hours: %s', 'Tentatives échouées en 24 heures : %s'), $fehl), ws_s('Viele Fehlversuche: Ein langes, eigenes Passwort schützt Sie. Nach 6 Fehlversuchen sperrt die Seite die Adresse 15 Minuten.', 'Many failed attempts: a long password of your own protects you. After 6 failures the site blocks the address for 15 minutes.', 'Beaucoup d\'échecs : un long mot de passe vous protège. Après 6 échecs, l\'adresse est bloquée 15 minutes.')];
    $h = '<section class="a-karte"><h2>🛡 ' . ws_s('Sicherheits-Check', 'Security check', 'Contrôle de sécurité') . '</h2><ul class="a-check">';
    foreach ($C as [$ok, $t, $tipp]) $h .= '<li class="' . ($ok ? 'a-erledigt' : 'a-offen') . '"><span>' . ($ok ? '✅' : '⚠️') . '</span> <b>' . ws_h($t) . '</b>' . ($ok ? '' : '<small>' . ws_h($tipp) . '</small>') . '</li>';
    $h .= '</ul></section><section class="a-karte"><h2>📋 ' . ws_s('Anmeldungen', 'Logins', 'Connexions') . '</h2>';
    if (!$L) return $h . '<p class="a-klein">' . ws_s('Noch keine Anmeldungen aufgezeichnet.', 'No logins recorded yet.', 'Aucune connexion enregistrée.') . '</p></section>';
    $h .= '<div class="a-tabelle-rahmen"><table class="a-tabelle"><tbody>';
    foreach (array_slice($L, 0, 20) as $x) $h .= '<tr><td>' . ($x['ok'] ? '✅' : '⛔') . '</td><td>' . ws_h(ws_datum((int)$x['t'])) . '</td><td>' . ws_h($x['u']) . '</td><td class="a-klein">' . ws_h($x['ip']) . '</td><td class="a-klein">' . ws_h(mb_substr($x['ua'], 0, 50)) . '</td></tr>';
    return $h . '</tbody></table></div><p class="a-klein">' . ws_s('Die letzten 60 Anmeldungen, Adressen nur gekürzt.', 'The last 60 logins, addresses shortened.', 'Les 60 dernières connexions, adresses raccourcies.') . '</p></section>';
}

/* ---------------------------------------------------------------- Impressum-Assistent */
function ws_impressum_admin_html()
{
    return ws_formular_anfang('impressum') . '<section class="a-karte"><h2>📜 ' . ws_s('Impressum-Assistent', 'Legal notice assistant', 'Assistant mentions légales') . '</h2><p>' . ws_s('Füllen Sie die Felder aus – die Seite «Impressum» wird in allen Sprachen neu geschrieben (die Datenschutzerklärung darunter bleibt). In der Schweiz, Deutschland und Österreich ist ein Impressum für Webseiten meist Pflicht; im Zweifel fragen Sie eine Fachperson.', 'Fill in the fields – the «Legal notice» page is rewritten in all languages (the privacy statement below stays). In Switzerland, Germany and Austria a legal notice is usually mandatory; if in doubt ask a professional.', 'Remplissez les champs – la page « Mentions légales » est réécrite dans toutes les langues (la déclaration de confidentialité reste). En Suisse, en Allemagne et en Autriche, des mentions légales sont généralement obligatoires ; en cas de doute, demandez à un spécialiste.') . '</p><div class="a-zwei">'
        . ws_f_text('name', ws_s('Vorname und Name (oder Verein)', 'First and last name (or club)', 'Prénom et nom (ou association)'), '', 'required maxlength="100"') . ws_f_text('strasse', ws_s('Strasse und Nummer', 'Street and number', 'Rue et numéro'), '', 'maxlength="100"')
        . ws_f_text('ort', ws_s('PLZ und Ort', 'Postcode and town', 'NPA et localité'), '', 'required maxlength="100"') . ws_f_text('land', ws_s('Land', 'Country', 'Pays'), '', 'maxlength="60"')
        . ws_f_text('email', ws_s('E-Mail (wird als Bild-freie Adresse angezeigt)', 'E-mail (shown as text)', 'E-mail (affiché comme texte)'), (string)ws_e('kontakt.email'), 'type="email" maxlength="150"') . '</div>'
        . ws_speichern_knopf(ws_s('Impressum schreiben', 'Write legal notice', 'Rédiger les mentions')) . '</section></form>';
}
function ws_speichern_impressum()
{
    $g = function ($k, $n = 100) { return trim(mb_substr(strip_tags((string)($_POST[$k] ?? '')), 0, $n)); };
    $name = $g('name'); $str = $g('strasse'); $ort = $g('ort'); $land = $g('land', 60); $mail = $g('email', 150);
    if ($name === '' || $ort === '') return [false, ws_s('Bitte mindestens Name und Ort angeben.', 'Please enter at least name and town.', 'Veuillez indiquer au moins le nom et la localité.')];
    if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) return [false, ws_t('Die E-Mail-Adresse ist ungültig.')];
    $adr = implode('<br>', array_map('htmlspecialchars', array_filter([$name, $str, $ort, $land]))); $m = $mail !== '' ? str_replace(['@', '.'], [' [at] ', ' [punkt] '], htmlspecialchars($mail)) : '';
    $mEn = $mail !== '' ? str_replace(['@', '.'], [' [at] ', ' [dot] '], htmlspecialchars($mail)) : ''; $mFr = $mail !== '' ? str_replace(['@', '.'], [' [at] ', ' [point] '], htmlspecialchars($mail)) : '';
    $T = ['de' => "<h2>Impressum</h2><p>Verantwortlich für diese Webseite:<br>$adr</p>" . ($m ? "<p>E-Mail: $m</p>" : '') . '<p>Die Messwerte stammen von einer privaten Wetterstation. Alle Angaben ohne Gewähr.</p>',
        'en' => "<h2>Legal notice</h2><p>Responsible for this website:<br>$adr</p>" . ($mEn ? "<p>E-mail: $mEn</p>" : '') . '<p>The readings come from a private weather station. All information without guarantee.</p>',
        'fr' => "<h2>Mentions légales</h2><p>Responsable de ce site :<br>$adr</p>" . ($mFr ? "<p>E-mail : $mFr</p>" : '') . '<p>Les mesures proviennent d\'une station météo privée. Toutes les indications sans garantie.</p>'];
    $D = ws_doc('seiten'); $gef = false;
    foreach ($D['seiten'] as &$s) if (($s['id'] ?? '') === 'impressum') { $gef = true; $neu = []; $txt = false;
        foreach ((array)($s['bloecke'] ?? []) as $b) { if (($b['typ'] ?? '') === 'text' && !$txt) { $b['inhalt'] = $T; $txt = true; } $neu[] = $b; }
        if (!$txt) array_unshift($neu, ['typ' => 'text', 'inhalt' => $T]); $s['bloecke'] = $neu; }
    unset($s);
    if (!$gef) $D['seiten'][] = ['id' => 'impressum', 'titel' => ws_L('Impressum', 'Legal notice', 'Mentions légales'), 'menue' => 0, 'system' => 1, 'bloecke' => [['typ' => 'text', 'inhalt' => $T], ['typ' => 'datenschutz', 'titel' => ws_L('Datenschutz', 'Privacy', 'Protection des données')]]];
    return ws_doc_speichern('seiten', $D) ? ws_ok(ws_s('Impressum geschrieben – bitte auf der Webseite kurz ansehen.', 'Legal notice written – please check it on the website.', 'Mentions rédigées – vérifiez-les sur le site.')) : ws_nichtok();
}

/* ---------------------------------------------------------------- Farben aus dem Logo */
function ws_logo_farben()
{
    $l = (string)ws_e('design.logo'); $f = WS_BILDER . '/' . basename($l);
    if ($l === '' || !is_file($f) || !function_exists('imagecreatefromstring')) return null;
    $img = @imagecreatefromstring((string)file_get_contents($f)); if (!$img) return null;
    $k = imagecreatetruecolor(24, 24); imagealphablending($k, false); imagesavealpha($k, true); imagecopyresampled($k, $img, 0, 0, 0, 0, 24, 24, imagesx($img), imagesy($img));
    $Z = [];
    for ($x = 0; $x < 24; $x++) for ($y = 0; $y < 24; $y++) { $c = imagecolorat($k, $x, $y); $a = ($c >> 24) & 0x7F; if ($a > 80) continue; $r = ($c >> 16) & 255; $g = ($c >> 8) & 255; $b = $c & 255;
        $mx = max($r, $g, $b); $mn = min($r, $g, $b); $s = $mx ? ($mx - $mn) / $mx : 0; if ($mx < 40 || ($s < 0.25 && $mx > 215)) continue;   // fast schwarz oder fast weiss weglassen
        $key = sprintf('%02x%02x%02x', intdiv($r, 32) * 32 + 16, intdiv($g, 32) * 32 + 16, intdiv($b, 32) * 32 + 16); $Z[$key] = ($Z[$key] ?? 0) + 1 + $s * 2; }
    imagedestroy($img); imagedestroy($k); if (!$Z) return null; arsort($Z); $haupt = array_key_first($Z);
    $dunkel = function ($hex, $f) { [$r, $g, $b] = array_map('hexdec', str_split($hex, 2)); return sprintf('#%02x%02x%02x', (int)($r * $f), (int)($g * $f), (int)($b * $f)); };
    return ['akzent' => '#' . $haupt, 'kopf' => $dunkel($haupt, 0.35), 'kopftext' => '#ffffff'];
}
function ws_logo_farben_admin_html()
{
    $F = (string)ws_e('design.logo') !== '' ? ws_logo_farben() : null;
    if (!$F) return '';
    return ws_formular_anfang('logofarben') . '<section class="a-karte"><h2>🎨 ' . ws_s('Farben aus dem Logo', 'Colours from the logo', 'Couleurs du logo') . '</h2><p>' . ws_s('Aus Ihrem Logo vorgeschlagen:', 'Suggested from your logo:', 'Proposées à partir de votre logo :') . ' '
        . '<span class="a-farbprobe" style="background:' . ws_h($F['akzent']) . '"></span> ' . ws_s('Akzent', 'accent', 'accent') . ' <span class="a-farbprobe" style="background:' . ws_h($F['kopf']) . '"></span> ' . ws_s('Kopf', 'header', 'en-tête') . '</p>'
        . ws_speichern_knopf(ws_s('Übernehmen', 'Apply', 'Appliquer')) . '</section></form>';
}
function ws_speichern_logofarben()
{
    $F = ws_logo_farben(); if (!$F) return [false, ws_s('Kein Logo mit Farben gefunden.', 'No logo with colours found.', 'Aucun logo coloré trouvé.')];
    return ws_einstellungen_setzen(function ($E) use ($F) { $E['design']['farben'] = array_merge((array)($E['design']['farben'] ?? []), $F); return $E; }) ? ws_ok() : ws_nichtok();
}

/* ---------------------------------------------------------------- Demo zurücksetzen */
function ws_speichern_demo_reset() { if (!WS_DEMO) return [false, ws_t('Unbekannte Aktion.')]; unset($_SESSION['ws_demo'][WS_DEMO]); return ws_ok(ws_s('Die Demo ist wieder wie am Anfang.', 'The demo is back to the start.', 'La démo est revenue à l\'état initial.')); }
function ws_demo_reset_html() { return WS_DEMO ? ws_formular_anfang('demo_reset') . '<button class="a-knopf2">↺ ' . ws_s('Demo zurücksetzen', 'Reset demo', 'Réinitialiser la démo') . '</button></form>' : ''; }
