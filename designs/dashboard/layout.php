<?php
/* WWV · Design 9 «Dashboard» – dicht wie eine Leitstelle, Laufleiste mit allen Werten, Menü als Reiter · © 2026 Manuel Marmillod · https://marmillod.email */
if (!defined('WS_VERSION')) exit;
$o = ws_aktuell(); $MG = ws_messgroessen();
$leiste = ['temp' => 'temp', 'feuchte' => 'feuchte', 'taupunkt' => 'taupunkt', 'druck' => 'druck', 'wind' => 'wind', 'boe' => 'boe', 'regenHeute' => 'regen', 'solar' => 'solar', 'uv' => 'uv'];
?><!doctype html>
<html<?= ws_html_attr($D) ?>>
<head><?= ws_html_kopf($D, $SEITE) ?></head>
<body>
<a class="ws-springen" href="#inhalt"><?= ws_t('Zum Inhalt') ?></a>
<header class="d-kopf">
  <div class="d-zeile">
    <a class="d-marke" href="<?= ws_h(ws_link()) ?>"><?= ws_logo_html('d-logo') ?: '<span class="d-led" aria-hidden="true"></span>' ?><b><?= ws_h(ws_titel()) ?></b><small><?= ws_h((string)ws_e('station.ort')) ?></small></a>
    <span class="d-stand ws-stand" data-ws-stand><?= ws_stand_text($o) ?></span>
    <?= ws_sprachwahl_html() ?>
  </div>
  <div class="d-werte" aria-label="<?= ws_h(ws_t('Aktuell')) ?>">
    <?php foreach ($leiste as $k => $sen): if (!ws_sensor($sen) || !isset($MG[$k])) continue; ?>
      <div><span><?= ws_h($MG[$k][0]) ?></span><b data-ws="<?= ws_h($k) ?>"><?= ws_h(ws_fmt($k, $o[$k] ?? null)) ?></b></div>
    <?php endforeach; ?>
  </div>
  <nav class="d-reiter" aria-label="<?= ws_h(ws_t('Hauptmenü')) ?>"><?= ws_menue_html($SEITE['id']) ?></nav>
</header>
<main id="inhalt" class="d-haupt">
  <?php if ($SEITE['id'] !== 'start'): ?><h1 class="d-seitentitel"><?= ws_h(ws_tx($SEITE['titel'])) ?></h1><?php endif; ?>
  <?= $INHALT ?>
</main>
<footer class="d-fuss"><?= ws_fuss_html() ?></footer>
<?= ws_html_ende($D) ?>
</body>
</html>
