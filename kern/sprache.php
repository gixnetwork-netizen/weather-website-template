<?php
/**
 * WWV · kern/sprache.php – Deutsch, Englisch, Französisch
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * ws_t('Deutscher Text', ...$werte) liefert den Text in der aktuellen Sprache (Platzhalter %s wie bei sprintf).
 * Texte der Webseite können im Admin unter «Texte» für jede Sprache überschrieben werden.
 * Die Übersetzungen stehen in kern/sprache_texte.php (Schlüssel = deutscher Text).
 */
const WS_SPRACHEN = ['de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français'];

/** aktuelle Sprache der Besucherseite: ?lang=…, sonst Browser, sonst Standard aus dem Admin */
function ws_sprache($neu = null)
{
    static $l = null;
    if ($neu !== null && isset(WS_SPRACHEN[$neu])) { $l = $neu; return $l; }
    if ($l !== null) return $l;
    $aktiv = array_values(array_intersect((array)ws_e('sprachen.aktiv'), array_keys(WS_SPRACHEN))) ?: ['de'];
    $q = strtolower(substr((string)($_GET['lang'] ?? ''), 0, 2));
    if (in_array($q, $aktiv, true)) return $l = $q;
    $std = (string)ws_e('sprachen.standard');
    if (!in_array($std, $aktiv, true)) $std = $aktiv[0];
    if (!isset($_GET['lang']) && preg_match_all('/([a-z]{2})(?:-[A-Za-z]+)?(?:;q=([\d.]+))?/', strtolower((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')), $m, PREG_SET_ORDER)) {
        $best = null; $bq = -1;
        foreach ($m as $x) { $qq = isset($x[2]) && $x[2] !== '' ? (float)$x[2] : 1.0; if (in_array($x[1], $aktiv, true) && $qq > $bq) { $best = $x[1]; $bq = $qq; } }
        if ($best) return $l = $best;
    }
    return $l = $std;
}

function ws_t($de, ...$werte)
{
    static $T = null;
    if ($T === null) $T = require WS_KERN . '/sprache_texte.php';
    $l = ws_sprache();
    $eigen = ws_e("texte.$l");                                          // eigene Texte aus dem Admin
    if (is_array($eigen) && isset($eigen[$de]) && trim((string)$eigen[$de]) !== '') $s = (string)$eigen[$de];
    elseif ($l === 'de' || !isset($T[$de])) $s = $de;
    else $s = (string)($T[$de][$l === 'en' ? 0 : 1] ?? $de);
    return $werte ? vsprintf($s, $werte) : $s;
}

/** mehrsprachiges Feld ['de'=>…, 'en'=>…, 'fr'=>…] → Text in der aktuellen Sprache (sonst Standardsprache, sonst Deutsch) */
function ws_tx($feld)
{
    if (!is_array($feld)) return (string)$feld;
    $l = ws_sprache();
    foreach ([$l, (string)ws_e('sprachen.standard'), 'de', 'en', 'fr'] as $k) if (isset($feld[$k]) && trim((string)$feld[$k]) !== '') return (string)$feld[$k];
    return '';
}

/** Adresse einer Seite (mit Sprache, falls nicht Standard) */
function ws_link($seite = 'start', array $zusatz = [])
{
    $q = [];
    if ($seite !== 'start') $q['seite'] = $seite;
    $l = ws_sprache(); if ($l !== (string)ws_e('sprachen.standard') || isset($_GET['lang'])) $q['lang'] = $l;
    if (!array_key_exists('station', $zusatz) && function_exists('ws_station') && ws_station() !== '') $zusatz['station'] = ws_station();   // gewählte Station behalten
    if (array_key_exists('station', $zusatz) && (string)$zusatz['station'] === '') unset($zusatz['station']);
    if (!array_key_exists('einheiten', $zusatz) && function_exists('ws_einheiten_wahl') && ws_einheiten_wahl() !== '') $zusatz['einheiten'] = ws_einheiten_wahl();   // Einheiten-Wahl des Besuchers behalten
    $q += $zusatz;
    return 'index.php' . ($q ? '?' . http_build_query($q) : '');
}

/** Datum und Uhrzeit in der Sprache der Seite */
function ws_datum($ts, $mitZeit = true)
{
    if (!$ts) return '–';
    $l = ws_sprache();
    $d = $l === 'en' ? date('j M Y', $ts) : date('d.m.Y', $ts);
    if ($l === 'en') { $mo = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']; $d = date('j', $ts) . ' ' . $mo[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts); }
    return $mitZeit ? $d . ', ' . date('H:i', $ts) : $d;
}
/** ausgeschriebenes Datum mit Wochentag, z. B. «Samstag, 5. Dezember 2026» (für Zeitungskopf u. ä.) */
function ws_datum_lang($ts)
{
    $l = ws_sprache(); $w = (int)date('w', $ts);
    $W = ['de' => ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'], 'en' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
        'fr' => ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi']];
    $m = ws_monatsname((int)date('n', $ts)); $j = date('j', $ts); $y = date('Y', $ts); $wt = $W[$l][$w] ?? $W['de'][$w];
    if ($l === 'en') return "$wt, $j $m $y";
    if ($l === 'fr') return ucfirst($wt) . ' ' . ($j === '1' ? '1er' : $j) . " $m $y";
    return "$wt, $j. $m $y";
}
function ws_monatsname($m)
{
    $N = ['de' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        'fr' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre']];
    return $N[ws_sprache()][(int)$m - 1] ?? (string)$m;
}
