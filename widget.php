<?php
/**
 * WWV · widget.php – kleines Wetter-Fenster zum Einbinden auf anderen Seiten (iframe, Code im Admin unter «Datenfreigabe»)
 * © 2026 Manuel Marmillod · https://marmillod.email
 *   widget.php?station=…&stil=hell|dunkel
 */
require __DIR__ . '/kern/start.php';
require WS_KERN . '/seite.php';
ws_station_aus_anfrage();
$o = ws_aktuell(); $dunkel = ($_GET['stil'] ?? '') === 'dunkel'; $n = fn($v, $d = 1) => $v === null ? '–' : number_format((float)$v, $d, ws_sprache() === 'en' ? '.' : ',', '');
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: public, max-age=120'); header('Content-Security-Policy: frame-ancestors *');
$link = (function_exists('ws_karte_basis') ? ws_karte_basis() : '') . ws_link('start');
?><!doctype html><html lang="<?= ws_sprache() ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><meta http-equiv="refresh" content="300">
<title><?= ws_h(ws_titel()) ?></title><style>
html,body{margin:0;height:100%}body{font:14px/1.35 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:<?= $dunkel ? '#0f172a' : '#fff' ?>;color:<?= $dunkel ? '#e2e8f0' : '#0f172a' ?>}
a{color:inherit;text-decoration:none;display:flex;flex-direction:column;height:100%;box-sizing:border-box;padding:12px 14px;border:1px solid <?= $dunkel ? '#1e293b' : '#e2e8f0' ?>;border-radius:12px}
b{font-size:.95rem}small{opacity:.7;font-size:.75rem}.t{font-size:2.4rem;font-weight:700;letter-spacing:-.02em;margin:4px 0}.w{display:flex;flex-wrap:wrap;gap:4px 12px;font-size:.85rem}.f{margin-top:auto;display:flex;justify-content:space-between;gap:8px}
</style></head><body><a href="<?= ws_h($link) ?>" target="_blank" rel="noopener"><b><?= ws_h(ws_tx(ws_e('station.titel'))) ?></b><small><?= ws_h((string)ws_e('station.ort')) ?></small>
<span class="t"><?= ws_h(ws_fmt('temp', $o['temp'])) ?></span><span class="w"><?php if ($o['feuchte'] !== null): ?><span>💧 <?= (int)$o['feuchte'] ?> %</span><?php endif ?><?php if ($o['wind'] !== null): ?><span>💨 <?= ws_h(ws_fmt('wind', $o['wind'])) ?></span><?php endif ?><?php if ($o['regenHeute'] !== null): ?><span>☔ <?= ws_h(ws_fmt('regenHeute', $o['regenHeute'])) ?></span><?php endif ?><?php if ($o['druck'] !== null): ?><span>⏲ <?= ws_h(ws_fmt('druck', $o['druck'])) ?></span><?php endif ?></span>
<span class="f"><small><?= !empty($o['zeit']) ? ws_h(ws_datum((int)$o['zeit'])) : ws_h(ws_t('Zurzeit keine Messwerte')) ?></small><small>WWV</small></span></a></body></html>
