<?php
/**
 * WWV – Homepage-Vorlagen für Wetterstationen · kern/start.php (wird von jeder Seite zuerst geladen)
 * © 2026 Manuel Marmillod · https://marmillod.email · kostenlos für private, nicht-kommerzielle Webseiten (siehe LIZENZ.txt, Punkt 8: Wetterkarte)
 *
 * Aufbau des Pakets:
 *   index.php      Webseite für Besucher (alle Seiten, Menü, Design)
 *   admin.php      Verwaltung (Login, Einstellungen, Seiten-Editor, News, Bilder …)
 *   daten.php      aktuelle Messwerte als JSON (für Instrumente und Live-Werte)
 *   verlauf.php    Messwerte über Zeit als JSON (für Diagramme)
 *   empfang.php    nimmt Daten an, die eine Station direkt schickt (Ecowitt, Wunderground-Protokoll, Ambient)
 *   kern/          Programm (nicht ändern)          designs/  die 13 Designs
 *   daten/         Ihre Einstellungen und Messwerte (CSV/JSON, kein MySQL) – vom Webserver beschreibbar
 *   bilder/        hochgeladene Bilder
 * Läuft mit PHP 7.4 bis 8.x, ohne Datenbank.
 */
if (defined('WS_VERSION')) return;
define('WS_VERSION', '1.20');
define('WS_KERN', __DIR__);
define('WS_PAKET', dirname(__DIR__));
if (!defined('WS_DATEN')) define('WS_DATEN', WS_PAKET . '/daten');          // Demos: eigener Datenordner
if (!defined('WS_BILDER')) define('WS_BILDER', WS_PAKET . '/bilder');
if (!defined('WS_URL')) define('WS_URL', '');                               // Adresse des Paketordners, von der aufgerufenen Seite aus (Demos: '../paket/wwv/')
if (!defined('WS_BILDER_URL')) define('WS_BILDER_URL', WS_URL . 'bilder/');       // Adresse des Bilderordners
if (!defined('WS_DEMO')) define('WS_DEMO', 0);                              // 1–13 = Demo-Seite (Änderungen nur in der Sitzung)

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', '0');

/* ---------- kleine Hilfen (auch für PHP 7.4) ---------- */
function ws_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function ws_enthaelt($h, $n) { return $n === '' || strpos((string)$h, (string)$n) !== false; }
function ws_beginnt($h, $n) { return strncmp((string)$h, (string)$n, strlen((string)$n)) === 0; }
function ws_zahl($s)
{
    if ($s === null || is_array($s) || is_bool($s)) return null;
    $s = trim(str_replace(',', '.', (string)$s));
    return $s === '' || !is_numeric($s) ? null : (float)$s;
}
function ws_json_lesen($f, $standard = [])
{
    if (!is_file($f)) return $standard;
    $j = json_decode((string)@file_get_contents($f), true);
    return is_array($j) ? $j : $standard;
}
function ws_json_schreiben($f, $daten)
{
    if (!is_dir(dirname($f))) @mkdir(dirname($f), 0775, true);
    $tmp = $f . '.tmp' . mt_rand(1000, 9999);
    $ok = @file_put_contents($tmp, json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX) !== false;
    if ($ok) $ok = @rename($tmp, $f); else @unlink($tmp);
    return $ok;
}
function ws_L($de, $en, $fr) { return ['de' => $de, 'en' => $en, 'fr' => $fr]; }
/** Text in der aktuellen Sprache (kurz) */
if (!function_exists('ws_s')) { function ws_s($de, $en, $fr) { $l = ws_sprache(); return $l === 'en' ? $en : ($l === 'fr' ? $fr : $de); } }
function ws_id($s) { $s = strtolower(trim((string)$s)); $s = strtr($s, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'à' => 'a', 'ç' => 'c']); return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-'); }

require WS_KERN . '/einstellungen.php';
require WS_KERN . '/mehrstation.php';
require WS_KERN . '/sprache.php';
require WS_KERN . '/quellen.php';
require WS_KERN . '/speicher.php';
require WS_KERN . '/eigene.php';
require WS_KERN . '/extras2.php';
require WS_KERN . '/symbole.php';
require WS_KERN . '/aktualisieren.php';

/* ---------- Sitzung (nur Admin und Demos brauchen sie; Besucher bekommen kein Cookie) ---------- */
function ws_sitzung()
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    if (headers_sent()) return;
    session_name('wetterseite' . (WS_DEMO ? 'demo' : ''));
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    @session_start();
}
/** nur wenn schon eine Sitzung besteht (Cookie da) – Besucher ohne Cookie bekommen keines */
function ws_sitzung_falls_da()
{
    $n = 'wetterseite' . (WS_DEMO ? 'demo' : '');
    if (!empty($_COOKIE[$n])) ws_sitzung();
}

@date_default_timezone_set((string)(ws_e('zeitzone') ?: 'Europe/Zurich'));

ws_version_pruefen();   // nach einem Update: einmalig Sicherung + Umstellungen (kern/aktualisieren.php)
