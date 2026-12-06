<?php
/**
 * WWV · kern/freigabe.php – Datenfreigabe: unter welcher Lizenz andere Ihre Messwerte nutzen dürfen
 * © 2026 Manuel Marmillod · https://marmillod.email
 * Grundlage: unsere «Lizenzvorlagen für Wetterdaten». Im Admin unter «Datenfreigabe» wählen; die Seite «Datennutzung» zeigt das Ergebnis.
 */
function ws_lizenzen()
{
    return [
        'cc-by-4.0' => ['name' => 'CC BY 4.0', 'url' => 'https://creativecommons.org/licenses/by/4.0/deed.de',
            'text' => ws_L('Jede Nutzung erlaubt – auch kommerziell –, wenn die Quelle genannt wird.', 'Any use allowed – also commercial – if the source is credited.', 'Toute utilisation autorisée – même commerciale – si la source est citée.')],
        'cc-by-sa-4.0' => ['name' => 'CC BY-SA 4.0', 'url' => 'https://creativecommons.org/licenses/by-sa/4.0/deed.de',
            'text' => ws_L('Wie CC BY; wer die Daten verändert weitergibt, muss dieselbe Lizenz verwenden.', 'Like CC BY; anyone passing on changed data must use the same licence.', 'Comme CC BY ; qui transmet des données modifiées doit utiliser la même licence.')],
        'cc-by-nc-4.0' => ['name' => 'CC BY-NC 4.0', 'url' => 'https://creativecommons.org/licenses/by-nc/4.0/deed.de',
            'text' => ws_L('Nutzung mit Quellenangabe erlaubt, aber nicht kommerziell.', 'Use with credit allowed, but not commercially.', 'Utilisation avec mention de la source autorisée, mais pas commerciale.')],
        'cc0' => ['name' => 'CC0 1.0', 'url' => 'https://creativecommons.org/publicdomain/zero/1.0/deed.de',
            'text' => ws_L('Gemeinfrei: alles erlaubt, Quellenangabe freiwillig.', 'Public domain: everything allowed, credit optional.', 'Domaine public : tout est permis, citation facultative.')],
        'privat' => ['name' => ws_L('Alle Rechte vorbehalten', 'All rights reserved', 'Tous droits réservés'), 'url' => '',
            'text' => ws_L('Die Messwerte dürfen nur angesehen werden. Andere Nutzung nur nach Rückfrage.', 'The readings may only be viewed. Any other use only on request.', 'Les mesures peuvent seulement être consultées. Toute autre utilisation sur demande.')],
    ];
}
function ws_netzwerke()
{
    return ['awekas' => 'AWEKAS', 'wow' => 'Met Office WOW', 'wunderground' => 'Weather Underground', 'windy' => 'Windy', 'cwop' => 'CWOP / NOAA', 'weathercloud' => 'Weathercloud',
        'pwsweather' => 'PWSweather', 'meteonetwork' => 'MeteoNetwork', 'wetter_com' => 'wetter.com', 'opensensemap' => 'openSenseMap'];
}
function ws_freigabe_offen() { return (string)ws_e('freigabe.lizenz') !== 'privat'; }

function ws_freigabe_html()
{
    $F = (array)ws_e('freigabe'); $L = ws_lizenzen(); $lz = $L[$F['lizenz'] ?? 'cc-by-4.0'] ?? $L['cc-by-4.0'];
    $name = trim((string)($F['name'] ?? '')) ?: ws_titel();
    $lname = is_array($lz['name']) ? ws_tx($lz['name']) : $lz['name'];
    $h = '<div class="ws-freigabe"><p class="ws-lizenz-marke"><b>' . ws_h($lname) . '</b></p><p>' . ws_h(ws_tx($lz['text'])) . '</p>';
    if ($lz['url'] !== '') $h .= '<p><a href="' . ws_h($lz['url']) . '" target="_blank" rel="noopener license">' . ws_t('Lizenztext lesen') . ' ↗</a></p>';
    $eig = ws_tx($F['hinweis'] ?? ''); if ($eig !== '') $h .= '<div class="ws-text">' . nl2br(ws_h($eig)) . '</div>';
    if (ws_freigabe_offen()) {
        $h .= '<h3>' . ws_t('So nennen Sie die Quelle') . '</h3><p class="ws-zitat">' . ws_t('Messwerte: %s', ws_h($name)) . ' (' . ws_h($_SERVER['HTTP_HOST'] ?? '') . '), ' . ws_h($lname) . '</p>';
        $d = [];
        if (!empty($F['json'])) { $d[] = '<li><a href="daten.php">daten.php</a> – ' . ws_t('aktuelle Werte (JSON)') . '</li>'; $d[] = '<li><a href="verlauf.php?stunden=24">verlauf.php?stunden=24</a> – ' . ws_t('Verlauf der letzten 24 Stunden (JSON)') . '</li>'; }
        if (!empty($F['csv'])) { $d[] = '<li><a href="verlauf.php?format=csv&amp;tag=' . date('Y-m-d', time() - 86400) . '">verlauf.php?format=csv&amp;tag=…</a> – ' . ws_t('alle Werte eines Tages (CSV)') . '</li>'; $d[] = '<li><a href="verlauf.php?format=tage">verlauf.php?format=tage</a> – ' . ws_t('Tageswerte seit Beginn (CSV)') . '</li>'; }
        if ($d) $d[] = '<li><a href="' . ws_h(ws_station_url('api.php')) . '">api.php</a> – ' . ws_s('Beschreibung aller Felder und Einheiten, mit Beispiel-Code (für Entwickler)', 'description of all fields and units, with example code (for developers)', 'description de tous les champs et unités, avec exemple de code (pour développeurs)') . '</li>';
        if ($d) $h .= '<h3>' . ws_t('Daten herunterladen') . '</h3><ul>' . implode('', $d) . '</ul><p class="ws-klein">' . ws_t('Einheiten: °C, %, hPa, km/h, mm, W/m². Zeiten als Unix-Zeit (Sekunden seit 1970, UTC). Ohne Gewähr.') . '</p>';
    }
    $N = array_intersect_key(ws_netzwerke(), array_flip((array)($F['netzwerke'] ?? [])));
    $sf = ws_station_dir() . '/senden.json';   // Netze, an die die Webseite selbst sendet (kern/senden.php)
    if (is_file($sf)) { $SN = ['wunderground' => 'Weather Underground', 'wow' => 'WOW', 'pwsweather' => 'PWSweather', 'weathercloud' => 'Weathercloud', 'cwop' => 'CWOP / NOAA'];
        foreach ((array)(ws_json_lesen($sf, [])['netze'] ?? []) as $k => $c) if (!empty($c['an']) && isset($SN[$k]) && !in_array($SN[$k], $N, true)) $N[$k] = $SN[$k]; }
    if ($N) $h .= '<h3>' . ws_t('Diese Station sendet auch an') . '</h3><p>' . ws_h(implode(' · ', $N)) . '</p>';
    return $h . '</div>';
}
