<?php
/* WWV · Design 10 «Farbenfroh» – fröhlich, jede Messgrösse mit eigener Farbe, Menü als bunte Knöpfe · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
$o = ws_aktuell();
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<header class="f-kopf">
  <div class="f-innen">
    <a class="f-marke" href="<?= ws_h(ws_link()) ?>"><?= ws_logo_html('f-logo') ?: '<span class="f-sonne" aria-hidden="true"></span>' ?><span><b><?= ws_h(ws_titel()) ?></b><small><?= ws_h(ws_untertitel()) ?></small></span></a>
    <?php if (ws_sensor('temp')): ?><span class="f-temp" data-ws="temp"><?= ws_h(ws_fmt('temp', $o['temp'])) ?></span><?php endif; ?>
    <button class="f-knopf" type="button" data-ws-menue-knopf aria-controls="f-nav" aria-expanded="false"><span aria-hidden="true">☰</span> <?= ws_t('Menü') ?></button>
  </div>
  <nav id="f-nav" class="f-nav f-innen" aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><?= ws_menue_html($SEITE['id']) ?><?= ws_sprachwahl_html() ?></nav>
  <svg class="f-welle" viewBox="0 0 1440 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0 22 C 240 46 480 0 720 18 S 1200 40 1440 14 V40 H0 Z"/></svg>
</header>
<main id="inhalt" class="f-haupt f-innen">
  <?php if ($SEITE['id'] !== 'start'): ?><h1 class="f-seitentitel"><?= ws_h(ws_tx($SEITE['titel'])) ?></h1><?php endif; ?>
  <?= $INHALT ?>
</main>
<footer class="f-fuss"><div class="f-innen"><?= ws_fuss_html() ?></div></footer>
<?= ws_html_ende($D) ?>
</body>
</html>
