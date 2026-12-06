<?php
/* WWV · Design 2 «Cockpit» – dunkel, Menü als Seitenleiste links · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
$o = ws_aktuell();
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<div class="c-rahmen">
  <aside class="c-seite">
    <div class="c-oben">
      <a class="c-marke" href="<?= ws_h(ws_link()) ?>"><?= ws_logo_html('c-logo') ?: '<span class="c-punkt" aria-hidden="true"></span>' ?><span><b><?= ws_h(ws_titel()) ?></b><small><?= ws_h((string)ws_e('station.ort')) ?></small></span></a>
      <button class="c-knopf" type="button" data-ws-menue-knopf aria-controls="c-nav" aria-expanded="false" aria-label="<?= ws_h(ws_t('Menü')) ?>">☰</button>
    </div>
    <div id="c-nav" class="c-nav">
      <nav aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><?= ws_menue_html($SEITE['id']) ?></nav>
      <div class="c-live" aria-label="<?= ws_h(ws_t('Aktuell')) ?>">
        <?php if (ws_sensor('temp')): ?><div><span><?= ws_t('Temperatur') ?></span><b data-ws="temp"><?= ws_h(ws_fmt('temp', $o['temp'])) ?></b></div><?php endif; ?>
        <?php if (ws_sensor('wind')): ?><div><span><?= ws_t('Wind') ?></span><b data-ws="wind"><?= ws_h(ws_fmt('wind', $o['wind'])) ?></b></div><?php endif; ?>
        <?php if (ws_sensor('druck')): ?><div><span><?= ws_t('Luftdruck') ?></span><b data-ws="druck"><?= ws_h(ws_fmt('druck', $o['druck'])) ?></b></div><?php endif; ?>
        <p class="ws-stand" data-ws-stand><?= ws_stand_text($o) ?></p>
      </div>
      <?= ws_sprachwahl_html() ?>
    </div>
  </aside>
  <div class="c-haupt">
    <header class="c-leiste"><h1><?= ws_h($SEITE['id'] === 'start' ? ws_untertitel() ?: ws_titel() : ws_tx($SEITE['titel'])) ?></h1><span class="c-uhr" aria-hidden="true"><?= date('H:i') ?></span></header>
    <main id="inhalt"><?= $INHALT ?></main>
    <footer class="c-fuss"><?= ws_fuss_html() ?></footer>
  </div>
</div>
<script>setInterval(function(){var u=document.querySelector('.c-uhr');if(u){var d=new Date();u.textContent=('0'+d.getHours()).slice(-2)+':'+('0'+d.getMinutes()).slice(-2);}},15000);</script>
<?= ws_html_ende($D) ?>
</body>
</html>
