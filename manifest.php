<?php
/**
 * WWV · manifest.php – damit Besucher die Wetterseite wie eine App auf dem Handy installieren können («Zum Startbildschirm»)
 * © 2026 Manuel Marmillod · https://marmillod.email
 */
require __DIR__ . '/kern/start.php';
require WS_KERN . '/seite.php';
$D = ws_design(); $F = $D['farben']; $eig = (array)ws_e('design.farben');
$ic = ws_favicon_url();
$icons = [['src' => 'assets/symbol.svg', 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any']];
if ($ic !== '' && preg_match('/\.(png|webp|jpe?g)$/i', $ic)) array_unshift($icons, ['src' => $ic, 'sizes' => '512x512', 'type' => 'image/' . (preg_match('/\.png$/i', $ic) ? 'png' : (preg_match('/\.webp$/i', $ic) ? 'webp' : 'jpeg'))]);
header('Content-Type: application/manifest+json; charset=utf-8'); header('Cache-Control: public, max-age=3600');
echo json_encode(['name' => ws_titel(), 'short_name' => mb_substr(ws_titel(), 0, 20), 'description' => ws_untertitel(), 'lang' => ws_sprache(), 'start_url' => 'index.php', 'scope' => './', 'display' => 'standalone',
    'background_color' => (string)($eig['grund'] ?? $F['grund']), 'theme_color' => (string)($eig['kopf'] ?? $F['kopf']), 'icons' => $icons], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
