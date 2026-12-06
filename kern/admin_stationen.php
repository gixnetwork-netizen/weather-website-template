<?php
/**
 * WWV · kern/admin_stationen.php – Admin-Bereich «Stationen»: weitere Wetterstationen hinzufügen, bearbeiten, entfernen
 * © 2026 Manuel Marmillod · https://marmillod.email
 */
function ws_bereich_stationen()
{
    $L = ws_stationen(); $akt = ws_station();
    echo '<section class="a-karte"><h2>📍 ' . ws_s('Ihre Wetterstationen', 'Your weather stations', 'Vos stations météo') . '</h2><p>' . ws_s('Sie können mehrere Wetterstationen auf einer Webseite zeigen – zum Beispiel daheim und im Ferienhaus, oder mehrere Standorte eines Vereins. Jede Station hat ihre eigene Datenquelle, ihren Standort, ihre Messgrössen und ihre eigene Aufzeichnung (Diagramme, Statistik, Archiv, Vorhersage, Warnungen). Die Besucher wechseln oben auf jeder Seite zwischen den Stationen.',
        'You can show several weather stations on one website – for example at home and at the holiday house, or several sites of a club. Each station has its own data source, location, readings and its own recording (charts, statistics, archive, forecast, warnings). Visitors switch between the stations at the top of every page.',
        'Vous pouvez afficher plusieurs stations météo sur un même site – par exemple à la maison et au chalet, ou plusieurs sites d\'une association. Chaque station a sa propre source de données, son emplacement, ses mesures et son propre enregistrement (graphiques, statistiques, archives, prévisions, alertes). Les visiteurs passent d\'une station à l\'autre en haut de chaque page.') . '</p>'
        . '<div class="a-tabelle-rahmen"><table class="a-tabelle"><thead><tr><th>' . ws_s('Station', 'Station', 'Station') . '</th><th>' . ws_s('Ort', 'Place', 'Lieu') . '</th><th>' . ws_s('Datenquelle', 'Data source', 'Source') . '</th><th>' . ws_s('Werte', 'Values', 'Valeurs') . '</th><th></th></tr></thead><tbody>';
    foreach ($L as $id => $s) {
        ws_station_setzen($id); $o = ws_aktuell(); $q = (string)ws_e('quelle.art');
        echo '<tr' . ($id === $akt ? ' class="a-aktiv"' : '') . '><td><b>' . ws_h($s['titel']) . '</b>' . ($id === '' ? ' <small class="a-klein">(' . ws_s('Hauptstation', 'main station', 'station principale') . ')</small>' : ' <small class="a-klein">' . ws_s('Kennung', 'ID', 'Identifiant') . ': ' . ws_h($id) . '</small>') . '</td>'
            . '<td>' . ws_h($s['ort']) . '</td><td>' . ws_h($q) . '</td><td>' . ($o['temp'] !== null ? '✅ ' . ws_h((string)$o['temp']) . ' °C' : '⏳ ' . ws_h($o['fehler'] ?? ws_t('Zurzeit keine Messwerte'))) . '</td>'
            . '<td class="a-knopfzeile"><a class="a-knopf2" href="admin.php?bereich=station&amp;station_waehlen=' . ws_h($id) . '">✏️ ' . ws_s('Bearbeiten', 'Edit', 'Modifier') . '</a>'
            . ($id !== '' ? ws_formular_anfang('stationen') . '<input type="hidden" name="tun" value="entfernen"><input type="hidden" name="id" value="' . ws_h($id) . '"><button class="a-knopf2 a-gefahr" onclick="return confirm(\'' . ws_h(ws_s('Station aus der Liste entfernen? Die aufgezeichneten Messwerte bleiben im Ordner daten/stationen/ erhalten.', 'Remove the station from the list? The recorded values stay in the folder daten/stationen/.', 'Retirer la station de la liste ? Les mesures enregistrées restent dans le dossier daten/stationen/.')) . '\')">🗑 ' . ws_s('Entfernen', 'Remove', 'Retirer') . '</button></form>' : '') . '</td></tr>';
    }
    ws_station_setzen($akt);
    echo '</tbody></table></div></section>';
    if (count($L) < WS_ST_MAX) echo ws_formular_anfang('stationen') . '<input type="hidden" name="tun" value="neu"><section class="a-karte"><h2>➕ ' . ws_s('Weitere Station hinzufügen', 'Add another station', 'Ajouter une station') . '</h2>'
        . ws_f_text('titel', ws_s('Name der Station (z. B. Wetterstation Alpweid)', 'Station name (e.g. Alpweid weather station)', 'Nom de la station (p. ex. Station météo Alpweid)'), '', 'required maxlength="80"')
        . ws_f_text('ort', ws_s('Ort', 'Place', 'Lieu'), '', 'maxlength="80"')
        . '<p class="a-klein">' . ws_s('Danach richten Sie unter «Station & Software» Standort und Datenquelle der neuen Station ein. Schickt die Station ihre Werte selbst (Ecowitt & Co.), bekommt sie eine eigene Empfangsadresse: empfang.php?station=…', 'Then set up location and data source of the new station under «Station & software». If the station sends its values itself (Ecowitt & co.), it gets its own receiving address: empfang.php?station=…', 'Configurez ensuite l\'emplacement et la source de la nouvelle station sous « Station et logiciel ». Si la station envoie elle-même ses valeurs (Ecowitt & co), elle reçoit sa propre adresse : empfang.php?station=…') . '</p>'
        . ws_speichern_knopf(ws_s('Station hinzufügen', 'Add station', 'Ajouter la station')) . '</section></form>';
    echo ws_formular_anfang('stationen') . '<input type="hidden" name="tun" value="optionen"><section class="a-karte"><h2>⚙️ ' . ws_t('Einstellungen') . '</h2>'
        . ws_f_schalter('umschalter', ws_s('Umschalter für die Besucher oben auf jeder Seite zeigen', 'Show the switcher for visitors at the top of every page', 'Afficher le sélecteur pour les visiteurs en haut de chaque page'), (bool)ws_e('stationen_umschalter'), ws_s('Tipp: Der Block «Unsere Stationen» zeigt alle Stationen mit ihren aktuellen Werten nebeneinander.', 'Tip: the «Our stations» block shows all stations with their current values side by side.', 'Astuce : le bloc « Nos stations » montre toutes les stations avec leurs valeurs actuelles.'))
        . ws_speichern_knopf() . '</section></form>';
}

function ws_speichern_stationen()
{
    $tun = (string)($_POST['tun'] ?? ''); $alt = ws_station(); ws_station_setzen('');   // Liste immer an der Hauptstation ändern
    if ($tun === 'neu') {
        $titel = trim(mb_substr((string)($_POST['titel'] ?? ''), 0, 80)); $ort = trim(mb_substr((string)($_POST['ort'] ?? ''), 0, 80));
        if ($titel === '') { ws_station_setzen($alt); return [false, ws_s('Bitte einen Namen eingeben.', 'Please enter a name.', 'Veuillez saisir un nom.')]; }
        $basis = substr(trim(preg_replace('/[^a-z0-9]+/', '-', ws_id($ort !== '' ? $ort : $titel)), '-'), 0, 24) ?: 'station'; $id = $basis; $n = 2;
        $vorhanden = (array)(ws_doc('einstellungen')['stationen'] ?? []); while (isset($vorhanden[$id])) $id = $basis . '-' . $n++;
        if (count($vorhanden) + 1 >= WS_ST_MAX) return [false, sprintf(ws_s('Höchstens %s Stationen.', 'At most %s stations.', 'Au maximum %s stations.'), WS_ST_MAX)];
        $L = ws_L($titel, $titel, $titel);
        $ok = ws_einstellungen_setzen(function ($E) use ($id, $L, $ort) {
            $E['stationen'][$id] = ['station' => ['titel' => $L, 'untertitel' => ['de' => '', 'en' => '', 'fr' => ''], 'ort' => $ort, 'land' => (string)($E['station']['land'] ?? 'CH'), 'lat' => null, 'lon' => null],
                'quelle' => ['art' => 'ecowitt', 'passkey' => ''], 'sensoren' => (array)($E['sensoren'] ?? [])];
            return $E; });
        $_SESSION['ws_admin_station'] = $id;
        if ($ok) { header('Location: admin.php?bereich=station&station_waehlen=' . rawurlencode($id)); exit; }
        return ws_nichtok();
    }
    if ($tun === 'entfernen') {
        $id = preg_replace('/[^a-z0-9-]/', '', (string)($_POST['id'] ?? ''));
        $ok = ws_einstellungen_setzen(function ($E) use ($id) { unset($E['stationen'][$id]); return $E; });
        if (($_SESSION['ws_admin_station'] ?? '') === $id) $_SESSION['ws_admin_station'] = '';
        ws_station_setzen((string)($_SESSION['ws_admin_station'] ?? ''));
        return $ok ? ws_ok(sprintf(ws_s('Station entfernt. Ihre Messwerte liegen weiter in daten/stationen/%s.', 'Station removed. Its readings remain in daten/stationen/%s.', 'Station retirée. Ses mesures restent dans daten/stationen/%s.'), $id)) : ws_nichtok();
    }
    if ($tun === 'optionen') { $u = !empty($_POST['umschalter']) ? 1 : 0; $ok = ws_einstellungen_setzen(function ($E) use ($u) { $E['stationen_umschalter'] = $u; return $E; }); ws_station_setzen($alt); return $ok ? ws_ok() : ws_nichtok(); }
    ws_station_setzen($alt);
    return [false, ws_t('Unbekannte Aktion.')];
}

/** Leiste oben in Station & Software, Messwerte, Alte Daten: welche Station wird bearbeitet? */
function ws_admin_stationsleiste($B)
{
    $h = '<div class="a-stationsleiste"><span>📍 ' . ws_s('Sie bearbeiten:', 'You are editing:', 'Vous modifiez :') . '</span>';
    foreach (ws_stationen() as $id => $s) $h .= '<a href="admin.php?bereich=' . ws_h($B) . '&amp;station_waehlen=' . ws_h($id) . '"' . ($id === ws_station() ? ' aria-current="true"' : '') . '>' . ws_h($s['titel'] ?: $s['ort']) . '</a>';
    return $h . '<a class="a-klein" href="admin.php?bereich=stationen">' . ws_s('alle Stationen …', 'all stations …', 'toutes les stations …') . '</a></div>';
}
