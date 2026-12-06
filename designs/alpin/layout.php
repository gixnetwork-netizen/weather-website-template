<?php
/* WWV · Design 4 «Alpin» – grosses Titelbild, Menü durchsichtig darüber · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
$o = ws_aktuell(); $bild = ws_kopfbild_url(); $start = $SEITE['id'] === 'start';
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<header class="a-held<?= $start ? ' a-held-gross' : '' ?>"<?= $bild ? ' style="--a-bild:url(\'' . ws_h(ws_abs_url($bild)) . '\')"' : '' ?>>
  <div class="a-leiste">
    <a class="a-marke" href="<?= ws_h(ws_link()) ?>"><?= ws_logo_html('a-logo') ?><b><?= ws_h(ws_titel()) ?></b></a>
    <button class="a-knopf" type="button" data-ws-menue-knopf aria-controls="a-nav" aria-expanded="false"><span aria-hidden="true">☰</span> <?= ws_t('Menü') ?></button>
    <nav id="a-nav" class="a-nav" aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><?= ws_menue_html($SEITE['id']) ?><?= ws_sprachwahl_html() ?></nav>
  </div>
  <div class="a-held-text">
    <?php if ($start): ?>
      <p class="a-ort"><?= ws_h((string)ws_e('station.ort')) ?><?= ws_e('station.hoehe') ? ' · ' . ws_h(ws_e('station.hoehe')) . ' m' : '' ?></p>
      <?php if (ws_sensor('temp')): ?><p class="a-temp" data-ws="temp"><?= ws_h(ws_fmt('temp', $o['temp'])) ?></p><?php endif; ?>
      <p class="a-unter"><?= ws_h(ws_untertitel()) ?></p>
    <?php else: ?>
      <h1 class="a-seitentitel"><?= ws_h(ws_tx($SEITE['titel'])) ?></h1>
    <?php endif; ?>
  </div>
</header>
<main id="inhalt" class="a-haupt"><?= $INHALT ?></main>
<footer class="a-fuss"><?= ws_fuss_html() ?></footer>
<?= ws_html_ende($D) ?>
</body>
</html>
