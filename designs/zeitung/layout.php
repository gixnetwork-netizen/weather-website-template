<?php
/* WWV · Design 3 «Zeitung» – Titelkopf wie eine Tageszeitung, Menü als Leiste darunter · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
$o = ws_aktuell();
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<header class="z-kopf">
  <div class="z-innen">
    <div class="z-zeile"><span><?= ws_h(ws_datum_lang(time())) ?></span><span><?= ws_h((string)ws_e('station.ort')) ?></span><?= ws_sprachwahl_html() ?></div>
    <a class="z-titel" href="<?= ws_h(ws_link()) ?>"><?= ws_logo_html('z-logo') ?><span><?= ws_h(ws_titel()) ?></span></a>
    <p class="z-unter"><?= ws_h(ws_untertitel()) ?><?php if (ws_sensor('temp') && $o['temp'] !== null): ?> · <b data-ws="temp"><?= ws_h(ws_fmt('temp', $o['temp'])) ?></b><?php endif; ?></p>
  </div>
  <nav class="z-nav" aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><div class="z-innen"><?= ws_menue_html($SEITE['id']) ?></div></nav>
</header>
<main id="inhalt" class="z-haupt z-innen">
  <?php if ($SEITE['id'] !== 'start'): ?><h1 class="z-seitentitel"><?= ws_h(ws_tx($SEITE['titel'])) ?></h1><?php endif; ?>
  <?= $INHALT ?>
</main>
<footer class="z-fuss"><div class="z-innen"><?= ws_fuss_html() ?></div></footer>
<?= ws_html_ende($D) ?>
</body>
</html>
