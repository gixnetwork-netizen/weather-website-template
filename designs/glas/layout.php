<?php
/* WWV · Design 7 «Glas» – Farbverlauf, schwebende Glasflächen, Menü als Pille (auf dem Handy unten) · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<div class="g-licht" aria-hidden="true"><i></i><i></i><i></i></div>
<header class="g-kopf">
  <a class="g-marke" href="<?= ws_h(ws_link()) ?>"><?= ws_logo_html('g-logo') ?><span><b><?= ws_h(ws_titel()) ?></b><small><?= ws_h((string)ws_e('station.ort')) ?></small></span></a>
  <?= ws_sprachwahl_html() ?>
</header>
<nav class="g-pille" aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><?= ws_menue_html($SEITE['id']) ?></nav>
<main id="inhalt" class="g-haupt">
  <?php if ($SEITE['id'] !== 'start'): ?><h1 class="g-seitentitel"><?= ws_h(ws_tx($SEITE['titel'])) ?></h1><?php endif; ?>
  <?= $INHALT ?>
</main>
<footer class="g-fuss"><?= ws_fuss_html() ?></footer>
<?= ws_html_ende($D) ?>
</body>
</html>
