<?php
/**
 * WWV · kiosk.php – Vollbild-Anzeige für Fernseher, Tablet an der Wand oder Schaufenster: grosse Werte, Uhr, wechselt durch die Stationen
 * © 2026 Manuel Marmillod · https://marmillod.email
 *   kiosk.php?station=…   bestimmte Station · kiosk.php?wechsel=20   alle 20 Sekunden zur nächsten Station
 */
require __DIR__ . '/kern/start.php';
require WS_KERN . '/seite.php';
$alle = array_keys(ws_stationen()); $wechsel = max(0, min(600, (int)($_GET['wechsel'] ?? 30)));
$st = ws_station_aus_anfrage(); $i = array_search($st, $alle, true); $naechste = $alle[($i + 1) % count($alle)];
$o = ws_aktuell(); $D = ws_design(); $n = fn($v, $d = 1) => $v === null ? '–' : number_format((float)$v, $d, ws_sprache() === 'en' ? '.' : ',', '');
$weiter = count($alle) > 1 && $wechsel ? 'kiosk.php?wechsel=' . $wechsel . ($naechste !== '' ? '&station=' . rawurlencode($naechste) : '') : 'kiosk.php?wechsel=' . $wechsel . ($st !== '' ? '&station=' . rawurlencode($st) : '');
header('Content-Type: text/html; charset=utf-8');
$M0 = ws_messgroessen(); $u = function ($k, $v) use ($M0) { return $v === null ? '–' : number_format((float)ws_umr(ws_umr_art($k), $v), $M0[$k][2], ws_sprache() === 'en' ? '.' : ',', ''); };
$K = [['🌡', ws_t('Temperatur'), $u('temp', $o['temp']), ws_einh_text('t'), 'temp'], ['💧', ws_t('Luftfeuchte'), $n($o['feuchte'], 0), '%', 'feuchte'], ['💨', ws_t('Wind'), $u('wind', $o['wind']), ws_einh_text('w'), 'wind'], ['🌬', ws_t('Böen'), $u('boe', $o['boe']), ws_einh_text('w'), 'boe'],
    ['⏲', ws_t('Luftdruck'), $u('druck', $o['druck']), ws_einh_text('p'), 'druck'], ['☔', ws_t('Regen heute'), $u('regenHeute', $o['regenHeute']), ws_einh_text('r'), 'regen'], ['☀', ws_t('Sonnenstrahlung'), $n($o['solar'], 0), 'W/m²', 'solar'], ['🕶', ws_t('UV-Index'), $n($o['uv']), '', 'uv']];
?><!doctype html><html lang="<?= ws_sprache() ?>" class="ws-modus-dunkel"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<meta http-equiv="refresh" content="<?= count($alle) > 1 && $wechsel ? $wechsel : 60 ?>;url=<?= ws_h($weiter) ?>"><title><?= ws_h(ws_titel()) ?> – Kiosk</title><style>
:root{--a:<?= ws_h((string)(ws_e('design.farben.akzent') ?: $D['farben']['akzent'])) ?>}*{box-sizing:border-box}html,body{margin:0;height:100%;background:#020617;color:#f1f5f9;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;overflow:hidden;cursor:none}
main{height:100%;display:grid;grid-template-rows:auto 1fr auto;gap:2vh;padding:3vh 3vw}
header{display:flex;justify-content:space-between;align-items:baseline;gap:2vw}h1{margin:0;font-size:4.2vh;font-weight:700}h1 small{display:block;font-size:2.4vh;font-weight:400;opacity:.7}
.uhr{font-size:7vh;font-weight:300;font-variant-numeric:tabular-nums}.uhr small{display:block;font-size:2.2vh;text-align:right;opacity:.7}
.raster{display:grid;grid-template-columns:2fr 1fr 1fr;grid-template-rows:1fr 1fr;gap:2vh}
.k{background:linear-gradient(160deg,#0f172a,#111c33);border:1px solid #1e293b;border-radius:2.4vh;padding:2.4vh;display:flex;flex-direction:column;justify-content:space-between;min-width:0}
.k span{font-size:2.4vh;opacity:.75}.k b{font-size:8vh;font-weight:700;font-variant-numeric:tabular-nums;line-height:1}.k b small{font-size:3vh;font-weight:400;opacity:.7;margin-left:.4vw}
.k.gross{grid-row:span 2;background:linear-gradient(160deg,color-mix(in srgb,var(--a) 55%,#0f172a),#0f172a)}.k.gross b{font-size:22vh}
footer{display:flex;justify-content:space-between;font-size:2vh;opacity:.6}
@media (orientation:portrait){.raster{grid-template-columns:1fr 1fr;grid-template-rows:auto}.k.gross{grid-column:span 2;grid-row:auto}.k.gross b{font-size:14vh}}
</style></head><body><main>
<header><h1><?= ws_h(ws_tx(ws_e('station.titel'))) ?><small><?= ws_h(trim((string)ws_e('station.ort') . ' · ' . (int)ws_e('station.hoehe') . ' m', ' ·')) ?></small></h1><div class="uhr" id="uhr"><?= date('H:i') ?><small><?= ws_h(ws_datum_lang(time())) ?></small></div></header>
<div class="raster"><?php $z = 0; foreach ($K as [$ic, $t, $v, $e, $s]) { if ($s !== 'temp' && (!ws_sensor($s) || $v === '–')) continue;   // nur Werte, die es gibt if ($z++ >= 5) break; ?>
<div class="k<?= $s === 'temp' ? ' gross' : '' ?>"><span><?= $ic ?> <?= ws_h($t) ?></span><b><?= ws_h($v) ?><small><?= ws_h($e) ?></small></b></div><?php } ?></div>
<footer><span><?= !empty($o['zeit']) ? ws_h(ws_t('Stand') . ' ' . ws_datum((int)$o['zeit'])) . (!empty($o['veraltet']) ? ' · ' . ws_h(ws_t('Daten veraltet')) : '') : ws_h(ws_t('Zurzeit keine Messwerte')) ?></span><span>Wetter-Webseite-Vorlage · © Manuel Marmillod</span></footer>
</main><script>setInterval(function(){var d=new Date(),u=document.getElementById('uhr');u.firstChild.nodeValue=('0'+d.getHours()).slice(-2)+':'+('0'+d.getMinutes()).slice(-2);},10000);</script></body></html>
