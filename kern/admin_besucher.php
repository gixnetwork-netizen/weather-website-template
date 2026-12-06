<?php
/**
 * WWV · kern/admin_besucher.php – Admin-Bereich «Besucher» (Statistik ohne Cookies, kern/besucher.php)
 * © 2026 Manuel Marmillod · https://marmillod.email
 */
function ws_bereich_besucher()
{
    $an = ws_besucher_an();
    echo ws_formular_anfang('besucher') . '<section class="a-karte"><h2>' . ws_t('Besucherstatistik') . '</h2><p>' . ws_t('Zählt, wie viele Leute Ihre Seite besuchen – ohne Cookies, ohne Google & Co. und ohne IP-Adressen zu speichern. Alles bleibt auf Ihrem Webspace. Die Datenschutzerklärung passt sich automatisch an.') . '</p>'
        . ws_f_schalter('an', ws_t('Besucherstatistik einschalten'), $an, ws_t('Bots und Sie selbst (angemeldet im Admin) werden nicht gezählt.')) . ws_speichern_knopf() . '</section></form>';
    if (!$an) return;
    $S = ws_besucher_summen(); $n = function ($x) { return number_format((int)$x, 0, '.', "'"); };
    $zr = (int)($_GET['zeitraum'] ?? 30); if (!in_array($zr, [7, 30, 90, 365], true)) $zr = 30;
    $Z = ws_besucher_zeitraum($zr); $G = ws_besucher_zeitraum(2)['reihe'][0] ?? [null, 0, 0];
    echo '<section class="a-karte"><div class="a-kennzahlen">'
        . '<div><span>' . ws_t('gerade online') . '</span><b>' . $n(ws_besucher_live()) . '</b></div>'
        . '<div><span>' . ws_t('heute') . '</span><b>' . $n($S['heute_besucher']) . '</b><small>' . ws_t('%s Aufrufe', $n($S['heute_aufrufe'])) . '</small></div>'
        . '<div><span>' . ws_t('gestern') . '</span><b>' . $n($G[1]) . '</b><small>' . ws_t('%s Aufrufe', $n($G[2])) . '</small></div>'
        . '<div><span>' . ws_t('%s Tage', $zr) . '</span><b>' . $n($Z['b']) . '</b><small>' . ws_t('%s Aufrufe', $n($Z['a'])) . '</small></div>'
        . '<div><span>' . ws_t('seit Beginn') . '</span><b>' . $n($S['besucher_ges']) . '</b><small>' . ($S['seit'] ? ws_t('seit %s', ws_datum(strtotime($S['seit']), false)) : '') . '</small></div></div>';
    echo '<div class="a-reiter">'; foreach ([7, 30, 90, 365] as $t) echo '<a href="admin.php?bereich=besucher&amp;zeitraum=' . $t . '" role="tab" aria-selected="' . ($t === $zr ? 'true' : 'false') . '" class="a-reiterlink">' . ($t === 365 ? ws_t('1 Jahr') : ws_t('%s Tage', $t)) . '</a>'; echo '</div>';
    echo ws_besucher_svg($Z['reihe']) . '<p class="a-legende"><i class="a-l1"></i> ' . ws_t('Besucher') . ' <i class="a-l2"></i> ' . ws_t('Seitenaufrufe') . '</p></section>';
    $liste = function ($titel, array $W, $namen = []) use ($n) {
        $sum = array_sum($W) ?: 1; $h = '<section class="a-karte"><h3>' . ws_h($titel) . '</h3>';
        if (!$W) return $h . '<p class="a-klein">–</p></section>';
        $h .= '<ul class="a-rangliste">';
        foreach (array_slice($W, 0, 12, true) as $k => $v) $h .= '<li><span>' . ws_h($namen[$k] ?? $k) . '</span><b>' . $n($v) . '</b><i style="width:' . round($v * 100 / $sum, 1) . '%"></i></li>';
        return $h . '</ul></section>';
    };
    $seiten = []; foreach (ws_seiten() as $s) $seiten[$s['id']] = ws_tx($s['titel']);
    echo '<div class="a-raster">' . $liste(ws_t('Beliebteste Seiten'), $Z['s'], $seiten) . $liste(ws_t('Woher die Besucher kommen'), $Z['r']) . $liste(ws_t('Geräte'), $Z['g'], ['handy' => ws_t('Handy'), 'tablet' => ws_t('Tablet'), 'computer' => ws_t('Computer')])
        . $liste(ws_t('Browser'), $Z['w']) . $liste(ws_t('Sprache des Browsers'), $Z['l'], ['de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français', 'it' => 'Italiano', 'es' => 'Español', 'nl' => 'Nederlands', '?' => '?'])
        . '<section class="a-karte"><h3>' . ws_t('Tageszeit') . '</h3>' . ws_besucher_stunden_svg($Z['h']) . '</section></div>';
    $M = ws_besucher_monate();
    if (count($M) > 1) { echo '<section class="a-karte"><h3>' . ws_t('Monate') . '</h3><div class="a-tabelle-rahmen"><table class="a-tabelle"><thead><tr><th>' . ws_t('Monat') . '</th><th>' . ws_t('Besucher') . '</th><th>' . ws_t('Seitenaufrufe') . '</th></tr></thead><tbody>';
        foreach (array_reverse($M, true) as $m => $v) echo '<tr><td>' . ws_h(ws_monatsname((int)substr($m, 5, 2)) . ' ' . substr($m, 0, 4)) . '</td><td>' . $n($v[0]) . '</td><td>' . $n($v[1]) . '</td></tr>';
        echo '</tbody></table></div></section>'; }
}
function ws_speichern_besucher() { $an = !empty($_POST['an']) ? 1 : 0; return ws_einstellungen_setzen(function ($E) use ($an) { $E['besucher']['an'] = $an; return $E; }) ? ws_ok() : ws_nichtok(); }

/** Balken (Besucher) und Linie (Aufrufe) als SVG */
function ws_besucher_svg(array $R)
{
    $W = 900; $H = 220; $l = 40; $r = 10; $o = 10; $u = 26; $n = count($R); if (!$n) return '';
    $max = max(1, max(array_column($R, 2)), max(array_column($R, 1)));
    $stufe = pow(10, floor(log10($max))); $max = ceil($max / $stufe) * $stufe;
    $bw = ($W - $l - $r) / $n; $y = function ($v) use ($H, $o, $u, $max) { return round($H - $u - ($H - $o - $u) * $v / $max, 1); };
    $s = '<svg class="a-besuchersvg" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . ws_h(ws_t('Besucher pro Tag')) . '">';
    for ($i = 0; $i <= 4; $i++) { $v = $max * $i / 4; $yy = $y($v); $s .= '<line x1="' . $l . '" x2="' . ($W - $r) . '" y1="' . $yy . '" y2="' . $yy . '" class="a-gitter"/><text x="' . ($l - 6) . '" y="' . ($yy + 4) . '" text-anchor="end">' . number_format($v, 0, '.', "'") . '</text>'; }
    $pts = [];
    foreach ($R as $i => [$t, $b, $a]) {
        $x = $l + $i * $bw; $s .= '<rect x="' . round($x + $bw * 0.15, 1) . '" y="' . $y($b) . '" width="' . round($bw * 0.7, 1) . '" height="' . round($H - $u - $y($b), 1) . '" class="a-balken"><title>' . ws_h(ws_datum(strtotime($t), false) . ': ' . $b . ' / ' . $a) . '</title></rect>';
        $pts[] = round($x + $bw / 2, 1) . ',' . $y($a);
        $schritt = max(1, (int)ceil($n / 10));
        if ($i % $schritt === 0) $s .= '<text x="' . round($x + $bw / 2, 1) . '" y="' . ($H - 8) . '" text-anchor="middle">' . date($n > 60 ? 'd.m.' : 'd.m.', strtotime($t)) . '</text>';
    }
    return $s . '<polyline points="' . implode(' ', $pts) . '" class="a-linie"/></svg>';
}
function ws_besucher_stunden_svg(array $h)
{
    $W = 360; $H = 120; $max = max(1, max($h)); $bw = $W / 24; $s = '<svg class="a-besuchersvg" viewBox="0 0 ' . $W . ' ' . ($H + 16) . '" role="img" aria-label="' . ws_h(ws_t('Aufrufe nach Tageszeit')) . '">';
    foreach ($h as $i => $v) { $hh = round(($H - 4) * $v / $max, 1); $s .= '<rect x="' . round($i * $bw + 1, 1) . '" y="' . ($H - $hh) . '" width="' . round($bw - 2, 1) . '" height="' . $hh . '" class="a-balken"><title>' . $i . ':00 – ' . $v . '</title></rect>'; if ($i % 6 === 0) $s .= '<text x="' . round($i * $bw + $bw / 2, 1) . '" y="' . ($H + 13) . '" text-anchor="middle">' . $i . '</text>'; }
    return $s . '</svg>';
}
