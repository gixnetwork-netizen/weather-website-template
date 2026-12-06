<?php
/**
 * WWV · kern/stationen.php – Wetterstationen, Wettersoftware und Schritt-für-Schritt-Anleitungen (DE/EN/FR)
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Im Admin unter «Station & Software»: Hersteller → Modell → Datenweg. Danach erscheint die passende Anleitung,
 * und die Messgrössen werden passend vorgeschlagen (lassen sich danach einzeln ein- und ausschalten).
 */

/** Sensor-Sätze */
function ws_sensor_satz($n)
{
    $basis = ['temp', 'feuchte', 'taupunkt', 'druck', 'wind', 'boe', 'richtung', 'regen', 'regenrate'];
    if ($n === 'voll') return array_merge($basis, ['solar', 'uv', 'innen']);
    if ($n === 'basis') return array_merge($basis, ['innen']);
    if ($n === 'netatmo') return ['temp', 'feuchte', 'taupunkt', 'druck', 'innen', 'wind', 'boe', 'richtung', 'regen', 'regenrate'];
    if ($n === 'thp') return ['temp', 'feuchte', 'taupunkt', 'druck'];
    return $basis;
}

/** Hersteller und Modelle: sensoren = Vorschlag, wege = empfohlene Datenwege (der erste ist der einfachste) */
function ws_hersteller()
{
    $soft = ['wswin', 'cumulusmx', 'weatherdisplay', 'weewx', 'meteobridge'];
    return [
        'davis' => ['name' => 'Davis Instruments', 'modelle' => [
            'vp2' => ['name' => 'Vantage Pro2', 'sensoren' => 'basis', 'wege' => array_merge(['davis'], $soft), 'text' => ws_L('Mit WeatherLink Live, WeatherLink Console oder WeatherLink IP am einfachsten über die WeatherLink-API. Mit Datenlogger (USB/seriell) über einen PC mit WsWin, CumulusMX, Weather Display oder WeeWX.', 'With WeatherLink Live, WeatherLink Console or WeatherLink IP the easiest way is the WeatherLink API. With a data logger (USB/serial) via a PC running WsWin, CumulusMX, Weather Display or WeeWX.', 'Avec WeatherLink Live, WeatherLink Console ou WeatherLink IP, le plus simple est l\'API WeatherLink. Avec un enregistreur (USB/série) via un PC avec WsWin, CumulusMX, Weather Display ou WeeWX.')],
            'vp2plus' => ['name' => 'Vantage Pro2 Plus (mit Solar und UV)', 'sensoren' => 'voll', 'wege' => array_merge(['davis'], $soft)],
            'vue' => ['name' => 'Vantage Vue', 'sensoren' => 'basis', 'wege' => array_merge(['davis'], $soft)],
            'wll' => ['name' => 'WeatherLink Live / Console / Sensoren', 'sensoren' => 'basis', 'wege' => ['davis', 'cumulusmx', 'weewx', 'meteobridge']],
        ]],
        'ecowitt' => ['name' => 'Ecowitt', 'modelle' => [
            'gw' => ['name' => 'Gateway GW1100 / GW1200 / GW2000 / GW3000 mit Aussensensor', 'sensoren' => 'voll', 'wege' => ['ecowitt', 'ecowittapi', 'cumulusmx', 'weewx', 'meteobridge'], 'text' => ws_L('Ecowitt-Geräte schicken die Daten selbst an Ihre Webseite («Customized») – ganz ohne PC. Das ist der einfachste Weg.', 'Ecowitt devices send the data to your website themselves («Customized») – no PC needed. This is the easiest way.', 'Les appareils Ecowitt envoient eux-mêmes les données à votre site (« Customized ») – sans PC. C\'est le plus simple.')],
            'konsole' => ['name' => 'Konsole HP2551 / HP2560 / WS2910 / WN1980 / WS3900', 'sensoren' => 'voll', 'wege' => ['ecowitt', 'ecowittapi', 'cumulusmx', 'weewx']],
            'wittboy' => ['name' => 'Wittboy WS90 / WS80 (Ultraschall)', 'sensoren' => 'voll', 'wege' => ['ecowitt', 'ecowittapi', 'cumulusmx', 'weewx']],
        ]],
        'fineoffset' => ['name' => 'Froggit · Sainlogic · Misol · Renkforce · andere Fine-Offset-Geräte', 'modelle' => [
            'wifi' => ['name' => 'WLAN-Station mit App WS View / WS View Plus / WSLink', 'sensoren' => 'voll', 'wege' => ['ecowitt', 'wu', 'wunderground', 'cumulusmx', 'weewx'], 'text' => ws_L('Diese Stationen sind baugleich mit Ecowitt. Bietet die App «Customized», schicken sie die Daten direkt an Ihre Webseite.', 'These stations are built like Ecowitt. If the app offers «Customized», they send the data straight to your website.', 'Ces stations sont identiques à Ecowitt. Si l\'application propose « Customized », elles envoient les données directement à votre site.')],
            'usb' => ['name' => 'ältere USB-Station (WH1080, WH3080 …)', 'sensoren' => 'basis', 'wege' => ['cumulusmx', 'weewx', 'wswin', 'weatherdisplay']],
        ]],
        'bresser' => ['name' => 'Bresser', 'modelle' => [
            'wlan' => ['name' => 'WLAN-Wetterstation (7-in-1 ClearView, 5-in-1, 6-in-1 …)', 'sensoren' => 'voll', 'wege' => ['wu', 'wunderground', 'weewx', 'cumulusmx'], 'text' => ws_L('Bietet Ihre Konsole oder die App ein Feld für einen eigenen Server («Customized»/«Benutzerdefiniert»), schickt sie direkt an empfang.php. Sonst: Station an Weather Underground senden lassen und die Werte mit Ihrem WU-API-Schlüssel abholen.', 'If your console or app has a field for your own server («Customized»), it sends straight to empfang.php. Otherwise: let the station upload to Weather Underground and fetch the values with your WU API key.', 'Si votre console ou l\'application propose un serveur personnalisé (« Customized »), elle envoie directement à empfang.php. Sinon : faire envoyer la station à Weather Underground et récupérer les valeurs avec votre clé API WU.')],
            'usb' => ['name' => 'Station mit USB-Anschluss', 'sensoren' => 'basis', 'wege' => ['cumulusmx', 'weewx', 'wswin']],
        ]],
        'ambient' => ['name' => 'Ambient Weather', 'modelle' => [
            'ws' => ['name' => 'WS-2902 / WS-5000 / WS-4000', 'sensoren' => 'voll', 'wege' => ['ambient', 'ambientapi', 'cumulusmx', 'weewx']],
        ]],
        'netatmo' => ['name' => 'Netatmo', 'modelle' => [
            'station' => ['name' => 'Wetterstation (mit Wind- und Regenmesser, falls vorhanden)', 'sensoren' => 'netatmo', 'wege' => ['netatmo'], 'text' => ws_L('Netatmo-Daten liegen nur in der Netatmo-Cloud. Die WWV holt sie über eine eigene, kostenlose «App» bei dev.netatmo.com ab (einmal einrichten).', 'Netatmo data only lives in the Netatmo cloud. WWV fetches it through your own free «app» at dev.netatmo.com (set up once).', 'Les données Netatmo sont uniquement dans le cloud Netatmo. WWV les récupère via votre propre « app » gratuite sur dev.netatmo.com (à configurer une fois).')],
        ]],
        'tempest' => ['name' => 'WeatherFlow Tempest', 'modelle' => [
            'tempest' => ['name' => 'Tempest', 'sensoren' => 'voll', 'wege' => ['tempest', 'weewx', 'meteobridge']],
        ]],
        'tfa' => ['name' => 'TFA Dostmann · Technoline · La Crosse', 'modelle' => [
            'usb' => ['name' => 'Station mit USB/PC-Anschluss (z. B. TFA Nexus, Opus)', 'sensoren' => 'basis', 'wege' => ['wswin', 'cumulusmx', 'weatherdisplay', 'weewx']],
            'cloud' => ['name' => 'Station mit eigener Cloud-App (WeatherHub, La Crosse View)', 'sensoren' => 'thp', 'wege' => ['wunderground'], 'text' => ws_L('Diese Clouds haben keine offene Schnittstelle. Möglich ist es nur, wenn die Station zusätzlich an Weather Underground senden kann.', 'These clouds have no open interface. It only works if the station can also upload to Weather Underground.', 'Ces clouds n\'ont pas d\'interface ouverte. Possible uniquement si la station peut aussi envoyer à Weather Underground.')],
        ]],
        'oregon' => ['name' => 'Oregon Scientific', 'modelle' => [
            'wmr' => ['name' => 'WMR88 / WMR100 / WMR200 / WMR300', 'sensoren' => 'basis', 'wege' => ['cumulusmx', 'weatherdisplay', 'wswin', 'weewx']],
        ]],
        'peetbros' => ['name' => 'Peet Bros.', 'modelle' => ['ultimeter' => ['name' => 'Ultimeter', 'sensoren' => 'basis', 'wege' => ['weatherdisplay', 'cumulusmx', 'weewx']]]],
        'profi' => ['name' => 'Profi-Sensoren (Lufft, Gill, Vaisala, Barani …)', 'modelle' => ['logger' => ['name' => 'über Datenlogger oder Meteobridge', 'sensoren' => 'voll', 'wege' => ['meteobridge', 'weewx', 'json']]]],
        'diy' => ['name' => 'Selbstbau (Raspberry Pi, Arduino, ESP32 …)', 'modelle' => ['pi' => ['name' => 'eigene Sensoren', 'sensoren' => 'thp', 'wege' => ['weewx', 'json', 'wu']]]],
        'andere' => ['name' => 'andere / weiss nicht', 'modelle' => ['andere' => ['name' => 'andere Station', 'sensoren' => 'basis', 'wege' => ['cumulusmx', 'weewx', 'wswin', 'weatherdisplay', 'meteobridge', 'wunderground', 'json']]]],
    ];
}

/** Software und Dienste (Schlüssel = Datenweg im Assistenten) */
function ws_software()
{
    return [
        'wswin' => [
            $T('WsWin mit der Station verbinden und prüfen, ob die aktuellen Werte erscheinen.', 'Connect WsWin to the station and check that the current values appear.', 'Connecter WsWin à la station et vérifier que les valeurs actuelles s\'affichent.'),
            $T('In WsWin einstellen, dass die Datei %s alle 1 bis 5 Minuten in einen eigenen kleinen Ordner auf dem PC geschrieben wird, z. B. %s. Diese Datei bringt Ihre Messwerte auf die Webseite.', 'In WsWin set the file %s to be written every 1 to 5 minutes into its own small folder on the PC, e.g. %s. This file brings your readings to the website.', 'Dans WsWin, faire écrire le fichier %s toutes les 1 à 5 minutes dans un petit dossier à part sur le PC, p. ex. %s. Ce fichier amène vos mesures sur le site.'),
            $T('Empfohlen: unser Gratis-Programm %s (Windows) lädt die Datei auf Ihren Webspace. Dort Server, Benutzer und Passwort Ihres Webspace eintragen, als «Ordner auf dem PC» nur diesen kleinen Datenordner wählen und als Zielordner den Ordner der WWV (%s). Jede neue Datei geht dann sofort hoch – auch nach einem Neustart (Autostart).', 'Recommended: our free program %s (Windows) uploads the file to your web space. Enter server, user and password of your web space, choose only this small data folder as «Folder on the PC» and the WWV folder (%s) as target folder. Every new file is then uploaded straight away – also after a restart (autostart).', 'Recommandé : notre programme gratuit %s (Windows) envoie le fichier sur votre hébergement. Y saisir serveur, utilisateur et mot de passe, choisir seulement ce petit dossier de données comme « Dossier sur le PC » et le dossier de WWV (%s) comme dossier cible. Chaque nouveau fichier part alors aussitôt – même après un redémarrage (démarrage automatique).'),
            sprintf($hoch, $c($u['pfad'] . 'awekas.txt')),
            $T('Nebenweg: WsWin kann die Datei auch selbst per FTP hochladen (Internet-Übertragung in WsWin). Das geht, ist aber weniger zuverlässig als WetterUpload.', 'Alternative: WsWin can also upload the file itself by FTP (internet transfer in WsWin). This works but is less reliable than WetterUpload.', 'Autre voie : WsWin peut aussi envoyer le fichier lui-même par FTP (transfert Internet dans WsWin). Cela fonctionne, mais moins sûrement que WetterUpload.'),
            $T('Gut zu wissen: Das Senden an AWEKAS oder andere Wetternetze ist etwas anderes und freiwillig. Das stellen Sie – wenn Sie möchten – im Admin unter «Daten weitersenden» ein.', 'Good to know: sending to AWEKAS or other weather networks is something different and optional. If you want, set it up in the admin under «Send data on».', 'Bon à savoir : l\'envoi vers AWEKAS ou d\'autres réseaux météo est autre chose et facultatif. Si vous le souhaitez, réglez-le dans l\'admin sous « Transmettre les données ».')],
        'cumulusmx' => ['name' => 'CumulusMX (Windows, Linux, Raspberry Pi)', 'art' => 'cumulus', 'datei' => 'realtime.txt'],
        'weatherdisplay' => ['name' => 'Weather Display (Windows)', 'art' => 'clientraw', 'datei' => 'clientraw.txt'],
        'weewx' => ['name' => 'WeeWX (Linux, Raspberry Pi)', 'art' => 'weewx', 'datei' => 'weewx_data.json'],
        'meteobridge' => ['name' => 'Meteobridge', 'art' => 'cumulus', 'datei' => 'realtime.txt'],
        'ecowitt' => ['name' => 'direkt: Ecowitt-Protokoll («Customized»)', 'art' => 'ecowitt'],
        'wu' => ['name' => 'direkt: Wunderground-Protokoll («Customized»)', 'art' => 'wu'],
        'ambient' => ['name' => 'direkt: Ambient «Customized Server»', 'art' => 'ambient'],
        'davis' => ['name' => 'Davis WeatherLink (Cloud, API v2)', 'art' => 'davis'],
        'netatmo' => ['name' => 'Netatmo (Cloud)', 'art' => 'netatmo'],
        'tempest' => ['name' => 'Tempest (Cloud)', 'art' => 'tempest'],
        'ambientapi' => ['name' => 'AmbientWeather.net (Cloud)', 'art' => 'ambientapi'],
        'ecowittapi' => ['name' => 'Ecowitt.net (Cloud)', 'art' => 'ecowittapi'],
        'wunderground' => ['name' => 'Weather Underground (Cloud, für Stationsbetreiber)', 'art' => 'wunderground'],
        'json' => ['name' => 'eigene JSON-Datei', 'art' => 'json', 'datei' => 'wetter.json'],
    ];
}

function ws_station_name($h, $m) { $H = ws_hersteller(); if (!isset($H[$h])) return ''; $n = $H[$h]['name']; if (isset($H[$h]['modelle'][$m])) $n .= ' – ' . $H[$h]['modelle'][$m]['name']; return $h === 'andere' ? '' : $n; }
function ws_software_name($s) { $S = ws_software(); return isset($S[$s]) ? preg_replace('/ \(.*$/', '', $S[$s]['name']) : ''; }

/**
 * Anleitung für einen Datenweg als Liste von Schritten (HTML, in der Admin-Sprache).
 * $u = Adressen dieser Installation: ['basis' => 'https://www.ihre-seite.ch/wetter/', 'host' => 'www.ihre-seite.ch', 'pfad' => '/wetter/']
 */
function ws_anleitung($weg, array $u)
{
    $l = ws_sprache(); $T = function ($de, $en, $fr) use ($l) { return $l === 'en' ? $en : ($l === 'fr' ? $fr : $de); };
    $c = function ($s) { return '<code>' . ws_h($s) . '</code>'; };
    $emp = $u['pfad'] . 'empfang.php' . (ws_station() !== '' ? '?station=' . ws_station() : '');   // weitere Station: eigene Empfangsadresse
    $hoch = $T('Die Datei landet im Ordner der WWV (z. B. %s). Im Admin unter «Datendatei» steht dann nur der Dateiname.',
        'The file goes into the WWV folder (e.g. %s). In the admin, «Data file» then only contains the file name.',
        'Le fichier va dans le dossier de WWV (p. ex. %s). Dans l\'admin, « Fichier de données » contient alors seulement le nom du fichier.');
    $wuLink = '<a href="https://wetter-uesslingen.ch/?s=programme#wetterupload" target="_blank" rel="noopener">WetterUpload</a>';
    $wu = $T('Tipp: Kann Ihre Software nicht selbst hochladen, nehmen Sie unser Gratis-Programm ' . $wuLink . ' (Windows): Es überwacht den Ordner und lädt jede geänderte Datei sofort per FTP hoch.',
        'Tip: if your software cannot upload by itself, use our free program ' . $wuLink . ' (Windows): it watches the folder and uploads every changed file by FTP straight away.',
        'Astuce : si votre logiciel ne peut pas téléverser lui-même, utilisez notre programme gratuit ' . $wuLink . ' (Windows) : il surveille le dossier et envoie aussitôt chaque fichier modifié par FTP.');
    $http = $T('Wichtig: Diese Geräte senden nur über normales HTTP (Port 80), nicht über HTTPS. Leitet Ihr Webspace oder Cloudflare alles auf HTTPS um, braucht empfang.php eine Ausnahme (siehe Anleitung, Abschnitt «HTTPS und empfang.php»).',
        'Important: these devices only send over plain HTTP (port 80), not HTTPS. If your web space or Cloudflare redirects everything to HTTPS, empfang.php needs an exception (see guide, section «HTTPS and empfang.php»).',
        'Important : ces appareils envoient uniquement en HTTP simple (port 80), pas en HTTPS. Si votre hébergement ou Cloudflare redirige tout vers HTTPS, empfang.php a besoin d\'une exception (voir le guide, section « HTTPS et empfang.php »).');
    $S = [
        'wswin' => [
            $T('WsWin mit der Station verbinden und prüfen, ob die aktuellen Werte erscheinen.', 'Connect WsWin to the station and check that the current values appear.', 'Connecter WsWin à la station et vérifier que les valeurs actuelles s\'affichent.'),
            $T('In WsWin die Internet-Übertragung einrichten (FTP-Server, Benutzer und Passwort Ihres Webspace) und die AWEKAS-Datei %s erzeugen lassen – alle 1 bis 5 Minuten.', 'In WsWin set up the internet transfer (FTP server, user and password of your web space) and let it create the AWEKAS file %s – every 1 to 5 minutes.', 'Dans WsWin, configurer le transfert Internet (serveur FTP, utilisateur et mot de passe de votre hébergement) et faire créer le fichier AWEKAS %s – toutes les 1 à 5 minutes.'),
            sprintf($hoch, $c($u['pfad'] . 'awekas.txt')), $wu],
        'cumulusmx' => [
            $T('CumulusMX installieren und die Station verbinden (Einstellungen → Station).', 'Install CumulusMX and connect the station (Settings → Station).', 'Installer CumulusMX et connecter la station (Settings → Station).'),
            $T('Einstellungen → Internet Settings → Web/upload site: FTP-Server, Benutzer, Passwort und Ordner Ihres Webspace eintragen.', 'Settings → Internet Settings → Web/upload site: enter FTP server, user, password and folder of your web space.', 'Settings → Internet Settings → Web/upload site : saisir serveur FTP, utilisateur, mot de passe et dossier de votre hébergement.'),
            $T('Unter «Standard Files» bei %s «Realtime» und «FTP» anhaken, Realtime-Intervall 15 bis 60 Sekunden.', 'Under «Standard Files» tick «Realtime» and «FTP» for %s, realtime interval 15 to 60 seconds.', 'Sous « Standard Files », cocher « Realtime » et « FTP » pour %s, intervalle realtime 15 à 60 secondes.'),
            sprintf($hoch, $c($u['pfad'] . 'realtime.txt'))],
        'weatherdisplay' => [
            $T('In Weather Display: Control Panel → FTP & Connections → FTP-Server, Benutzer, Passwort und Ordner Ihres Webspace eintragen.', 'In Weather Display: Control Panel → FTP & Connections → enter FTP server, user, password and folder of your web space.', 'Dans Weather Display : Control Panel → FTP & Connections → saisir serveur FTP, utilisateur, mot de passe et dossier.'),
            $T('Den Echtzeit-Upload von %s einschalten (alle 10 bis 60 Sekunden).', 'Switch on the real-time upload of %s (every 10 to 60 seconds).', 'Activer l\'envoi en temps réel de %s (toutes les 10 à 60 secondes).'),
            sprintf($hoch, $c($u['pfad'] . 'clientraw.txt'))],
        'weewx' => [
            $T('WeeWX installieren und den Treiber Ihrer Station wählen.', 'Install WeeWX and choose your station\'s driver.', 'Installer WeeWX et choisir le pilote de votre station.'),
            $T('Den Skin «Belchertown» installieren – er erzeugt %s (Alternativ: ein JSON-Skin).', 'Install the «Belchertown» skin – it creates %s (alternatively a JSON skin).', 'Installer le skin « Belchertown » – il crée %s (sinon un skin JSON).'),
            $T('In weewx.conf unter [StdReport] → [[FTP]] Server, Benutzer, Passwort und Zielordner Ihres Webspace eintragen.', 'In weewx.conf under [StdReport] → [[FTP]] enter server, user, password and target folder of your web space.', 'Dans weewx.conf sous [StdReport] → [[FTP]], saisir serveur, utilisateur, mot de passe et dossier cible.'),
            sprintf($hoch, $c($u['pfad'] . 'weewx_data.json'))],
        'meteobridge' => [
            $T('In der Meteobridge-Oberfläche: Services → Push Services (oder FTP-Upload) eine neue Vorlage anlegen, die eine Datei im Format von %s erzeugt (Meteobridge bietet dafür eine Cumulus-Vorlage).', 'In the Meteobridge interface: Services → Push Services (or FTP upload) create a new template that generates a file in the %s format (Meteobridge offers a Cumulus template for this).', 'Dans l\'interface Meteobridge : Services → Push Services (ou envoi FTP), créer un modèle qui génère un fichier au format %s (Meteobridge propose un modèle Cumulus).'),
            $T('FTP-Server, Benutzer, Passwort und Ordner Ihres Webspace eintragen, Intervall 1 Minute.', 'Enter FTP server, user, password and folder of your web space, interval 1 minute.', 'Saisir serveur FTP, utilisateur, mot de passe et dossier, intervalle 1 minute.'),
            sprintf($hoch, $c($u['pfad'] . 'realtime.txt'))],
        'ecowitt' => [
            $T('App «WS View Plus» (oder Weboberfläche des Gateways) öffnen → Gerät wählen → «Weather Services» → weiter bis «Customized».', 'Open the «WS View Plus» app (or the gateway\'s web interface) → choose the device → «Weather Services» → continue to «Customized».', 'Ouvrir l\'application « WS View Plus » (ou l\'interface web de la passerelle) → choisir l\'appareil → « Weather Services » → jusqu\'à « Customized ».'),
            $T('Einstellen: Customized «Enable», Protokoll «Ecowitt», Server %s, Pfad %s, Port 80, Intervall 60 Sekunden – speichern.', 'Set: Customized «Enable», protocol «Ecowitt», server %s, path %s, port 80, interval 60 seconds – save.', 'Régler : Customized « Enable », protocole « Ecowitt », serveur %s, chemin %s, port 80, intervalle 60 secondes – enregistrer.'),
            $T('Nach einer Minute im Admin auf «Daten jetzt testen» klicken. Optional: Die Kennung (PASSKEY) unten eintragen, dann nimmt empfang.php nur noch Ihre Station an.', 'After a minute click «Test data now» in the admin. Optional: enter the PASSKEY below, then empfang.php only accepts your station.', 'Après une minute, cliquer sur « Tester les données » dans l\'admin. En option : saisir le PASSKEY ci-dessous, empfang.php n\'acceptera alors que votre station.'),
            $http],
        'wu' => [
            $T('In der App oder auf der Konsole den eigenen Server einstellen («Customized», «Benutzerdefiniert»), Protokoll «Wunderground».', 'In the app or on the console set your own server («Customized»), protocol «Wunderground».', 'Dans l\'application ou sur la console, régler le serveur personnalisé (« Customized »), protocole « Wunderground ».'),
            $T('Server %s, Pfad %s, Port 80. Stations-ID und Schlüssel: beliebig, z. B. «wwv» – oder die Kennung von unten, dann nimmt empfang.php nur diese an.', 'Server %s, path %s, port 80. Station ID and key: anything, e.g. «wetterseite» – or the passkey below, then empfang.php only accepts it.', 'Serveur %s, chemin %s, port 80. ID et clé de station : au choix, p. ex. « wetterseite » – ou l\'identifiant ci-dessous, empfang.php n\'acceptera alors que celui-ci.'),
            $http],
        'ambient' => [
            $T('App «awnet» öffnen → Gerät → «Customized Server» einschalten.', 'Open the «awnet» app → device → switch on «Customized Server».', 'Ouvrir l\'application « awnet » → appareil → activer « Customized Server ».'),
            $T('Server %s, Pfad %s, Port 80, Intervall 60 Sekunden.', 'Server %s, path %s, port 80, interval 60 seconds.', 'Serveur %s, chemin %s, port 80, intervalle 60 secondes.'),
            $http],
        'davis' => [
            $T('Auf weatherlink.com anmelden → Konto («Account») → «Generate v2 Key». Sie erhalten einen API-Key und ein API-Secret.', 'Log in at weatherlink.com → «Account» → «Generate v2 Key». You get an API key and an API secret.', 'Se connecter sur weatherlink.com → « Account » → « Generate v2 Key ». Vous obtenez une clé API et un secret API.'),
            $T('Beides unten eintragen und auf «Stationen suchen» klicken – die Stations-ID wird dann eingesetzt.', 'Enter both below and click «Find stations» – the station ID is then filled in.', 'Saisir les deux ci-dessous et cliquer sur « Chercher les stations » – l\'ID de station est alors remplie.'),
            $T('Gratis-Konten liefern die Werte etwa alle 15 Minuten neu, Pro-Konten jede Minute.', 'Free accounts update the values about every 15 minutes, Pro accounts every minute.', 'Les comptes gratuits actualisent environ toutes les 15 minutes, les comptes Pro chaque minute.')],
        'netatmo' => [
            $T('Auf dev.netatmo.com mit Ihrem Netatmo-Konto anmelden → «My apps» → «Create». Namen und Beschreibung frei wählen.', 'Log in at dev.netatmo.com with your Netatmo account → «My apps» → «Create». Choose any name and description.', 'Se connecter sur dev.netatmo.com avec votre compte Netatmo → « My apps » → « Create ». Nom et description au choix.'),
            $T('Client-ID und Client-Secret der App unten eintragen.', 'Enter the app\'s client ID and client secret below.', 'Saisir le client ID et le client secret de l\'app ci-dessous.'),
            $T('In der App beim «Token generator» den Bereich «read_station» wählen, «Generate Token» klicken und den «Refresh Token» unten eintragen. Die WWV erneuert ihn danach selbst.', 'In the app, at «Token generator» choose the scope «read_station», click «Generate Token» and enter the «Refresh Token» below. WWV renews it by itself afterwards.', 'Dans l\'app, au « Token generator », choisir « read_station », cliquer « Generate Token » et saisir le « Refresh Token » ci-dessous. WWV le renouvelle ensuite seule.')],
        'tempest' => [
            $T('Auf tempestwx.com anmelden → Einstellungen → «Data Authorizations» → «Create Token».', 'Log in at tempestwx.com → Settings → «Data Authorizations» → «Create Token».', 'Se connecter sur tempestwx.com → Paramètres → « Data Authorizations » → « Create Token ».'),
            $T('Token und Stations-ID (Zahl in der Adresse Ihrer Station) unten eintragen.', 'Enter the token and station ID (number in your station\'s address) below.', 'Saisir le jeton et l\'ID de station (nombre dans l\'adresse de votre station) ci-dessous.')],
        'ambientapi' => [
            $T('Auf ambientweather.net anmelden → Konto → «API Keys»: einen API-Key und einen Application-Key erzeugen.', 'Log in at ambientweather.net → Account → «API Keys»: create an API key and an application key.', 'Se connecter sur ambientweather.net → Compte → « API Keys » : créer une clé API et une clé d\'application.'),
            $T('Beide unten eintragen. Bei mehreren Stationen zusätzlich die MAC-Adresse.', 'Enter both below. With several stations also the MAC address.', 'Saisir les deux ci-dessous. Avec plusieurs stations, aussi l\'adresse MAC.')],
        'ecowittapi' => [
            $T('Auf ecowitt.net anmelden → Benutzer → «Private Center»: einen Application-Key und einen API-Key erzeugen.', 'Log in at ecowitt.net → user → «Private Center»: create an application key and an API key.', 'Se connecter sur ecowitt.net → utilisateur → « Private Center » : créer une clé d\'application et une clé API.'),
            $T('Beide Schlüssel und die MAC-Adresse der Station (Geräteliste) unten eintragen. Schneller ist allerdings der direkte Weg «Customized».', 'Enter both keys and the station\'s MAC address (device list) below. The direct «Customized» way is faster, though.', 'Saisir les deux clés et l\'adresse MAC de la station (liste des appareils). La voie directe « Customized » est toutefois plus rapide.')],
        'wunderground' => [
            $T('Die Station muss an Weather Underground senden. Auf wunderground.com anmelden → «Member Settings» → «API Keys» → Schlüssel erzeugen (gratis für Stationsbetreiber).', 'The station must upload to Weather Underground. Log in at wunderground.com → «Member Settings» → «API Keys» → create a key (free for station owners).', 'La station doit envoyer à Weather Underground. Se connecter sur wunderground.com → « Member Settings » → « API Keys » → créer une clé (gratuite pour les exploitants).'),
            $T('API-Key und Stations-ID (z. B. ISTADT123) unten eintragen.', 'Enter the API key and station ID (e.g. ITOWN123) below.', 'Saisir la clé API et l\'ID de station (p. ex. IVILLE123) ci-dessous.')],
        'json' => [
            $T('Ihr Programm schreibt eine JSON-Datei mit unseren Feldnamen, z. B. %s', 'Your program writes a JSON file with our field names, e.g. %s', 'Votre programme écrit un fichier JSON avec nos noms de champs, p. ex. %s'),
            sprintf($hoch, $c($u['pfad'] . 'wetter.json'))],
    ];
    if (!isset($S[$weg])) return '';
    $R = $S[$weg];
    foreach ($R as $i => $s) {
        if ($weg === 'wswin' && $i === 1) $R[$i] = sprintf($s, $c('awekas.txt'), $c('C:\\Wetterdaten\\'));
        if ($weg === 'wswin' && $i === 2) $R[$i] = sprintf($s, $wuLink, $c($u['pfad']));
        if (($weg === 'cumulusmx') && $i === 2) $R[$i] = sprintf($s, $c('realtime.txt'));
        if ($weg === 'weatherdisplay' && $i === 1) $R[$i] = sprintf($s, $c('clientraw.txt'));
        if ($weg === 'weewx' && $i === 1) $R[$i] = sprintf($s, $c('weewx_data.json'));
        if ($weg === 'meteobridge' && $i === 0) $R[$i] = sprintf($s, $c('realtime.txt'));
        if (in_array($weg, ['ecowitt', 'wu', 'ambient'], true) && $i === 1) $R[$i] = sprintf($s, $c($u['host']), $c($emp . ($weg === 'ecowitt' ? '' : (strpos($emp, '?') === false ? '?' : '&'))));
        if ($weg === 'json' && $i === 0) $R[$i] = sprintf($s, $c('{"zeit":"2026-12-05 14:30","temp":4.2,"feuchte":81,"druck":1018.4,"wind":12,"boe":25,"richtung":240,"regenHeute":1.2}'));
    }
    return '<ol class="ws-schritte"><li>' . implode('</li><li>', $R) . '</li></ol>';
}
