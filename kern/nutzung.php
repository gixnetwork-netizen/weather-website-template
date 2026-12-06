<?php
/**
 * WWV · kern/nutzung.php – Zustimmung zu Lizenz und Wetterkarte beim ersten Admin-Login
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Die WWV ist nur für private, nicht-kommerzielle Seiten freigegeben (ohne Werbung, ohne Abos, ohne Verkauf). Grund: Einige
 * eingebaute Quellen sind nur für nicht-kommerzielle Nutzung kostenlos – z. B. Open-Meteo (Vorhersage, Höhe beim Standort):
 * Webseiten mit Werbung oder Abos gelten dort als kommerziell (open-meteo.com/en/terms, geprüft 05.12.2026).
 * Erlaubt bleiben: Spenden-Knopf, Links zu anderen Wetterseiten, Linkliste befreundeter Stationen (das ist keine Werbung).
 * Beim ersten Admin-Login (und wenn sich die Bedingungen ändern) muss der Betreiber das bestätigen und die Lizenz
 * (LIZENZ.txt, besonders Punkt 8: Wetterkarte) annehmen – vorher geht es im Admin nicht weiter.
 */
const WS_NUTZUNG_VERSION = 1;   // erhöhen, wenn sich die Bedingungen ändern → der Betreiber wird beim nächsten Login erneut gefragt

function ws_nutzung() { $N = (array)ws_e('nutzung'); return $N + ['art' => '', 'akzeptiert' => 0, 'version' => 0]; }
function ws_nutzung_noetig() { if (WS_DEMO) return false; $N = ws_nutzung(); return !$N['akzeptiert'] || (int)$N['version'] < WS_NUTZUNG_VERSION; }
/** Darf ein fremder Dienst genutzt werden? (die WWV ist nur nicht-kommerziell freigegeben → alle eingebauten Dienste erlaubt) */
function ws_dienst_erlaubt($dienst) { return true; }
function ws_openmeteo_url($pfad, $query) { return 'https://api.open-meteo.com' . $pfad . '?' . $query; }

/** Die eingebauten Dienste und ihre Bedingungen – für den ersten Login und den Bereich «Datennutzung» */
function ws_dienste_liste()
{
    return [
        ['Open-Meteo', ws_s('Wettervorhersage, Höhe beim Standort wählen', 'weather forecast, altitude when choosing the location', 'prévisions, altitude lors du choix de l\'emplacement'), ws_s('nur nicht kommerziell kostenlos (Werbung = kommerziell)', 'free only for non-commercial use (ads = commercial)', 'gratuit seulement non commercial (publicité = commercial)'), 'https://open-meteo.com/en/terms'],
        ['Deutscher Wetterdienst', ws_s('Regenradar, Warnungen (Deutschland)', 'rain radar, warnings (Germany)', 'radar de pluie, alertes (Allemagne)'), ws_s('frei mit Quellenangabe', 'free with attribution', 'libre avec mention de la source'), 'https://www.dwd.de/opendata'],
        ['GeoSphere Austria', ws_s('Warnungen (Österreich)', 'warnings (Austria)', 'alertes (Autriche)'), 'CC BY 4.0', 'https://warnungen.zamg.at'],
        ['MET Norway', ws_s('Warnungen (Norwegen)', 'warnings (Norway)', 'alertes (Norvège)'), 'CC BY 4.0', 'https://api.met.no/doc/License'],
        ['aviationweather.gov', ws_s('Wettermeldungen der Flughäfen (METAR)', 'airport weather reports (METAR)', 'messages météo des aéroports (METAR)'), ws_s('gemeinfrei', 'public domain', 'domaine public'), 'https://aviationweather.gov/data/api/'],
        ['OpenStreetMap / OpenTopoMap', ws_s('Karten', 'maps', 'cartes'), ws_s('frei mit Quellenangabe, Kartenserver schonen', 'free with attribution, spare the tile servers', 'libre avec mention, ménager les serveurs'), 'https://operations.osmfoundation.org/policies/tiles/'],
    ];
}
function ws_dienste_tabelle()
{
    $h = '<div class="a-tabelle-rahmen"><table class="a-tabelle"><thead><tr><th>' . ws_s('Dienst', 'Service', 'Service') . '</th><th>' . ws_s('wofür', 'used for', 'utilisé pour') . '</th><th>' . ws_s('Bedingung', 'Condition', 'Condition') . '</th></tr></thead><tbody>';
    foreach (ws_dienste_liste() as [$n, $w, $b, $u]) $h .= '<tr><td><a href="' . ws_h($u) . '" target="_blank" rel="noopener">' . ws_h($n) . '</a></td><td>' . ws_h($w) . '</td><td>' . ws_h($b) . '</td></tr>';
    return $h . '</tbody></table></div>';
}
function ws_nutzung_privat_text()
{
    return '<p>' . ws_s('Die Wetter-Webseite-Vorlage ist kostenlos – für <b>private, nicht-kommerzielle Wetterseiten</b>: keine Werbebanner, keine bezahlten Anzeigen, keine Abos, kein Verkauf. Der Grund: Einige eingebaute Quellen sind nur für nicht-kommerzielle Seiten kostenlos (zum Beispiel die Vorhersage von Open-Meteo – dort gilt schon eine Seite mit Werbung als kommerziell). Erlaubt bleiben ein Spenden-Knopf, Links zu anderen Wetterseiten und eine Linkliste befreundeter Stationen – das ist keine Werbung.',
        'The weather website template is free – for <b>private, non-commercial weather sites</b>: no ad banners, no paid ads, no subscriptions, no sales. The reason: some built-in sources are only free for non-commercial sites (for example the Open-Meteo forecast – there, a site with ads already counts as commercial). A donate button, links to other weather sites and a link list of friendly stations are fine – that is not advertising.',
        'Le modèle de site météo est gratuit – pour les <b>sites météo privés et non commerciaux</b> : pas de bannières, pas d\'annonces payantes, pas d\'abonnements, pas de vente. La raison : certaines sources intégrées ne sont gratuites que pour les sites non commerciaux (par exemple les prévisions Open-Meteo – un site avec publicité y est déjà considéré comme commercial). Un bouton de don, des liens vers d\'autres sites météo et une liste de stations amies restent permis – ce n\'est pas de la publicité.') . '</p>';
}

/** Pflicht-Schritt beim ersten Admin-Login */
function ws_admin_nutzung()
{
    $fehler = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['speichern'] ?? '') === 'nutzung_start') {
        if (!ws_token_ok()) $fehler = ws_t('Die Sitzung ist abgelaufen. Bitte noch einmal versuchen.');
        elseif (empty($_POST['privat']) || empty($_POST['lizenz']) || empty($_POST['karte'])) $fehler = ws_s('Bitte bestätigen Sie alle drei Punkte.', 'Please confirm all three points.', 'Veuillez confirmer les trois points.');
        else {
            ws_einstellungen_setzen(function ($E) { $E['nutzung'] = array_merge((array)($E['nutzung'] ?? []), ['art' => 'privat', 'akzeptiert' => time(), 'version' => WS_NUTZUNG_VERSION]); return $E; });
            header('Location: admin.php?willkommen=1'); exit;
        }
    }
    ws_admin_mini_seite(ws_s('Willkommen', 'Welcome', 'Bienvenue'), '<div class="a-nutzung-seite"><h1>👋 ' . ws_s('Willkommen bei Ihrer Wetter-Webseite', 'Welcome to your weather website', 'Bienvenue sur votre site météo') . '</h1>'
        . '<p>' . ws_s('Bevor es losgeht, zwei kurze Dinge – danach führt Sie die Übersicht Schritt für Schritt durch alles Weitere.', 'Before you start, two short things – then the overview guides you step by step through everything else.', 'Avant de commencer, deux petites choses – ensuite l\'aperçu vous guide pas à pas.') . '</p>'
        . ($fehler ? '<p class="a-fehler" role="alert">' . ws_h($fehler) . '</p>' : '')
        . '<form method="post" class="a-form">' . ws_token_feld() . '<input type="hidden" name="speichern" value="nutzung_start">'
        . '<h2>1. ' . ws_s('Nur für private, nicht-kommerzielle Seiten', 'Only for private, non-commercial sites', 'Seulement pour les sites privés et non commerciaux') . '</h2>' . ws_nutzung_privat_text() . ws_dienste_tabelle()
        . '<label class="a-haken"><input type="checkbox" name="privat" value="1" required> ' . ws_s('Ich betreibe meine Wetterseite privat und nicht kommerziell – ohne Werbung, Abos oder Verkauf.', 'I run my weather site privately and non-commercially – without ads, subscriptions or sales.', 'J\'exploite mon site météo à titre privé et non commercial – sans publicité, abonnements ni vente.') . '</label>'
        . '<h2>2. ' . ws_s('Lizenz und Wetterkarte', 'Licence and weather map', 'Licence et carte météo') . '</h2>'
        . '<p>' . ws_s('Die einzige Gegenleistung: wetter-uesslingen.ch darf die Wetterdaten Ihrer Station, den Standort und alles, was dazugehört, sowie Ihr Webcam-Bild (falls vorhanden) in vernünftigen Abständen abrufen und auf seiner Wetterkarte und Webcam-Karte zeigen – immer mit Quelle und Link auf Ihre Seite. Webcam-Bilder werden nicht kopiert, nur eingeblendet. Daten Ihrer Besucher werden nie übermittelt. Webspace, Domain und Betrieb Ihrer Seite liegen bei Ihnen; es gibt keine Werbung von uns und keine Weitergabe an Dritte.',
            'The only thing in return: wetter-uesslingen.ch may fetch your station\'s weather data, the location and everything that belongs to it, and your webcam picture (if any) at reasonable intervals and show them on its weather map and webcam map – always with source and link to your site. Webcam pictures are not copied, only shown. Data of your visitors is never transmitted. Web space, domain and running your site are up to you; there is no advertising from us and nothing is passed on to third parties.',
            'Seule contrepartie : wetter-uesslingen.ch peut récupérer à intervalles raisonnables les données météo de votre station, l\'emplacement et tout ce qui s\'y rapporte, ainsi que l\'image de votre webcam (le cas échéant), et les afficher sur sa carte météo et sa carte des webcams – toujours avec la source et un lien vers votre site. Les images webcam ne sont pas copiées, seulement affichées. Les données de vos visiteurs ne sont jamais transmises. Hébergement, domaine et exploitation sont à votre charge ; aucune publicité de notre part, aucune transmission à des tiers.') . ' <a href="' . ws_h(WS_URL) . 'LIZENZ.txt" target="_blank" rel="noopener">LIZENZ.txt</a></p>'
        . '<label class="a-haken"><input type="checkbox" name="lizenz" value="1" required> ' . ws_s('Ich habe die Lizenz gelesen und nehme sie an.', 'I have read the licence and accept it.', 'J\'ai lu la licence et je l\'accepte.') . '</label>'
        . '<label class="a-haken"><input type="checkbox" name="karte" value="1" required> ' . ws_s('Ich bin einverstanden, dass wetter-uesslingen.ch die Wetterdaten, den Standort und das Webcam-Bild meiner Station wie oben beschrieben abruft und zeigt.', 'I agree that wetter-uesslingen.ch fetches and shows my station\'s weather data, location and webcam picture as described above.', 'J\'accepte que wetter-uesslingen.ch récupère et affiche les données météo, l\'emplacement et l\'image webcam de ma station comme décrit ci-dessus.') . '</label>'
        . '<button class="a-knopf">' . ws_s('Weiter', 'Continue', 'Continuer') . ' →</button></form>'
        . '<p class="a-klein">' . ws_s('Viel Freude mit Ihrer Wetter-Webseite-Vorlage! – Manuel Marmillod', 'Enjoy your weather website template! – Manuel Marmillod', 'Beaucoup de plaisir avec votre modèle de site météo ! – Manuel Marmillod') . ' · <a href="https://marmillod.email" target="_blank" rel="noopener">marmillod.email</a></p></div>');
}

/** Admin-Karte im Bereich «Datennutzung» */
function ws_nutzung_admin_html()
{
    $N = ws_nutzung();
    return '<section class="a-karte"><h2>⚖️ ' . ws_s('Nutzung und Lizenzen', 'Use and licences', 'Utilisation et licences') . '</h2>'
        . ($N['akzeptiert'] ? '<p class="a-klein">✅ ' . sprintf(ws_s('Lizenz angenommen am %s', 'Licence accepted on %s', 'Licence acceptée le %s'), ws_h(ws_datum((int)$N['akzeptiert']))) . '</p>' : '')
        . ws_nutzung_privat_text() . ws_dienste_tabelle() . '</section>';
}
