<?php
/**
 * WWV · admin.php – Verwaltung Ihrer Wetter-Webseite
 * © 2026 Manuel Marmillod · https://marmillod.email · kostenlos für private, nicht-kommerzielle Webseiten (siehe LIZENZ.txt, Punkt 8: Wetterkarte)
 *
 * Beim ersten Aufruf legen Sie Benutzername und Passwort fest. Danach: Station & Software, Messwerte, Design, Seiten & Menü,
 * Texte, Bilder, News, Kontakt, Datenfreigabe, Sprachen, Sicherheit – zu jedem Bereich gibt es oben rechts eine Hilfe.
 */
require __DIR__ . '/kern/start.php';
require WS_KERN . '/seite.php';
require WS_KERN . '/stationen.php';
require WS_KERN . '/freigabe.php';
require WS_KERN . '/admin_kern.php';
require WS_KERN . '/admin_bereiche.php';
require WS_KERN . '/hilfe.php';
require WS_KERN . '/import.php';
require WS_KERN . '/admin_import.php';
require WS_KERN . '/admin_besucher.php';
require WS_KERN . '/admin_stationen.php';
require WS_KERN . '/admin_mehr.php';
require WS_KERN . '/senden.php';

ws_sitzung();
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// Sprache des Admins: Auswahl in der Sitzung, sonst Einstellung
if (isset($_GET['sprache']) && isset(WS_SPRACHEN[$_GET['sprache']])) $_SESSION['ws_admin_sprache'] = $_GET['sprache'];
ws_sprache((string)($_SESSION['ws_admin_sprache'] ?? (ws_e('sprachen.admin') ?: 'de')));

// Abmelden
if (isset($_GET['abmelden'])) { unset($_SESSION['ws_admin'], $_SESSION['ws_token']); session_regenerate_id(true); header('Location: admin.php'); exit; }

// Erster Start: Zugang anlegen · Anmelden
if (!WS_DEMO && !ws_zugang_vorhanden()) { ws_admin_einrichten(); exit; }
if (empty($_SESSION['ws_admin'])) { ws_admin_login(); exit; }
if (ws_nutzung_noetig()) { ws_admin_nutzung(); exit; }   // erster Login: werbefrei oder kommerziell, Lizenz und Wetterkarte annehmen (kern/nutzung.php)
ws_autosicherung('taeglich');
// mehrere Stationen: welche wird im Admin bearbeitet? (kern/mehrstation.php)
if (isset($_GET['station_waehlen'])) $_SESSION['ws_admin_station'] = preg_replace('/[^a-z0-9-]/', '', (string)$_GET['station_waehlen']);
$_SESSION['ws_admin_station'] = ws_station_setzen((string)($_SESSION['ws_admin_station'] ?? ''));   // höchstens einmal am Tag eine kleine Sicherung der Einstellungen

if (($_GET['aktion'] ?? '') === 'design_export' && hash_equals(ws_token(), (string)($_GET['t'] ?? ''))) { ws_design_export(); exit; }   // Design als Datei
// Kleine Abfragen für die Admin-Oberfläche (JSON) – weitere Benutzer nur, was ihre Rolle braucht (kern/admin_mehr.php)
if (isset($_GET['aktion']) && ws_rolle() !== 'admin') { $ak = (string)$_GET['aktion']; if (!(($ak === 'test' || $ak === 'davis') && ws_darf('station')) && !(strpos($ak, 'import_') === 0 && ws_darf('import'))) { http_response_code(403); exit; } }
if (isset($_GET['aktion'])) { ws_admin_aktion((string)$_GET['aktion']); exit; }

// Speichern
$MELDUNG = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') $MELDUNG = ws_admin_speichern();

$BEREICHE = array_filter(ws_admin_bereiche(), 'ws_darf', ARRAY_FILTER_USE_KEY);   // Rolle (kern/admin_mehr.php)
$B = (string)($_GET['bereich'] ?? 'uebersicht'); if (!isset($BEREICHE[$B])) $B = 'uebersicht';
ws_admin_seite($B, $BEREICHE, $MELDUNG);
