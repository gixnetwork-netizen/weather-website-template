<?php
/* WWV · Design 8 «Klassisch» – Kopfbalken, Menükasten links, Inhalt rechts · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
$o = ws_aktuell(); $bild = ws_kopfbild_url();
$mini = ['temp' => 'temp', 'feuchte' => 'feuchte', 'druck' => 'druck', 'wind' => 'wind', 'boe' => 'boe', 'regenHeute' => 'regen']; $MG = ws_messgroessen();
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<div class="kl-seite">
  <header class="kl-kopf"<?= $bild ? ' style="--kl-bild:url(\'' . ws_h(ws_abs_url($bild)) . '\')"' : '' ?>>
    <a class="kl-marke" href="<?= ws_h(ws_link()) ?>"><?= ws_logo_html('kl-logo') ?><span><b><?= ws_h(ws_titel()) ?></b><small><?= ws_h(ws_untertitel()) ?></small></span></a>
    <div class="kl-kopf-rechts"><span><?= ws_h(ws_datum(time(), false)) ?></span><?= ws_sprachwahl_html() ?></div>
  </header>
  <div class="kl-mitte">
    <aside class="kl-links">
      <section class="kl-kasten">
        <h2 class="kl-kasten-titel"><button class="kl-knopf" type="button" data-ws-menue-knopf aria-controls="kl-nav" aria-expanded="false"><?= ws_t('Menü') ?> <span aria-hidden="true">▾</span></button><span class="kl-nur-gross"><?= ws_t('Menü') ?></span></h2>
        <nav id="kl-nav" class="kl-nav" aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><?= ws_menue_html($SEITE['id']) ?></nav>
      </section>
      <section class="kl-kasten kl-aktuell">
        <h2 class="kl-kasten-titel"><?= ws_t('Aktuell') ?></h2>
        <table><?php foreach ($mini as $k => $sen): if (!ws_sensor($sen)) continue; ?>
          <tr><th><?= ws_h($MG[$k][0]) ?></th><td data-ws="<?= ws_h($k) ?>"><?= ws_h(ws_fmt($k, $o[$k] ?? null)) ?></td></tr>
        <?php endforeach; ?></table>
        <p class="ws-stand" data-ws-stand><?= ws_stand_text($o) ?></p>
      </section>
    </aside>
    <main id="inhalt" class="kl-inhalt">
      <h1 class="kl-seitentitel"><?= ws_h($SEITE['id'] === 'start' ? ws_t('Willkommen') : ws_tx($SEITE['titel'])) ?></h1>
      <?= $INHALT ?>
    </main>
  </div>
  <footer class="kl-fuss"><?= ws_fuss_html() ?></footer>
</div>
<?= ws_html_ende($D) ?>
</body>
</html>
