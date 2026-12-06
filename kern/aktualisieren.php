<?php
/**
 * WWV · kern/aktualisieren.php – sichere Updates ohne Verlust von Einstellungen und Daten
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Grundregel (seit Version 1.1): Alles, was der Betreiber eingibt oder hochlädt, liegt NUR in den Ordnern «daten» und «bilder».
 * Alle anderen Dateien gehören zum Programm und dürfen bei einem Update einfach überschrieben werden.
 *   daten/einstellungen.json, seiten.json, news.json, bilder.json, zugang.json  Einstellungen, Seiten, News, Bilderliste, Passwort
 *   daten/verlauf/, daten/tage.csv                                         Messwerte (weitere Stationen: daten/stationen/<id>/)
 *   daten/import/, daten/sicherungen/, daten/eigenes/                       Import, automatische Sicherungen, eigene Dateien (CSS …)
 *   bilder/                                                                 hochgeladene Bilder
 * Fehlen in einer älteren Einstellungsdatei neue Felder, gelten deren Standardwerte (ws_mischen) – nichts muss von Hand ergänzt werden.
 * Ändert eine neue Version etwas am Speicherformat, steht die Umstellung in ws_migrationen(); sie läuft genau einmal, nach
 * einer automatischen Sicherung, beim ersten Aufruf nach dem Update.
 */

/** Versionsstand prüfen; bei neuer Programmversion: Sicherung, dann Umstellungen der Reihe nach */
function ws_version_pruefen()
{
    if (WS_DEMO || !is_dir(WS_DATEN) || !is_writable(WS_DATEN)) return;
    $f = WS_DATEN . '/version.json'; $V = ws_json_lesen($f, []);
    $alt = (string)($V['version'] ?? ''); if ($alt === WS_VERSION) return;
    $sperre = @fopen(WS_DATEN . '/.migration', 'c'); if (!$sperre || !flock($sperre, LOCK_EX | LOCK_NB)) return;
    $V = ws_json_lesen($f, []); $alt = (string)($V['version'] ?? '');
    if ($alt !== WS_VERSION) {
        $bestehend = is_file(WS_DATEN . '/einstellungen.json');
        if ($bestehend) ws_autosicherung('vor-update-' . ($alt ?: '1.0'), true);
        foreach (ws_migrationen() as $ver => $fn) if ($bestehend && version_compare($alt ?: '1.0', $ver, '<') && version_compare(WS_VERSION, $ver, '>=')) { try { $fn(); } catch (Throwable $e) { error_log('WWV Umstellung ' . $ver . ': ' . $e->getMessage()); } }
        $V['verlauf'][] = ['von' => $alt ?: ($bestehend ? '1.0' : ''), 'nach' => WS_VERSION, 'zeit' => time()];
        $V['verlauf'] = array_slice($V['verlauf'], -30);
        if (empty($V['installiert'])) $V['installiert'] = time();
        $V['version'] = WS_VERSION; $V['aktualisiert'] = time();
        ws_json_schreiben($f, $V);
    }
    flock($sperre, LOCK_UN); fclose($sperre);
}
/** Umstellungen je Version (nur für Änderungen am Speicherformat) */
function ws_migrationen()
{
    return [
        '1.1' => function () {   // neue Ordner anlegen und schützen
            foreach (['import', 'sicherungen', 'eigenes'] as $o) { $d = WS_DATEN . '/' . $o; if (!is_dir($d)) @mkdir($d, 0775, true); }
            if (!is_file(WS_DATEN . '/.htaccess')) @file_put_contents(WS_DATEN . '/.htaccess', "Require all denied\nDeny from all\n");
        },
        '1.2' => function () {   // Datenschutzerklärung, die sich selbst anpasst, unten ins Impressum (nur wenn noch keine da ist)
            $f = WS_DATEN . '/seiten.json'; $S = ws_json_lesen($f, null); if (!is_array($S) || empty($S['seiten'])) return;
            foreach ($S['seiten'] as &$s) if (($s['id'] ?? '') === 'impressum' && !in_array('datenschutz', array_column((array)($s['bloecke'] ?? []), 'typ'), true))
                $s['bloecke'][] = ['typ' => 'datenschutz', 'titel' => ws_L('Datenschutz', 'Privacy', 'Protection des données')];
            unset($s); ws_json_schreiben($f, $S);
        },
        '1.3' => function () {   // neue Seiten «Klima» und «Archiv» anlegen – ausgeblendet, damit sich am Menü nichts ändert
            $f = WS_DATEN . '/seiten.json'; $S = ws_json_lesen($f, null); if (!is_array($S) || empty($S['seiten'])) return;
            $ids = array_column($S['seiten'], 'id'); $neu = false;
            foreach (ws_seiten_neu_13(0) as $p) if (!in_array($p['id'], $ids, true)) { $S['seiten'][] = $p; $neu = true; }
            if ($neu) ws_json_schreiben($f, $S);
        },
    ];
}

/**
 * Automatische Sicherung (klein und schnell): Einstellungen, Seiten, News, Bilderliste, Tageswerte und Import-Status –
 * ohne die grossen Messwert-Dateien und ohne Bilder (die bleiben bei Updates ohnehin unangetastet).
 * Täglich höchstens eine; dazu eine vor jedem Update und Import. Die letzten 10 bleiben erhalten.
 */
function ws_autosicherung($grund = 'taeglich', $erzwingen = false)
{
    if (WS_DEMO || !is_dir(WS_DATEN)) return false;
    $d = WS_DATEN . '/sicherungen'; if (!is_dir($d) && !@mkdir($d, 0775, true)) return false;
    if (!is_file("$d/.htaccess")) @file_put_contents("$d/.htaccess", "Require all denied\nDeny from all\n");
    if (!$erzwingen && glob("$d/wwv-" . date('Ymd') . '-*-taeglich.*')) return false;
    $grund = preg_replace('/[^a-z0-9.-]/', '', strtolower($grund));
    $dateien = array_merge(glob(WS_DATEN . '/*.json') ?: [], glob(WS_DATEN . '/*.csv') ?: [], glob(WS_DATEN . '/eigenes/*') ?: [], glob(WS_DATEN . '/stationen/*/tage.csv') ?: [], glob(WS_DATEN . '/stationen/*/schnee.json') ?: [], [WS_DATEN . '/import/status.json']);
    $dateien = array_values(array_filter($dateien, function ($f) { return is_file($f) && basename($f) !== 'zugang.json' && filesize($f) < 30000000; }));
    $name = "$d/wwv-" . date('Ymd-His') . '-' . $grund;
    if (class_exists('ZipArchive')) {
        $Z = new ZipArchive(); if ($Z->open("$name.zip", ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) return false;
        foreach ($dateien as $f) $Z->addFile($f, 'daten/' . substr($f, strlen(WS_DATEN) + 1));
        $Z->close();
    } else {   // ohne ZIP: Ordner mit Kopien
        @mkdir($name, 0775, true); foreach ($dateien as $f) { $z = $name . '/' . substr($f, strlen(WS_DATEN) + 1); @mkdir(dirname($z), 0775, true); @copy($f, $z); }
    }
    $alle = glob("$d/wwv-*") ?: []; rsort($alle);
    foreach (array_slice($alle, 10) as $alt) { if (is_dir($alt)) { array_map('unlink', glob("$alt/*/*") ?: []); array_map('unlink', glob("$alt/*") ?: []); @rmdir($alt); } else @unlink($alt); }
    return true;
}
function ws_sicherungen_liste()
{
    $L = []; foreach (glob(WS_DATEN . '/sicherungen/wwv-*') ?: [] as $f) { if (!preg_match('/wwv-(\d{8})-(\d{6})-([a-z0-9.-]+)/', basename($f), $m)) continue;
        $L[] = ['datei' => basename($f), 'zeit' => DateTime::createFromFormat('YmdHis', $m[1] . $m[2])->getTimestamp(), 'grund' => $m[3], 'groesse' => is_file($f) ? filesize($f) : 0, 'ordner' => is_dir($f)]; }
    usort($L, function ($a, $b) { return $b['zeit'] - $a['zeit']; });
    return $L;
}

/** Update aus einer hochgeladenen ZIP-Datei der WWV: nur Programmdateien werden ersetzt, «daten» und «bilder» nie */
function ws_update_aus_zip($tmp)
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    if (!class_exists('ZipArchive')) return [false, ws_t('Dieser Webspace kann keine ZIP-Dateien öffnen. Laden Sie die neuen Dateien per FTP hoch (Ordner «daten» und «bilder» dabei weglassen).')];
    $Z = new ZipArchive(); if ($Z->open($tmp) !== true) return [false, ws_t('Die Datei ist keine gültige ZIP-Datei.')];
    // Wo liegt kern/start.php? (mit oder ohne übergeordneten Ordner «wwv/»)
    $pre = null;
    for ($i = 0; $i < $Z->numFiles; $i++) { $n = str_replace('\\', '/', (string)$Z->getNameIndex($i)); if (preg_match('#^(([^/]+/)?)kern/start\.php$#', $n, $m)) { $pre = $m[1]; break; } }
    if ($pre === null) { $Z->close(); return [false, ws_t('Das ist keine ZIP-Datei der Wetter-Webseite-Vorlage (kern/start.php fehlt).')]; }
    $start = (string)$Z->getFromName($pre . 'kern/start.php');
    if (!preg_match("/define\\('WS_VERSION',\\s*'([0-9.]+)'\\)/", $start, $m)) { $Z->close(); return [false, ws_t('Die Version in der ZIP-Datei ist nicht lesbar.')]; }
    $neu = $m[1];
    ws_autosicherung('vor-update-' . WS_VERSION, true);
    $n = 0; $erlaubt = '/\.(php|js|css|html|txt|svg|json|png|jpe?g|webp|gif|woff2?|ico|csv|md)$/i';
    for ($i = 0; $i < $Z->numFiles; $i++) {
        $name = str_replace('\\', '/', (string)$Z->getNameIndex($i));
        if (substr($name, -1) === '/' || strpos($name, $pre) !== 0) continue;
        $rel = substr($name, strlen($pre));
        if ($rel === '' || ws_enthaelt($rel, '..') || preg_match('#^(daten|bilder)/#', $rel) || $rel[0] === '.' || !preg_match($erlaubt, $rel)) continue;
        $ziel = WS_PAKET . '/' . $rel; if (!is_dir(dirname($ziel))) @mkdir(dirname($ziel), 0775, true);
        $tmpz = $ziel . '.neu' . mt_rand(1000, 9999);
        if (@file_put_contents($tmpz, $Z->getFromIndex($i)) !== false && @rename($tmpz, $ziel)) $n++; else @unlink($tmpz);
    }
    $Z->close();
    if (function_exists('opcache_reset')) @opcache_reset();
    return [true, ws_t('Update auf Version %s: %s Programmdateien ersetzt. Ihre Einstellungen, Seiten, Messwerte und Bilder sind unverändert.', $neu, (string)$n)];
}
