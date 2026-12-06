<?php
/**
 * WWV · kern/admin_mehr.php – Einrichtungs-Assistent, Live-Vorschau, weitere Benutzer mit Rollen, Bilder drehen/zuschneiden, Seitenvorlagen
 * © 2026 Manuel Marmillod · https://marmillod.email
 */

/* ---------------------------------------------------------------- weitere Benutzer */
/** Rollen: welche Bereiche darf wer? (Hauptbenutzer = alles) */
function ws_rollen()
{
    return [
        'redaktion' => ['name' => ws_s('Redaktion – News, Bilder, Seiten und Texte', 'Editorial – news, pictures, pages and texts', 'Rédaction – actualités, images, pages et textes'), 'bereiche' => ['uebersicht', 'news', 'bilder', 'seiten', 'texte', 'gaestebuch', 'schnee', 'besucher', 'hilfe']],
        'technik' => ['name' => ws_s('Technik – Stationen, Messwerte, alte Daten', 'Technical – stations, readings, old data', 'Technique – stations, mesures, anciennes données'), 'bereiche' => ['uebersicht', 'stationen', 'station', 'messwerte', 'eigene', 'schnee', 'senden', 'import', 'besucher', 'hilfe']],
        'news' => ['name' => ws_s('Nur News schreiben', 'News only', 'Actualités seulement'), 'bereiche' => ['uebersicht', 'news', 'bilder', 'gaestebuch', 'hilfe']],
    ];
}
function ws_rolle() { return (string)($_SESSION['ws_rolle'] ?? 'admin'); }
/** Darf die angemeldete Person diesen Bereich? */
function ws_darf($bereich) { $r = ws_rolle(); if ($r === 'admin') return true; $R = ws_rollen()[$r] ?? null; return $R && in_array($bereich, $R['bereiche'], true); }
/** Speichern-Aktion → Bereich (für die Rechteprüfung) */
function ws_speichern_bereich($was)
{
    $M = ['news' => 'news', 'news_weg' => 'news', 'bilder' => 'bilder', 'bilder_hoch' => 'bilder', 'bild_bearbeiten' => 'bilder', 'seite' => 'seiten', 'seite_neu' => 'seiten', 'seiten_liste' => 'seiten', 'texte' => 'texte',
        'station' => 'station', 'messwerte' => 'messwerte', 'stationen' => 'stationen', 'senden' => 'senden', 'eigene' => 'eigene', 'eigene_neu' => 'eigene', 'schnee' => 'schnee', 'schnee_neu' => 'schnee', 'schnee_weg' => 'schnee', 'schnee_seite' => 'seiten', 'assistent' => 'station', 'besucher' => 'besucher', 'gaestebuch' => 'gaestebuch', 'impressum' => 'seiten'];
    return $M[$was] ?? 'admin-nur';
}
/** Anmeldung eines weiteren Benutzers prüfen → Rolle oder null */
function ws_weitere_login($b, $p)
{
    $z = ws_zugang(); $u = (array)(($z['weitere'] ?? [])[$b] ?? []);
    return !empty($u['hash']) && password_verify($p, (string)$u['hash']) && isset(ws_rollen()[(string)($u['rolle'] ?? '')]) ? (string)$u['rolle'] : null;
}
function ws_benutzer_admin_html()
{
    if (ws_rolle() !== 'admin') return '';
    $z = ws_zugang(); $W = (array)($z['weitere'] ?? []); $R = ws_rollen(); $ro = []; foreach ($R as $k => $r) $ro[$k] = $r['name'];
    $h = '<section class="a-karte"><h2>👥 ' . ws_s('Weitere Benutzer', 'Further users', 'Autres utilisateurs') . '</h2><p>' . ws_s('Geben Sie Helfern einen eigenen Zugang – zum Beispiel jemandem, der nur News schreibt. Jeder sieht nur die Bereiche seiner Rolle. Passwort, Sicherung, Design und Updates bleiben bei Ihnen.', 'Give helpers their own login – for example someone who only writes news. Each person only sees the areas of their role. Password, backup, design and updates stay with you.', 'Donnez un accès propre à vos aides – par exemple à quelqu\'un qui n\'écrit que des actualités. Chacun ne voit que les domaines de son rôle. Mot de passe, sauvegarde, design et mises à jour restent chez vous.') . '</p>';
    if ($W) { $h .= '<div class="a-tabelle-rahmen"><table class="a-tabelle"><tbody>';
        foreach ($W as $name => $u) $h .= '<tr><td><b>' . ws_h($name) . '</b></td><td>' . ws_h($R[$u['rolle'] ?? '']['name'] ?? '?') . '</td><td class="a-klein">' . (!empty($u['erstellt']) ? ws_h(ws_datum((int)$u['erstellt'], false)) : '') . '</td><td>'
            . ws_formular_anfang('benutzer') . '<input type="hidden" name="tun" value="weg"><input type="hidden" name="name" value="' . ws_h($name) . '"><button class="a-knopf2 a-gefahr" data-bestaetigen>🗑</button></form></td></tr>';
        $h .= '</tbody></table></div>'; }
    return $h . ws_formular_anfang('benutzer') . '<input type="hidden" name="tun" value="neu"><div class="a-zwei">' . ws_f_text('name', ws_t('Benutzername'), '', 'maxlength="40" autocomplete="off"')
        . ws_f_text('passwort', ws_s('Passwort (mindestens 10 Zeichen)', 'Password (at least 10 characters)', 'Mot de passe (au moins 10 caractères)'), '', 'type="password" autocomplete="new-password" minlength="10"')
        . ws_f_wahl('rolle', ws_s('Rolle', 'Role', 'Rôle'), $ro, 'news') . '</div>' . ws_speichern_knopf(ws_s('Benutzer anlegen', 'Create user', 'Créer l\'utilisateur')) . '</form></section>';
}
function ws_speichern_benutzer()
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    if (ws_rolle() !== 'admin') return [false, ws_t('Unbekannte Aktion.')];
    $z = ws_zugang(); $tun = (string)($_POST['tun'] ?? ''); $name = trim((string)($_POST['name'] ?? ''));
    if ($tun === 'neu') {
        if (!preg_match('/^[A-Za-z0-9._@-]{3,40}$/', $name)) return [false, ws_t('Benutzername: 3 bis 40 Zeichen, nur Buchstaben, Zahlen und . _ @ -')];
        if ($name === ($z['benutzer'] ?? '') || isset($z['weitere'][$name])) return [false, ws_s('Diesen Benutzernamen gibt es schon.', 'This user name already exists.', 'Ce nom d\'utilisateur existe déjà.')];
        $p = (string)($_POST['passwort'] ?? ''); if (mb_strlen($p) < 10) return [false, ws_s('Das Passwort braucht mindestens 10 Zeichen.', 'The password needs at least 10 characters.', 'Le mot de passe doit avoir au moins 10 caractères.')];
        $r = (string)($_POST['rolle'] ?? ''); if (!isset(ws_rollen()[$r])) return [false, ws_t('Unbekannte Aktion.')];
        if (count((array)($z['weitere'] ?? [])) >= 20) return [false, ws_s('Höchstens 20 weitere Benutzer.', 'At most 20 further users.', 'Au maximum 20 utilisateurs.')];
        $z['weitere'][$name] = ['hash' => password_hash($p, PASSWORD_DEFAULT), 'rolle' => $r, 'erstellt' => time()];
    } elseif ($tun === 'weg') unset($z['weitere'][$name]);
    else return [false, ws_t('Unbekannte Aktion.')];
    return ws_json_schreiben(WS_DATEN . '/zugang.json', $z) ? ws_ok() : ws_nichtok();
}

/* ---------------------------------------------------------------- Einrichtungs-Assistent */
function ws_assistent_html()
{
    $E = ws_e(); $std = ws_standard('einstellungen');
    $fertig = ws_tx($E['station']['titel']) !== ws_tx($std['station']['titel']) && (string)$E['station']['ort'] !== 'Musterdorf';
    if ($fertig && empty($_GET['willkommen']) && empty($_GET['assistent'])) return '';
    $DS = ws_designs(); $d = ''; foreach ($DS as $k => $x) { if (!is_file(WS_PAKET . "/designs/$k/layout.php")) continue; $F = $x['farben'];
        $d .= '<label class="a-ass-design"><input type="radio" name="design" value="' . $k . '"' . ((string)$E['design']['name'] === $k ? ' checked' : '') . '><span style="--g:' . ws_h($F['grund']) . ';--k:' . ws_h($F['kopf']) . ';--a:' . ws_h($F['akzent']) . '"><i></i><i></i><i></i></span>' . ws_h(ws_tx($x['name'])) . '</label>'; }
    $L = ['CH' => 'Schweiz / Suisse', 'DE' => 'Deutschland', 'AT' => 'Österreich', 'LI' => 'Liechtenstein', 'FR' => 'France', 'IT' => 'Italia', 'LU' => 'Luxembourg', 'BE' => 'Belgique / België', 'NL' => 'Nederland', 'GB' => 'United Kingdom', 'NO' => 'Norge', '' => '…'];
    return ws_formular_anfang('assistent') . '<section class="a-karte a-assistent"><h2>🧭 ' . ws_s('In drei Schritten zur eigenen Wetterseite', 'Your own weather site in three steps', 'Votre site météo en trois étapes') . '</h2>'
        . '<ol class="a-ass-schritte"><li><b>' . ws_s('Name und Ort', 'Name and place', 'Nom et lieu') . '</b><div class="a-zwei">' . ws_f_ml('titel', ws_s('Name der Wetterstation', 'Name of the weather station', 'Nom de la station'), $fertig ? (array)$E['station']['titel'] : ['de' => '', 'en' => '', 'fr' => ''])
        . ws_f_text('ort', ws_s('Ort', 'Place', 'Lieu'), (string)$E['station']['ort'] === 'Musterdorf' ? '' : (string)$E['station']['ort'], 'maxlength="80" required')
        . ws_f_wahl('land', ws_s('Land', 'Country', 'Pays'), $L, (string)$E['station']['land']) . '</div></li>'
        . '<li><b>' . ws_s('Design wählen', 'Choose a design', 'Choisir un design') . '</b><div class="a-ass-designs">' . $d . '</div></li>'
        . '<li><b>' . ws_s('Station verbinden', 'Connect the station', 'Relier la station') . '</b><p class="a-klein">' . ws_s('Nach dem Speichern geht es direkt zu «Station & Software»: Dort wählen Sie Ihre Wetterstation, setzen den Standort auf der Karte und folgen der Anleitung für Ihren Datenweg.', 'After saving you go straight to «Station & software»: choose your weather station, set the location on the map and follow the guide for your data path.', 'Après l\'enregistrement, vous arrivez directement à « Station et logiciel » : choisissez votre station, placez l\'emplacement sur la carte et suivez le guide.') . '</p></li></ol>'
        . ws_speichern_knopf(ws_s('Speichern und weiter', 'Save and continue', 'Enregistrer et continuer') . ' →') . '</section></form>';
}
function ws_speichern_assistent()
{
    $T = ws_post_ml('titel'); $ort = trim(mb_substr(strip_tags((string)($_POST['ort'] ?? '')), 0, 80)); $land = strtoupper(preg_replace('/[^A-Za-z]/', '', (string)($_POST['land'] ?? '')));
    if (ws_tx($T) === '' || $ort === '') return [false, ws_s('Bitte Name und Ort eintragen.', 'Please enter name and place.', 'Veuillez saisir le nom et le lieu.')];
    $DS = ws_designs(); $d = (string)($_POST['design'] ?? '');
    $ok = ws_einstellungen_setzen(function ($E) use ($T, $ort, $land, $DS, $d) { $E['station']['titel'] = $T; $E['station']['ort'] = $ort; if (strlen($land) === 2) $E['station']['land'] = $land;
        if (isset($DS[$d]) && is_file(WS_PAKET . "/designs/$d/layout.php")) { if ((string)$E['design']['name'] !== $d) $E['design']['farben'] = []; $E['design']['name'] = $d; }
        if (($E['station']['lat'] ?? null) == 47.0 && ($E['station']['lon'] ?? null) == 8.0) { $E['station']['lat'] = null; $E['station']['lon'] = null; }
        return $E; });
    if ($ok) { header('Location: admin.php?bereich=station&nach_assistent=1'); exit; }
    return ws_nichtok();
}

/* ---------------------------------------------------------------- Live-Vorschau */
function ws_vorschau_html($seite = 'start')
{
    return '<section class="a-karte a-vorschau"><div class="a-vorschau-kopf"><h2>👁 ' . ws_s('Vorschau', 'Preview', 'Aperçu') . '</h2><div class="a-vorschau-geraete" role="group">'
        . '<button type="button" class="a-knopf2" data-breite="390">📱 ' . ws_s('Handy', 'Phone', 'Mobile') . '</button><button type="button" class="a-knopf2" data-breite="820">' . ws_s('Tablet', 'Tablet', 'Tablette') . '</button><button type="button" class="a-knopf2" data-breite="100%" aria-pressed="true">🖥 ' . ws_s('Computer', 'Computer', 'Ordinateur') . '</button>'
        . '<button type="button" class="a-knopf2" data-neu>↻</button></div></div><div class="a-vorschau-rahmen"><iframe src="index.php?seite=' . ws_h(rawurlencode($seite)) . '&amp;vorschau=1" title="' . ws_h(ws_s('Vorschau der Webseite', 'Website preview', 'Aperçu du site')) . '" loading="lazy"></iframe></div>'
        . '<p class="a-klein">' . ws_s('Nach dem Speichern zeigt die Vorschau den neuen Stand.', 'After saving, the preview shows the new state.', 'Après l\'enregistrement, l\'aperçu montre le nouvel état.') . '</p></section>'
        . '<script>(function(){var v=document.querySelector(".a-vorschau");if(!v)return;var f=v.querySelector("iframe");v.addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;if(b.hasAttribute("data-neu")){f.src=f.src;return;}'
        . 'v.querySelectorAll("[data-breite]").forEach(function(x){x.setAttribute("aria-pressed",x===b?"true":"false");});var w=b.getAttribute("data-breite");f.style.width=w.indexOf("%")>0?w:w+"px";});})();</script>';
}

/* ---------------------------------------------------------------- Bilder drehen und zuschneiden */
function ws_bild_werkzeug_html($datei)
{
    if (WS_DEMO || !function_exists('imagecreatefromstring') || preg_match('/\.gif$/i', $datei)) return '';
    $orig = is_file(WS_DATEN . '/bilder-original/' . $datei);
    return '<span class="a-bild-werkzeug"><button class="a-knopf2" name="bild_tun" value="links|' . ws_h($datei) . '" title="' . ws_h(ws_s('nach links drehen', 'rotate left', 'pivoter à gauche')) . '">↺</button>'
        . '<button class="a-knopf2" name="bild_tun" value="rechts|' . ws_h($datei) . '" title="' . ws_h(ws_s('nach rechts drehen', 'rotate right', 'pivoter à droite')) . '">↻</button>'
        . '<button class="a-knopf2" name="bild_tun" value="16x9|' . ws_h($datei) . '" title="' . ws_h(ws_s('auf 16:9 zuschneiden (Mitte)', 'crop to 16:9 (centre)', 'recadrer en 16:9 (centre)')) . '">16:9</button>'
        . '<button class="a-knopf2" name="bild_tun" value="4x3|' . ws_h($datei) . '">4:3</button><button class="a-knopf2" name="bild_tun" value="1x1|' . ws_h($datei) . '">1:1</button>'
        . ($orig ? '<button class="a-knopf2" name="bild_tun" value="original|' . ws_h($datei) . '" title="' . ws_h(ws_s('Original wiederherstellen', 'restore original', 'restaurer l\'original')) . '">⟲ ' . ws_s('Original', 'Original', 'Original') . '</button>' : '') . '</span>';
}
function ws_bild_bearbeiten($tun, $datei)
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    $datei = basename($datei); $f = WS_BILDER . '/' . $datei; if (!preg_match('/^[A-Za-z0-9._-]+\.(jpe?g|png|webp)$/i', $datei) || !is_file($f)) return [false, ws_t('Unbekannte Aktion.')];
    $od = WS_DATEN . '/bilder-original'; if (!is_dir($od)) @mkdir($od, 0775, true);
    if ($tun === 'original') { return is_file("$od/$datei") && @copy("$od/$datei", $f) ? ws_ok(ws_s('Original wiederhergestellt.', 'Original restored.', 'Original restauré.')) : ws_nichtok(); }
    if (!is_file("$od/$datei")) @copy($f, "$od/$datei");   // Original einmal aufheben
    $img = @imagecreatefromstring((string)file_get_contents($f)); if (!$img) return [false, ws_s('Das Bild lässt sich nicht öffnen.', 'The picture cannot be opened.', 'L\'image ne peut pas être ouverte.')];
    $w = imagesx($img); $h = imagesy($img);
    if ($tun === 'links' || $tun === 'rechts') { $neu = imagerotate($img, $tun === 'links' ? 90 : -90, 0); }
    elseif (preg_match('/^(\d+)x(\d+)$/', $tun, $m)) {
        $r = (int)$m[1] / (int)$m[2]; if ($w / $h > $r) { $nw = (int)round($h * $r); $nh = $h; $x = (int)(($w - $nw) / 2); $y = 0; } else { $nw = $w; $nh = (int)round($w / $r); $x = 0; $y = (int)(($h - $nh) / 2); }
        $neu = imagecreatetruecolor($nw, $nh); imagealphablending($neu, false); imagesavealpha($neu, true); imagecopy($neu, $img, 0, 0, $x, $y, $nw, $nh);
    } else return [false, ws_t('Unbekannte Aktion.')];
    $e = strtolower(pathinfo($datei, PATHINFO_EXTENSION));
    $ok = $e === 'png' ? imagepng($neu, $f, 8) : ($e === 'webp' && function_exists('imagewebp') ? imagewebp($neu, $f, 85) : imagejpeg($neu, $f, 88));
    imagedestroy($img); imagedestroy($neu); clearstatcache();
    return $ok ? ws_ok(ws_s('Bild bearbeitet (das Original ist aufgehoben).', 'Picture edited (the original is kept).', 'Image modifiée (l\'original est conservé).')) : ws_nichtok();
}

/* ---------------------------------------------------------------- Seitenvorlagen */
function ws_seitenvorlagen()
{
    $T = function ($de, $en, $fr) { return ['de' => $de, 'en' => $en, 'fr' => $fr]; };
    return [
        'leer' => [ws_s('Leere Seite mit Text', 'Empty page with text', 'Page vide avec texte'), [['typ' => 'text', 'inhalt' => $T('<p>Ihr Text …</p>', '<p>Your text …</p>', '<p>Votre texte …</p>')]]],
        'wetter' => [ws_s('Wetter jetzt (Bericht, Instrumente, Werte, Diagramm)', 'Weather now (report, instruments, values, chart)', 'Météo actuelle (bulletin, instruments, valeurs, graphique)'), [['typ' => 'bericht'], ['typ' => 'instrumente', 'anzeige' => 'temp,feuchte,druck,wind,richtung,regen'], ['typ' => 'werte', 'stil' => 'tabelle'], ['typ' => 'diagramm', 'art' => 'temperatur', 'stunden' => 48]]],
        'vorhersage' => [ws_s('Vorhersage und Warnungen', 'Forecast and warnings', 'Prévisions et alertes'), [['typ' => 'warnungen'], ['typ' => 'prognose', 'tage' => 7], ['typ' => 'gefuehlt'], ['typ' => 'astro']]],
        'klima' => [ws_s('Klima (Vergleiche, Kalender, Kennzahlen)', 'Climate (comparisons, calendar, key figures)', 'Climat (comparaisons, calendrier, chiffres clés)'), ws_seiten_neu_13()[0]['bloecke']],
        'archiv' => [ws_s('Archiv und Monatsbericht', 'Archive and monthly report', 'Archives et rapport mensuel'), ws_seiten_neu_13()[1]['bloecke']],
        'webcam' => [ws_s('Webcam mit Zeitraffer', 'Webcam with time-lapse', 'Webcam avec accéléré'), [['typ' => 'webcam', 'url' => '', 'sekunden' => 60], ['typ' => 'zeitraffer']]],
        'galerie' => [ws_s('Bildergalerie', 'Picture gallery', 'Galerie d\'images'), [['typ' => 'galerie']]],
        'ueber' => [ws_s('Über die Station (Info, Text, Karte)', 'About the station (info, text, map)', 'À propos de la station (infos, texte, carte)'), [['typ' => 'stationsinfo'], ['typ' => 'text', 'inhalt' => $T('<p>Erzählen Sie hier von Ihrer Station …</p>', '<p>Tell about your station here …</p>', '<p>Parlez ici de votre station …</p>')], ['typ' => 'landkarte']]],
        'stationen' => [ws_s('Alle Stationen (bei mehreren Stationen)', 'All stations (with several stations)', 'Toutes les stations (avec plusieurs stations)'), [['typ' => 'stationen']]],
    ];
}
function ws_seitenvorlage_wahl_html()
{
    $o = []; foreach (ws_seitenvorlagen() as $k => $v) $o[$k] = $v[0];
    return ws_f_wahl('vorlage', ws_s('Vorlage', 'Template', 'Modèle'), $o, 'leer', ws_s('Die Seite startet mit passenden Blöcken – alles lässt sich danach ändern.', 'The page starts with suitable blocks – everything can be changed afterwards.', 'La page démarre avec des blocs adaptés – tout peut être modifié ensuite.'));
}
