<?php
/**
 * WWV · rss.php – News und das aktuelle Wetter als RSS-Feed (für Feed-Reader)
 * © 2026 Manuel Marmillod · https://marmillod.email
 */
require __DIR__ . '/kern/start.php';
require WS_KERN . '/seite.php';
ws_station_aus_anfrage();
$basis = ws_karte_basis(); $titel = ws_titel(); $o = ws_aktuell();
$x = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
header('Content-Type: application/rss+xml; charset=utf-8'); header('Cache-Control: public, max-age=600');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>';
echo '<title>', $x($titel), '</title><link>', $x($basis), '</link><description>', $x(ws_untertitel() ?: ws_titel()), '</description><language>', ws_sprache(), '</language>';
if ($basis !== '') echo '<atom:link href="', $x($basis . 'rss.php'), '" rel="self" type="application/rss+xml"/>';
if (!empty($o['zeit'])) {
    $w = []; foreach (['temp', 'feuchte', 'wind', 'regenHeute'] as $k) if ($o[$k] !== null) $w[] = ws_fmt($k, $o[$k]);
    echo '<item><title>', $x(ws_s('Aktuelles Wetter', 'Current weather', 'Météo actuelle') . ': ' . implode(' · ', $w)), '</title><link>', $x($basis), '</link><guid isPermaLink="false">wetter-', (int)$o['zeit'], '</guid><pubDate>', date(DATE_RSS, (int)$o['zeit']), '</pubDate><description>', $x(preg_match('#<p class="ws-bericht">(.*?)</p>#s', ws_block_bericht([], []), $m) ? html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8') : ''), '</description></item>';
}
$N = array_filter((array)(ws_doc('news')['beitraege'] ?? []), fn($n) => empty($n['entwurf']) && (int)$n['zeit'] <= time()); usort($N, fn($a, $b) => (int)$b['zeit'] - (int)$a['zeit']);
foreach (array_slice($N, 0, 20) as $n) { $l = $basis . ws_link('news', ['beitrag' => $n['id']]);
    echo '<item><title>', $x(ws_tx($n['titel'])), '</title><link>', $x($l), '</link><guid>', $x($l), '</guid><pubDate>', date(DATE_RSS, (int)$n['zeit']), '</pubDate><description>', $x(mb_substr(trim(strip_tags(ws_tx($n['text']))), 0, 600)), '</description></item>'; }
echo '</channel></rss>';
