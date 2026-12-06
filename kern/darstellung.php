<?php
/**
 * WWV · kern/darstellung.php – Feinschliff fürs Design, Versionen, Wartungsmodus, Ausfall-Mail, Design weitergeben
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 *  - Darstellung: Schrift, Titelschrift, Ecken, Hintergrundbild, Animationen, Wetter-Effekt, Favicon, eigenes CSS – zusätzlich zu jedem Design
 *    (nur Schriften, die jedes Gerät schon hat: keine Verbindung zu Google Fonts o. ä.)
 *  - Versionen: vor jedem Speichern wird der alte Stand in daten/versionen/ gelegt (kern/einstellungen.php) – hier wiederherstellen
 *  - Wartungsmodus: Besucher sehen eine Hinweisseite (HTTP 503), angemeldete Admins die Seite
 *  - Ausfall-Mail: kommen länger keine Werte, geht eine E-Mail an den Betreiber (und eine, wenn sie wieder kommen)
 *  - Design weitergeben: Design, Farben, Symbole und Darstellung als Datei speichern und auf einer anderen WWV einlesen
 */
const WS_SCHRIFTEN = [
    '' => ['wie das Design', ''],
    'modern' => ['Modern (ohne Serifen)', 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif'],
    'humanist' => ['Freundlich (humanistisch)', '"Seravek", "Gill Sans Nova", Ubuntu, Calibri, "DejaVu Sans", source-sans-pro, sans-serif'],
    'rund' => ['Rund und weich', 'ui-rounded, "Hiragino Maru Gothic ProN", Quicksand, Comfortaa, Manjari, "Arial Rounded MT", Calibri, source-sans-pro, sans-serif'],
    'serif' => ['Klassisch (mit Serifen)', 'Charter, "Bitstream Charter", "Sitka Text", Cambria, Georgia, serif'],
    'alt' => ['Alte Schule (Buchschrift)', '"Iowan Old Style", "Palatino Linotype", "URW Palladio L", P052, Palatino, serif'],
    'technik' => ['Technisch (Monospace)', 'ui-monospace, "Cascadia Code", "Source Code Pro", Menlo, Consolas, "DejaVu Sans Mono", monospace'],
    'schmal' => ['Schmal (für viele Zahlen)', '"Avenir Next Condensed", "Arial Narrow", "Roboto Condensed", "Helvetica Neue Condensed", sans-serif-condensed, sans-serif'],
    'kraeftig' => ['Kräftig (Schlagzeilen)', 'Impact, Haettenschweiler, "Arial Narrow Bold", "Franklin Gothic Bold", sans-serif'],
];
const WS_ANIMATIONEN = ['' => 'keine', 'einblenden' => 'Blöcke sanft einblenden', 'heben' => 'Blöcke heben sich unter der Maus', 'beides' => 'einblenden und heben', 'gleiten' => 'von unten hereingleiten', 'zoom' => 'leicht heranzoomen'];
const WS_WETTEREFFEKTE = ['aus' => 'aus', 'auto' => 'automatisch nach dem aktuellen Wetter (Schnee, Regen, Sterne in klaren Nächten)', 'schnee' => 'immer Schneeflocken', 'regen' => 'immer Regen', 'sterne' => 'immer Sterne funkeln'];

function ws_darst() { return (array)ws_e('darstellung') + ['schrift' => '', 'titelschrift' => '', 'rundung' => '', 'hintergrund' => '', 'abdunkeln' => 0, 'animation' => '', 'wetter' => 'aus', 'favicon' => '']; }

/** CSS für die Besucherseite (nach design.css eingefügt) */
function ws_darstellung_css()
{
    $D = ws_darst(); $c = ''; $v = [];
    if (isset(WS_SCHRIFTEN[$D['schrift']]) && $D['schrift'] !== '') $v[] = '--ws-schrift:' . WS_SCHRIFTEN[$D['schrift']][1];
    if (isset(WS_SCHRIFTEN[$D['titelschrift']]) && $D['titelschrift'] !== '') $v[] = '--ws-titelschrift:' . WS_SCHRIFTEN[$D['titelschrift']][1];
    if ($D['rundung'] !== '' && is_numeric($D['rundung'])) $v[] = '--ws-radius:' . max(0, min(32, (int)$D['rundung'])) . 'px';
    if ($v) $c .= 'html[class]{' . implode(';', $v) . '}';
    if ($D['titelschrift'] !== '') $c .= 'h1,h2,h3,.ws-block>h2{font-family:var(--ws-titelschrift)}';
    if ($D['hintergrund'] !== '' && preg_match('/^[A-Za-z0-9._-]+$/', $D['hintergrund'])) {
        $u = ws_abs_url(ws_bild_url($D['hintergrund'])); $a = max(0, min(90, (int)$D['abdunkeln'])) / 100;
        $c .= 'html[class] body{background-image:' . ($a > 0 ? 'linear-gradient(rgba(0,0,0,' . $a . '),rgba(0,0,0,' . $a . ')),' : '') . 'url("' . str_replace(['"', '\\', "\n"], '', $u) . '");background-size:cover;background-position:center;background-attachment:fixed}';
    }
    $c .= ws_anim_css();
    $e = ws_wettereffekt_art();
    if ($e !== '') {
        $c .= '@media (prefers-reduced-motion:no-preference){.ws-effekt{position:fixed;inset:0;pointer-events:none;z-index:0;overflow:hidden}.ws-effekt i{position:absolute;top:-10vh;display:block}';
        if ($e === 'schnee') $c .= '.ws-effekt i{width:6px;height:6px;border-radius:50%;background:rgba(255,255,255,.85);box-shadow:0 0 4px rgba(120,160,200,.6);animation:ws-fall linear infinite}@keyframes ws-fall{to{transform:translate3d(30px,115vh,0)}}';
        elseif ($e === 'regen') $c .= '.ws-effekt i{width:1.5px;height:18px;background:linear-gradient(transparent,rgba(110,160,220,.7));animation:ws-fall linear infinite}@keyframes ws-fall{to{transform:translate3d(-20px,115vh,0)}}';
        else $c .= '.ws-effekt i{width:3px;height:3px;border-radius:50%;background:#fff;animation:ws-funkeln ease-in-out infinite alternate}@keyframes ws-funkeln{from{opacity:.1}to{opacity:.9}}';
        $c .= '}@media (prefers-reduced-motion:reduce){.ws-effekt{display:none}}';
    }
    $eig = ws_eigenes_css(); if ($eig !== '') $c .= "\n/* eigenes CSS (Admin → Design) */\n" . str_ireplace('</style', '<\/style', $eig);
    return $c;
}
/** Welcher Wetter-Effekt gilt gerade? */
function ws_wettereffekt_art()
{
    $w = (string)ws_darst()['wetter']; if ($w === 'aus' || $w === '') return '';
    if ($w !== 'auto') return in_array($w, ['schnee', 'regen', 'sterne'], true) ? $w : '';
    $o = ws_aktuell(); if (empty($o['zeit']) || !empty($o['veraltet'])) return '';
    if (($o['regenRate'] ?? 0) > 0) return ($o['temp'] ?? 5) <= 1 ? 'schnee' : 'regen';
    $ll = function_exists('ws_station_ll') ? ws_station_ll() : null;
    if ($ll) { $s = date_sun_info(time(), $ll[0], $ll[1]); $nacht = is_int($s['sunset']) && is_int($s['sunrise']) && (time() > $s['sunset'] + 3600 || time() < $s['sunrise'] - 3600);
        if ($nacht && ($o['feuchte'] ?? 100) < 85) return 'sterne'; }
    return '';
}
/** HTML der Effekt-Ebene (am Seitenanfang) */
function ws_wettereffekt_html()
{
    $e = ws_wettereffekt_art(); if ($e === '') return '';
    mt_srand(crc32(date('YmdH'))); $h = '<div class="ws-effekt" aria-hidden="true">'; $n = $e === 'sterne' ? 40 : ($e === 'regen' ? 60 : 45);
    for ($i = 0; $i < $n; $i++) {
        $l = mt_rand(0, 1000) / 10; $d = $e === 'regen' ? mt_rand(5, 12) / 10 : mt_rand(60, 160) / 10; $v = mt_rand(0, 200) / 10;
        $h .= '<i style="left:' . $l . '%;' . ($e === 'sterne' ? 'top:' . mt_rand(0, 900) / 10 . '%;animation-duration:' . mt_rand(15, 40) / 10 . 's' : 'animation-duration:' . $d . 's;animation-delay:-' . $v . 's') . '"></i>';
    }
    mt_srand(); return $h . '</div>';
}
function ws_eigenes_css() { $f = WS_DATEN . '/eigenes/eigen.css'; if (WS_DEMO) return (string)($_SESSION['ws_demo'][WS_DEMO]['css'] ?? ''); return is_file($f) ? (string)file_get_contents($f) : ''; }
function ws_favicon_url() { $f = (string)ws_darst()['favicon']; if ($f === '') $f = (string)ws_e('design.logo'); return $f !== '' ? ws_bild_url($f) : ''; }

/* ---------------------------------------------------------------- Animationen (06.12.2026)
 * Einblenden beim Laden oder beim Scrollen (verschiedene Effekte), Ausblenden beim Wegscrollen, nacheinander, Tempo,
 * Kopfbereich, Zahlen hochzählen, Wirkung unter der Maus, sanfter Seitenwechsel. Ohne JavaScript und bei «weniger Bewegung»
 * im Gerät bleibt alles sofort sichtbar (die Klasse ws-anim-an setzt erst wwv.js).
 */
const WS_ANIM_REIN = ['' => ['keine', 'none', 'aucune'], 'einblenden' => ['sanft einblenden', 'fade in', 'fondu'], 'unten' => ['von unten hereingleiten', 'slide up', 'glisser vers le haut'],
    'oben' => ['von oben hereingleiten', 'slide down', 'glisser vers le bas'], 'links' => ['von links', 'from the left', 'depuis la gauche'], 'rechts' => ['von rechts', 'from the right', 'depuis la droite'],
    'wechselnd' => ['abwechselnd links und rechts', 'alternating left and right', 'alterné gauche et droite'], 'zoom' => ['heranzoomen', 'zoom in', 'zoom avant'],
    'kippen' => ['aufkippen (3D)', 'tilt up (3D)', 'basculer (3D)'], 'unschaerfe' => ['aus der Unschärfe', 'from blur', 'depuis le flou'], 'aufklappen' => ['aufklappen', 'unfold', 'déplier']];
const WS_ANIM_KOPF = ['' => ['keine', 'none', 'aucune'], 'einblenden' => ['sanft einblenden', 'fade in', 'fondu'], 'oben' => ['von oben', 'from above', 'depuis le haut'],
    'zoom' => ['heranzoomen', 'zoom in', 'zoom avant'], 'wischen' => ['aufdecken (Wischen)', 'reveal (wipe)', 'dévoiler (balayage)']];
const WS_ANIM_HOVER = ['' => ['keine', 'none', 'aucune'], 'heben' => ['heben', 'lift', 'soulever'], 'leuchten' => ['leuchten (Akzentfarbe)', 'glow (accent colour)', 'lueur (couleur d’accent)'], 'wachsen' => ['leicht wachsen', 'grow slightly', 'grossir légèrement']];
const WS_ANIM_TEMPO = ['schnell' => [.35, 'schnell', 'fast', 'rapide'], 'normal' => [.6, 'normal', 'normal', 'normal'], 'langsam' => [1, 'langsam', 'slow', 'lent']];

/** Einstellungen der Animationen – frühere Einstellung «animation» wird übernommen */
function ws_anim(): array
{
    $D = ws_darst(); $A = is_array($D['anim'] ?? null) ? $D['anim'] : null;
    if ($A === null) {                                                                   // bis WWV 1.19: ein einziges Auswahlfeld
        $alt = (string)$D['animation'];
        $A = ['rein' => ['einblenden' => 'einblenden', 'beides' => 'einblenden', 'gleiten' => 'unten', 'zoom' => 'zoom'][$alt] ?? '', 'hover' => in_array($alt, ['heben', 'beides'], true) ? 'heben' : '',
            'ausloesen' => $alt !== '' ? 'laden' : 'scroll', 'folge' => 1];
    }
    return $A + ['rein' => '', 'ausloesen' => 'scroll', 'raus' => 0, 'tempo' => 'normal', 'folge' => 1, 'kopf' => '', 'zaehlen' => 0, 'hover' => '', 'seitenwechsel' => 0];
}

/** Attribut für <html>, das wwv.js liest */
function ws_anim_attr(): string
{
    $A = ws_anim();
    if ($A['rein'] === '' && !$A['zaehlen']) return '';
    return ' data-ws-anim="' . ws_h(implode('|', [$A['rein'], $A['ausloesen'], (int)$A['raus'], (int)$A['folge'], (int)$A['zaehlen'], WS_ANIM_TEMPO[$A['tempo']][0] ?? .6])) . '"';
}

function ws_anim_css(): string
{
    $A = ws_anim(); $t = (WS_ANIM_TEMPO[$A['tempo']][0] ?? .6) . 's'; $c = '';
    $ziel = 'html.ws-anim-an .ws-bloecke>.ws-block,html.ws-anim-an .ws-news-eintrag,html.ws-anim-an .ws-galerie-bild';
    $T = ['einblenden' => '', 'unten' => 'translateY(36px)', 'oben' => 'translateY(-36px)', 'links' => 'translateX(-48px)', 'rechts' => 'translateX(48px)', 'wechselnd' => 'translateX(-48px)',
        'zoom' => 'scale(.9)', 'kippen' => 'perspective(900px) rotateX(22deg)', 'unschaerfe' => 'scale(1.02)', 'aufklappen' => 'scaleY(.55)'];
    if ($A['rein'] !== '' && isset($T[$A['rein']])) {
        $tr = $T[$A['rein']];
        $c .= $ziel . '{opacity:0;' . ($tr !== '' ? 'transform:' . $tr . ';' : '') . ($A['rein'] === 'unschaerfe' ? 'filter:blur(10px);' : '')
            . (in_array($A['rein'], ['kippen', 'aufklappen'], true) ? 'transform-origin:50% 0;' : '') . 'transition:opacity ' . $t . ' ease,transform ' . $t . ' cubic-bezier(.2,.75,.25,1),filter ' . $t . ' ease;will-change:opacity,transform}';
        if ($A['rein'] === 'wechselnd') $c .= 'html.ws-anim-an .ws-bloecke>.ws-block:nth-child(even){transform:translateX(48px)}';
        $c .= str_replace(',', '.ws-sicht,', $ziel) . '.ws-sicht{opacity:1;transform:none;filter:none}';
    }
    $K = ['einblenden' => 'opacity:0', 'oben' => 'opacity:0;transform:translateY(-28px)', 'zoom' => 'opacity:0;transform:scale(.85)', 'wischen' => 'clip-path:inset(0 100% 0 0)'];
    if (isset($K[$A['kopf']])) {
        $c .= '@keyframes ws-kopf{from{' . $K[$A['kopf']] . '}to{opacity:1;transform:none;clip-path:inset(0 0 0 0)}}'
            . '.ws-gruss>*,.ws-kopf h1,.ws-kopf .ws-titel{animation:ws-kopf calc(' . $t . ' * 1.4) cubic-bezier(.2,.75,.25,1) backwards}';
        for ($i = 2; $i <= 6; $i++) $c .= '.ws-gruss>*:nth-child(' . $i . '){animation-delay:' . round(($i - 1) * 0.12, 2) . 's}';
    }
    $H = ['heben' => 'transform:translateY(-4px);box-shadow:0 14px 34px rgba(0,0,0,.14)', 'leuchten' => 'box-shadow:0 0 0 2px var(--ws-akzent),0 10px 30px color-mix(in srgb,var(--ws-akzent) 35%,transparent)', 'wachsen' => 'transform:scale(1.015)'];
    if (isset($H[$A['hover']])) $c .= '.ws-bloecke>.ws-block{transition:transform .25s ease,box-shadow .25s ease}html .ws-bloecke>.ws-block.ws-sicht:hover,html:not(.ws-anim-an) .ws-bloecke>.ws-block:hover{' . $H[$A['hover']] . '}';
    if ($A['seitenwechsel']) $c .= '@view-transition{navigation:auto}::view-transition-old(root),::view-transition-new(root){animation-duration:.35s}';
    return $c !== '' ? '@media (prefers-reduced-motion:no-preference){' . $c . '}' : '';
}

/** Admin: Abschnitt «Animationen» mit Vorschau zum Abspielen */
function ws_anim_admin_html(): string
{
    $A = ws_anim(); $o = function (array $L) { $r = []; foreach ($L as $k => $v) $r[$k] = ws_s($v[0], $v[1], $v[2]); return $r; };
    $tempo = []; foreach (WS_ANIM_TEMPO as $k => $v) $tempo[$k] = ws_s($v[1], $v[2], $v[3]);
    return '<fieldset class="a-anim"><legend>🎬 ' . ws_s('Animationen', 'Animations', 'Animations') . '</legend>'
        . '<p class="a-klein">' . ws_s('Wie die Kästen erscheinen und verschwinden. Wer im Gerät «weniger Bewegung» eingestellt hat, sieht keine Animation – die Inhalte sind immer sofort lesbar.', 'How the boxes appear and disappear. Visitors who chose «reduce motion» on their device see no animation – content is always readable straight away.', 'Comment les cadres apparaissent et disparaissent. Les visiteurs ayant choisi « réduire les animations » n’en voient aucune – le contenu reste toujours lisible.') . '</p>'
        . '<div class="a-zwei">'
        . ws_f_wahl('anim_rein', ws_s('Kästen erscheinen', 'Boxes appear', 'Apparition des cadres'), $o(WS_ANIM_REIN), $A['rein'])
        . ws_f_wahl('anim_ausloesen', ws_s('Wann', 'When', 'Quand'), ['scroll' => ws_s('beim Scrollen, sobald sichtbar', 'while scrolling, when visible', 'au défilement, quand visible'), 'laden' => ws_s('alle beim Laden der Seite', 'all when the page loads', 'tous au chargement')], $A['ausloesen'])
        . ws_f_wahl('anim_tempo', ws_s('Tempo', 'Speed', 'Vitesse'), $tempo, $A['tempo'])
        . ws_f_wahl('anim_kopf', ws_s('Kopfbereich (Begrüssung, Titel)', 'Header (greeting, title)', 'En-tête (accueil, titre)'), $o(WS_ANIM_KOPF), $A['kopf'])
        . ws_f_wahl('anim_hover', ws_s('Unter der Maus', 'On mouse-over', 'Au survol'), $o(WS_ANIM_HOVER), $A['hover'])
        . '</div><div class="a-schalterliste">'
        . ws_f_schalter('anim_folge', ws_s('nacheinander erscheinen (kleine Verzögerung)', 'appear one after another (small delay)', 'apparaître l’un après l’autre'), (bool)$A['folge'])
        . ws_f_schalter('anim_raus', ws_s('beim Wegscrollen wieder ausblenden', 'fade out again when scrolled away', 'disparaître en quittant l’écran'), (bool)$A['raus'])
        . ws_f_schalter('anim_zaehlen', ws_s('Messwerte zählen beim Erscheinen hoch', 'readings count up when they appear', 'les mesures défilent à l’apparition'), (bool)$A['zaehlen'])
        . ws_f_schalter('anim_seitenwechsel', ws_s('sanfter Übergang beim Seitenwechsel (Chrome, Edge, Safari)', 'smooth transition between pages (Chrome, Edge, Safari)', 'transition douce entre les pages'), (bool)$A['seitenwechsel'])
        . '</div><div class="a-anim-probe" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div>'
        . '<p><button type="button" class="a-knopf2 a-anim-spielen">▶ ' . ws_s('Vorschau abspielen', 'Play preview', 'Lire l’aperçu') . '</button></p></fieldset>';
}

/* ---------------------------------------------------------------- Admin: Darstellung */
function ws_darstellung_admin_html()
{
    $D = ws_darst(); $sch = []; foreach (WS_SCHRIFTEN as $k => $s) $sch[$k] = ws_t($s[0]);
    $an = []; foreach (WS_ANIMATIONEN as $k => $n) $an[$k] = ws_t($n); $we = []; foreach (WS_WETTEREFFEKTE as $k => $n) $we[$k] = ws_t($n);
    $probe = '';
    foreach (WS_SCHRIFTEN as $k => $s) if ($k !== '') $probe .= '<span style="font-family:' . ws_h($s[1]) . '"><b>' . ws_h(ws_t($s[0])) . '</b> 12,4 °C · Regen 3 mm</span>';
    return ws_formular_anfang('darstellung') . '<section class="a-karte"><h2>✨ ' . ws_t('Darstellung – zusätzlich zum Design') . '</h2><p>' . ws_t('Diese Einstellungen gelten für jedes Design. Es werden nur Schriften verwendet, die jedes Gerät schon hat – Ihre Besucher verbinden sich mit keinem fremden Schriften-Dienst.') . '</p>'
        . '<div class="a-zwei">' . ws_f_wahl('schrift', ws_t('Schrift'), $sch, $D['schrift']) . ws_f_wahl('titelschrift', ws_t('Schrift der Überschriften'), $sch, $D['titelschrift'])
        . ws_f_text('rundung', ws_t('Ecken der Kästen in Pixel (leer = wie das Design, 0 = eckig)'), (string)$D['rundung'], 'type="number" min="0" max="32"')
        . ws_f_wahl('wetter', ws_t('Wetter-Effekt im Hintergrund'), $we, $D['wetter'])
        . '<label class="a-feld"><span>' . ws_t('Hintergrundbild der Seite (aus der Bildersammlung)') . '</span>' . ws_bild_auswahl('hintergrund', (string)$D['hintergrund']) . '</label>'
        . ws_f_text('abdunkeln', ws_t('Hintergrundbild abdunkeln (0–90 %)'), (string)(int)$D['abdunkeln'], 'type="number" min="0" max="90"')
        . '<label class="a-feld"><span>' . ws_t('Symbol im Browser-Tab (Favicon, leer = Logo)') . '</span>' . ws_bild_auswahl('favicon', (string)$D['favicon']) . '</label></div>'
        . '<div class="a-schalterliste">' . ws_f_schalter('modus_knopf', ws_s('Knopf «hell / dunkel» für die Besucher in der Fusszeile', '«Light / dark» button for visitors in the footer', 'Bouton « clair / sombre » pour les visiteurs dans le pied de page'), (bool)ws_darst_wert('modus_knopf'))
        . ws_f_schalter('rss', ws_s('RSS-Link in der Fusszeile (News und aktuelles Wetter)', 'RSS link in the footer (news and current weather)', 'Lien RSS dans le pied de page (actualités et météo)'), (bool)ws_darst_wert('rss')) . '</div>'
        . ws_anim_admin_html()
        . '<details class="a-schriftprobe"><summary>' . ws_t('Schriften ansehen') . '</summary><div>' . $probe . '</div></details>'
        . '<label class="a-feld"><span>' . ws_t('Eigenes CSS (für Fortgeschrittene – wird nach dem Design geladen)') . '</span><textarea name="css" rows="8" spellcheck="false" class="a-code" placeholder=".ws-block h2 { letter-spacing: .02em; }">' . ws_h(ws_eigenes_css()) . '</textarea></label>'
        . '<p class="a-klein">' . ws_t('Tipp: Alle Farben stehen als Variablen bereit, z. B. var(--ws-akzent), var(--ws-flaeche), var(--ws-radius).') . '</p>'
        . ws_speichern_knopf() . '</section></form>'
        . '<section class="a-karte"><h2>📦 ' . ws_t('Design weitergeben') . '</h2><p>' . ws_t('Speichern Sie Design, Farben, Symbole und Darstellung als Datei – zum Aufbewahren oder um sie auf einer anderen Wetter-Webseite-Vorlage einzulesen. Inhalte, Seiten und Passwörter sind nicht dabei.') . '</p>'
        . '<p><a class="a-knopf2" href="admin.php?aktion=design_export&amp;t=' . ws_h(ws_token()) . '">⬇ ' . ws_t('Design als Datei speichern') . '</a></p>'
        . ws_formular_anfang('design_import', true) . '<label class="a-hochladen"><input type="file" name="datei" accept=".json,application/json"><span>' . ws_t('Design-Datei (.json) wählen oder hierher ziehen') . '</span></label>' . ws_speichern_knopf(ws_t('Design einlesen')) . '</form></section>';
}
function ws_speichern_darstellung()
{
    $k = function ($n, array $erl, $std = '') { $v = (string)($_POST[$n] ?? $std); return array_key_exists($v, $erl) ? $v : $std; };
    $D = ['schrift' => $k('schrift', WS_SCHRIFTEN), 'titelschrift' => $k('titelschrift', WS_SCHRIFTEN), 'rundung' => ($_POST['rundung'] ?? '') === '' ? '' : (string)max(0, min(32, (int)$_POST['rundung'])),
        'hintergrund' => basename((string)($_POST['hintergrund'] ?? '')), 'abdunkeln' => max(0, min(90, (int)($_POST['abdunkeln'] ?? 0))), 'animation' => $k('animation', WS_ANIMATIONEN), 'wetter' => $k('wetter', WS_WETTEREFFEKTE, 'aus'),
        'favicon' => basename((string)($_POST['favicon'] ?? '')), 'modus_knopf' => !empty($_POST['modus_knopf']) ? 1 : 0, 'rss' => !empty($_POST['rss']) ? 1 : 0,
        'anim' => ['rein' => $k('anim_rein', WS_ANIM_REIN), 'ausloesen' => ($_POST['anim_ausloesen'] ?? '') === 'laden' ? 'laden' : 'scroll', 'tempo' => $k('anim_tempo', WS_ANIM_TEMPO, 'normal'),
            'kopf' => $k('anim_kopf', WS_ANIM_KOPF), 'hover' => $k('anim_hover', WS_ANIM_HOVER), 'folge' => !empty($_POST['anim_folge']) ? 1 : 0, 'raus' => !empty($_POST['anim_raus']) ? 1 : 0,
            'zaehlen' => !empty($_POST['anim_zaehlen']) ? 1 : 0, 'seitenwechsel' => !empty($_POST['anim_seitenwechsel']) ? 1 : 0]];
    $css = mb_substr(str_replace("\r", '', (string)($_POST['css'] ?? '')), 0, 50000);
    if (WS_DEMO) { ws_sitzung(); $_SESSION['ws_demo'][WS_DEMO]['css'] = $css; }
    else { $d = WS_DATEN . '/eigenes'; if (!is_dir($d)) @mkdir($d, 0775, true); if (trim($css) === '') @unlink("$d/eigen.css"); else @file_put_contents("$d/eigen.css", $css, LOCK_EX); }
    return ws_einstellungen_setzen(function ($E) use ($D) { $E['darstellung'] = $D; return $E; }) ? ws_ok() : ws_nichtok();
}
function ws_design_export()
{
    $E = ws_e(); $J = ['wwv_design' => 1, 'version' => WS_VERSION, 'zeit' => date('c'), 'design' => $E['design'] ?? [], 'darstellung' => ws_darst(), 'css' => ws_eigenes_css()];
    header('Content-Type: application/json; charset=utf-8'); header('Content-Disposition: attachment; filename="wwv-design-' . preg_replace('/[^a-z0-9-]/', '', (string)($E['design']['name'] ?? 'design')) . '-' . date('Y-m-d') . '.json"');
    echo json_encode($J, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
function ws_speichern_design_import()
{
    $f = $_FILES['datei']['tmp_name'] ?? ''; if (!$f || !is_uploaded_file($f) || filesize($f) > 300000) return [false, ws_t('Bitte eine Design-Datei wählen.')];
    $J = json_decode((string)file_get_contents($f), true); if (!is_array($J) || empty($J['wwv_design'])) return [false, ws_t('Das ist keine Design-Datei der Wetter-Webseite-Vorlage.')];
    $DS = ws_designs(); $d = (array)($J['design'] ?? []); if (!isset($DS[(string)($d['name'] ?? '')])) return [false, ws_t('Das Design in der Datei gibt es in dieser Version nicht.')];
    $farben = []; foreach ((array)($d['farben'] ?? []) as $k => $v) if (preg_match('/^[a-z]{2,12}$/', (string)$k) && preg_match('/^(#[0-9a-fA-F]{3,8}|rgba?\([\d\s.,%]+\))$/', (string)$v)) $farben[$k] = $v;
    $neu = ['name' => (string)$d['name'], 'farben' => $farben, 'instrumente' => preg_replace('/[^a-z]/', '', (string)($d['instrumente'] ?? '')), 'modus' => in_array($d['modus'] ?? '', ['auto', 'hell', 'dunkel'], true) ? $d['modus'] : 'auto',
        'symbole' => array_map(function ($v) { return is_scalar($v) ? preg_replace('/[^a-z0-9#]/i', '', (string)$v) : ''; }, (array)($d['symbole'] ?? []))];
    $_POST = array_merge($_POST, (array)($J['darstellung'] ?? []), ['css' => (string)($J['css'] ?? '')]);
    $r = ws_speichern_darstellung(); if (!$r[0]) return $r;
    return ws_einstellungen_setzen(function ($E) use ($neu) { $E['design'] = array_merge((array)$E['design'], $neu); return $E; }) ? ws_ok(ws_t('Design eingelesen. Logo und Bilder bleiben wie bisher.')) : ws_nichtok();
}

/* ---------------------------------------------------------------- Admin: Versionen */
function ws_bereich_versionen()
{
    $N = ['einstellungen' => ws_t('Einstellungen (Station, Design, Texte …)'), 'seiten' => ws_t('Seiten und Blöcke'), 'news' => ws_t('News'), 'bilder' => ws_t('Bilderliste')];
    echo '<section class="a-karte"><h2>🕘 ' . ws_t('Frühere Stände') . '</h2><p>' . ws_t('Vor jedem Speichern legt die Webseite den bisherigen Stand beiseite – je Bereich die letzten 30. Haben Sie sich vertan, holen Sie hier einen früheren Stand zurück. Auch dieser Schritt lässt sich wieder rückgängig machen.') . '</p>';
    if (WS_DEMO) { echo '<p class="a-hinweis">' . ws_t('Im Demo-Modus gesperrt.') . '</p></section>'; return; }
    foreach ($N as $k => $n) {
        $L = glob(WS_DATEN . "/versionen/$k-*.json") ?: []; rsort($L);
        echo '<h3>' . ws_h($n) . '</h3>';
        if (!$L) { echo '<p class="a-klein">' . ws_t('Noch keine früheren Stände.') . '</p>'; continue; }
        echo '<div class="a-tabelle-rahmen"><table class="a-tabelle"><tbody>';
        foreach (array_slice($L, 0, 30) as $f) { $b = basename($f); if (!preg_match('/-(\d{8})-(\d{6})\.json$/', $b, $m)) continue; $t = DateTime::createFromFormat('YmdHis', $m[1] . $m[2]);
            echo '<tr><td>' . ws_h(ws_datum($t ? $t->getTimestamp() : filemtime($f))) . '</td><td class="a-klein">' . round(filesize($f) / 1024, 1) . ' KB</td><td>' . ws_formular_anfang('version') . '<input type="hidden" name="datei" value="' . ws_h($b) . '"><button class="a-knopf2" onclick="return confirm(\'' . ws_h(ws_t('Diesen Stand zurückholen? Der jetzige Stand wird vorher ebenfalls aufgehoben.')) . '\')">↺ ' . ws_t('Zurückholen') . '</button></form></td></tr>'; }
        echo '</tbody></table></div>';
    }
    echo '</section>';
}
function ws_speichern_version()
{
    if (WS_DEMO) return [false, ws_t('Im Demo-Modus gesperrt.')];
    $b = basename((string)($_POST['datei'] ?? '')); if (!preg_match('/^(einstellungen|seiten|news|bilder)-\d{8}-\d{6}\.json$/', $b, $m)) return [false, ws_t('Unbekannte Aktion.')];
    $J = ws_json_lesen(WS_DATEN . '/versionen/' . $b, null); if (!is_array($J)) return [false, ws_t('Diese Datei ist beschädigt.')];
    if (is_file(WS_DATEN . '/' . $m[1] . '.json')) { $d = WS_DATEN . '/versionen'; @copy(WS_DATEN . '/' . $m[1] . '.json', "$d/{$m[1]}-" . date('Ymd-His', time() + 1) . '.json'); }
    return ws_json_schreiben(WS_DATEN . '/' . $m[1] . '.json', $J) ? ws_ok(ws_t('Früherer Stand zurückgeholt.')) : ws_nichtok();
}

/* ---------------------------------------------------------------- Wartungsmodus und Ausfall-Mail */
function ws_betrieb() { return ['wartung' => (array)ws_e('wartung') + ['an' => 0, 'text' => []], 'alarm' => (array)ws_e('alarm') + ['an' => 0, 'minuten' => 60, 'email' => '']]; }
function ws_betrieb_admin_html()
{
    $B = ws_betrieb(); $W = $B['wartung']; $A = $B['alarm'];
    return ws_formular_anfang('betrieb') . '<section class="a-karte"><h2>🚧 ' . ws_t('Wartungsmodus') . '</h2><p>' . ws_t('Während Sie umbauen, sehen Besucher nur einen kurzen Hinweis. Sie selbst sehen die Seite ganz normal, solange Sie im Admin angemeldet sind.') . '</p>'
        . ws_f_schalter('wartung', ws_t('Wartungsmodus einschalten'), !empty($W['an']))
        . ws_f_ml('wartung_text', ws_t('Hinweis für die Besucher (leer = Standardtext)'), (array)$W['text'], 'textarea') . '</section>'
        . '<section class="a-karte"><h2>📨 ' . ws_t('E-Mail bei Ausfall der Station') . '</h2><p>' . ws_t('Kommen länger keine neuen Messwerte an, schickt die Webseite eine E-Mail – und noch eine, sobald wieder Werte kommen. Das funktioniert nur, wenn die Seite regelmässig aufgerufen wird (Besucher oder Cronjob auf daten.php) und Ihr Webspace E-Mails verschicken kann.') . '</p>'
        . ws_f_schalter('alarm', ws_t('E-Mail bei Ausfall schicken'), !empty($A['an']))
        . '<div class="a-zwei">' . ws_f_text('alarm_minuten', ws_t('Nach wie vielen Minuten ohne neue Werte?'), (string)(int)$A['minuten'], 'type="number" min="20" max="1440"')
        . ws_f_text('alarm_email', ws_t('E-Mail-Adresse (leer = Adresse unter «Kontakt»)'), (string)$A['email'], 'type="email" maxlength="150"') . '</div>'
        . ws_alarm_hilfe_html()
        . ws_speichern_knopf() . ' <button class="a-knopf2" name="alarm_test" value="1">✉️ ' . ws_s('Speichern und Test-E-Mail schicken', 'Save and send a test e-mail', 'Enregistrer et envoyer un e-mail de test') . '</button></section></form>';
}
/** Ausfall-Mail: zuletzt geprüft und Anleitung für den Cronjob beim Hoster (06.12.2026) */
function ws_alarm_hilfe_html()
{
    $S = ws_json_lesen(WS_DATEN . '/alarm.json', []); $zuletzt = 0; foreach ($S as $x) $zuletzt = max($zuletzt, (int)($x['geprueft'] ?? 0));
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'ihre-seite.ch');
    $url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'https://') . $host . ws_abs_url('daten.php');
    $stand = $zuletzt ? ws_s('Zuletzt geprüft: vor %d Minuten.', 'Last checked: %d minutes ago.', 'Dernière vérification : il y a %d minutes.') : ws_s('Noch nie geprüft – die Prüfung läuft, sobald daten.php aufgerufen wird.', 'Never checked yet – the check runs as soon as daten.php is called.', 'Jamais vérifié – la vérification se fait dès que daten.php est appelé.');
    if ($zuletzt) $stand = sprintf($stand, max(0, (int)round((time() - $zuletzt) / 60)));
    $warn = $zuletzt && time() - $zuletzt > 1800 ? ' <b class="a-warn">⚠ ' . ws_s('Länger keine Prüfung – vermutlich fehlt der Cronjob.', 'No check for a while – the cron job is probably missing.', 'Pas de vérification depuis longtemps – la tâche cron manque sans doute.') . '</b>' : '';
    return '<details class="a-hilfe-box"' . ($zuletzt && time() - $zuletzt < 1800 ? '' : ' open') . '><summary>⏰ ' . ws_s('Damit die Meldung sicher kommt: Cronjob beim Hoster einschalten', 'To make sure the message arrives: switch on a cron job at your host', 'Pour que le message arrive : activer une tâche cron chez l’hébergeur') . '</summary>'
        . '<p>' . ws_h($stand) . $warn . '</p>'
        . '<p>' . ws_s('Die Webseite prüft nur, wenn jemand sie aufruft. Damit auch nachts geprüft wird, lassen Sie Ihren Hoster diese Adresse alle 5 Minuten aufrufen:', 'The website only checks when someone calls it. To check at night too, let your host call this address every 5 minutes:', 'Le site ne vérifie que lorsqu’il est appelé. Pour vérifier aussi la nuit, faites appeler cette adresse toutes les 5 minutes par votre hébergeur :') . '</p>'
        . '<p><code class="a-code-zeile">' . ws_h($url) . '</code></p><ul>'
        . '<li><b>Infomaniak:</b> ' . ws_s('im Manager beim Webhosting die geplanten Aufgaben (Cron) öffnen → neue Aufgabe → «URL aufrufen», obige Adresse eintragen, alle 5 Minuten.', 'in the Manager, open scheduled tasks (cron) of your web hosting → new task → «call URL», enter the address above, every 5 minutes.', 'dans le Manager, ouvrir les tâches planifiées (cron) de l’hébergement → nouvelle tâche → « appeler une URL », saisir l’adresse ci-dessus, toutes les 5 minutes.') . '</li>'
        . '<li><b>Plesk / cPanel:</b> ' . ws_s('«Geplante Aufgaben» bzw. «Cron Jobs» → alle 5 Minuten den Befehl', '«Scheduled tasks» or «Cron jobs» → every 5 minutes the command', '« Tâches planifiées » ou « Cron jobs » → toutes les 5 minutes la commande') . ' <code>wget -q -O /dev/null "' . ws_h($url) . '"</code></li>'
        . '<li>' . ws_s('Ohne Cron beim Hoster: ein kostenloser Dienst wie cron-job.org ruft die Adresse regelmässig auf.', 'Without cron at your host: a free service such as cron-job.org calls the address regularly.', 'Sans cron chez l’hébergeur : un service gratuit comme cron-job.org appelle l’adresse régulièrement.') . '</li>'
        . '<li>' . ws_s('Der Hoster muss E-Mails aus PHP erlauben (Funktion mail()). Mit «Test-E-Mail schicken» sehen Sie, ob es klappt – auch im Spam-Ordner nachsehen.', 'The host must allow e-mails from PHP (mail() function). «Send a test e-mail» shows whether it works – also check the spam folder.', 'L’hébergeur doit autoriser les e-mails depuis PHP (fonction mail()). « Envoyer un e-mail de test » montre si cela fonctionne – voir aussi les spams.') . '</li>'
        . '</ul><p class="a-klein">' . ws_s('Der Cronjob sorgt gleichzeitig für eine lückenlose Aufzeichnung der Messwerte.', 'The cron job also ensures gap-free recording of the readings.', 'La tâche cron assure aussi un enregistrement sans trous.') . '</p></details>';
}
function ws_speichern_betrieb()
{
    $mail = trim((string)($_POST['alarm_email'] ?? '')); if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) return [false, ws_t('Die E-Mail-Adresse ist ungültig.')];
    $t = []; foreach (array_keys(WS_SPRACHEN) as $l) $t[$l] = mb_substr(strip_tags((string)($_POST['wartung_text'][$l] ?? '')), 0, 1000);
    return ws_einstellungen_setzen(function ($E) use ($mail, $t) {
        $E['wartung'] = ['an' => !empty($_POST['wartung']) ? 1 : 0, 'text' => $t];
        $E['alarm'] = ['an' => !empty($_POST['alarm']) ? 1 : 0, 'minuten' => max(20, min(1440, (int)($_POST['alarm_minuten'] ?? 60))), 'email' => $mail];
        return $E; }) ? (empty($_POST['alarm_test']) ? ws_ok() : ws_alarm_test()) : ws_nichtok();
}
/** Test-E-Mail an die Alarm-Adresse */
function ws_alarm_test()
{
    if (WS_DEMO) return [false, ws_s('In der Demo werden keine E-Mails verschickt.', 'No e-mails are sent in the demo.', 'Aucun e-mail n’est envoyé dans la démo.')];
    $A = ws_betrieb()['alarm']; $an = trim((string)$A['email']) ?: trim((string)ws_e('kontakt.email'));
    if (!filter_var($an, FILTER_VALIDATE_EMAIL)) return [false, ws_s('Keine gültige E-Mail-Adresse – bitte oben oder unter «Kontakt» eintragen.', 'No valid e-mail address – please enter one above or under «Contact».', 'Pas d’adresse e-mail valide – veuillez la saisir ci-dessus ou sous « Contact ».')];
    $host = preg_replace('/[^a-z0-9.-]/', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? 'localhost')));
    $text = sprintf(ws_s('Diese Test-E-Mail zeigt: Ihre Wetter-Webseite kann E-Mails verschicken.', 'This test e-mail shows that your weather website can send e-mails.', 'Cet e-mail de test montre que votre site météo peut envoyer des e-mails.') . "\n\n– %s", $host);
    $ok = @mail($an, '=?UTF-8?B?' . base64_encode('✅ ' . ws_s('Test der Ausfall-Meldung', 'Test of the outage message', 'Test du message de panne')) . '?=', $text,
        "From: WWV <noreply@$host>\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: 8bit");
    return $ok ? [true, sprintf(ws_s('Gespeichert. Test-E-Mail an %s verschickt – bitte auch den Spam-Ordner ansehen.', 'Saved. Test e-mail sent to %s – please also check the spam folder.', 'Enregistré. E-mail de test envoyé à %s – voir aussi les spams.'), $an)]
        : [false, ws_s('Gespeichert, aber der Server konnte keine E-Mail verschicken (PHP mail() ist beim Hoster vermutlich gesperrt).', 'Saved, but the server could not send an e-mail (PHP mail() is probably blocked by the host).', 'Enregistré, mais le serveur n’a pas pu envoyer d’e-mail (mail() est sans doute bloqué).')];
}
/** Besucherseite im Wartungsmodus (vor der normalen Ausgabe aufrufen) */
function ws_wartung_pruefen()
{
    if (WS_DEMO || empty(ws_betrieb()['wartung']['an']) || ws_admin_eingeloggt_still()) return;
    $t = trim(ws_tx(ws_betrieb()['wartung']['text'])) ?: ws_s('Wir bauen gerade um und sind gleich wieder da. Danke für Ihre Geduld!', 'We are making some changes and will be back shortly. Thank you for your patience!', 'Nous effectuons quelques travaux et revenons très vite. Merci de votre patience !');
    http_response_code(503); header('Retry-After: 3600'); header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="' . ws_sprache() . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>' . ws_h(ws_titel()) . '</title>'
        . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;padding:16px;font:17px/1.6 system-ui,sans-serif;background:linear-gradient(135deg,#1e3a8a,#2563eb 55%,#f59e0b);color:#0f172a}main{max-width:520px;background:#fff;border-radius:18px;padding:32px;box-shadow:0 20px 60px rgba(0,0,0,.25);text-align:center}h1{margin:.2em 0;font-size:1.5rem}p{white-space:pre-line}</style></head>'
        . '<body><main><div style="font-size:3rem">🛠️⛅</div><h1>' . ws_h(ws_titel()) . '</h1><p>' . ws_h($t) . '</p></main></body></html>';
    exit;
}
/** Ausfall-Mail (aus daten.php, für jede Station) */
function ws_alarm_pruefen()
{
    $A = ws_betrieb()['alarm']; if (WS_DEMO || empty($A['an'])) return;
    $an = trim((string)$A['email']) ?: trim((string)ws_e('kontakt.email')); if (!filter_var($an, FILTER_VALIDATE_EMAIL)) return;
    $f = WS_DATEN . '/alarm.json'; $S = ws_json_lesen($f, []); $neu = false; $alt = ws_station();
    foreach (array_keys(ws_stationen()) as $id) {
        if (time() - (int)($S[$id]['geprueft'] ?? 0) < ($id === $alt ? 120 : 600)) continue;   // höchstens alle 2 Min. (weitere Stationen alle 10 Min.)
        ws_station_setzen($id); $o = ws_aktuell(); $S[$id]['geprueft'] = time(); $neu = true;
        $still = !empty($o['zeit']) ? (time() - (int)$o['zeit']) / 60 : 1e9; $name = ws_tx(ws_e('station.titel'));
        $host = preg_replace('/[^a-z0-9.-]/', '', strtolower((string)($_SERVER['HTTP_HOST'] ?? 'localhost')));
        $kopf = "From: WWV <noreply@$host>\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: 8bit";
        if ($still >= (int)$A['minuten'] && empty($S[$id]['gemeldet'])) {
            $text = ws_s("Seit %s kommen von der Station «%s» keine neuen Messwerte mehr an.\n\nBitte prüfen: Läuft der PC bzw. die Konsole? Klappt das Hochladen? Ist das Internet da?\n\nSobald wieder Werte kommen, erhalten Sie eine kurze Nachricht.\n\n– Ihre Wetter-Webseite (%s)", "No new readings have arrived from the station «%s» since %s.\n\nPlease check: is the PC or console running? Does the upload work? Is the internet connection up?\n\nAs soon as values arrive again you will get a short message.\n\n– Your weather website (%s)", "Depuis %s, la station « %s » n'envoie plus de nouvelles mesures.\n\nVeuillez vérifier : le PC ou la console fonctionne-t-il ? L'envoi marche-t-il ? Internet est-il disponible ?\n\nDès que des valeurs arrivent à nouveau, vous recevrez un court message.\n\n– Votre site météo (%s)");
            $seit = !empty($o['zeit']) ? ws_datum((int)$o['zeit']) : '?';
            $body = ws_sprache() === 'en' ? sprintf($text, $name, $seit, $host) : sprintf($text, $seit, $name, $host);
            if (@mail($an, '=?UTF-8?B?' . base64_encode('⚠️ ' . $name . ': ' . ws_s('keine neuen Messwerte', 'no new readings', 'plus de nouvelles mesures')) . '?=', $body, $kopf)) $S[$id]['gemeldet'] = time();
        } elseif ($still < 15 && !empty($S[$id]['gemeldet'])) {
            @mail($an, '=?UTF-8?B?' . base64_encode('✅ ' . $name . ': ' . ws_s('Messwerte kommen wieder', 'readings are back', 'les mesures reviennent')) . '?=', sprintf(ws_s("Die Station «%s» liefert wieder Messwerte (Stand %s).\n\n– Ihre Wetter-Webseite (%s)", "The station «%s» is delivering readings again (as of %s).\n\n– Your weather website (%s)", "La station « %s » envoie à nouveau des mesures (état %s).\n\n– Votre site météo (%s)"), $name, ws_datum((int)$o['zeit']), $host), $kopf);
            unset($S[$id]['gemeldet']);
        }
    }
    ws_station_setzen($alt);
    if ($neu) ws_json_schreiben($f, $S);
}
