<?php
/* WWV · Design 5 «Minimal» – viel Weissraum, Menü als Vollbild hinter einem Knopf · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<header class="m-kopf">
  <a class="m-marke" href="<?= ws_h(ws_link()) ?>"><?= ws_logo_html('m-logo') ?><span><?= ws_h(ws_titel()) ?></span></a>
  <button class="m-knopf" type="button" data-ws-menue-knopf aria-controls="m-nav" aria-expanded="false"><span class="m-striche" aria-hidden="true"><i></i><i></i></span><?= ws_t('Menü') ?></button>
</header>
<div id="m-nav" class="m-nav">
  <nav aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><?= ws_menue_html($SEITE['id']) ?></nav>
  <div class="m-nav-fuss"><span><?= ws_h((string)ws_e('station.ort')) ?></span><?= ws_sprachwahl_html() ?></div>
</div>
<main id="inhalt" class="m-haupt">
  <?php if ($SEITE['id'] !== 'start'): ?><h1 class="m-seitentitel"><?= ws_h(ws_tx($SEITE['titel'])) ?></h1><?php endif; ?>
  <?= $INHALT ?>
</main>
<footer class="m-fuss"><?= ws_fuss_html() ?></footer>
<?= ws_html_ende($D) ?>
</body>
</html>
