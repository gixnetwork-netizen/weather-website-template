<?php
/* WWV · Design 1 «Kacheln» – Menü oben, Inhalt als Kacheln · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<header class="k-kopf">
  <div class="k-innen">
    <a class="k-marke" href="<?= ws_h(ws_link()) ?>"><?= ws_logo_html('k-logo') ?><span><b><?= ws_h(ws_titel()) ?></b><small><?= ws_h(ws_untertitel()) ?></small></span></a>
    <button class="k-knopf" type="button" data-ws-menue-knopf aria-controls="k-nav" aria-expanded="false"><span aria-hidden="true">☰</span> <?= ws_t('Menü') ?></button>
    <nav id="k-nav" class="k-nav" aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><?= ws_menue_html($SEITE['id']) ?><?= ws_sprachwahl_html() ?></nav>
  </div>
</header>
<main id="inhalt" class="k-haupt">
  <?php if ($SEITE['id'] !== 'start'): ?><h1 class="k-seitentitel"><?= ws_h(ws_tx($SEITE['titel'])) ?></h1><?php endif; ?>
  <?= $INHALT ?>
</main>
<footer class="k-fuss"><?= ws_fuss_html() ?></footer>
<?= ws_html_ende($D) ?>
</body>
</html>
