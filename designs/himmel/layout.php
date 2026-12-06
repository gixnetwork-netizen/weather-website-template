<?php
/* WWV · Design 11 «Himmel» – Himmel nach der Tageszeit am Standort, ziehende Wolken · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
$phase = 'tag'; $ll = function_exists('ws_station_ll') ? ws_station_ll() : null;
if ($ll) { $s = date_sun_info(time(), $ll[0], $ll[1]); $t = time();
    if (is_int($s['sunrise']) && is_int($s['sunset'])) $phase = $t < $s['sunrise'] - 2400 || $t > $s['sunset'] + 2400 ? 'nacht' : ($t < $s['sunrise'] + 3600 ? 'morgen' : ($t > $s['sunset'] - 3600 ? 'abend' : 'tag')); }
$o = ws_aktuell(); $regen = ($o['regenRate'] ?? 0) > 0;
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body class="h-phase-<?= $phase ?><?= $regen ? ' h-trueb' : '' ?>">
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<header class="h-himmel">
  <div class="h-wolken" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
  <?php if ($phase === 'nacht'): ?><div class="h-sterne" aria-hidden="true"></div><?php endif; ?>
  <div class="h-gestirn" aria-hidden="true"></div>
  <div class="h-leiste">
    <a class="h-marke" href="<?= ws_h(ws_link()) ?>"><?= ws_logo_html('h-logo') ?><span><b><?= ws_h(ws_titel()) ?></b><small><?= ws_h(ws_untertitel()) ?></small></span></a>
    <button class="h-knopf" type="button" data-ws-menue-knopf aria-controls="h-nav" aria-expanded="false"><span aria-hidden="true">☰</span> <?= ws_t('Menü') ?></button>
    <nav id="h-nav" class="h-nav" aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><?= ws_menue_html($SEITE['id']) ?><?= ws_sprachwahl_html() ?></nav>
  </div>
  <div class="h-titel">
    <?php if ($SEITE['id'] === 'start' && ws_sensor('temp') && $o['temp'] !== null): ?><p class="h-temp"><?= ws_h(ws_fmt('temp', $o['temp'])) ?></p><p class="h-ort"><?= ws_h(trim((string)ws_e('station.ort'))) ?></p>
    <?php else: ?><h1><?= ws_h(ws_tx($SEITE['titel'])) ?></h1><?php endif; ?>
  </div>
</header>
<main id="inhalt" class="h-haupt"><?= $INHALT ?></main>
<footer class="h-fuss"><?= ws_fuss_html() ?></footer>
<?= ws_html_ende($D) ?>
</body>
</html>
