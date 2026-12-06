<?php
/**
 * WWV · kern/extras.php – Gästebuch (mit Freigabe), Suche, Hell/Dunkel-Schalter für Besucher, RSS, Widget, Kiosk
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 *  - Gästebuch: Block «gaestebuch»; neue Einträge erscheinen erst nach der Freigabe im Admin (Bereich «Gästebuch»).
 *    Schutz ohne Cookies und ohne fremde Dienste: Rechenaufgabe, verstecktes Feld, Mindestzeit, höchstens 3 Einträge pro Stunde je Adresse.
 *    Gespeichert in daten/gaestebuch.json (Name, Ort, Text, Zeit – keine IP-Adresse).
 *  - Suche: Block «suche» – durchsucht Seiten und News
 *  - rss.php: News und aktuelles Wetter als RSS · widget.php: kleines Wetter-Fenster zum Einbinden · kiosk.php: Vollbild-Anzeige
 */

/* ---------------------------------------------------------------- Gästebuch */
function ws_gb_datei() { return WS_DATEN . '/gaestebuch.json'; }
function ws_gb() { if (WS_DEMO) return ws_demo_gb(); $J = ws_json_lesen(ws_gb_datei(), []); return (array)($J['eintraege'] ?? []); }
function ws_demo_gb() { return [['id' => 'd1', 'name' => 'Anna', 'ort' => 'Frauenfeld', 'text' => ws_s('Tolle Seite! Ich schaue jeden Morgen vor dem Velofahren hier vorbei.', 'Great site! I check it every morning before cycling.', 'Super site ! Je le consulte chaque matin avant de faire du vélo.'), 'zeit' => strtotime('-2 days 07:12'), 'ok' => 1],
    ['id' => 'd2', 'name' => 'Peter', 'ort' => 'Kreuzlingen', 'text' => ws_s('Danke für die genauen Regenwerte – sehr praktisch für den Garten.', 'Thanks for the accurate rain values – very handy for the garden.', 'Merci pour les valeurs de pluie précises – très pratique pour le jardin.'), 'zeit' => strtotime('-9 days 18:40'), 'ok' => 1]]; }
function ws_gb_speichern(array $L) { return ws_json_schreiben(ws_gb_datei(), ['eintraege' => array_values($L)]); }
function ws_gb_aufgabe() { $a = random_int(2, 9); $b = random_int(1, 9); $t = time(); return [$a, $b, $t, hash_hmac('sha256', "$a+$b|$t", ws_gb_geheim())]; }
function ws_gb_geheim() { if (!is_dir(WS_DATEN . '/cache')) @mkdir(WS_DATEN . '/cache', 0775, true); $f = WS_DATEN . '/cache/gb-geheim.txt'; $g = is_file($f) ? (string)file_get_contents($f) : ''; if (strlen($g) < 32) { $g = bin2hex(random_bytes(24)); @file_put_contents($f, $g); } return $g; }

function ws_block_gaestebuch($b, $D)
{
    $meld = ''; $alt = [];
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['ws_gb'])) { [$ok, $meld] = ws_gb_eintragen(); if (!$ok) $alt = $_POST; }
    [$a, $c, $t, $sig] = ws_gb_aufgabe(); $L = array_values(array_filter(ws_gb(), function ($x) { return !empty($x['ok']); })); usort($L, function ($x, $y) { return $y['zeit'] - $x['zeit']; });
    $h = $meld !== '' ? '<p class="ws-gb-meldung" role="status">' . ws_h($meld) . '</p>' : '';
    $h .= '<details class="ws-gb-form"' . ($alt ? ' open' : '') . '><summary class="ws-knopf">✍️ ' . ws_s('Ins Gästebuch schreiben', 'Write in the guestbook', 'Écrire dans le livre d\'or') . '</summary><form method="post" action="' . ws_h(ws_link((string)($_GET['seite'] ?? 'start'))) . '#gaestebuch">'
        . '<input type="hidden" name="ws_gb" value="1"><input type="hidden" name="gb_t" value="' . $t . '"><input type="hidden" name="gb_s" value="' . ws_h($sig) . '"><input type="hidden" name="gb_a" value="' . $a . '"><input type="hidden" name="gb_b" value="' . $c . '">'
        . '<p class="ws-gb-falle" aria-hidden="true"><label>Website <input name="gb_web" tabindex="-1" autocomplete="off"></label></p>'
        . '<p><label for="gb-name">' . ws_s('Name', 'Name', 'Nom') . '</label><input id="gb-name" name="gb_name" required maxlength="60" value="' . ws_h($alt['gb_name'] ?? '') . '"></p>'
        . '<p><label for="gb-ort">' . ws_s('Ort (freiwillig)', 'Place (optional)', 'Lieu (facultatif)') . '</label><input id="gb-ort" name="gb_ort" maxlength="60" value="' . ws_h($alt['gb_ort'] ?? '') . '"></p>'
        . '<p><label for="gb-text">' . ws_s('Ihr Eintrag', 'Your entry', 'Votre message') . '</label><textarea id="gb-text" name="gb_text" required rows="5" maxlength="2000">' . ws_h($alt['gb_text'] ?? '') . '</textarea></p>'
        . '<p><label for="gb-r">' . sprintf(ws_s('Wie viel ist %s + %s?', 'What is %s + %s?', 'Combien font %s + %s ?'), $a, $c) . '</label><input id="gb-r" name="gb_r" required inputmode="numeric" maxlength="3" autocomplete="off"></p>'
        . '<p class="ws-klein">' . ws_s('Ihr Eintrag erscheint nach der Freigabe. Gespeichert werden nur Name, Ort, Text und Zeit.', 'Your entry appears after approval. Only name, place, text and time are stored.', 'Votre message apparaît après validation. Seuls le nom, le lieu, le texte et l\'heure sont enregistrés.') . '</p>'
        . '<button class="ws-knopf">' . ws_s('Absenden', 'Send', 'Envoyer') . '</button></form></details>';
    if (!$L) return $h . '<p class="ws-leer">' . ws_s('Noch keine Einträge – schreiben Sie den ersten!', 'No entries yet – write the first one!', 'Pas encore de messages – écrivez le premier !') . '</p>';
    $h .= '<div class="ws-gb-liste" id="gaestebuch">';
    foreach (array_slice($L, 0, max(5, (int)ws_bw($b, 'anzahl'))) as $x) $h .= '<article class="ws-gb-eintrag"><header><b>' . ws_h($x['name']) . '</b>' . ($x['ort'] !== '' ? ' <span>· ' . ws_h($x['ort']) . '</span>' : '') . '<time>' . ws_h(ws_datum((int)$x['zeit'], false)) . '</time></header><p>' . nl2br(ws_h($x['text'])) . '</p>'
        . (!empty($x['antwort']) ? '<p class="ws-gb-antwort"><b>' . ws_s('Antwort', 'Reply', 'Réponse') . ':</b> ' . nl2br(ws_h($x['antwort'])) . '</p>' : '') . '</article>';
    return $h . '</div>';
}
function ws_gb_eintragen()
{
    if (WS_DEMO) return [false, ws_s('In der Demo werden keine Einträge gespeichert.', 'Entries are not saved in the demo.', 'Les messages ne sont pas enregistrés dans la démo.')];
    $P = $_POST; $t = (int)($P['gb_t'] ?? 0); $a = (int)($P['gb_a'] ?? 0); $b = (int)($P['gb_b'] ?? 0);
    if (!hash_equals(hash_hmac('sha256', "$a+$b|$t", ws_gb_geheim()), (string)($P['gb_s'] ?? '')) || time() - $t > 7200) return [false, ws_s('Das Formular ist abgelaufen. Bitte noch einmal.', 'The form has expired. Please try again.', 'Le formulaire a expiré. Veuillez réessayer.')];
    if ((string)($P['gb_web'] ?? '') !== '' || time() - $t < 4) return [true, ws_s('Danke! Ihr Eintrag erscheint nach der Freigabe.', 'Thank you! Your entry appears after approval.', 'Merci ! Votre message apparaîtra après validation.')];   // Robot: still ignorieren
    if ((int)($P['gb_r'] ?? -1) !== $a + $b) return [false, ws_s('Die Rechenaufgabe stimmt nicht.', 'The sum is wrong.', 'Le calcul est faux.')];
    $name = trim(mb_substr(strip_tags((string)($P['gb_name'] ?? '')), 0, 60)); $text = trim(mb_substr(strip_tags((string)($P['gb_text'] ?? '')), 0, 2000)); $ort = trim(mb_substr(strip_tags((string)($P['gb_ort'] ?? '')), 0, 60));
    if ($name === '' || mb_strlen($text) < 3) return [false, ws_s('Bitte Name und Text ausfüllen.', 'Please fill in name and text.', 'Veuillez indiquer le nom et le texte.')];
    if (preg_match_all('#https?://#i', $text) > 2) return [false, ws_s('Bitte höchstens zwei Links.', 'At most two links, please.', 'Deux liens au maximum, s.v.p.')];
    $sp = WS_DATEN . '/cache/gb-' . substr(hash('sha256', date('YmdH') . ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16) . '.txt'; $n = (int)@file_get_contents($sp);
    if ($n >= 3) return [false, ws_s('Bitte später noch einmal.', 'Please try again later.', 'Veuillez réessayer plus tard.')]; @file_put_contents($sp, (string)($n + 1));
    $L = ws_gb(); $L[] = ['id' => bin2hex(random_bytes(6)), 'name' => $name, 'ort' => $ort, 'text' => $text, 'zeit' => time(), 'ok' => 0];
    if (count($L) > 2000) $L = array_slice($L, -2000);
    if (!ws_gb_speichern($L)) return [false, ws_t('Konnte nicht speichern. Ist der Ordner «daten» beschreibbar?')];
    $mail = trim((string)ws_e('kontakt.email'));
    if (filter_var($mail, FILTER_VALIDATE_EMAIL)) { $host = preg_replace('/[^a-z0-9.-]/', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? 'localhost')));
        @mail($mail, '=?UTF-8?B?' . base64_encode('📖 ' . ws_s('Neuer Gästebuch-Eintrag', 'New guestbook entry', 'Nouveau message au livre d\'or')) . '?=', "$name" . ($ort !== '' ? " ($ort)" : '') . ":\n\n$text\n\n" . ws_s('Freigeben im Admin unter «Gästebuch».', 'Approve in the admin under «Guestbook».', 'Valider dans l\'admin sous « Livre d\'or ».'), "From: WWV <noreply@$host>\r\nContent-Type: text/plain; charset=utf-8"); }
    return [true, ws_s('Danke! Ihr Eintrag erscheint nach der Freigabe.', 'Thank you! Your entry appears after approval.', 'Merci ! Votre message apparaîtra après validation.')];
}
function ws_bereich_gaestebuch()
{
    $L = ws_gb(); usort($L, function ($x, $y) { return (int)($x['ok'] ?? 0) - (int)($y['ok'] ?? 0) ?: $y['zeit'] - $x['zeit']; }); $neu = count(array_filter($L, function ($x) { return empty($x['ok']); }));
    echo '<section class="a-karte"><h2>📖 ' . ws_s('Gästebuch', 'Guestbook', 'Livre d\'or') . '</h2><p>' . sprintf(ws_s('%s Einträge, davon %s neu zum Prüfen. Fügen Sie den Block «Gästebuch» auf einer Seite ein, damit Besucher schreiben können.', '%s entries, %s new to check. Add the «Guestbook» block to a page so visitors can write.', '%s messages, dont %s nouveaux à vérifier. Ajoutez le bloc « Livre d\'or » à une page pour que les visiteurs puissent écrire.'), count($L), $neu) . '</p>';
    foreach ($L as $x) echo '<article class="a-gb' . (empty($x['ok']) ? ' a-gb-neu' : '') . '"><header><b>' . ws_h($x['name']) . '</b> ' . ws_h($x['ort']) . ' · <span class="a-klein">' . ws_h(ws_datum((int)$x['zeit'])) . '</span>' . (empty($x['ok']) ? ' <span class="a-warn">' . ws_s('neu', 'new', 'nouveau') . '</span>' : '') . '</header><p>' . nl2br(ws_h($x['text'])) . '</p>'
        . ws_formular_anfang('gaestebuch') . '<input type="hidden" name="id" value="' . ws_h($x['id']) . '"><label class="a-feld"><span>' . ws_s('Antwort (freiwillig)', 'Reply (optional)', 'Réponse (facultative)') . '</span><textarea name="antwort" rows="2">' . ws_h($x['antwort'] ?? '') . '</textarea></label><p class="a-knoepfe">'
        . (empty($x['ok']) ? '<button class="a-knopf" name="tun" value="frei">✅ ' . ws_s('Freigeben', 'Approve', 'Valider') . '</button>' : '<button class="a-knopf2" name="tun" value="frei">💾 ' . ws_s('Antwort speichern', 'Save reply', 'Enregistrer la réponse') . '</button><button class="a-knopf2" name="tun" value="verstecken">🙈 ' . ws_s('Verstecken', 'Hide', 'Masquer') . '</button>')
        . '<button class="a-knopf2 a-gefahr" name="tun" value="weg" data-bestaetigen>🗑 ' . ws_t('Löschen') . '</button></p></form></article>';
    if (!$L) echo '<p class="a-klein">' . ws_s('Noch keine Einträge.', 'No entries yet.', 'Pas encore de messages.') . '</p>';
    echo '</section>';
}
function ws_speichern_gaestebuch()
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    $L = ws_gb(); $id = (string)($_POST['id'] ?? ''); $tun = (string)($_POST['tun'] ?? '');
    foreach ($L as $i => $x) if (($x['id'] ?? '') === $id) {
        if ($tun === 'weg') unset($L[$i]);
        else { $L[$i]['ok'] = $tun === 'frei' ? 1 : 0; $L[$i]['antwort'] = trim(mb_substr(strip_tags((string)($_POST['antwort'] ?? '')), 0, 2000)); }
    }
    return ws_gb_speichern($L) ? ws_ok() : ws_nichtok();
}
function ws_gb_neu_anzahl() { return count(array_filter(ws_gb(), function ($x) { return empty($x['ok']); })); }

/* ---------------------------------------------------------------- Suche */
function ws_block_suche($b, $D)
{
    $q = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 80)); $seite = preg_replace('/[^a-z0-9-]/', '', (string)($_GET['seite'] ?? 'start')) ?: 'start';
    $h = '<form class="ws-suche" method="get" action="index.php" role="search">' . ($seite !== 'start' ? '<input type="hidden" name="seite" value="' . ws_h($seite) . '">' : '') . (ws_station() !== '' ? '<input type="hidden" name="station" value="' . ws_h(ws_station()) . '">' : '')
        . '<input type="search" name="q" value="' . ws_h($q) . '" placeholder="' . ws_h(ws_s('Suchen …', 'Search …', 'Rechercher …')) . '" aria-label="' . ws_h(ws_s('Suchen', 'Search', 'Rechercher')) . '"><button class="ws-knopf">🔎</button></form>';
    if (mb_strlen($q) < 2) return $h;
    $T = []; $norm = function ($s) { return mb_strtolower(html_entity_decode(strip_tags((string)$s), ENT_QUOTES, 'UTF-8')); }; $ql = mb_strtolower($q);
    foreach (ws_seiten() as $s) { if (!empty($s['versteckt']) || !empty($s['url'])) continue; $txt = ws_tx($s['titel']); foreach ((array)($s['bloecke'] ?? []) as $bl) { if (isset($bl['inhalt'])) $txt .= ' ' . ws_tx($bl['inhalt']); if (isset($bl['titel'])) $txt .= ' ' . ws_tx($bl['titel']); }
        $n = $norm($txt); if (($p = mb_strpos($n, $ql)) !== false) $T[] = [ws_tx($s['titel']), ws_link($s['id']), mb_substr($n, max(0, $p - 60), 160)]; }
    foreach ((array)(ws_doc('news')['beitraege'] ?? []) as $x) { if (!empty($x['entwurf']) || (int)$x['zeit'] > time()) continue; $n = $norm(ws_tx($x['titel']) . ' ' . ws_tx($x['text']));
        if (($p = mb_strpos($n, $ql)) !== false) $T[] = ['📰 ' . ws_tx($x['titel']), ws_link('news', ['beitrag' => $x['id']]), mb_substr($n, max(0, $p - 60), 160)]; }
    if (!$T) return $h . '<p class="ws-leer">' . sprintf(ws_s('Nichts gefunden für «%s».', 'Nothing found for «%s».', 'Rien trouvé pour « %s ».'), ws_h($q)) . '</p>';
    $h .= '<ul class="ws-suchergebnis">'; foreach (array_slice($T, 0, 30) as [$t, $l, $ausz]) $h .= '<li><a href="' . ws_h($l) . '">' . ws_h($t) . '</a><small>… ' . ws_h($ausz) . ' …</small></li>';
    return $h . '</ul>';
}

/* ---------------------------------------------------------------- Hell/Dunkel-Schalter, RSS-Link, Widget-Code */
function ws_modus_knopf_html()
{
    if (!ws_darst_wert('modus_knopf')) return '';
    return '<button type="button" class="ws-modus-knopf" data-ws-modus aria-label="' . ws_h(ws_s('Hell oder dunkel', 'Light or dark', 'Clair ou sombre')) . '" title="' . ws_h(ws_s('Hell / dunkel / automatisch', 'Light / dark / automatic', 'Clair / sombre / automatique')) . '">🌓</button>';
}
function ws_darst_wert($k) { $D = (array)ws_e('darstellung'); return $D[$k] ?? ['modus_knopf' => 1, 'rss' => 1][$k] ?? null; }
/** früh im <head>: gespeicherte Wahl anwenden, ohne Flackern (localStorage, kein Cookie) */
function ws_modus_kopf_js() { return ws_darst_wert('modus_knopf') ? '<script>try{var m=localStorage.getItem("wwv-modus");if(m==="hell"||m==="dunkel"){var c=document.documentElement.className.replace(/ws-modus-\\w+/,"ws-modus-"+m);document.documentElement.className=c;}}catch(e){}</script>' : ''; }
/** früh im <head>: gemerkte Einheiten-Wahl (metrisch/imperial) übernehmen – nur wenn die Adresse noch keine Wahl enthält */
function ws_einheiten_kopf_js()
{
    if (!ws_e('einheiten_besucher') || isset($_GET['einheiten']) || !function_exists('ws_einheiten_standard_system')) return '';
    return '<script>try{var u=localStorage.getItem("wwv-einheiten");if((u==="m"||u==="i")&&u!=="' . ws_einheiten_standard_system() . '"){var q=new URLSearchParams(location.search);q.set("einheiten",u);location.replace(location.pathname+"?"+q.toString()+location.hash);}}catch(e){}</script>';
}
function ws_widget_code()
{
    $b = function_exists('ws_karte_basis') && ws_karte_basis() !== '' ? ws_karte_basis() : '';
    return '<iframe src="' . $b . 'widget.php" width="300" height="190" style="border:0;border-radius:12px;overflow:hidden" title="' . ws_h(ws_titel()) . '" loading="lazy"></iframe>';
}
