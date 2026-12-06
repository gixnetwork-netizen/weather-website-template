<?php
/**
 * WWV · index.php – die Webseite für Besucher
 * © 2026 Manuel Marmillod · https://marmillod.email · kostenlos für private, nicht-kommerzielle Webseiten (siehe LIZENZ.txt, Punkt 8: Wetterkarte)
 * Hier müssen Sie nichts ändern: Inhalte, Seiten, Menü und Design stellen Sie im Admin ein (admin.php).
 */
require __DIR__ . '/kern/start.php';
require WS_KERN . '/seite.php';
ws_wartung_pruefen();        // Wartungsmodus: Besucher sehen nur einen Hinweis (kern/darstellung.php)
ws_station_aus_anfrage();   // ?station=… (mehrere Stationen, kern/mehrstation.php)
if (!is_file(WS_DATEN . '/zugang.json') && !WS_DEMO && !is_file(WS_DATEN . '/einstellungen.json')) { header('Location: admin.php'); exit; }   // frisch installiert → zuerst einrichten
ws_kontakt_verarbeiten();
$seiteId = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($_GET['seite'] ?? 'start'))) ?: 'start';
$SEITE = ws_seite_finden($seiteId);
if (!$SEITE || (!empty($SEITE['versteckt']) && !ws_admin_eingeloggt_still())) {
    http_response_code(404);
    $SEITE = ['id' => '404', 'titel' => ws_L('Seite nicht gefunden', 'Page not found', 'Page introuvable'), 'bloecke' => [['typ' => 'text', 'inhalt' => ws_L('<p>Diese Seite gibt es nicht (mehr). <a href="index.php">Zur Startseite</a></p>', '<p>This page does not exist (any more). <a href="index.php">Home page</a></p>', '<p>Cette page n\'existe pas (ou plus). <a href="index.php">Accueil</a></p>')]]];
}
$D = ws_design();
$INHALT = ws_bloecke_html($SEITE, $D);
if ($SEITE['id'] !== '404') ws_besucher_zaehlen($SEITE['id']);
ws_karte_melden_spaeter();   // höchstens einmal am Tag bei der Wetterkarte von wetter-uesslingen.ch anmelden (kern/wetterkarte.php, LIZENZ.txt Punkt 8)   // Besucherstatistik ohne Cookies (kern/besucher.php)
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
include WS_PAKET . '/designs/' . $D['key'] . '/layout.php';
