<?php
/**
 * WWV · kern/speicher.php – eigene Aufzeichnung der Messwerte als CSV (kein MySQL)
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 *   daten/verlauf/JJJJ-MM-TT.csv   alle 5 Minuten eine Zeile (zeit;temp;taupunkt;feuchte;druck;wind;boe;richtung;regenHeute;regenRate;solar;uv;schnee)
 *   daten/tage.csv                 je Tag: Höchst-/Tiefstwerte, Mittel, Regen, Wind … (für Statistik, Rekorde und lange Diagramme)
 * Die Aufzeichnung läuft, sobald jemand die Seite besucht (daten.php wird jede Minute abgefragt). Ohne Besucher: Cronjob auf daten.php
 * alle 5 Minuten (Anleitung, Abschnitt «Aufzeichnung»).
 */
const WS_SPALTEN = ['zeit', 'temp', 'taupunkt', 'feuchte', 'druck', 'wind', 'boe', 'richtung', 'regenHeute', 'regenRate', 'solar', 'uv', 'schnee'];
const WS_TAG_SPALTEN = ['tag', 'tmax', 'tmin', 'tmit', 'fmit', 'pmax', 'pmin', 'wmax', 'bmax', 'regen', 'smax', 'uvmax', 'schnee', 'n'];

function ws_verlauf_dir() { return ws_station_dir() . '/verlauf'; }

/** höchstens alle 5 Minuten eine Zeile anhängen (nur echte, aktuelle Werte) */
function ws_aufzeichnen(array $o)
{
    if (WS_DEMO || !ws_e('aufzeichnung') || empty($o['zeit']) || !empty($o['veraltet'])) return;
    $dir = ws_verlauf_dir(); if (!is_dir($dir) && !@mkdir($dir, 0775, true)) return;
    $mf = "$dir/letzte.txt"; $letzte = (int)@file_get_contents($mf);
    $z = (int)$o['zeit'];
    if ($z - $letzte < 290 || $z > time() + 600) return;
    $fh = @fopen($mf, 'c+'); if (!$fh) return;
    if (!flock($fh, LOCK_EX | LOCK_NB)) { fclose($fh); return; }
    $letzte = (int)stream_get_contents($fh);
    $neu = false;
    if ($z - $letzte >= 290) {
        $w = []; foreach (WS_SPALTEN as $k) $w[] = $k === 'zeit' ? (string)$z : ($o[$k] === null ? '' : (string)$o[$k]);
        @file_put_contents("$dir/" . date('Y-m-d', $z) . '.csv', implode(';', $w) . "\n", FILE_APPEND | LOCK_EX);
        ftruncate($fh, 0); rewind($fh); fwrite($fh, (string)$z); $neu = true;
        if (!empty($o['eigene'])) ws_eigen_aufzeichnen($z, (array)$o['eigene']);   // eigene Sensoren (kern/eigene.php)
    }
    flock($fh, LOCK_UN); fclose($fh);
    if ($neu && is_file(ws_station_dir() . '/senden.json')) {   // an Wetternetze weitersenden (kern/senden.php) – erst nach der Antwort an den Besucher
        $st = ws_station();
        register_shutdown_function(function () use ($o, $st) {
            if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
            @ignore_user_abort(true); @set_time_limit(60);
            require_once WS_KERN . '/senden.php';
            $alt = ws_station(); if ($st !== $alt) ws_station_setzen($st);
            try { ws_senden($o); } catch (Throwable $e) { error_log('WWV senden: ' . $e->getMessage()); }
            if ($st !== $alt) ws_station_setzen($alt);
        });
    }
}

/** Zeilen eines Tages [[zeit, temp, …], …] */
function ws_tag_zeilen($tag)
{
    if (WS_DEMO && function_exists('ws_demo_tag_zeilen')) return ws_demo_tag_zeilen($tag);
    $f = ws_verlauf_dir() . "/$tag.csv"; $R = [];
    if (!is_file($f)) return $R;
    foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
        $w = explode(';', $l); if (count($w) < 5) continue;
        $r = []; foreach (WS_SPALTEN as $i => $k) $r[] = isset($w[$i]) && $w[$i] !== '' && is_numeric($w[$i]) ? (float)$w[$i] : null;
        $r[0] = (int)$r[0]; $R[] = $r;
    }
    return $R;
}

/** Regen je Stunde aus «Regen heute» (setzt um Mitternacht auf 0 zurück) */
function ws_regen_stunden(array $zeilen)
{
    $iR = 8; $st = []; $vor = null;
    foreach ($zeilen as $r) {
        if ($r[$iR] === null) continue;
        if ($vor !== null) {
            $d = $r[$iR] - $vor[$iR];
            if (date('Y-m-d', $r[0]) !== date('Y-m-d', $vor[0]) || $d < 0) $d = $r[$iR] <= 0 ? 0 : min($r[$iR], max(0, $d));
            $h = (int)(ceil($r[0] / 3600) * 3600);
            $st[$h] = ($st[$h] ?? 0) + max(0, $d);
        }
        $vor = $r;
    }
    $rs = []; foreach ($st as $h => $mm) $rs[] = [$h, round($mm, 1)];
    return $rs;
}

/**
 * Verlauf für diagramme.js: bis 8 Tage alle Werte (5 Min.), bis 62 Tage Stundenmittel, darüber ein Wert pro Tag.
 * $bis = Ende (Unix-Zeit), Standard jetzt.
 */
function ws_verlauf($stunden, $bis = null)
{
    $bis = $bis ?: time(); $ab = $bis - $stunden * 3600;
    if ($stunden > 62 * 24) return ws_verlauf_tage($ab, $bis);
    $zeilen = [];
    for ($t = strtotime(date('Y-m-d', $ab)); $t <= $bis; $t += 86400) foreach (ws_tag_zeilen(date('Y-m-d', $t)) as $r) if ($r[0] >= $ab - 3600 && $r[0] <= $bis) $zeilen[] = $r;
    usort($zeilen, function ($a, $b) { return $a[0] - $b[0]; });
    $regen = array_values(array_filter(ws_regen_stunden($zeilen), function ($x) use ($ab) { return $x[0] > $ab; }));
    $zeilen = array_values(array_filter($zeilen, function ($r) use ($ab) { return $r[0] >= $ab; }));
    if ($stunden > 192) {                                                                        // Stundenmittel (Böe: Höchstwert)
        $H = [];
        foreach ($zeilen as $r) { $k = (int)(floor($r[0] / 3600) * 3600 + 1800); foreach ($r as $i => $x) if ($i && $x !== null) { $H[$k][$i][] = $x; } }
        $zeilen = [];
        foreach ($H as $k => $sp) { $r = [$k]; for ($i = 1; $i < count(WS_SPALTEN); $i++) { $a = $sp[$i] ?? []; $r[] = $a ? round(WS_SPALTEN[$i] === 'boe' ? max($a) : array_sum($a) / count($a), 1) : null; } $zeilen[] = $r; }
    }
    return ['spalten' => WS_SPALTEN, 'zeilen' => $zeilen, 'regenStunde' => $regen];
}
function ws_verlauf_tage($ab, $bis)
{
    $T = ws_tage(); $zeilen = []; $regen = [];
    foreach ($T as $tag => $x) {
        $t = strtotime("$tag 12:00"); if ($t < $ab || $t > $bis) continue;
        $zeilen[] = [$t, $x['tmit'], null, $x['fmit'], null, null, $x['bmax'], null, null, null, $x['smax'], $x['uvmax'], $x['schnee'], $x['tmax'], $x['tmin'], $x['wmax']];
        if ($x['regen'] !== null) $regen[] = [strtotime("$tag 23:59:59"), $x['regen']];
    }
    $sp = WS_SPALTEN; $sp[] = 'tmax'; $sp[] = 'tmin'; $sp[5] = 'wind_'; $sp[] = 'wind';
    return ['spalten' => $sp, 'zeilen' => $zeilen, 'regenStunde' => $regen, 'agg' => 'tag', 'zusatz' => ['temp' => 'mittel', 'wind' => 'max', 'boe' => 'max', 'solar' => 'max', 'uv' => 'max', 'feuchte' => 'mittel']];
}

/** Tageswerte aus einem Tag berechnen */
function ws_tag_berechnen($tag)
{
    $Z = ws_tag_zeilen($tag); if (!$Z) return null;
    $sp = array_flip(WS_SPALTEN); $c = function ($k) use ($Z, $sp) { $a = []; foreach ($Z as $r) if ($r[$sp[$k]] !== null) $a[] = $r[$sp[$k]]; return $a; };
    $mx = function ($a) { return $a ? max($a) : null; }; $mn = function ($a) { return $a ? min($a) : null; }; $mi = function ($a) { return $a ? round(array_sum($a) / count($a), 1) : null; };
    $t = $c('temp'); $f = $c('feuchte'); $p = $c('druck'); $w = $c('wind'); $b = $c('boe'); $r = $c('regenHeute'); $s = $c('solar'); $u = $c('uv'); $sn = $c('schnee');
    return ['tag' => $tag, 'tmax' => $mx($t), 'tmin' => $mn($t), 'tmit' => $mi($t), 'fmit' => $mi($f), 'pmax' => $mx($p), 'pmin' => $mn($p), 'wmax' => $mx($w), 'bmax' => $mx($b) ?? $mx($w),
        'regen' => $r ? round(max($r), 1) : null, 'smax' => $mx($s), 'uvmax' => $mx($u), 'schnee' => $sn ? end($sn) : null, 'n' => count($Z)];
}

/** alle Tageswerte ['JJJJ-MM-TT' => [...]] – fehlende abgeschlossene Tage werden nachgerechnet und in tage.csv gespeichert */
function ws_tage()
{
    static $C = [];
    $st = ws_station(); if (isset($C[$st])) return $C[$st];
    if (WS_DEMO && function_exists('ws_demo_tage')) return $C[$st] = ws_demo_tage();
    $f = ws_station_dir() . '/tage.csv'; $T = [];
    if (is_file($f)) foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $i => $l) {
        if ($i === 0 && ws_beginnt($l, 'tag')) continue;
        $w = explode(';', $l); if (!preg_match('/^\d{4}-\d\d-\d\d$/', $w[0] ?? '')) continue;
        $x = []; foreach (WS_TAG_SPALTEN as $j => $k) $x[$k] = $j === 0 ? $w[0] : (isset($w[$j]) && $w[$j] !== '' && is_numeric($w[$j]) ? (float)$w[$j] : null);
        $T[$w[0]] = $x;
    }
    $neu = false; $heute = date('Y-m-d');
    foreach (glob(ws_verlauf_dir() . '/*.csv') ?: [] as $df) {
        $tag = basename($df, '.csv'); if (!preg_match('/^\d{4}-\d\d-\d\d$/', $tag) || $tag >= $heute || isset($T[$tag])) continue;
        $x = ws_tag_berechnen($tag); if ($x) { $T[$tag] = $x; $neu = true; }
    }
    if ($neu) {
        ksort($T); $L = [implode(';', WS_TAG_SPALTEN)];
        foreach ($T as $x) { $w = []; foreach (WS_TAG_SPALTEN as $k) $w[] = $x[$k] === null ? '' : (string)$x[$k]; $L[] = implode(';', $w); }
        @file_put_contents($f, implode("\n", $L) . "\n", LOCK_EX);
    }
    $h = ws_tag_berechnen($heute); if ($h) $T[$heute] = $h;                                   // heute: laufend
    ksort($T);
    return $C[$st] = $T;
}

/** Rekorde und Monatswerte für die Statistik */
function ws_statistik()
{
    $T = ws_tage(); if (!$T) return null;
    $rek = function ($k, $max) use ($T) { $best = null; $tag = null; foreach ($T as $d => $x) if ($x[$k] !== null && ($best === null || ($max ? $x[$k] > $best : $x[$k] < $best))) { $best = $x[$k]; $tag = $d; } return $best === null ? null : [$best, $tag]; };
    $R = ['tmax' => $rek('tmax', true), 'tmin' => $rek('tmin', false), 'regen' => $rek('regen', true), 'bmax' => $rek('bmax', true), 'pmax' => $rek('pmax', true), 'pmin' => $rek('pmin', false),
        'smax' => $rek('smax', true), 'uvmax' => $rek('uvmax', true), 'erster' => array_key_first($T), 'tage' => count($T)];
    $M = [];
    foreach ($T as $d => $x) {
        $m = substr($d, 0, 7); $M[$m] = $M[$m] ?? ['tmax' => null, 'tmin' => null, 'tsum' => 0, 'tn' => 0, 'regen' => 0, 'rtage' => 0, 'frost' => 0, 'sommer' => 0, 'bmax' => null, 'n' => 0];
        $a = &$M[$m]; $a['n']++;
        if ($x['tmax'] !== null) { $a['tmax'] = $a['tmax'] === null ? $x['tmax'] : max($a['tmax'], $x['tmax']); if ($x['tmax'] >= 25) $a['sommer']++; }
        if ($x['tmin'] !== null) { $a['tmin'] = $a['tmin'] === null ? $x['tmin'] : min($a['tmin'], $x['tmin']); if ($x['tmin'] < 0) $a['frost']++; }
        if ($x['tmit'] !== null) { $a['tsum'] += $x['tmit']; $a['tn']++; }
        if ($x['regen'] !== null) { $a['regen'] += $x['regen']; if ($x['regen'] >= 1) $a['rtage']++; }
        if ($x['bmax'] !== null) $a['bmax'] = $a['bmax'] === null ? $x['bmax'] : max($a['bmax'], $x['bmax']);
        unset($a);
    }
    krsort($M);
    return ['rekorde' => $R, 'monate' => $M];
}
