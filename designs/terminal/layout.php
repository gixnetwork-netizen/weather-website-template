<?php
/* WWV · Design 12 «Terminal» – grüne Leuchtschrift wie ein alter Computer, Menü als Befehle · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
$benutzer = strtolower(preg_replace('/[^a-z0-9]/i', '', (string)ws_e('station.ort'))) ?: 'wetter';
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<div class="t-rahmen">
<header class="t-kopf">
  <a class="t-marke" href="<?= ws_h(ws_link()) ?>"><span class="t-prompt"><?= ws_h($benutzer) ?>@wetter:~$</span> <b><?= ws_h(ws_titel()) ?></b></a>
  <button class="t-knopf" type="button" data-ws-menue-knopf aria-controls="t-nav" aria-expanded="false">[ <?= ws_t('Menü') ?> ]</button>
</header>
<nav id="t-nav" class="t-nav" aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><?= ws_menue_html($SEITE['id']) ?><?= ws_sprachwahl_html() ?></nav>
<main id="inhalt" class="t-haupt">
  <h1 class="t-seitentitel"><span aria-hidden="true">&gt; </span><?= ws_h($SEITE['id'] === 'start' ? (ws_untertitel() ?: ws_tx($SEITE['titel'])) : ws_tx($SEITE['titel'])) ?><span class="t-cursor" aria-hidden="true">█</span></h1>
  <?= $INHALT ?>
</main>
<footer class="t-fuss"><?= ws_fuss_html() ?></footer>
</div>
<?= ws_html_ende($D) ?>
</body>
</html>
