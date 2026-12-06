<?php
/**
 * WWV · kern/designs.php – die 13 Designs (jedes mit eigenem Aufbau, eigenem Menü und eigenen Farben)
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Jedes Design liegt in designs/<name>/ mit layout.php (Aufbau der Seite) und design.css (Aussehen).
 * Farben: Standard je Design, im Admin unter «Design» frei änderbar (als CSS-Variablen --ws-…).
 */
function ws_designs()
{
    $T = function ($de, $en, $fr) { return ['de' => $de, 'en' => $en, 'fr' => $fr]; };
    return [
        'kacheln' => ['name' => $T('Kacheln', 'Tiles', 'Tuiles'), 'nr' => 1,
            'text' => $T('Hell und modern: grosse Temperatur oben, darunter Kacheln. Menü oben, auf dem Handy aufklappbar.', 'Light and modern: large temperature on top, tiles below. Menu at the top, collapsible on phones.', 'Clair et moderne : grande température en haut, tuiles en dessous. Menu en haut, repliable sur mobile.'),
            'menue' => 'oben', 'instrumente' => 'modern', 'diagramme' => 'modern',
            'farben' => ['akzent' => '#2563eb', 'grund' => '#f1f5f9', 'flaeche' => '#ffffff', 'text' => '#0f172a', 'leise' => '#64748b', 'rand' => '#e2e8f0', 'kopf' => '#ffffff', 'kopftext' => '#0f172a']],
        'cockpit' => ['name' => $T('Cockpit', 'Cockpit', 'Cockpit'), 'nr' => 2,
            'text' => $T('Dunkel wie ein Flugzeug-Cockpit: Menü links als Seitenleiste, leuchtende Instrumente, viel Platz für Werte.', 'Dark like an aircraft cockpit: menu as a sidebar on the left, glowing instruments, lots of room for values.', 'Sombre comme un cockpit : menu en barre latérale à gauche, instruments lumineux, beaucoup de place pour les valeurs.'),
            'menue' => 'seite', 'instrumente' => 'nacht', 'diagramme' => 'nacht',
            'farben' => ['akzent' => '#22d3ee', 'grund' => '#070b14', 'flaeche' => '#0f1726', 'text' => '#e2e8f0', 'leise' => '#8193b2', 'rand' => '#1e2a40', 'kopf' => '#0b1220', 'kopftext' => '#e2e8f0']],
        'zeitung' => ['name' => $T('Zeitung', 'Newspaper', 'Journal'), 'nr' => 3,
            'text' => $T('Wie die Wetterseite einer Tageszeitung: grosser Titel, Spalten, Serifenschrift, Menü als Leiste unter dem Titel.', 'Like the weather page of a daily paper: big masthead, columns, serif type, menu as a bar below the masthead.', 'Comme la page météo d\'un quotidien : grand titre, colonnes, police à empattements, menu en barre sous le titre.'),
            'menue' => 'leiste', 'instrumente' => 'klassisch', 'diagramme' => 'klassisch',
            'farben' => ['akzent' => '#b91c1c', 'grund' => '#f7f3ea', 'flaeche' => '#fffdf8', 'text' => '#1c1917', 'leise' => '#6b6258', 'rand' => '#d6cfc2', 'kopf' => '#f7f3ea', 'kopftext' => '#1c1917']],
        'alpin' => ['name' => $T('Alpin', 'Alpine', 'Alpin'), 'nr' => 4,
            'text' => $T('Grosses Titelbild (eigenes Foto), Menü durchsichtig darüber, Instrumente aus Glas.', 'Large header picture (your own photo), transparent menu on top, glass instruments.', 'Grande image d\'en-tête (votre photo), menu transparent par-dessus, instruments en verre.'),
            'menue' => 'transparent', 'instrumente' => 'glas', 'diagramme' => 'modern',
            'farben' => ['akzent' => '#0ea5e9', 'grund' => '#eef4f8', 'flaeche' => '#ffffff', 'text' => '#0b2233', 'leise' => '#557086', 'rand' => '#d5e2ec', 'kopf' => '#0b2233', 'kopftext' => '#ffffff']],
        'minimal' => ['name' => $T('Minimal', 'Minimal', 'Minimal'), 'nr' => 5,
            'text' => $T('Viel Weissraum, grosse Zahlen, nur das Nötigste. Menü hinter einem Knopf, als Vollbild.', 'Lots of white space, big numbers, only the essentials. Menu behind a button, full screen.', 'Beaucoup d\'espace, grands chiffres, l\'essentiel. Menu derrière un bouton, en plein écran.'),
            'menue' => 'vollbild', 'instrumente' => 'modern', 'diagramme' => 'modern',
            'farben' => ['akzent' => '#111827', 'grund' => '#ffffff', 'flaeche' => '#ffffff', 'text' => '#111827', 'leise' => '#6b7280', 'rand' => '#e5e7eb', 'kopf' => '#ffffff', 'kopftext' => '#111827']],
        'nostalgie' => ['name' => $T('Nostalgie', 'Nostalgia', 'Nostalgie'), 'nr' => 6,
            'text' => $T('Messing-Instrumente wie im alten Wetterhäuschen, warme Farben, Menü als Registerkarten.', 'Brass instruments like an old weather house, warm colours, menu as tabs.', 'Instruments en laiton comme une vieille maison météo, couleurs chaudes, menu en onglets.'),
            'menue' => 'register', 'instrumente' => 'messing', 'diagramme' => 'messing',
            'farben' => ['akzent' => '#8a5a1f', 'grund' => '#efe4cc', 'flaeche' => '#fbf5e6', 'text' => '#3a2d18', 'leise' => '#76664a', 'rand' => '#c7a764', 'kopf' => '#4a3519', 'kopftext' => '#f6e8c6']],
        'glas' => ['name' => $T('Glas', 'Glass', 'Verre'), 'nr' => 7,
            'text' => $T('Farbverlauf im Hintergrund, schwebende Glasflächen, Menü als Pille – auf dem Handy unten.', 'Colour gradient background, floating glass panels, pill-shaped menu – at the bottom on phones.', 'Fond en dégradé, panneaux de verre flottants, menu en pilule – en bas sur mobile.'),
            'menue' => 'pille', 'instrumente' => 'glas', 'diagramme' => 'glas',
            'farben' => ['akzent' => '#facc15', 'grund' => '#1e3a8a', 'flaeche' => 'rgba(255,255,255,.12)', 'text' => '#ffffff', 'leise' => 'rgba(255,255,255,.78)', 'rand' => 'rgba(255,255,255,.28)', 'kopf' => 'rgba(255,255,255,.14)', 'kopftext' => '#ffffff']],
        'klassisch' => ['name' => $T('Klassisch', 'Classic', 'Classique'), 'nr' => 8,
            'text' => $T('Der bewährte Aufbau vieler Stationsseiten: Kopfbalken, Menükasten links, Inhalt rechts, Werte-Tabellen.', 'The tried-and-tested layout of many station sites: header bar, menu box on the left, content on the right, value tables.', 'La mise en page éprouvée de nombreux sites : bandeau, menu à gauche, contenu à droite, tableaux de valeurs.'),
            'menue' => 'kasten', 'instrumente' => 'klassisch', 'diagramme' => 'klassisch',
            'farben' => ['akzent' => '#1d4e89', 'grund' => '#dfe6ee', 'flaeche' => '#ffffff', 'text' => '#1f2933', 'leise' => '#5b6b7c', 'rand' => '#c3cfdb', 'kopf' => '#1d4e89', 'kopftext' => '#ffffff']],
        'dashboard' => ['name' => $T('Dashboard', 'Dashboard', 'Tableau de bord'), 'nr' => 9,
            'text' => $T('Dicht gepackt wie eine Leitstelle: alle Werte auf einen Blick, Menü als Reiter oben, kompakte Kacheln.', 'Densely packed like a control room: all values at a glance, menu as tabs on top, compact tiles.', 'Dense comme une salle de contrôle : toutes les valeurs d\'un coup d\'œil, menu en onglets, tuiles compactes.'),
            'menue' => 'reiter', 'instrumente' => 'kacheln', 'diagramme' => 'modern',
            'farben' => ['akzent' => '#16a34a', 'grund' => '#e9edf2', 'flaeche' => '#ffffff', 'text' => '#111827', 'leise' => '#6b7280', 'rand' => '#d7dde5', 'kopf' => '#111827', 'kopftext' => '#f9fafb']],
        'sommer' => ['name' => $T('Farbenfroh', 'Colourful', 'Coloré'), 'nr' => 10,
            'text' => $T('Fröhlich und farbig: jede Messgrösse hat ihre Farbe, runde Formen, Menü als bunte Knöpfe.', 'Cheerful and colourful: each reading has its own colour, rounded shapes, menu as colourful buttons.', 'Joyeux et coloré : chaque mesure a sa couleur, formes arrondies, menu en boutons colorés.'),
            'menue' => 'knoepfe', 'instrumente' => 'kacheln', 'diagramme' => 'modern',
            'farben' => ['akzent' => '#f97316', 'grund' => '#fff7ed', 'flaeche' => '#ffffff', 'text' => '#1f2937', 'leise' => '#78716c', 'rand' => '#fde3c8', 'kopf' => '#fff7ed', 'kopftext' => '#1f2937']],
        'himmel' => ['name' => $T('Himmel', 'Sky', 'Ciel'), 'nr' => 11,
            'text' => $T('Der Himmel oben färbt sich nach der Tageszeit am Standort – Morgenrot, blauer Tag, Abendrot, Sternennacht – mit ziehenden Wolken.', 'The sky at the top changes colour with the time of day at the station – dawn, blue day, sunset, starry night – with drifting clouds.', 'Le ciel en haut change de couleur selon l\'heure à la station – aube, jour bleu, coucher de soleil, nuit étoilée – avec des nuages qui passent.'),
            'menue' => 'transparent', 'instrumente' => 'glas', 'diagramme' => 'modern',
            'farben' => ['akzent' => '#0284c7', 'grund' => '#eef6fc', 'flaeche' => '#ffffff', 'text' => '#0c2233', 'leise' => '#5b7489', 'rand' => '#d3e5f2', 'kopf' => '#0c2233', 'kopftext' => '#ffffff']],
        'terminal' => ['name' => $T('Terminal', 'Terminal', 'Terminal'), 'nr' => 12,
            'text' => $T('Wie ein alter Computer-Bildschirm: grün leuchtende Schrift, Bildschirmzeilen, blinkender Cursor, Menü als Befehle.', 'Like an old computer screen: glowing green text, scan lines, blinking cursor, menu as commands.', 'Comme un vieil écran d\'ordinateur : texte vert lumineux, lignes de balayage, curseur clignotant, menu en commandes.'),
            'menue' => 'seite', 'instrumente' => 'nacht', 'diagramme' => 'nacht',
            'farben' => ['akzent' => '#33ff77', 'grund' => '#020a04', 'flaeche' => '#04140a', 'text' => '#9dffb8', 'leise' => '#4fa86a', 'rand' => '#0f3a1d', 'kopf' => '#020a04', 'kopftext' => '#33ff77']],
        'notizbuch' => ['name' => $T('Notizbuch', 'Notebook', 'Carnet'), 'nr' => 13,
            'text' => $T('Wie ein Wetter-Tagebuch: liniertes Papier, Zettel mit Klebeband, Handschrift. Im Dunkeln wird es zur Wandtafel mit Kreide.', 'Like a weather diary: lined paper, notes with tape, handwriting. In the dark it becomes a blackboard with chalk.', 'Comme un journal météo : papier ligné, notes scotchées, écriture manuscrite. Dans le noir, il devient un tableau noir à la craie.'),
            'menue' => 'register', 'instrumente' => 'klassisch', 'diagramme' => 'klassisch',
            'farben' => ['akzent' => '#d9480f', 'grund' => '#fbf8ef', 'flaeche' => '#fffef9', 'text' => '#2b2a33', 'leise' => '#6d6a75', 'rand' => '#e6dfcc', 'kopf' => '#fbf8ef', 'kopftext' => '#2b2a33']],
    ];
}

/** gewähltes Design (fällt auf «kacheln» zurück, falls der Ordner fehlt) */
function ws_design()
{
    $D = ws_designs(); $n = (string)ws_e('design.name');
    if (isset($_GET['design']) && (WS_DEMO || ws_admin_eingeloggt_still()) && isset($D[$_GET['design']])) $n = (string)$_GET['design'];   // Vorschau im Admin
    if (!isset($D[$n]) || !is_file(WS_PAKET . "/designs/$n/layout.php")) $n = 'kacheln';
    return ['key' => $n] + $D[$n];
}
function ws_admin_eingeloggt_still() { ws_sitzung_falls_da(); return session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['ws_admin']); }

/** Farben des Designs + eigene Farben aus dem Admin → CSS-Variablen */
function ws_farben($D)
{
    $F = $D['farben']; $eig = (array)ws_e('design.farben');
    if ((string)ws_e('design.name') === $D['key']) foreach ($eig as $k => $v) if (isset($F[$k]) && preg_match('/^(#[0-9a-fA-F]{3,8}|rgba?\([\d\s.,%]+\))$/', (string)$v)) $F[$k] = $v;
    $css = ':root{'; foreach ($F as $k => $v) $css .= "--ws-$k:$v;"; return $css . '}';
}
