<?php
/* WWV · Design 13 «Notizbuch» – liniertes Papier, Zettel mit Klebeband; dunkel = Wandtafel · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<header class="nb-kopf">
  <a class="nb-marke" href="<?= ws_h(ws_link()) ?>"><?= ws_logo_html('nb-logo') ?><span><b><?= ws_h(ws_titel()) ?></b><small><?= ws_h(ws_untertitel()) ?> · <?= ws_h(ws_datum_lang(time())) ?></small></span></a>
  <button class="nb-knopf" type="button" data-ws-menue-knopf aria-controls="nb-nav" aria-expanded="false">✎ <?= ws_t('Menü') ?></button>
  <nav id="nb-nav" class="nb-nav" aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><?= ws_menue_html($SEITE['id']) ?><?= ws_sprachwahl_html() ?></nav>
</header>
<main id="inhalt" class="nb-haupt">
  <?php if ($SEITE['id'] !== 'start'): ?><h1 class="nb-seitentitel"><?= ws_h(ws_tx($SEITE['titel'])) ?></h1><?php endif; ?>
  <?= $INHALT ?>
</main>
<footer class="nb-fuss"><?= ws_fuss_html() ?></footer>
<?= ws_html_ende($D) ?>
</body>
</html>
