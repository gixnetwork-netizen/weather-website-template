<?php
/* WWV · Design 6 «Nostalgie» – Messing und Holz wie im alten Wetterhäuschen, Menü als Registerkarten · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
$o = ws_aktuell();
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<header class="n-kopf">
  <div class="n-innen">
    <div class="n-schild">
      <?= ws_logo_html('n-logo') ?>
      <div><a class="n-titel" href="<?= ws_h(ws_link()) ?>"><?= ws_h(ws_titel()) ?></a><p class="n-unter"><?= ws_h(ws_untertitel()) ?></p></div>
      <?php if (ws_sensor('temp')): ?><div class="n-thermo" aria-label="<?= ws_h(ws_t('Temperatur')) ?>"><span data-ws="temp"><?= ws_h(ws_fmt('temp', $o['temp'])) ?></span></div><?php endif; ?>
    </div>
    <?= ws_sprachwahl_html() ?>
  </div>
  <nav class="n-register" aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><div class="n-innen"><?= ws_menue_html($SEITE['id']) ?></div></nav>
</header>
<main id="inhalt" class="n-papier">
  <div class="n-innen">
    <?php if ($SEITE['id'] !== 'start'): ?><h1 class="n-seitentitel"><?= ws_h(ws_tx($SEITE['titel'])) ?></h1><?php endif; ?>
    <?= $INHALT ?>
  </div>
</main>
<footer class="n-fuss"><div class="n-innen"><?= ws_fuss_html() ?></div></footer>
<?= ws_html_ende($D) ?>
</body>
</html>
