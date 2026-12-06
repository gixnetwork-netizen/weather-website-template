<?php
/**
 * WWV · kern/import.php – alte Messwerte übernehmen (WsWin, Cumulus, beliebige CSV-Dateien)
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Ablauf: Dateien hochladen (oder per FTP in daten/import/ legen) → prüfen (Format, Spalten, Einheiten, Regen-Zählweise werden
 * erkannt und können geändert werden) → übernehmen in kleinen Schritten (läuft auch auf Gratis-Webspace mit 60 s Zeitlimit) →
 * auf Wunsch rückgängig machen.
 *
 * Unterstützte Formate (automatisch erkannt):
 *  - WsWin: «Alle Monatsdateien exportieren» (EXPjjjjmm.csv / EXPmm_jj.csv), «Wetterdaten exportieren – Text mit Trennzeichen»
 *    (z. B. Y2000.txt), ws_newdata.csv (automatischer Export). Zeile 1 Kurznamen, Zeile 2 Einheiten, Spalten 1 und 2 Datum und Zeit.
 *  - Cumulus / CumulusMX: Monats-Logdateien (z. B. Dec26log.txt) – ohne Kopfzeile, feste Reihenfolge.
 *  - Jede andere CSV-/Textdatei mit Kopfzeile (WeeWX, Weather Display, Meteobridge, Excel …): Spalten werden nach Namen erkannt.
 *
 * Gespeichert wird wie die eigene Aufzeichnung: daten/verlauf/JJJJ-MM-TT.csv (Kurven) und daten/tage.csv (Statistik).
 * Tage, für die schon eigene Messwerte vorhanden sind, bleiben standardmässig unangetastet.
 */
const WS_IMPORT_FELDER = ['temp', 'taupunkt', 'feuchte', 'druck', 'wind', 'boe', 'richtung', 'regen', 'regenRate', 'solar', 'uv', 'schnee'];
const WS_IMPORT_ENDUNGEN = ['csv', 'txt', 'dat', 'log'];

function ws_import_dir() { return WS_DATEN . '/import'; }
function ws_import_feldnamen()
{
    return ['' => '– ' . ws_t('nicht übernehmen') . ' –', 'temp' => ws_t('Temperatur'), 'taupunkt' => ws_t('Taupunkt'), 'feuchte' => ws_t('Luftfeuchte'), 'druck' => ws_t('Luftdruck'),
        'wind' => ws_t('Wind'), 'boe' => ws_t('Böen'), 'richtung' => ws_t('Windrichtung'), 'regen' => ws_t('Regen'), 'regenRate' => ws_t('Regenrate'), 'solar' => ws_t('Sonnenstrahlung'),
        'uv' => ws_t('UV-Index'), 'schnee' => ws_t('Schneehöhe')];
}
/** mögliche Einheiten je Feld → Umrechnung in unsere Einheit (°C, %, hPa, km/h, °, mm, mm/h, W/m², cm) */
function ws_import_einheiten()
{
    return ['temp' => ['c' => '°C', 'f' => '°F'], 'taupunkt' => ['c' => '°C', 'f' => '°F'], 'feuchte' => ['p' => '%'], 'druck' => ['hpa' => 'hPa / mbar', 'inhg' => 'inHg', 'mmhg' => 'mmHg', 'kpa' => 'kPa'],
        'wind' => ['kmh' => 'km/h', 'ms' => 'm/s', 'mph' => 'mph', 'kn' => 'kn', 'bft' => 'Bft'], 'boe' => ['kmh' => 'km/h', 'ms' => 'm/s', 'mph' => 'mph', 'kn' => 'kn', 'bft' => 'Bft'],
        'richtung' => ['grad' => '°'], 'regen' => ['mm' => 'mm', 'in' => 'in'], 'regenRate' => ['mm' => 'mm/h', 'in' => 'in/h'], 'solar' => ['w' => 'W/m²'], 'uv' => ['i' => 'Index'], 'schnee' => ['cm' => 'cm', 'mm' => 'mm', 'in' => 'in']];
}
function ws_import_umrechnen($feld, $einheit, $v)
{
    if ($v === null) return null;
    switch ($einheit) {
        case 'f': return round(($v - 32) * 5 / 9, 1);
        case 'inhg': return round($v * 33.8639, 1);
        case 'mmhg': return round($v * 1.33322, 1);
        case 'kpa': return round($v * 10, 1);
        case 'ms': return round($v * 3.6, 1);
        case 'mph': return round($v * 1.609344, 1);
        case 'kn': return round($v * 1.852, 1);
        case 'bft': $B = [0, 3, 9, 16, 24, 34, 44, 56, 68, 81, 95, 110, 125]; $i = max(0, min(12, (int)round($v))); return (float)$B[$i];
        case 'in': return round($v * ($feld === 'schnee' ? 2.54 : 25.4), 2);
        case 'mm': return $feld === 'schnee' ? round($v / 10, 1) : $v;
    }
    return $v;
}

/* ===================================================================== Erkennen */
function ws_import_norm($s)
{
    $s = mb_strtolower(trim((string)$s));
    return strtr($s, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'ç' => 'c', '°' => ' grad ']);
}
/** Spaltenname → [Feld, Sicherheit 0–9]; WsWin-Kurznamen, deutsche/englische/französische Namen und gängige Programme */
function ws_import_feld($name)
{
    $n = ws_import_norm($name); $n2 = preg_replace('/[^a-z0-9]+/', ' ', $n);
    if ($n2 === '' ) return [null, 0];
    if (preg_match('/\b(innen|indoor|inside|interieur|int|in temp|intemp|inhum)\b|temp\.? ?i\.?\b|feuchte ?i\.?\b|^ti$|^fi$|\bi\.?$/', $n)) return [null, 0];
    if (preg_match('/\b(min|max|mittel|avg 24|hi|lo|high|low|tief|hoch)\b/', $n2) && !preg_match('/^(wind|avg)/', $n2)) return [null, 0];   // Tagesextreme in Monatsdateien
    $zweit = preg_match('/\b([2-9])\s*$|\ba\.? ?[2-9]\b|sensor ?[2-9]|extra/', $n) ? -2 : 0;
    if (preg_match('/tau|dew|rosee/', $n2)) return ['taupunkt', 7 + $zweit];
    if (preg_match('/chill|gefuehlt|feels|heat|hitze|ressenti|apparent|thw|wetbulb/', $n2)) return [null, 0];
    if (preg_match('/boden|soil|sol |wasser|water|blatt|leaf|pool|\d+ ?cm/', $n2)) return [null, 0];
    if (preg_match('/boe|gust|rafale|spitze|windspitze/', $n2)) return ['boe', 7 + $zweit];
    if (preg_match('/richt|dir\b|direction|bearing|wdir|winddir/', $n2)) return ['richtung', 7 + $zweit];
    if (preg_match('/rate|intens|mm ?\/ ?h|regen ?h\b/', $n)) return ['regenRate', 6 + $zweit];
    if (preg_match('/schnee|snow|neige/', $n2)) return ['schnee', 7 + $zweit];
    if (preg_match('/regen|rain|niederschlag|precip|pluie/', $n2)) {
        if (preg_match('/\b(1 ?h|24 ?h|std|hour|stunde|jahr|year|month|monat|woche|week|annee|mois)\b/', $n2)) return ['regen', 1];
        return ['regen', 7 + $zweit];
    }
    if (preg_match('/solar|strahl|radiat|rayonnement|w ?\/ ?m|sonne\b|sun rad/', $n)) return ['solar', 7 + $zweit];
    if (preg_match('/^uv|\buv\b/', $n2)) return ['uv', 7 + $zweit];
    if (preg_match('/druck|press|baro|hpa|bar\b|qnh|qff/', $n2)) return ['druck', (preg_match('/rel|qnh|qff|sea|meer|nn|redu/', $n2) ? 8 : (preg_match('/abs|stat/', $n2) ? 4 : 6)) + $zweit];
    if (preg_match('/feucht|hum|rh\b|humid/', $n2)) return ['feuchte', (preg_match('/\ba\b|aussen|out/', $n2) ? 8 : 6) + $zweit];
    if (preg_match('/temp|temperatur|^t$/', $n2)) return ['temp', (preg_match('/\ba\b|aussen|out|luft|air|2m/', $n2) ? 8 : 6) + $zweit];
    if (preg_match('/wind|vent|speed|geschw/', $n2)) return ['wind', (preg_match('/avg|mittel|moyen|10 ?min|speed/', $n2) ? 7 : 6) + $zweit];
    return [null, 0];
}
/** Einheit aus Kopf- oder Einheitenzeile erkennen */
function ws_import_einheit_erkennen($feld, $text)
{
    $t = ws_import_norm($text);
    if (!$feld) return '';
    if (in_array($feld, ['temp', 'taupunkt'], true)) return preg_match('/grad ?f|\bf\b|fahren/', $t) ? 'f' : 'c';
    if ($feld === 'druck') return preg_match('/inhg|in ?hg|\bin\b/', $t) ? 'inhg' : (preg_match('/mmhg/', $t) ? 'mmhg' : (preg_match('/kpa/', $t) ? 'kpa' : 'hpa'));
    if ($feld === 'wind' || $feld === 'boe') return preg_match('/m ?\/ ?s|\bms\b/', $t) ? 'ms' : (preg_match('/mph/', $t) ? 'mph' : (preg_match('/\bkn|knot|kts/', $t) ? 'kn' : (preg_match('/bft|beaufort/', $t) ? 'bft' : 'kmh')));
    if ($feld === 'regen' || $feld === 'regenRate') return preg_match('/\bin\b|inch|zoll/', $t) ? 'in' : 'mm';
    if ($feld === 'schnee') return preg_match('/\bmm\b/', $t) ? 'mm' : (preg_match('/\bin\b|inch/', $t) ? 'in' : 'cm');
    return array_key_first(ws_import_einheiten()[$feld]);
}
function ws_import_zahl($s, $komma)
{
    $s = trim(str_replace(["\xc2\xa0", ' ', "'", '"'], '', (string)$s));
    if ($s === '' || $s === '-' || $s === '---' || $s === '--' || $s === '–' || strcasecmp($s, 'n/a') === 0 || strcasecmp($s, 'null') === 0) return null;
    if ($komma) { if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $s)) $s = str_replace('.', '', $s); $s = str_replace(',', '.', $s); }
    if (!is_numeric($s)) return null;
    $v = (float)$s;
    return ($v <= -9999 || $v >= 99999) ? null : $v;   // Fehlwert-Kennungen wie -9999
}
/** Text einer Zeile in UTF-8 */
function ws_import_utf8($z, $win) { $z = rtrim($z, "\r\n"); return $win ? mb_convert_encoding($z, 'UTF-8', 'Windows-1252') : $z; }

/** Datum/Zeit-Spalten einer Datenzeile erkennen: [art, datumIndex, zeitIndex, startIndex] */
function ws_import_zeitspalten(array $f)
{
    $a = trim($f[0] ?? ''); $b = trim($f[1] ?? '');
    $D = '/^\d{1,4}[.\-\/]\d{1,2}[.\-\/]\d{1,4}$/'; $T = '/^\d{1,2}:\d{2}(:\d{2})?$/';
    if (preg_match($D, $a) && preg_match($T, $b)) return ['getrennt', 0, 1, 2];
    if (preg_match('/^\d{1,4}[.\-\/]\d{1,2}[.\-\/]\d{1,4}[ T]\d{1,2}:\d{2}(:\d{2})?/', $a)) return ['zusammen', 0, 0, 1];
    if (preg_match('/^\d{9,11}$/', $a)) return ['unix', 0, 0, 1];
    if (preg_match('/^\d{12}(\d{2})?$/', $a)) return ['kompakt', 0, 0, 1];                // 202612051530
    return null;
}
/** Reihenfolge im Datum: dmy, mdy, ymd – aus Beispielwerten */
function ws_import_datumsart(array $daten)
{
    $erst = 0; $zweit = 0; $ymd = 0;
    foreach ($daten as $d) {
        $p = preg_split('/[.\-\/]/', $d); if (count($p) < 3) continue;
        if (strlen($p[0]) === 4) { $ymd++; continue; }
        if ((int)$p[0] > 12) $erst++; if ((int)$p[1] > 12) $zweit++;
    }
    if ($ymd) return 'ymd';
    if ($zweit > 0 && $erst === 0) return 'mdy';
    return 'dmy';
}
function ws_import_zeit($art, $datumsart, array $f, $sp)
{
    $tz = null;
    if ($art === 'unix') return (int)$f[0];
    if ($art === 'kompakt') { $s = $f[0]; return mktime((int)substr($s, 8, 2), (int)substr($s, 10, 2), (int)(substr($s, 12, 2) ?: 0), (int)substr($s, 4, 2), (int)substr($s, 6, 2), (int)substr($s, 0, 4)); }
    if ($art === 'zusammen') { if (!preg_match('/^(\S+)[ T](\d{1,2}):(\d{2})(?::(\d{2}))?/', trim($f[0]), $m)) return null; $d = $m[1]; $h = (int)$m[2]; $i = (int)$m[3]; $s = (int)($m[4] ?? 0); }
    else { $d = trim($f[$sp[1]] ?? ''); if (!preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', trim($f[$sp[2]] ?? ''), $m)) return null; $h = (int)$m[1]; $i = (int)$m[2]; $s = (int)($m[3] ?? 0); }
    $p = preg_split('/[.\-\/]/', $d); if (count($p) < 3) return null;
    if ($datumsart === 'ymd') [$y, $mo, $t] = $p; elseif ($datumsart === 'mdy') [$mo, $t, $y] = $p; else [$t, $mo, $y] = $p;
    $y = (int)$y; if ($y < 100) $y += $y < 70 ? 2000 : 1900;
    if (!checkdate((int)$mo, (int)$t, $y) || $h > 24 || $i > 59) return null;
    return mktime($h, $i, $s, (int)$mo, (int)$t, $y);
}

/**
 * Datei untersuchen → Vorschlag («Plan»): Format, Trennzeichen, Dezimalzeichen, Datumsart, Spalten mit Feld und Einheit,
 * Regen-Zählweise, Zeitraum, Intervall, Beispielzeilen.
 */
function ws_import_analyse($pfad)
{
    $fh = @fopen($pfad, 'rb'); if (!$fh) return ['fehler' => ws_t('Die Datei kann nicht gelesen werden.')];
    $kopf = fread($fh, 65536); $win = !mb_check_encoding(preg_replace('/[\x80-\xBF]+$/', '', $kopf), 'UTF-8');
    rewind($fh);
    $zeilen = []; $bom = false;
    while (count($zeilen) < 400 && ($z = fgets($fh)) !== false) {
        if (!$zeilen && strncmp($z, "\xEF\xBB\xBF", 3) === 0) { $z = substr($z, 3); $bom = true; }
        $z = ws_import_utf8($z, $win); if (trim($z) === '') continue; $zeilen[] = $z;
    }
    $groesse = filesize($pfad);
    // letzte Zeilen für den Zeitraum
    $ende = []; if (!feof($fh)) { fseek($fh, -min($groesse, 40000), SEEK_END); fgets($fh); while (($z = fgets($fh)) !== false) if (trim($z) !== '') $ende[] = ws_import_utf8($z, $win); }
    fclose($fh);
    if (!$zeilen) return ['fehler' => ws_t('Die Datei ist leer.')];
    // Trennzeichen
    $tr = ';'; $best = -1;
    foreach ([';', "\t", ','] as $t) { $c = 0; foreach (array_slice($zeilen, 0, 20) as $z) $c += substr_count($z, $t); if ($c > $best) { $best = $c; $tr = $t; } }
    if ($best < 10) {   // Text mit festen Spalten (WsWin «Text mit festen Spalten») → an Leerzeichen trennen
        $tr = ' ';
    }
    $teile = function ($z) use ($tr) { return $tr === ' ' ? preg_split('/\s{2,}|\t/', trim($z)) : str_getcsv($z, $tr, '"', '\\'); };
    // erste Datenzeile
    $erste = null; $sp = null;
    foreach ($zeilen as $i => $z) { $f = $teile($z); if ($tr === ' ') { $f = preg_split('/\s+/', trim($z)); } $s = ws_import_zeitspalten($f); if ($s) { $erste = $i; $sp = $s; break; } }
    if ($erste === null) return ['fehler' => ws_t('In der Datei wurde keine Zeile mit Datum und Uhrzeit gefunden. Bitte in WsWin «Text mit Trennzeichen» (Semikolon) wählen.')];
    if ($tr === ' ') $teile = function ($z) { return preg_split('/\s+/', trim($z)); };
    $namen = $erste > 0 ? $teile($zeilen[0]) : [];
    $einheiten = ($erste > 1) ? $teile($zeilen[1]) : [];
    // Format
    $format = 'csv';
    $cumulus = !$namen && $sp[0] === 'getrennt' && count($teile($zeilen[$erste])) >= 12;
    if ($cumulus) $format = 'cumulus';
    elseif ($namen && $einheiten && preg_grep('/^(°C|°F|%|hPa|mm|km\/h|m\/s|°|W\/m²|Bft|mph)$/u', array_map('trim', $einheiten))) $format = 'wswin';
    $basis = strtolower(basename($pfad));
    if (preg_match('/^exp\d|^ws_newdata|^y\d{4}\.txt$/', $basis)) $format = 'wswin';
    // Dezimalzeichen
    $daten = array_slice($zeilen, $erste, 300);
    $komma = false;
    if ($tr !== ',') { $k = 0; $p = 0; foreach ($daten as $z) { foreach (array_slice($teile($z), $sp[3]) as $w) { if (preg_match('/^-?\d+,\d+$/', trim($w))) $k++; elseif (preg_match('/^-?\d+\.\d+$/', trim($w))) $p++; } } $komma = $k > $p; }
    // Datumsart
    $ds = []; foreach ($daten as $z) { $f = $teile($z); $ds[] = $sp[0] === 'zusammen' ? preg_split('/[ T]/', trim($f[0]))[0] : trim($f[$sp[1]] ?? ''); }
    $datumsart = ws_import_datumsart($ds);
    if ($format === 'cumulus' && $datumsart === 'ymd') $datumsart = 'ymd'; elseif ($format === 'cumulus') $datumsart = 'dmy';
    // Spalten
    $anz = 0; foreach ($daten as $z) $anz = max($anz, count($teile($z)));
    $spalten = [];
    if ($format === 'cumulus') {
        // CumulusMX «Monthly log»: Datum, Zeit, Temp, Feuchte, Taupunkt, Wind (Mittel), Böe, Richtung, Regenrate, Regen heute, Luftdruck, Regenzähler, Innen …, UV (17), Solar (18)
        $C = [2 => 'temp', 3 => 'feuchte', 4 => 'taupunkt', 5 => 'wind', 6 => 'boe', 7 => 'richtung', 8 => 'regenRate', 9 => 'regen', 10 => 'druck', 17 => 'uv', 18 => 'solar'];
        $N = [2 => 'Temperature', 3 => 'Humidity', 4 => 'Dew point', 5 => 'Wind speed', 6 => 'Wind gust', 7 => 'Wind bearing', 8 => 'Rain rate', 9 => 'Rain today', 10 => 'Pressure', 11 => 'Rain counter', 12 => 'Inside temp', 13 => 'Inside humidity', 14 => 'Current gust', 15 => 'Wind chill', 16 => 'Heat index', 17 => 'UV index', 18 => 'Solar radiation'];
        for ($i = 2; $i < $anz; $i++) { $fd = $C[$i] ?? ''; $spalten[] = ['i' => $i, 'name' => $N[$i] ?? ('#' . ($i + 1)), 'einheit_text' => '', 'feld' => $fd, 'einheit' => $fd ? array_key_first(ws_import_einheiten()[$fd]) : '']; }
        foreach ($spalten as &$s) if ($s['feld'] === 'wind' || $s['feld'] === 'boe') $s['einheit'] = 'kmh'; unset($s);
    } else {
        $vergeben = [];
        for ($i = $sp[3]; $i < $anz; $i++) {
            $nm = trim((string)($namen[$i] ?? ('#' . ($i + 1)))); $ei = trim((string)($einheiten[$i] ?? ''));
            [$fd, $sc] = ws_import_feld($nm);
            // Spalte ohne Zahlen? (Text wie Windrichtung «NW») – nur Richtung lässt sich umwandeln
            $spalten[] = ['i' => $i, 'name' => $nm, 'einheit_text' => $ei, 'feld' => $fd, 'score' => $sc, 'einheit' => ws_import_einheit_erkennen($fd, $nm . ' ' . $ei)];
        }
        // pro Feld nur die beste Spalte
        $bester = []; foreach ($spalten as $k => $s) if ($s['feld'] && $s['score'] >= 2 && (!isset($bester[$s['feld']]) || $s['score'] > $spalten[$bester[$s['feld']]]['score'])) $bester[$s['feld']] = $k;
        foreach ($spalten as $k => &$s) { if (!$s['feld'] || ($bester[$s['feld']] ?? -1) !== $k) $s['feld'] = ''; unset($s['score']); } unset($s);
    }
    // Regen-Zählweise und Intervall aus den Beispielzeilen
    $plan = ['format' => $format, 'trenner' => $tr, 'komma' => $komma, 'datumsart' => $datumsart, 'zeitspalten' => $sp, 'kopfzeilen' => $erste, 'win' => $win, 'bom' => $bom, 'spalten' => $spalten,
        'regenart' => 'auto', 'raster' => 5, 'vorhandene' => 'behalten', 'nur_tage' => false];
    $probe = ws_import_probezeilen($plan, $daten, $teile);
    $plan['regen_erkannt'] = ws_import_regenart_erkennen($probe);
    $zeiten = array_column($probe, 'zeit'); sort($zeiten);
    $iv = []; for ($k = 1; $k < count($zeiten); $k++) { $d = $zeiten[$k] - $zeiten[$k - 1]; if ($d > 0) $iv[] = $d; }
    sort($iv); $intervall = $iv ? $iv[intdiv(count($iv), 2)] : 0;
    // Zeitraum
    $bis = null; foreach (array_reverse($ende ?: array_slice($zeilen, -5)) as $z) { $f = $teile($z); $t = ws_import_zeit($sp[0], $datumsart, $f, $sp); if ($t) { $bis = $t; break; } }
    $von = $zeiten ? $zeiten[0] : null;
    $zeilenGes = $intervall > 0 && $von && $bis ? (int)(($bis - $von) / $intervall) + 1 : count($probe);
    return ['plan' => $plan, 'signatur' => md5($format . '|' . $tr . '|' . implode('|', array_column($spalten, 'name'))), 'datei' => basename($pfad), 'groesse' => $groesse,
        'von' => $von, 'bis' => $bis, 'intervall' => $intervall, 'zeilen_schaetzung' => $zeilenGes, 'beispiel' => array_slice($probe, 0, 6),
        'roh' => array_slice($zeilen, 0, min(count($zeilen), $erste + 4))];
}
/** Zeilen nach Plan in Werte umwandeln (für Vorschau und Erkennung) */
function ws_import_probezeilen(array $plan, array $zeilen, $teile = null)
{
    $teile = $teile ?: ws_import_teiler($plan); $R = [];
    foreach ($zeilen as $z) { $r = ws_import_zeile($plan, $teile($z)); if ($r) $R[] = $r; }
    return $R;
}
function ws_import_teiler(array $plan)
{
    $tr = $plan['trenner'];
    return $tr === ' ' ? function ($z) { return preg_split('/\s+/', trim($z)); } : function ($z) use ($tr) { return str_getcsv($z, $tr, '"', '\\'); };
}
function ws_import_zeile(array $plan, array $f)
{
    $t = ws_import_zeit($plan['zeitspalten'][0], $plan['datumsart'], $f, $plan['zeitspalten']); if (!$t) return null;
    $r = ['zeit' => $t]; $RICHT = ['n' => 0, 'nno' => 22.5, 'nne' => 22.5, 'no' => 45, 'ne' => 45, 'ono' => 67.5, 'ene' => 67.5, 'o' => 90, 'e' => 90, 'oso' => 112.5, 'ese' => 112.5, 'so' => 135, 'se' => 135, 'sso' => 157.5, 'sse' => 157.5, 's' => 180, 'ssw' => 202.5, 'sw' => 225, 'wsw' => 247.5, 'w' => 270, 'wnw' => 292.5, 'nw' => 315, 'nnw' => 337.5];
    foreach ($plan['spalten'] as $s) {
        if (empty($s['feld'])) continue;
        $roh = $f[$s['i']] ?? '';
        $v = ws_import_zahl($roh, $plan['komma']);
        if ($v === null && $s['feld'] === 'richtung') { $k = strtolower(trim((string)$roh)); if (isset($RICHT[$k])) $v = (float)$RICHT[$k]; }
        $v = ws_import_umrechnen($s['feld'], $s['einheit'] ?? '', $v);
        // Plausibilität
        $G = ['temp' => [-80, 65], 'taupunkt' => [-90, 40], 'feuchte' => [0, 100], 'druck' => [850, 1100], 'wind' => [0, 400], 'boe' => [0, 450], 'richtung' => [0, 360], 'regen' => [0, 100000], 'regenRate' => [0, 1000], 'solar' => [0, 2000], 'uv' => [0, 20], 'schnee' => [0, 2000]];
        if ($v !== null && isset($G[$s['feld']]) && ($v < $G[$s['feld']][0] || $v > $G[$s['feld']][1])) $v = null;
        if (!isset($r[$s['feld']]) || $r[$s['feld']] === null) $r[$s['feld']] = $v;
    }
    if (($r['taupunkt'] ?? null) === null && isset($r['temp'], $r['feuchte']) && $r['feuchte'] > 0 && function_exists('ws_taupunkt')) { $tp = ws_taupunkt($r['temp'], $r['feuchte']); $r['taupunkt'] = $tp === null ? null : round($tp, 1); }
    return $r;
}
/** Regen: Menge pro Messung, Tageszähler oder Gesamtzähler? */
function ws_import_regenart_erkennen(array $probe)
{
    $v = []; foreach ($probe as $r) if (isset($r['regen']) && $r['regen'] !== null) $v[] = [$r['zeit'], $r['regen']];
    if (count($v) < 5) return 'intervall';
    usort($v, function ($a, $b) { return $a[0] - $b[0]; });
    $ab = 0; $abMitternacht = 0; $auf = 0; $max = 0;
    for ($i = 1; $i < count($v); $i++) {
        $d = $v[$i][1] - $v[$i - 1][1]; $max = max($max, $v[$i][1]);
        if ($d < -0.05) { $ab++; if (date('Y-m-d', $v[$i][0]) !== date('Y-m-d', $v[$i - 1][0]) || (int)date('G', $v[$i][0]) < 1) $abMitternacht++; }
        elseif ($d > 0.05) $auf++;
    }
    if ($ab === 0 && $auf > 0 && $max >= 20) return 'gesamt';
    if ($ab === 0 && $auf > 0) return 'tag';
    if ($ab > 0 && $ab === $abMitternacht) return 'tag';
    return 'intervall';
}

/* ===================================================================== Dateien und Pläne */
function ws_import_dateien()
{
    $d = ws_import_dir(); $L = [];
    foreach (scandir($d) ?: [] as $f) {
        if ($f[0] === '.' || !is_file("$d/$f") || !in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), WS_IMPORT_ENDUNGEN, true)) continue;
        $L[] = ['datei' => $f, 'groesse' => filesize("$d/$f"), 'zeit' => filemtime("$d/$f")];
    }
    usort($L, function ($a, $b) { return strnatcasecmp($a['datei'], $b['datei']); });
    return $L;
}
function ws_import_status() { return ws_json_lesen(ws_import_dir() . '/status.json', ['dateien' => [], 'plaene' => []]); }
function ws_import_status_speichern(array $S) { return ws_json_schreiben(ws_import_dir() . '/status.json', $S); }
function ws_import_pfad($datei) { $b = basename((string)$datei); return ($b !== '' && $b[0] !== '.' && is_file(ws_import_dir() . '/' . $b)) ? ws_import_dir() . '/' . $b : null; }

/** hochgeladene Dateien (auch ZIP) in daten/import ablegen */
function ws_import_hochladen()
{
    if (WS_DEMO) return ['fehler' => ws_t('Im Demo-Modus gesperrt.')];
    $d = ws_import_dir(); if (!is_dir($d) && !@mkdir($d, 0775, true)) return ['fehler' => ws_t('Der Ordner daten/import kann nicht angelegt werden.')];
    if (!is_file("$d/.htaccess")) @file_put_contents("$d/.htaccess", "Require all denied\nDeny from all\n");
    $F = $_FILES['dateien'] ?? null; $ok = []; $fehler = [];
    if (!$F || !is_array($F['name'])) return ['fehler' => ws_t('Keine Datei erhalten. Ist die Datei grösser als %s?', ini_get('upload_max_filesize'))];
    foreach ($F['name'] as $k => $name) {
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename((string)$name)); $tmp = $F['tmp_name'][$k];
        if ($F['error'][$k] !== UPLOAD_ERR_OK) { $fehler[] = $name . ': ' . ($F['error'][$k] === UPLOAD_ERR_INI_SIZE || $F['error'][$k] === UPLOAD_ERR_FORM_SIZE ? ws_t('zu gross (höchstens %s) – bitte per FTP in den Ordner daten/import laden', ini_get('upload_max_filesize')) : ws_t('Fehler beim Hochladen')); continue; }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext === 'zip') {
            if (!class_exists('ZipArchive')) { $fehler[] = $name . ': ' . ws_t('ZIP-Dateien kann dieser Webspace nicht öffnen – bitte entpackt hochladen.'); continue; }
            $z = new ZipArchive(); if ($z->open($tmp) !== true) { $fehler[] = $name . ': ' . ws_t('ZIP-Datei defekt.'); continue; }
            for ($i = 0; $i < $z->numFiles; $i++) {
                $n = $z->getNameIndex($i); $b = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename($n));
                if ($b === '' || $b[0] === '.' || substr($n, -1) === '/' || !in_array(strtolower(pathinfo($b, PATHINFO_EXTENSION)), WS_IMPORT_ENDUNGEN, true)) continue;
                $st = $z->getStream($n); if (!$st) continue; $out = @fopen("$d/$b", 'wb'); if (!$out) continue; stream_copy_to_stream($st, $out); fclose($out); fclose($st); $ok[] = $b;
            }
            $z->close(); continue;
        }
        if (!in_array($ext, WS_IMPORT_ENDUNGEN, true)) { $fehler[] = $name . ': ' . ws_t('nur CSV-, TXT-, DAT- oder LOG-Dateien'); continue; }
        if (@move_uploaded_file($tmp, "$d/$name")) $ok[] = $name; else $fehler[] = $name . ': ' . ws_t('konnte nicht gespeichert werden');
    }
    return ['ok' => $ok, 'fehler_liste' => $fehler];
}

/* ===================================================================== Übernehmen (in Schritten) */
/** neuen Auftrag anlegen: Dateien (in Zeitfolge), Pläne je Datei */
function ws_import_auftrag_neu(array $dateien, array $optionen)
{
    $S = ws_import_status(); $liste = [];
    foreach ($dateien as $f) {
        $p = ws_import_pfad($f); if (!$p) continue;
        $A = ws_import_analyse($p); if (!empty($A['fehler'])) continue;
        $plan = $S['plaene'][$A['signatur']] ?? $A['plan'];
        foreach (['regenart', 'raster', 'vorhandene', 'nur_tage'] as $k) if (array_key_exists($k, $optionen)) $plan[$k] = $optionen[$k];
        if (($plan['regenart'] ?? 'auto') === 'auto') $plan['regenart'] = $A['plan']['regen_erkannt'] ?? 'intervall';
        $liste[] = ['datei' => basename($p), 'von' => $A['von'] ?: 0, 'plan' => $plan];
    }
    usort($liste, function ($a, $b) { return $a['von'] <=> $b['von']; });
    $J = ['gestartet' => time(), 'liste' => $liste, 'pos' => 0, 'offset' => 0, 'carry' => null, 'stat' => ['zeilen' => 0, 'tage_neu' => 0, 'tage_uebersprungen' => 0, 'von' => null, 'bis' => null], 'fertig' => false];
    $J['station'] = ws_station();   // für welche Station (kern/mehrstation.php)
    $P = ['station' => ws_station(), 'zeit' => time(), 'dateien' => array_column($liste, 'datei'), 'neu' => [], 'ersetzt' => [], 'tage_vorher' => [], 'fertig' => false];
    ws_json_schreiben(ws_import_dir() . '/auftrag.json', $J);
    ws_json_schreiben(ws_import_dir() . '/protokoll.json', $P);
    return $J;
}

/** einen Schritt ausführen (höchstens ~8 Sekunden / 25 000 Zeilen) */
function ws_import_schritt()
{
    $d = ws_import_dir(); $J = ws_json_lesen("$d/auftrag.json", null); if (!$J) return ['fehler' => ws_t('Kein Auftrag.')];
    ws_station_setzen((string)($J['station'] ?? ''));
    if (!empty($J['fertig'])) return ['fertig' => true, 'stat' => $J['stat']];
    $P = ws_json_lesen("$d/protokoll.json", ['neu' => [], 'ersetzt' => [], 'tage_vorher' => []]);
    @set_time_limit(60); $start = microtime(true); $zeilenSchritt = 0;
    $vdir = ws_verlauf_dir(); if (!is_dir($vdir)) @mkdir($vdir, 0775, true);
    $tageNeu = [];                     // fertige Tage → tage.csv
    $puffer = [];                      // Tag → Zeilen (CSV-Text) zum Schreiben
    while ($J['pos'] < count($J['liste'])) {
        $E = $J['liste'][$J['pos']]; $plan = $E['plan']; $p = ws_import_pfad($E['datei']);
        if (!$p) { $J['pos']++; $J['offset'] = 0; continue; }
        $fh = fopen($p, 'rb'); fseek($fh, $J['offset']);
        $teile = ws_import_teiler($plan); $kopf = (int)$plan['kopfzeilen'];
        $C = $J['carry'] ?: ['tag' => null, 'summe' => 0.0, 'basis' => null, 'vor' => null, 'letzt' => 0, 'offen' => null, 'agg' => null, 'skip' => false, 'zeit' => 0, 'datei' => ''];
        if (($C['datei'] ?? '') !== $E['datei']) { $C['vor'] = null; $C['basis'] = null; $C['datei'] = $E['datei']; }   // neue Datei: Regenzähler nicht mit der vorigen Datei verrechnen
        $nr = $J['offset'] === 0 ? 0 : $kopf;   // Kopfzeilen nur am Dateianfang überspringen
        while (($z = fgets($fh)) !== false) {
            if (trim($z) === '') continue;
            if ($nr++ < $kopf && $J['offset'] === 0) continue;                       // Kopf- und Einheitenzeile
            $z = ws_import_utf8($z, !empty($plan['win']));
            $r = ws_import_zeile($plan, $teile($z)); if (!$r) continue;
            if ($r['zeit'] <= $C['zeit']) continue;                                    // doppelt (überlappende Dateien) oder Rücksprung (Sommerzeit)
            $tag = date('Y-m-d', $r['zeit']);
            if ($tag !== $C['tag']) {                                                  // neuer Tag
                if ($C['tag'] !== null) { ws_import_tag_abschliessen($C, $puffer, $tageNeu); }
                $C['tag'] = $tag; $C['summe'] = 0.0; $C['agg'] = ws_import_agg_neu(); $C['letzt'] = 0; $C['offen'] = null;
                $C['basis'] = null;
                $existiert = is_file("$vdir/$tag.csv") || (WS_DEMO);
                $vonUns = in_array($tag, $P['neu'], true) || in_array($tag, $P['ersetzt'], true);
                $C['skip'] = false;
                if ($existiert && !$vonUns) {
                    if (($plan['vorhandene'] ?? 'behalten') === 'ersetzen' && empty($plan['nur_tage'])) {
                        @mkdir("$d/vorher", 0775, true); @copy("$vdir/$tag.csv", "$d/vorher/$tag.csv"); @unlink("$vdir/$tag.csv"); $P['ersetzt'][] = $tag;
                    } else { $C['skip'] = true; $J['stat']['tage_uebersprungen']++; }
                } elseif (!$existiert && !$vonUns) { if (empty($plan['nur_tage'])) $P['neu'][] = $tag; $J['stat']['tage_neu']++; }
            }
            $C['zeit'] = $r['zeit'];
            // Regen → «Regen heute» (laufende Tagessumme)
            if (array_key_exists('regen', $r) && $r['regen'] !== null) {
                $v = $r['regen']; $art = $plan['regenart'] ?? 'intervall';
                if ($art === 'intervall') $C['summe'] += max(0, $v);
                elseif ($C['basis'] === null) {                                       // erster Wert des Tages
                    if ($art === 'tag') $C['basis'] = ($C['vor'] !== null && $C['vor'] > 0 && $v >= $C['vor'] && (int)date('G', $r['zeit']) < 1) ? $v : 0;   // Zähler noch nicht zurückgesetzt
                    else $C['basis'] = ($C['vor'] !== null && $C['vor'] <= $v) ? $C['vor'] : $v;                              // Gesamtzähler: Stand vom Vortag
                    $C['summe'] = max(0, $v - $C['basis']);
                } else {
                    if ($C['vor'] !== null && $v < $C['vor'] - 0.05) $C['basis'] = $v - $C['summe'];                         // Zähler zurückgesetzt → Summe läuft weiter
                    $C['summe'] = max(0, $v - $C['basis']);
                }
                $C['vor'] = $v; $r['regenHeute'] = round($C['summe'], 2);
            }
            unset($r['regen']);
            if (!$C['skip']) {
                ws_import_agg($C['agg'], $r);
                $raster = max(0, (int)($plan['raster'] ?? 5)) * 60;
                $zeile = ws_import_csvzeile($r);
                if (empty($plan['nur_tage'])) {
                    if ($raster === 0 || $r['zeit'] - $C['letzt'] >= $raster - 10) { $puffer[$tag][] = $zeile; $C['letzt'] = $r['zeit']; $C['offen'] = null; }
                    else $C['offen'] = $zeile;                                       // letzte Zeile des Tages nicht verlieren (Regensumme)
                }
                $J['stat']['zeilen']++;
                if ($J['stat']['von'] === null || $r['zeit'] < $J['stat']['von']) $J['stat']['von'] = $r['zeit'];
                if ($J['stat']['bis'] === null || $r['zeit'] > $J['stat']['bis']) $J['stat']['bis'] = $r['zeit'];
            }
            if (++$zeilenSchritt >= 25000 || microtime(true) - $start > 8) { $J['offset'] = ftell($fh); $J['carry'] = $C; fclose($fh); break 2; }
        }
        fclose($fh);
        $J['carry'] = $C; $J['pos']++; $J['offset'] = 0;
    }
    if ($J['pos'] >= count($J['liste'])) {                                              // alles gelesen: letzten Tag abschliessen
        $C = $J['carry']; if ($C && $C['tag'] !== null) ws_import_tag_abschliessen($C, $puffer, $tageNeu);
        $J['carry'] = null; $J['fertig'] = true; $P['fertig'] = true;
    }
    // Zeilen schreiben (an bestehende Tagesdatei dieses Imports anhängen)
    foreach ($puffer as $tag => $L) if ($L) @file_put_contents("$vdir/$tag.csv", implode("\n", $L) . "\n", FILE_APPEND | LOCK_EX);
    if ($tageNeu) ws_import_tage_eintragen($tageNeu, $P);
    ws_json_schreiben("$d/auftrag.json", $J); ws_json_schreiben("$d/protokoll.json", $P);
    $gesamt = 0; $erledigt = 0; foreach ($J['liste'] as $k => $E) { $g = @filesize(ws_import_dir() . '/' . $E['datei']) ?: 1; $gesamt += $g; if ($k < $J['pos']) $erledigt += $g; elseif ($k === $J['pos']) $erledigt += min($g, (int)$J['offset']); }
    return ['fertig' => !empty($J['fertig']), 'prozent' => $J['fertig'] ? 100 : (int)floor($erledigt * 100 / max(1, $gesamt)), 'datei' => $J['liste'][min($J['pos'], count($J['liste']) - 1)]['datei'] ?? '', 'stat' => $J['stat']];
}
function ws_import_csvzeile(array $r)
{
    $w = []; foreach (WS_SPALTEN as $k) $w[] = $k === 'zeit' ? (string)$r['zeit'] : (isset($r[$k]) && $r[$k] !== null ? (string)round($r[$k], 2) : '');
    return implode(';', $w);
}
function ws_import_agg_neu() { return ['t' => [null, null, 0, 0], 'f' => [0, 0], 'p' => [null, null], 'w' => null, 'b' => null, 'r' => null, 's' => null, 'u' => null, 'sn' => null, 'n' => 0]; }
function ws_import_agg(array &$A, array $r)
{
    $A['n']++;
    if (($r['temp'] ?? null) !== null) { $v = $r['temp']; $A['t'][0] = $A['t'][0] === null ? $v : max($A['t'][0], $v); $A['t'][1] = $A['t'][1] === null ? $v : min($A['t'][1], $v); $A['t'][2] += $v; $A['t'][3]++; }
    if (($r['feuchte'] ?? null) !== null) { $A['f'][0] += $r['feuchte']; $A['f'][1]++; }
    if (($r['druck'] ?? null) !== null) { $v = $r['druck']; $A['p'][0] = $A['p'][0] === null ? $v : max($A['p'][0], $v); $A['p'][1] = $A['p'][1] === null ? $v : min($A['p'][1], $v); }
    foreach (['w' => 'wind', 'b' => 'boe', 'r' => 'regenHeute', 's' => 'solar', 'u' => 'uv'] as $k => $f) if (($r[$f] ?? null) !== null) $A[$k] = $A[$k] === null ? $r[$f] : max($A[$k], $r[$f]);
    if (($r['schnee'] ?? null) !== null) $A['sn'] = $r['schnee'];
}
function ws_import_tag_abschliessen(array &$C, array &$puffer, array &$tageNeu)
{
    if ($C['skip'] || !$C['agg'] || !$C['agg']['n']) return;
    if ($C['offen'] !== null) { $puffer[$C['tag']][] = $C['offen']; $C['offen'] = null; }
    $A = $C['agg'];
    $rd = function ($v) { return $v === null ? null : round($v, 1); };
    $tageNeu[$C['tag']] = ['tag' => $C['tag'], 'tmax' => $rd($A['t'][0]), 'tmin' => $rd($A['t'][1]), 'tmit' => $A['t'][3] ? round($A['t'][2] / $A['t'][3], 1) : null, 'fmit' => $A['f'][1] ? round($A['f'][0] / $A['f'][1], 1) : null,
        'pmax' => $rd($A['p'][0]), 'pmin' => $rd($A['p'][1]), 'wmax' => $rd($A['w']), 'bmax' => $rd($A['b'] ?? $A['w']), 'regen' => $A['r'] !== null ? round($A['r'], 1) : null, 'smax' => $A['s'], 'uvmax' => $A['u'], 'schnee' => $A['sn'], 'n' => $A['n']];
}
/** Tageswerte in tage.csv eintragen (vorherige Werte fürs Rückgängigmachen merken) */
function ws_import_tage_eintragen(array $neu, array &$P)
{
    $f = ws_station_dir() . '/tage.csv'; $T = []; $kopf = implode(';', WS_TAG_SPALTEN);
    if (is_file($f)) foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) { $w = explode(';', $l, 2); if (preg_match('/^\d{4}-\d\d-\d\d$/', $w[0])) $T[$w[0]] = $l; }
    foreach ($neu as $tag => $x) {
        if (!array_key_exists($tag, $P['tage_vorher'])) $P['tage_vorher'][$tag] = $T[$tag] ?? null;
        $w = []; foreach (WS_TAG_SPALTEN as $k) $w[] = $x[$k] === null ? '' : (string)$x[$k]; $T[$tag] = implode(';', $w);
    }
    ksort($T, SORT_STRING);
    @file_put_contents($f . '.tmp', $kopf . "\n" . implode("\n", $T) . "\n", LOCK_EX); @rename($f . '.tmp', $f);
}
/** letzten Import rückgängig machen */
function ws_import_rueckgaengig()
{
    if (WS_DEMO) return ['fehler' => ws_t('Im Demo-Modus gesperrt.')];
    $d = ws_import_dir(); $P = ws_json_lesen("$d/protokoll.json", null); if (!$P) return ['fehler' => ws_t('Es gibt keinen Import, der rückgängig gemacht werden kann.')];
    ws_station_setzen((string)($P['station'] ?? ''));
    $v = ws_verlauf_dir(); $n = 0;
    foreach ((array)$P['neu'] as $tag) if (preg_match('/^\d{4}-\d\d-\d\d$/', $tag) && @unlink("$v/$tag.csv")) $n++;
    foreach ((array)$P['ersetzt'] as $tag) if (preg_match('/^\d{4}-\d\d-\d\d$/', $tag) && is_file("$d/vorher/$tag.csv")) { @rename("$d/vorher/$tag.csv", "$v/$tag.csv"); $n++; }
    $f = ws_station_dir() . '/tage.csv'; $T = [];
    if (is_file($f)) foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) { $w = explode(';', $l, 2); if (preg_match('/^\d{4}-\d\d-\d\d$/', $w[0])) $T[$w[0]] = $l; }
    foreach ((array)$P['tage_vorher'] as $tag => $alt) { if ($alt === null) unset($T[$tag]); else $T[$tag] = $alt; }
    ksort($T, SORT_STRING); @file_put_contents($f, implode(';', WS_TAG_SPALTEN) . "\n" . implode("\n", $T) . "\n", LOCK_EX);
    @unlink("$d/protokoll.json"); @unlink("$d/auftrag.json");
    return ['ok' => true, 'tage' => $n + count((array)$P['tage_vorher'])];
}

/* ===================================================================== JSON-Aktionen für den Admin */
function ws_import_aktion($a)
{
    $Q = json_decode((string)file_get_contents('php://input'), true) ?: [];
    $beispiel = WS_PAKET . '/assets/beispiel-wswin.csv';
    switch ($a) {
        case 'import_liste':
            $S = ws_import_status(); $L = WS_DEMO ? [['datei' => 'beispiel-wswin.csv', 'groesse' => filesize($beispiel), 'zeit' => filemtime($beispiel)]] : ws_import_dateien();
            $J = ws_json_lesen(ws_import_dir() . '/auftrag.json', null); $P = ws_json_lesen(ws_import_dir() . '/protokoll.json', null);
            return ['dateien' => $L, 'auftrag' => $J && empty($J['fertig']) ? ['pos' => $J['pos'], 'anzahl' => count($J['liste'])] : null,
                'letzter' => $P ? ['zeit' => ws_datum($P['zeit']), 'tage' => count($P['neu']) + count($P['ersetzt']) + count($P['tage_vorher']), 'fertig' => !empty($P['fertig'])] : null,
                'max' => ini_get('upload_max_filesize'), 'zip' => class_exists('ZipArchive'), 'demo' => (bool)WS_DEMO];
        case 'import_analyse':
            $p = WS_DEMO ? $beispiel : ws_import_pfad($Q['datei'] ?? ''); if (!$p) return ['fehler' => ws_t('Datei nicht gefunden.')];
            $A = ws_import_analyse($p); if (!empty($A['fehler'])) return $A;
            $S = ws_import_status(); if (isset($S['plaene'][$A['signatur']])) { $A['plan'] = array_merge($A['plan'], $S['plaene'][$A['signatur']]); $A['gespeichert'] = true; }
            if (!empty($Q['plan']) && is_array($Q['plan'])) $A['plan'] = ws_import_plan_pruefen(array_merge($A['plan'], $Q['plan']));
            // Vorschau mit dem (geänderten) Plan neu rechnen
            $fh = fopen($p, 'rb'); $Z = []; $i = 0; while (count($Z) < 12 && ($z = fgets($fh)) !== false) { if (trim($z) === '') continue; if ($i++ < $A['plan']['kopfzeilen']) continue; $Z[] = ws_import_utf8($z, !empty($A['plan']['win'])); } fclose($fh);
            $A['beispiel'] = array_slice(ws_import_probezeilen($A['plan'], $Z), 0, 6);
            foreach ($A['beispiel'] as &$b) $b['zeit_text'] = ws_datum($b['zeit']); unset($b);
            $A['von_text'] = $A['von'] ? ws_datum($A['von'], false) : ''; $A['bis_text'] = $A['bis'] ? ws_datum($A['bis'], false) : '';
            $A['felder'] = ws_import_feldnamen(); $A['einheiten'] = ws_import_einheiten();
            return $A;
        case 'import_plan':
            if (WS_DEMO) return ['ok' => true, 'demo' => true];
            $p = ws_import_pfad($Q['datei'] ?? ''); if (!$p || empty($Q['plan'])) return ['fehler' => ws_t('Datei nicht gefunden.')];
            $A = ws_import_analyse($p); if (!empty($A['fehler'])) return $A;
            $S = ws_import_status(); $S['plaene'][$A['signatur']] = ws_import_plan_pruefen(array_merge($A['plan'], (array)$Q['plan'])); ws_import_status_speichern($S);
            return ['ok' => true];
        case 'import_start':
            if (WS_DEMO) return ['fehler' => ws_t('Im Demo-Modus gesperrt.')];
            $dateien = array_values(array_filter((array)($Q['dateien'] ?? []), 'is_string')); if (!$dateien) $dateien = array_column(ws_import_dateien(), 'datei');
            $o = []; foreach (['regenart', 'raster', 'vorhandene', 'nur_tage'] as $k) if (isset($Q[$k])) $o[$k] = $Q[$k];
            $o = array_intersect_key(ws_import_plan_pruefen($o + ['spalten' => []]), $o);
            ws_autosicherung('vor-import', true);
            $J = ws_import_auftrag_neu($dateien, $o);
            return ['ok' => true, 'anzahl' => count($J['liste'])];
        case 'import_schritt':
            if (WS_DEMO) return ['fehler' => ws_t('Im Demo-Modus gesperrt.')];
            return ws_import_schritt();
        case 'import_rueckgaengig': return ws_import_rueckgaengig();
        case 'import_loeschen':
            if (WS_DEMO) return ['fehler' => ws_t('Im Demo-Modus gesperrt.')];
            $n = 0; foreach ((array)($Q['dateien'] ?? []) as $f) { $p = ws_import_pfad($f); if ($p && @unlink($p)) $n++; } return ['ok' => true, 'geloescht' => $n];
    }
    return ['fehler' => 'unbekannt'];
}
/** nur erlaubte Werte im Plan */
function ws_import_plan_pruefen(array $p)
{
    $p['regenart'] = in_array($p['regenart'] ?? '', ['auto', 'intervall', 'tag', 'gesamt'], true) ? $p['regenart'] : 'auto';
    $p['raster'] = in_array((int)($p['raster'] ?? 5), [0, 1, 5, 10, 15, 30, 60], true) ? (int)$p['raster'] : 5;
    $p['vorhandene'] = ($p['vorhandene'] ?? '') === 'ersetzen' ? 'ersetzen' : 'behalten';
    $p['nur_tage'] = !empty($p['nur_tage']);
    if (isset($p['komma'])) $p['komma'] = !empty($p['komma']);
    if (isset($p['datumsart']) && !in_array($p['datumsart'], ['dmy', 'mdy', 'ymd'], true)) $p['datumsart'] = 'dmy';
    $E = ws_import_einheiten();
    foreach ((array)($p['spalten'] ?? []) as $k => $s) {
        $f = (string)($s['feld'] ?? ''); if ($f !== '' && !in_array($f, WS_IMPORT_FELDER, true)) $f = '';
        $p['spalten'][$k]['feld'] = $f; $p['spalten'][$k]['i'] = (int)($s['i'] ?? 0);
        $p['spalten'][$k]['einheit'] = $f !== '' && isset($E[$f][$s['einheit'] ?? '']) ? $s['einheit'] : ($f !== '' ? array_key_first($E[$f]) : '');
        $p['spalten'][$k]['name'] = mb_substr((string)($s['name'] ?? ''), 0, 80); $p['spalten'][$k]['einheit_text'] = mb_substr((string)($s['einheit_text'] ?? ''), 0, 20);
    }
    return $p;
}
