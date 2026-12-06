<?php
/**
 * WWV · kern/admin_import.php – Admin-Bereiche «Alte Daten übernehmen» und «Aktualisieren»
 * © 2026 Manuel Marmillod · https://marmillod.email
 */

/* =========================================================== Alte Daten übernehmen */
function ws_bereich_import()
{
    $max = ini_get('upload_max_filesize');
    echo '<section class="a-karte"><h2>' . ws_t('Alte Messwerte übernehmen – so geht es') . '</h2><p>' . ws_t('Ihre bisherigen Messwerte aus WsWin, Cumulus oder einer anderen Wettersoftware kommen in die Statistik, die Rekorde, die Monats- und Jahreswerte und – auf Wunsch – in die Kurven. Das dauert je nach Datenmenge einige Minuten. Ihre eigenen, schon aufgezeichneten Tage bleiben unangetastet, und alles lässt sich rückgängig machen.') . '</p>'
        . '<div class="a-reiter" role="tablist">';
    foreach (['wswin' => 'WsWin', 'cumulus' => 'Cumulus / CumulusMX', 'andere' => ws_t('Andere Programme')] as $k => $n) echo '<button type="button" role="tab" data-reiter="imp-' . $k . '"' . ($k === 'wswin' ? ' aria-selected="true"' : '') . '>' . ws_h($n) . '</button>';
    echo '</div>';
    echo '<div class="a-reiterteil" id="imp-wswin">'
        . '<h3>' . ws_t('Weg 1 (empfohlen): alle Monatsdateien') . '</h3><ol class="a-schritte">'
        . '<li>' . ws_t('WsWin öffnen, Menü <b>Datei → Exportieren …</b> wählen.') . '</li>'
        . '<li>' . ws_t('<b>«Alle Monatsdateien exportieren»</b> anklicken. WsWin schreibt für jeden Monat eine Datei, z. B. <code>EXP202401.csv</code>, in den Unterordner <b>«Export»</b> des WsWin-Programmordners (z. B. <code>C:\\WsWin\\Export</code>). Schon exportierte Monate werden übersprungen, nur der laufende Monat wird neu geschrieben.') . '</li>'
        . '<li>' . ws_t('Die Dateien unten hochladen – Sie können viele auf einmal markieren. Für viele Jahre ist FTP bequemer: den ganzen Inhalt des Ordners «Export» in den Ordner <code>daten/import</code> der Wetter-Webseite kopieren und diese Seite neu laden.') . '</li></ol>'
        . '<h3>' . ws_t('Weg 2: ein Zeitraum als Textdatei') . '</h3><p>' . ws_t('<b>Datei → Exportieren … → «Wetterdaten exportieren»</b>, Zeitraum wählen (z. B. ein ganzes Jahr), Format <b>«Text mit Trennzeichen»</b> mit Semikolon. Es entsteht z. B. <code>Y2015.txt</code>.') . '</p>'
        . '<h3>' . ws_t('Weg 3: ws_newdata.csv') . '</h3><p>' . ws_t('Ist in WsWin unter Optionen «autom. Export Datensatz» eingeschaltet, schreibt WsWin laufend die Datei <code>ws_newdata.csv</code> mit allen Messwerten seit dem Einschalten. Diese Datei können Sie ebenfalls hochladen.') . '</p>'
        . '<p class="a-klein">' . ws_t('Gut zu wissen: In den Dateien stehen in Zeile 1 die Kurznamen (z. B. «Temp. A.», «Luftdruck»), in Zeile 2 die Einheiten, danach Datum und Uhrzeit. Die Wetter-Webseite erkennt das alles selbst. Innen-Sensoren, Windchill und Tagesextreme werden nicht übernommen. Mehrere Aussensensoren? Dann wählen Sie bei der Prüfung, welcher gilt.') . '</p></div>';
    echo '<div class="a-reiterteil" id="imp-cumulus" hidden><ol class="a-schritte">'
        . '<li>' . ws_t('Im Cumulus-Ordner liegt der Unterordner <b>«data»</b> mit einer Datei pro Monat, z. B. <code>Dec26log.txt</code>.') . '</li>'
        . '<li>' . ws_t('Diese Dateien hochladen (oder per FTP nach <code>daten/import</code>).') . '</li>'
        . '<li>' . ws_t('Bei der Prüfung die <b>Einheiten</b> kontrollieren – sie stehen nicht in der Datei. Sie finden sie in Cumulus unter Einstellungen → Station → Einheiten.') . '</li></ol></div>';
    echo '<div class="a-reiterteil" id="imp-andere" hidden><p>' . ws_t('Jede CSV- oder Textdatei geht, wenn in der ersten Zeile die Spaltennamen stehen und jede weitere Zeile mit Datum und Uhrzeit beginnt (z. B. aus WeeWX, Weather Display, Meteobridge, Wetterstation-Cloud oder Excel). Trennzeichen, Dezimalzeichen, Datumsformat und Einheiten werden erkannt; Spalten, die nicht erkannt werden, ordnen Sie bei der Prüfung selbst zu.') . '</p>'
        . '<p class="a-klein">' . ws_t('Beispiel einer passenden Datei:') . '</p><pre class="a-code">Datum;Zeit;Temperatur;Feuchte;Luftdruck;Wind;Regen\n01.06.2015;00:00;14,2;82;1016,4;3,2;0,0\n01.06.2015;00:10;14,0;83;1016,5;2,8;0,2</pre></div></section>';

    echo '<section class="a-karte" id="imp-hoch"><h2>1. ' . ws_t('Dateien hochladen') . '</h2>'
        . (WS_DEMO ? '<p class="a-hinweis">' . ws_t('In der Demo können Sie eine Beispieldatei prüfen; Hochladen und Übernehmen sind gesperrt.') . '</p>' : '')
        . '<div class="a-ablage" id="imp-ablage"><p>' . ws_t('Dateien hierher ziehen oder') . ' <label class="a-knopf2"><input type="file" id="imp-datei" multiple accept=".csv,.txt,.dat,.log,.zip" hidden' . (WS_DEMO ? ' disabled' : '') . '> ' . ws_t('Dateien auswählen') . '</label></p>'
        . '<p class="a-klein">' . ws_t('CSV, TXT, DAT oder LOG – höchstens %s pro Datei. Grössere Dateien oder sehr viele per FTP in den Ordner daten/import laden.', $max) . '</p></div>'
        . '<div id="imp-hochstatus" class="a-klein" aria-live="polite"></div>'
        . '<h3>' . ws_t('Dateien im Ordner daten/import') . '</h3><div id="imp-liste" class="a-impliste">' . ws_t('wird geladen …') . '</div></section>';

    echo '<section class="a-karte" id="imp-pruef"><h2>2. ' . ws_t('Prüfen und zuordnen') . '</h2><p>' . ws_t('Die Wetter-Webseite hat die Datei untersucht. Kontrollieren Sie die Zuordnung der Spalten und die Einheiten – die Vorschau unten zeigt sofort, wie die Werte übernommen würden. Die Zuordnung gilt für alle Dateien mit denselben Spalten.') . '</p>'
        . '<label class="a-feld"><span>' . ws_t('Datei') . '</span><select id="imp-wahl"></select></label><div id="imp-analyse" aria-live="polite"></div></section>';

    echo '<section class="a-karte" id="imp-start"><h2>3. ' . ws_t('Übernehmen') . '</h2><div class="a-zwei">'
        . '<fieldset class="a-feld"><legend>' . ws_t('Was übernehmen?') . '</legend>'
        . '<label class="a-wahlzeile"><input type="radio" name="imp-was" value="alle" checked> ' . ws_t('Alle Messwerte – für Kurven, Archiv und Statistik') . '</label>'
        . '<label class="a-wahlzeile"><input type="radio" name="imp-was" value="tage"> ' . ws_t('Nur Tageswerte – für Statistik und Rekorde (braucht sehr wenig Platz)') . '</label></fieldset>'
        . '<label class="a-feld"><span>' . ws_t('Messabstand speichern') . '</span><select id="imp-raster"><option value="0">' . ws_t('jeden Wert') . '</option><option value="5" selected>' . ws_t('höchstens alle 5 Minuten (wie die eigene Aufzeichnung)') . '</option><option value="10">10 min</option><option value="15">15 min</option><option value="30">30 min</option><option value="60">' . ws_t('stündlich') . '</option></select><small>' . ws_t('Grössere Abstände sparen Platz – Höchst- und Tiefstwerte und Regensummen werden trotzdem aus allen Werten berechnet.') . '</small></label>'
        . '<label class="a-feld"><span>' . ws_t('Tage, für die es schon Messwerte gibt') . '</span><select id="imp-vorhanden"><option value="behalten" selected>' . ws_t('behalten (empfohlen)') . '</option><option value="ersetzen">' . ws_t('durch die alten Daten ersetzen') . '</option></select></label>'
        . '</div><div id="imp-dateiwahl" class="a-klein"></div>'
        . '<p><button type="button" class="a-knopf" id="imp-los"' . (WS_DEMO ? ' disabled' : '') . '>📥 ' . ws_t('Jetzt übernehmen') . '</button> <button type="button" class="a-knopf2" id="imp-stopp" hidden>■ ' . ws_t('Anhalten') . '</button></p>'
        . '<div class="a-fortschritt" id="imp-fort" hidden><div><i id="imp-balken"></i></div><p id="imp-forttext" aria-live="polite"></p></div>'
        . '<div id="imp-letzter"></div>'
        . '<p class="a-klein">' . ws_t('Vor dem Übernehmen wird automatisch eine Sicherung der Einstellungen und Tageswerte angelegt. Das Übernehmen läuft in kleinen Schritten – lassen Sie diese Seite offen, bis 100 % erreicht sind. Wurde es unterbrochen, geht es mit «Jetzt übernehmen» an derselben Stelle weiter.') . '</p></section>'
        . '<script src="' . ws_h(WS_URL) . 'assets/admin-import.js?v=' . WS_VERSION . '" defer></script>';
}

/* =========================================================== Aktualisieren */
function ws_bereich_aktualisieren()
{
    $V = ws_json_lesen(WS_DATEN . '/version.json', []);
    echo '<section class="a-karte"><h2>' . ws_t('Ihre Version') . '</h2><p class="a-gross"><b>WWV ' . WS_VERSION . '</b>' . (!empty($V['installiert']) ? ' · ' . ws_t('installiert am %s', ws_datum((int)$V['installiert'], false)) : '') . (!empty($V['aktualisiert']) ? ' · ' . ws_t('zuletzt aktualisiert am %s', ws_datum((int)$V['aktualisiert'], false)) : '') . '</p>'
        . '<div class="a-gut">' . ws_t('<b>Updates verändern nichts an Ihrer Webseite:</b> Alles, was Sie eingeben und hochladen, liegt nur in den Ordnern <code>daten</code> und <code>bilder</code>. Ein Update ersetzt ausschliesslich die Programmdateien. Neue Einstellungen bekommen automatisch passende Standardwerte, und vor jedem Update wird eine Sicherung angelegt.') . '</div></section>';
    echo ws_formular_anfang('update', true) . '<section class="a-karte"><h2>' . ws_t('Update mit der ZIP-Datei') . '</h2><ol class="a-schritte">'
        . '<li>' . ws_t('Die neue Version herunterladen (Datei <code>wwv.zip</code>).') . '</li>'
        . '<li>' . ws_t('Die ZIP-Datei hier auswählen und «Update einspielen» klicken – fertig.') . '</li></ol>'
        . '<p><input type="file" name="zip" accept=".zip"' . (WS_DEMO ? ' disabled' : '') . '> <button class="a-knopf" data-bestaetigen' . (WS_DEMO ? ' disabled' : '') . '>🔄 ' . ws_t('Update einspielen') . '</button></p>'
        . '<h3>' . ws_t('Ohne ZIP (z. B. Gratis-Webspace, der keine ZIP-Dateien erlaubt)') . '</h3><ol class="a-schritte">'
        . '<li>' . ws_t('<code>wwv.zip</code> auf dem PC entpacken.') . '</li>'
        . '<li>' . ws_t('Alle Dateien und Ordner per FTP hochladen und überschreiben lassen – <b>ausser den Ordnern <code>daten</code> und <code>bilder</code></b> (diese im FTP-Programm einfach nicht mit hochladen).') . '</li>'
        . '<li>' . ws_t('admin.php öffnen: Die Umstellung auf die neue Version läuft beim ersten Aufruf automatisch.') . '</li></ol>'
        . '<p class="a-gut">💡 ' . ws_s('Bequemer: Mit unserer kostenlosen <a href="https://wetter-uesslingen.ch/?s=programme#webwerkstatt" target="_blank" rel="noopener">WebWerkstatt</a> (Windows) die neue <code>wwv.zip</code> in den Ordner der Website entpacken und «Alle geänderten Dateien hochladen». Der Ordner <code>daten</code> wird dabei nie hochgeladen, und am Ende kontrolliert die WebWerkstatt automatisch, ob online alles funktioniert.', 'More convenient: with our free <a href="https://wetter-uesslingen.ch/?s=programme#webwerkstatt" target="_blank" rel="noopener">WebWerkstatt</a> (Windows), unzip the new <code>wwv.zip</code> into the website folder and choose «Upload all changed files». The <code>daten</code> folder is never uploaded, and at the end WebWerkstatt automatically checks that everything works online.', 'Plus pratique : avec notre <a href="https://wetter-uesslingen.ch/?s=programme#webwerkstatt" target="_blank" rel="noopener">WebWerkstatt</a> gratuite (Windows), décompressez le nouveau <code>wwv.zip</code> dans le dossier du site et choisissez « Envoyer tous les fichiers modifiés ». Le dossier <code>daten</code> n\'est jamais envoyé, et à la fin WebWerkstatt vérifie automatiquement que tout fonctionne en ligne.') . '</p></section></form>';
    $L = ws_sicherungen_liste();
    echo '<section class="a-karte"><h2>' . ws_t('Automatische Sicherungen') . '</h2><p>' . ws_t('Täglich und vor jedem Update oder Import wird eine kleine Sicherung angelegt (Einstellungen, Seiten, News, Bilderliste, Tageswerte). Die letzten 10 bleiben erhalten. Die vollständige Sicherung mit allen Messwerten und Bildern finden Sie unter «Sicherheit & Sicherung».') . '</p>';
    if (!$L) echo '<p class="a-klein">' . ws_t('Noch keine automatische Sicherung.') . '</p>';
    else { echo '<table class="a-tabelle"><thead><tr><th>' . ws_t('Zeit') . '</th><th>' . ws_t('Anlass') . '</th><th>' . ws_t('Grösse') . '</th><th></th></tr></thead><tbody>';
        foreach ($L as $s) { $an = $s['grund'] === 'taeglich' ? ws_t('täglich') : (ws_beginnt($s['grund'], 'vor-update') ? ws_t('vor Update') : (ws_beginnt($s['grund'], 'vor-import') ? ws_t('vor Import') : $s['grund']));
            echo '<tr><td>' . ws_h(ws_datum($s['zeit'])) . '</td><td>' . ws_h($an) . '</td><td>' . ($s['ordner'] ? '–' : ws_h(number_format($s['groesse'] / 1024, 0, '.', "'")) . ' KB') . '</td><td>'
                . (!$s['ordner'] ? '<a href="admin.php?aktion=sicherung_laden&amp;datei=' . rawurlencode($s['datei']) . '">⬇ ' . ws_t('herunterladen') . '</a> · ' : '')
                . '<form method="post" class="a-inline">' . ws_token_feld() . '<input type="hidden" name="speichern" value="auto_zurueck"><input type="hidden" name="datei" value="' . ws_h($s['datei']) . '"><button class="a-linkknopf" data-bestaetigen' . (WS_DEMO ? ' disabled' : '') . '>↺ ' . ws_t('zurückspielen') . '</button></form></td></tr>'; }
        echo '</tbody></table>'; }
    echo '</section>';
}
function ws_speichern_update()
{
    if (empty($_FILES['zip']['tmp_name'])) return [false, ws_t('Keine ZIP-Datei erhalten.')];
    return ws_update_aus_zip($_FILES['zip']['tmp_name']);
}
function ws_speichern_auto_zurueck()
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    $f = basename((string)($_POST['datei'] ?? '')); $p = WS_DATEN . '/sicherungen/' . $f;
    if (!preg_match('/^wwv-[0-9a-z.-]+(\.zip)?$/', $f) || !file_exists($p)) return [false, ws_t('Sicherung nicht gefunden.')];
    ws_autosicherung('vor-zurueckspielen', true);
    $n = 0;
    if (is_dir($p)) { $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($p, FilesystemIterator::SKIP_DOTS)); foreach ($it as $x) { $rel = substr($x->getPathname(), strlen($p) + 1); $z = WS_DATEN . '/' . $rel; @mkdir(dirname($z), 0775, true); if (@copy($x->getPathname(), $z)) $n++; } }
    elseif (class_exists('ZipArchive')) { $Z = new ZipArchive(); if ($Z->open($p) === true) { for ($i = 0; $i < $Z->numFiles; $i++) { $name = str_replace('\\', '/', (string)$Z->getNameIndex($i)); if (!preg_match('#^daten/((eigenes/|import/)?[A-Za-z0-9._-]+\.(json|csv|txt|css))$#', $name, $m) || basename($m[1]) === 'zugang.json') continue; $z = WS_DATEN . '/' . $m[1]; @mkdir(dirname($z), 0775, true); if (@file_put_contents($z, $Z->getFromIndex($i)) !== false) $n++; } $Z->close(); } }
    return ws_ok(ws_t('%s Dateien zurückgespielt.', (string)$n));
}
