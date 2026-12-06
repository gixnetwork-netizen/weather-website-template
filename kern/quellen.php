<?php
/**
 * WWV · kern/quellen.php – liest die Daten jeder unterstützten Station und Wettersoftware
 * © 2026 Manuel Marmillod · https://marmillod.email
 *
 * Einheitliche Werte (alle metrisch):
 *   zeit (Unix-Zeit), temp °C, feuchte %, taupunkt °C, druck hPa (auf Meereshöhe), wind km/h, boe km/h, richtung °,
 *   regenHeute mm, regenRate mm/h, solar W/m², uv, tempMax/tempMin °C, druckTendenz hPa/3 h, schnee cm, tempInnen °C, feuchteInnen %
 *
 * Datenwege («art» in den Einstellungen):
 *   Dateien, die die Software hochlädt:  awekas (WsWin, WeatherLink-Vorlage) · cumulus (realtime.txt: Cumulus/CumulusMX, Meteobridge, WeeWX)
 *                                         clientraw (Weather Display) · weewx (Belchertown/JSON) · json (eigene Datei)
 *   Station schickt selbst an empfang.php: ecowitt (Ecowitt-Protokoll) · wu (Wunderground-Protokoll) · ambient (Ambient «Customized»)
 *   Abholen beim Hersteller (eigener Schlüssel): davis (WeatherLink v2) · netatmo · tempest · ambientapi · ecowittapi · wunderground (PWS-API)
 */

/** alle Datenwege mit Namen (für den Admin) */
function ws_datenwege()
{
    return [
        'awekas' => ['gruppe' => 'datei', 'name' => 'AWEKAS-Datei (awekas.txt) – WsWin, WeatherLink-Desktop', 'datei' => 'awekas.txt'],
        'cumulus' => ['gruppe' => 'datei', 'name' => 'realtime.txt – Cumulus / CumulusMX, Meteobridge, WeeWX', 'datei' => 'realtime.txt'],
        'clientraw' => ['gruppe' => 'datei', 'name' => 'clientraw.txt – Weather Display', 'datei' => 'clientraw.txt'],
        'weewx' => ['gruppe' => 'datei', 'name' => 'WeeWX JSON (Belchertown weewx_data.json oder JSON-Skin)', 'datei' => 'weewx_data.json'],
        'json' => ['gruppe' => 'datei', 'name' => 'eigene JSON-Datei (Feldnamen der WWV)', 'datei' => 'wetter.json'],
        'ecowitt' => ['gruppe' => 'push', 'name' => 'Ecowitt-Konsole/-Gateway schickt direkt («Customized», Protokoll Ecowitt)'],
        'wu' => ['gruppe' => 'push', 'name' => 'Konsole schickt direkt im Wunderground-Protokoll («Customized», Protokoll WU)'],
        'ambient' => ['gruppe' => 'push', 'name' => 'Ambient Weather Konsole schickt direkt («Customized Server»)'],
        'davis' => ['gruppe' => 'api', 'name' => 'Davis WeatherLink (v2-API mit API-Key und API-Secret)'],
        'netatmo' => ['gruppe' => 'api', 'name' => 'Netatmo (eigene App bei dev.netatmo.com)'],
        'tempest' => ['gruppe' => 'api', 'name' => 'WeatherFlow Tempest (persönlicher Zugangs-Token)'],
        'ambientapi' => ['gruppe' => 'api', 'name' => 'AmbientWeather.net (Application-Key und API-Key)'],
        'ecowittapi' => ['gruppe' => 'api', 'name' => 'Ecowitt.net (Application-Key, API-Key, MAC)'],
        'wunderground' => ['gruppe' => 'api', 'name' => 'Weather Underground (Stations-ID und API-Key für Stationsbetreiber)'],
    ];
}

/* ---------- Datei oder Adresse lesen ---------- */
function ws_holen($url, array $kopf = [], $post = null, $timeout = 12)
{
    $ua = 'WWV/' . WS_VERSION . ' (+https://marmillod.email)';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $o = [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => $ua, CURLOPT_HTTPHEADER => $kopf, CURLOPT_ENCODING => ''];
        if ($post !== null) { $o[CURLOPT_POST] = true; $o[CURLOPT_POSTFIELDS] = is_array($post) ? http_build_query($post) : $post; }
        curl_setopt_array($ch, $o);
        $r = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
        $GLOBALS['ws_http'] = $code;
        return is_string($r) && $code >= 200 && $code < 300 ? $r : null;
    }
    if (!ini_get('allow_url_fopen')) return null;
    $http = ['timeout' => $timeout, 'header' => "User-Agent: $ua\r\n" . implode("\r\n", $kopf), 'ignore_errors' => true];
    if ($post !== null) { $http['method'] = 'POST'; $http['content'] = is_array($post) ? http_build_query($post) : $post; $http['header'] .= "\r\nContent-Type: application/x-www-form-urlencoded"; }
    $r = @file_get_contents($url, false, stream_context_create(['http' => $http]));
    $ok = isset($http_response_header[0]) && preg_match('# 2\d\d #', $http_response_header[0]);
    return $ok && is_string($r) ? $r : null;
}

/** Datendatei der Software: Pfad auf dem Webserver (vom Paketordner aus) oder Adresse – Adressen höchstens alle 30 Sekunden neu */
function ws_datei_lesen($datei, &$fehler = null, &$zeit = 0)
{
    $datei = trim((string)$datei);
    if ($datei === '') { $fehler = ws_t('Im Admin ist noch keine Datendatei eingetragen.'); return null; }
    if (preg_match('#^https?://#i', $datei)) {
        $c = WS_DATEN . '/cache/datei-' . md5($datei) . '.txt';
        if (is_file($c) && time() - filemtime($c) < 30) { $zeit = 0; return (string)file_get_contents($c); }
        $b = ws_holen($datei);
        if ($b === null || $b === '') { if (is_file($c)) return (string)file_get_contents($c); $fehler = ws_t('Die Adresse %s antwortet nicht.', $datei); return null; }
        if (!is_dir(dirname($c))) @mkdir(dirname($c), 0775, true);
        @file_put_contents($c, $b, LOCK_EX);
        return $b;
    }
    $pfad = preg_match('#^(/|[A-Za-z]:[\\\\/])#', $datei) ? $datei : WS_PAKET . '/' . $datei;
    if (!is_file($pfad)) { $fehler = ws_t('Die Datei %s gibt es nicht. Lädt Ihre Software sie hoch? Stimmt der Pfad im Admin?', $datei); return null; }
    $b = (string)@file_get_contents($pfad);
    if ($b === '') { usleep(300000); $b = (string)@file_get_contents($pfad); }                 // wird vielleicht gerade hochgeladen
    $zeit = (int)@filemtime($pfad);
    return $b;
}

function ws_zeit($j, $mo, $t, $h, $mi, $s = 0)
{
    if ($j < 100) $j += 2000;
    if (!checkdate((int)$mo, (int)$t, (int)$j)) return null;
    $z = mktime((int)$h, (int)$mi, (int)$s, (int)$mo, (int)$t, (int)$j);
    return $z === false ? null : $z;
}
function ws_f2c($f) { return $f === null ? null : ($f - 32) * 5 / 9; }
function ws_mal($x, $k) { return $x === null ? null : $x * $k; }

/* ---------- Dateien ---------- */
/** AWEKAS-Datei (WsWin awekas.txt): Temperatur, Feuchte, Druck, Regen heute, Wind km/h, Richtung, Zeit, Datum, Drucktendenz, Schnee … */
function ws_lies_awekas($b)
{
    $b = str_replace("\r", '', html_entity_decode(strip_tags((string)$b), ENT_QUOTES, 'UTF-8'));
    $z = explode("\n", $b);
    if (count(array_filter($z, 'strlen')) <= 2 && substr_count($b, ';') >= 6) $z = explode(';', trim($b));
    elseif (isset($z[0]) && trim($z[0]) === '') array_shift($z);                              // WsWin: erste Zeile leer
    $z = array_map('trim', $z);
    if (count($z) < 7) return null;
    $v = ['temp' => ws_zahl($z[0] ?? null), 'feuchte' => ws_zahl($z[1] ?? null), 'druck' => ws_zahl($z[2] ?? null), 'regenHeute' => ws_zahl($z[3] ?? null),
        'wind' => ws_zahl($z[4] ?? null), 'richtung' => ws_zahl($z[5] ?? null), 'druckTendenz' => ws_zahl($z[8] ?? null), 'schnee' => ws_zahl($z[9] ?? null)];
    if (preg_match('#^(\d{1,2})[:.](\d{2})#', (string)($z[6] ?? ''), $u) && preg_match('#^(\d{1,2})[./-](\d{1,2})[./-](\d{2,4})#', (string)($z[7] ?? ''), $d))
        $v['zeit'] = ws_zeit((int)$d[3], (int)$d[2], (int)$d[1], (int)$u[1], (int)$u[2]);
    return $v;
}
/** Cumulus realtime.txt (Einheiten in Feld 14–17) – auch Meteobridge und WeeWX mit Cumulus-Vorlage */
function ws_lies_cumulus($b)
{
    $f = preg_split('/\s+/', trim((string)$b));
    if (count($f) < 20) return null;
    $wE = strtolower((string)($f[13] ?? 'km/h')); $tE = strtoupper((string)($f[14] ?? 'C')); $pE = strtolower((string)($f[15] ?? 'hpa')); $rE = strtolower((string)($f[16] ?? 'mm'));
    $wf = ws_enthaelt($wE, 'm/s') ? 3.6 : (ws_enthaelt($wE, 'mph') ? 1.609344 : (ws_enthaelt($wE, 'kt') || ws_enthaelt($wE, 'kn') ? 1.852 : 1.0));
    $pf = ws_enthaelt($pE, 'in') ? 33.8639 : 1.0; $rf = ws_enthaelt($rE, 'in') ? 25.4 : 1.0;
    $T = function ($x) use ($tE) { return $x === null ? null : ($tE === 'F' ? ($x - 32) * 5 / 9 : $x); };
    $m = function ($i, $k) use ($f) { $x = ws_zahl($f[$i] ?? null); return $x === null ? null : $x * $k; };
    $v = ['temp' => $T(ws_zahl($f[2])), 'feuchte' => ws_zahl($f[3]), 'taupunkt' => $T(ws_zahl($f[4])), 'wind' => $m(5, $wf), 'richtung' => ws_zahl($f[7]),
        'regenRate' => $m(8, $rf), 'regenHeute' => $m(9, $rf), 'druck' => $m(10, $pf), 'druckTendenz' => $m(18, $pf),
        'tempInnen' => $T(ws_zahl($f[22] ?? null)), 'feuchteInnen' => ws_zahl($f[23] ?? null),
        'tempMax' => $T(ws_zahl($f[26] ?? null)), 'tempMin' => $T(ws_zahl($f[28] ?? null)), 'boe' => $m(40, $wf), 'uv' => ws_zahl($f[43] ?? null), 'solar' => ws_zahl($f[45] ?? null)];
    if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{2,4})$#', (string)$f[0], $d) && preg_match('#^(\d{1,2}):(\d{2})(?::(\d{2}))?$#', (string)$f[1], $u))
        $v['zeit'] = ws_zeit((int)$d[3], (int)$d[2], (int)$d[1], (int)$u[1], (int)$u[2], (int)($u[3] ?? 0));
    return $v;
}
/** Weather Display clientraw.txt (beginnt mit 12345; Wind in Knoten, Regenrate mm/Minute) */
function ws_lies_clientraw($b)
{
    $f = preg_split('/\s+/', trim((string)$b));
    if (($f[0] ?? '') !== '12345' || count($f) < 75) return null;
    $n = function ($i) use ($f) { return ws_zahl($f[$i] ?? null); };
    $v = ['wind' => ws_mal($n(1), 1.852), 'boe' => ws_mal($n(2), 1.852), 'richtung' => $n(3), 'temp' => $n(4), 'feuchte' => $n(5), 'druck' => $n(6), 'regenHeute' => $n(7),
        'regenRate' => ws_mal($n(10), 60), 'tempInnen' => $n(12), 'feuchteInnen' => $n(13), 'tempMax' => $n(46), 'tempMin' => $n(47), 'taupunkt' => $n(72), 'uv' => $n(79)];
    $s = $n(127); if ($s === null || $s < 0) $s = $n(34); $v['solar'] = $s;
    if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', (string)$f[74], $d)) $v['zeit'] = ws_zeit((int)$d[3], (int)$d[2], (int)$d[1], (int)$n(29), (int)$n(30), (int)$n(31));
    return $v;
}
/** WeeWX: Belchertown (weewx_data.json) oder JSON-Skin (weewx.json mit {value, units}) */
function ws_lies_weewx($b)
{
    $J = json_decode((string)$b, true); if (!is_array($J)) return null;
    $C = isset($J['current']) && is_array($J['current']) ? $J['current'] : null; if (!$C) return null;
    $wf = function ($u) { $u = strtolower((string)$u); return ws_enthaelt($u, 'meter_per_second') || ws_enthaelt($u, 'm/s') ? 3.6 : (ws_enthaelt($u, 'mile') || ws_enthaelt($u, 'mph') ? 1.609344 : (ws_enthaelt($u, 'knot') ? 1.852 : 1.0)); };
    $rf = function ($u) { $u = strtolower((string)$u); return ws_enthaelt($u, 'cm') ? 10.0 : (ws_enthaelt($u, 'inch') || preg_match('#\bin\b#', $u) ? 25.4 : 1.0); };
    $F = function ($x, $u) { return $x !== null && stripos((string)$u, 'F') !== false && stripos((string)$u, 'C') === false ? ($x - 32) * 5 / 9 : $x; };
    $v = [];
    if (array_key_exists('outTemp_raw', $C) || array_key_exists('outTemp_formatted', $C)) {
        $g = function ($k) use ($C) { return ws_zahl($C[$k . '_raw'] ?? ($C[$k . '_formatted'] ?? null)); };
        $v['zeit'] = (int)ws_zahl($C['datetime_raw'] ?? null) ?: null;
        $v['temp'] = $F($g('outTemp'), $C['outTemp'] ?? ''); $v['feuchte'] = ws_zahl(rtrim((string)($C['outHumidity'] ?? ''), '% '));
        $v['taupunkt'] = $F($g('dewpoint'), $C['dewpoint'] ?? '');
        $p = $g('barometer'); if ($p !== null && stripos((string)($C['barometer'] ?? ''), 'inHg') !== false) $p *= 33.8639; $v['druck'] = $p;
        $w = $wf($C['windspeed'] ?? 'km/h'); $v['wind'] = ws_mal($g('windSpeed') ?? $g('windspeed'), $w); $v['boe'] = ws_mal($g('windGust'), $w);
        $v['richtung'] = $g('windDir') ?? $g('winddir');
        $r = $rf($C['rain'] ?? 'mm'); $v['regenHeute'] = ws_mal($g('dayRain'), $r); $v['regenRate'] = ws_mal($g('rainRate'), $r);
        $v['solar'] = $g('radiation'); $v['uv'] = $g('UV');
    } elseif (isset($C['temperature']) && is_array($C['temperature'])) {
        $val = function ($k, $B = null) use ($C) { $X = $B ?? $C; return isset($X[$k]) && is_array($X[$k]) ? ws_zahl($X[$k]['value'] ?? null) : null; };
        $uni = function ($k, $B = null) use ($C) { $X = $B ?? $C; return isset($X[$k]) && is_array($X[$k]) ? (string)($X[$k]['units'] ?? '') : ''; };
        $v['temp'] = $F($val('temperature'), $uni('temperature')); $v['feuchte'] = $val('humidity'); $v['taupunkt'] = $F($val('dewpoint'), $uni('dewpoint'));
        $p = $val('barometer'); if ($p !== null && stripos($uni('barometer'), 'inHg') !== false) $p *= 33.8639; $v['druck'] = $p;
        $v['wind'] = ws_mal($val('wind speed'), $wf($uni('wind speed'))); $v['boe'] = ws_mal($val('wind gust'), $wf($uni('wind gust')));
        $v['richtung'] = $val('wind direction'); $v['regenRate'] = ws_mal($val('rain rate'), $rf($uni('rain rate')));
        $D = isset($J['day']) && is_array($J['day']) ? $J['day'] : null; $v['regenHeute'] = $D ? ws_mal($val('rain total', $D), $rf($uni('rain total', $D))) : null;
        $v['solar'] = $val('solar radiation'); $v['uv'] = $val('UV');
        if (isset($J['generation']['time']) && ($t = strtotime((string)$J['generation']['time']))) $v['zeit'] = $t;
    } else return null;
    return $v;
}
/** eigene JSON-Datei mit unseren Feldnamen */
function ws_lies_json($b)
{
    $J = json_decode((string)$b, true); if (!is_array($J)) return null;
    $v = [];
    foreach (WS_FELDER as $k) $v[$k] = $k === 'zeit' && isset($J[$k]) && !is_numeric($J[$k]) ? (strtotime((string)$J[$k]) ?: null) : ws_zahl($J[$k] ?? null);
    return $v;
}

/* ---------- Push (die Station schickt an empfang.php) ---------- */
/** Felder im Ecowitt-, Ambient- oder Wunderground-Format (US-Einheiten) → unsere Werte */
function ws_lies_push(array $P)
{
    $z = function ($k) use ($P) { return ws_zahl($P[$k] ?? null); };
    $v = [
        'temp' => ws_f2c($z('tempf')), 'feuchte' => $z('humidity'), 'taupunkt' => ws_f2c($z('dewptf')),
        'druck' => ws_mal($z('baromrelin') ?? $z('baromin'), 33.8639),
        'wind' => ws_mal($z('windspeedmph'), 1.609344), 'boe' => ws_mal($z('windgustmph'), 1.609344), 'richtung' => $z('winddir'),
        'regenHeute' => ws_mal($z('dailyrainin') ?? $z('drain_piezo'), 25.4), 'regenRate' => ws_mal($z('rainratein') ?? $z('rrain_piezo') ?? $z('rainin'), 25.4),
        'solar' => $z('solarradiation'), 'uv' => $z('uv') ?? $z('UV'),
        'tempInnen' => ws_f2c($z('tempinf') ?? $z('indoortempf')), 'feuchteInnen' => $z('humidityin') ?? $z('indoorhumidity'),
    ];
    $du = (string)($P['dateutc'] ?? '');
    $t = $du === '' || strtolower($du) === 'now' ? time() : (is_numeric($du) ? (int)($du > 1e11 ? $du / 1000 : $du) : strtotime(str_replace('+', ' ', $du) . ' UTC'));
    $v['zeit'] = $t && abs($t - time()) < 3 * 3600 ? $t : time();
    return $v;
}
function ws_lies_empfang()
{
    $J = ws_json_lesen(ws_station_dir() . '/empfang.json', []);
    $GLOBALS['ws_roh'][ws_station()] = (array)($J['roh'] ?? []);   // alle Felder für eigene Sensoren (kern/eigene.php)
    return !empty($J['werte']) ? $J['werte'] : null;
}

/* ---------- Abholen beim Hersteller (Antwort höchstens 1× pro Minute) ---------- */
function ws_api_cache($art, callable $holen)
{
    $c = ws_station_cache_dir() . "/api-$art.json";
    $J = ws_json_lesen($c, []);
    if (!empty($J['t']) && time() - (int)$J['t'] < 60 && !empty($J['werte'])) return $J['werte'];
    $sperre = ws_station_cache_dir() . "/api-$art.sperre";
    if (is_file($sperre) && time() - filemtime($sperre) < 20) return $J['werte'] ?? null;   // ein anderer Aufruf holt gerade
    @touch($sperre);
    $v = null; $fehler = '';
    try { $v = $holen($fehler); } catch (Throwable $e) { $fehler = $e->getMessage(); }
    @unlink($sperre);
    if ($v) { ws_json_schreiben($c, ['t' => time(), 'werte' => $v]); return $v; }
    $GLOBALS['ws_api_fehler'] = $fehler ?: ws_t('Der Dienst hat keine Werte geliefert (HTTP %s).', (string)($GLOBALS['ws_http'] ?? '–'));
    return $J['werte'] ?? null;                                                                  // letzte Werte, solange sie nicht zu alt sind
}

function ws_lies_api($art, array $A)
{
    return ws_api_cache($art, function (&$fehler) use ($art, $A) {
        $s = function ($k) use ($A) { return trim((string)($A[$k] ?? '')); };
        if ($art === 'davis') {                                                                   // WeatherLink v2: GET /current/{station-id}
            if ($s('schluessel') === '' || $s('geheim') === '' || $s('station') === '') { $fehler = ws_t('Bitte API-Key, API-Secret und Stations-ID eintragen.'); return null; }
            $J = json_decode((string)ws_holen('https://api.weatherlink.com/v2/current/' . rawurlencode($s('station')) . '?api-key=' . rawurlencode($s('schluessel')), ['X-Api-Secret: ' . $s('geheim')]), true);
            if (empty($J['sensors'])) return null;
            $D = []; foreach ($J['sensors'] as $se) foreach ((array)($se['data'] ?? []) as $row) foreach ((array)$row as $k => $x) if (!isset($D[$k]) && $x !== null) $D[$k] = $x;
            $g = function ($k) use ($D) { return ws_zahl($D[$k] ?? null); };
            return ['zeit' => (int)($g('ts') ?: time()), 'temp' => ws_f2c($g('temp') ?? $g('temp_out')), 'feuchte' => $g('hum') ?? $g('hum_out'), 'taupunkt' => ws_f2c($g('dew_point')),
                'druck' => ws_mal($g('bar_sea_level') ?? $g('bar'), 33.8639), 'wind' => ws_mal($g('wind_speed_avg_last_1_min') ?? $g('wind_speed_last') ?? $g('wind_speed'), 1.609344),
                'boe' => ws_mal($g('wind_speed_hi_last_10_min') ?? $g('wind_gust_10_min'), 1.609344), 'richtung' => $g('wind_dir_last') ?? $g('wind_dir'),
                'regenHeute' => $g('rainfall_daily_mm') ?? ws_mal($g('rainfall_daily_in') ?? $g('rain_day_in'), 25.4), 'regenRate' => $g('rain_rate_last_mm') ?? ws_mal($g('rain_rate_last_in') ?? $g('rain_rate_in'), 25.4),
                'solar' => $g('solar_rad'), 'uv' => $g('uv_index') ?? $g('uv'), 'tempInnen' => ws_f2c($g('temp_in')), 'feuchteInnen' => $g('hum_in')];
        }
        if ($art === 'netatmo') {                                                                 // OAuth: Refresh-Token → Access-Token (der neue Refresh-Token wird gespeichert)
            if ($s('schluessel') === '' || $s('geheim') === '' || $s('refresh') === '') { $fehler = ws_t('Bitte Client-ID, Client-Secret und Refresh-Token eintragen.'); return null; }
            $tf = ws_station_cache_dir() . '/netatmo-token.json'; $T = ws_json_lesen($tf, []);
            if (empty($T['access']) || time() > (int)($T['bis'] ?? 0) - 120) {
                $r = json_decode((string)ws_holen('https://api.netatmo.com/oauth2/token', [], ['grant_type' => 'refresh_token', 'refresh_token' => $T['refresh'] ?? $s('refresh'), 'client_id' => $s('schluessel'), 'client_secret' => $s('geheim')]), true);
                if (empty($r['access_token'])) { $fehler = ws_t('Netatmo hat den Refresh-Token nicht angenommen – bitte im Admin einen neuen erzeugen und eintragen.'); return null; }
                $T = ['access' => $r['access_token'], 'refresh' => $r['refresh_token'] ?? ($T['refresh'] ?? $s('refresh')), 'bis' => time() + (int)($r['expires_in'] ?? 10800)];
                ws_json_schreiben($tf, $T);
            }
            $J = json_decode((string)ws_holen('https://api.netatmo.com/api/getstationsdata' . ($s('station') !== '' ? '?device_id=' . rawurlencode($s('station')) : ''), ['Authorization: Bearer ' . $T['access']]), true);
            $dev = $J['body']['devices'][0] ?? null; if (!$dev) return null;
            $v = ['zeit' => (int)($dev['dashboard_data']['time_utc'] ?? time()), 'druck' => ws_zahl($dev['dashboard_data']['Pressure'] ?? null),
                'tempInnen' => ws_zahl($dev['dashboard_data']['Temperature'] ?? null), 'feuchteInnen' => ws_zahl($dev['dashboard_data']['Humidity'] ?? null),
                'druckTendenz' => null];
            foreach ((array)($dev['modules'] ?? []) as $m) {
                $d = (array)($m['dashboard_data'] ?? []); $ty = (string)($m['type'] ?? '');
                if ($ty === 'NAModule1') { $v['temp'] = ws_zahl($d['Temperature'] ?? null); $v['feuchte'] = ws_zahl($d['Humidity'] ?? null); $v['tempMax'] = ws_zahl($d['max_temp'] ?? null); $v['tempMin'] = ws_zahl($d['min_temp'] ?? null); $v['zeit'] = (int)($d['time_utc'] ?? $v['zeit']); }
                if ($ty === 'NAModule2') { $v['wind'] = ws_zahl($d['WindStrength'] ?? null); $v['boe'] = ws_zahl($d['GustStrength'] ?? null); $v['richtung'] = ws_zahl($d['WindAngle'] ?? null); }
                if ($ty === 'NAModule3') { $v['regenHeute'] = ws_zahl($d['sum_rain_24'] ?? null); $v['regenRate'] = ws_zahl($d['sum_rain_1'] ?? null); }
            }
            return $v;
        }
        if ($art === 'tempest') {
            if ($s('token') === '' || $s('station') === '') { $fehler = ws_t('Bitte Zugangs-Token und Stations-ID eintragen.'); return null; }
            $J = json_decode((string)ws_holen('https://swd.weatherflow.com/swd/rest/observations/station/' . rawurlencode($s('station')) . '?token=' . rawurlencode($s('token'))), true);
            $o = $J['obs'][0] ?? null; if (!$o) return null;
            $g = function ($k) use ($o) { return ws_zahl($o[$k] ?? null); };
            return ['zeit' => (int)($g('timestamp') ?: time()), 'temp' => $g('air_temperature'), 'feuchte' => $g('relative_humidity'), 'taupunkt' => $g('dew_point'),
                'druck' => $g('sea_level_pressure'), 'wind' => ws_mal($g('wind_avg'), 3.6), 'boe' => ws_mal($g('wind_gust'), 3.6), 'richtung' => $g('wind_direction'),
                'regenHeute' => $g('precip_accum_local_day'), 'regenRate' => ws_mal($g('precip'), 60), 'solar' => $g('solar_radiation'), 'uv' => $g('uv'), 'druckTendenz' => null];
        }
        if ($art === 'ambientapi') {
            if ($s('appkey') === '' || $s('schluessel') === '') { $fehler = ws_t('Bitte Application-Key und API-Key eintragen.'); return null; }
            $J = json_decode((string)ws_holen('https://rt.ambientweather.net/v1/devices?applicationKey=' . rawurlencode($s('appkey')) . '&apiKey=' . rawurlencode($s('schluessel'))), true);
            $dev = null; foreach ((array)$J as $d) if ($s('mac') === '' || strcasecmp((string)($d['macAddress'] ?? ''), $s('mac')) === 0) { $dev = $d; break; }
            if (empty($dev['lastData'])) return null;
            $L = $dev['lastData']; $L['dateutc'] = isset($L['dateutc']) ? (int)($L['dateutc'] / 1000) : time();
            $v = ws_lies_push($L); $v['regenRate'] = ws_mal(ws_zahl($L['hourlyrainin'] ?? null), 25.4);
            return $v;
        }
        if ($art === 'ecowittapi') {
            if ($s('appkey') === '' || $s('schluessel') === '' || $s('mac') === '') { $fehler = ws_t('Bitte Application-Key, API-Key und MAC-Adresse eintragen.'); return null; }
            $J = json_decode((string)ws_holen('https://api.ecowitt.net/api/v3/device/real_time?' . http_build_query(['application_key' => $s('appkey'), 'api_key' => $s('schluessel'), 'mac' => $s('mac'),
                'call_back' => 'all', 'temp_unitid' => 1, 'pressure_unitid' => 3, 'wind_speed_unitid' => 7, 'rainfall_unitid' => 12, 'solar_irradiance_unitid' => 16])), true);
            $D = $J['data'] ?? null; if (!$D || (int)($J['code'] ?? 1) !== 0) { $fehler = (string)($J['msg'] ?? ''); return null; }
            $g = function ($a, $b) use ($D) { return ws_zahl($D[$a][$b]['value'] ?? null); };
            $R = isset($D['rainfall_piezo']) && !isset($D['rainfall']) ? 'rainfall_piezo' : 'rainfall';
            return ['zeit' => (int)($D['outdoor']['temperature']['time'] ?? time()), 'temp' => $g('outdoor', 'temperature'), 'feuchte' => $g('outdoor', 'humidity'), 'taupunkt' => $g('outdoor', 'dew_point'),
                'druck' => $g('pressure', 'relative'), 'wind' => $g('wind', 'wind_speed'), 'boe' => $g('wind', 'wind_gust'), 'richtung' => $g('wind', 'wind_direction'),
                'regenHeute' => $g($R, 'daily'), 'regenRate' => $g($R, 'rain_rate'), 'solar' => $g('solar_and_uvi', 'solar'), 'uv' => $g('solar_and_uvi', 'uvi'),
                'tempInnen' => $g('indoor', 'temperature'), 'feuchteInnen' => $g('indoor', 'humidity')];
        }
        if ($art === 'wunderground') {
            if ($s('station') === '' || $s('schluessel') === '') { $fehler = ws_t('Bitte Stations-ID und API-Key eintragen.'); return null; }
            $J = json_decode((string)ws_holen('https://api.weather.com/v2/pws/observations/current?' . http_build_query(['stationId' => $s('station'), 'format' => 'json', 'units' => 'm', 'numericPrecision' => 'decimal', 'apiKey' => $s('schluessel')])), true);
            $o = $J['observations'][0] ?? null; if (!$o) return null; $m = (array)($o['metric'] ?? []);
            return ['zeit' => (int)($o['epoch'] ?? time()), 'temp' => ws_zahl($m['temp'] ?? null), 'feuchte' => ws_zahl($o['humidity'] ?? null), 'taupunkt' => ws_zahl($m['dewpt'] ?? null),
                'druck' => ws_zahl($m['pressure'] ?? null), 'wind' => ws_zahl($m['windSpeed'] ?? null), 'boe' => ws_zahl($m['windGust'] ?? null), 'richtung' => ws_zahl($o['winddir'] ?? null),
                'regenHeute' => ws_zahl($m['precipTotal'] ?? null), 'regenRate' => ws_zahl($m['precipRate'] ?? null), 'solar' => ws_zahl($o['solarRadiation'] ?? null), 'uv' => ws_zahl($o['uv'] ?? null)];
        }
        return null;
    });
}

/* ---------- alles zusammen ---------- */
const WS_FELDER = ['zeit', 'temp', 'feuchte', 'taupunkt', 'druck', 'wind', 'boe', 'richtung', 'regenHeute', 'regenRate', 'solar', 'uv', 'tempMax', 'tempMin', 'druckTendenz', 'schnee', 'tempInnen', 'feuchteInnen'];

function ws_taupunkt($t, $rf)
{
    if ($t === null || $rf === null || $rf <= 0) return null;
    $a = 17.62; $b = 243.12; $g = log($rf / 100) + $a * $t / ($b + $t);
    return $b * $g / ($a - $g);
}

/** aktuelle Werte (geprüft, gerundet, abgeschaltete Messgrössen weg) */
function ws_aktuell($roh = false)
{
    static $C = [];
    $st = ws_station(); if (isset($C[$st]) && !$roh) return $C[$st];
    $Q = (array)ws_e('quelle'); $art = (string)($Q['art'] ?? 'cumulus'); $fehler = null; $v = null; $dz = 0;
    if (WS_DEMO && function_exists('ws_demo_werte')) $v = ws_demo_werte($fehler, $dz);
    elseif (in_array($art, ['ecowitt', 'wu', 'ambient'], true)) { $v = ws_lies_empfang(); if (!$v) $fehler = ws_t('Noch keine Daten von der Station empfangen. Bitte die Konsole so einstellen, wie es im Admin unter «Station & Software» beschrieben ist.'); }
    elseif (in_array($art, ['davis', 'netatmo', 'tempest', 'ambientapi', 'ecowittapi', 'wunderground'], true)) { $v = ws_lies_api($art, (array)($Q['api'] ?? [])); if (!$v) $fehler = (string)($GLOBALS['ws_api_fehler'] ?? ws_t('Keine Antwort vom Dienst.')); }
    else {
        $b = ws_datei_lesen($Q['datei'] ?? '', $fehler, $dz);
        $GLOBALS['ws_roh'][$st] = $b;   // für eigene Sensoren (kern/eigene.php)
        if ($b !== null) {
            $fn = 'ws_lies_' . $art;
            $v = function_exists($fn) && in_array($art, ['awekas', 'cumulus', 'clientraw', 'weewx', 'json'], true) ? $fn($b) : null;
            if (!$v) $fehler = ws_t('Die Datei hat nicht das erwartete Format für «%s». Stimmt die Auswahl im Admin?', $art);
        }
    }
    $G = ['temp' => [-60, 60], 'feuchte' => [1, 100], 'taupunkt' => [-70, 40], 'druck' => [850, 1090], 'wind' => [0, 300], 'boe' => [0, 400], 'richtung' => [0, 360],
        'regenHeute' => [0, 1000], 'regenRate' => [0, 1000], 'solar' => [0, 1600], 'uv' => [0, 20], 'tempMax' => [-60, 60], 'tempMin' => [-60, 60],
        'druckTendenz' => [-50, 50], 'schnee' => [0, 1500], 'tempInnen' => [-30, 60], 'feuchteInnen' => [1, 100]];
    $R = ['temp' => 1, 'feuchte' => 0, 'taupunkt' => 1, 'druck' => 1, 'wind' => 1, 'boe' => 1, 'richtung' => 0, 'regenHeute' => 1, 'regenRate' => 1, 'solar' => 0, 'uv' => 1,
        'tempMax' => 1, 'tempMin' => 1, 'druckTendenz' => 1, 'schnee' => 0, 'tempInnen' => 1, 'feuchteInnen' => 0];
    $S = (array)ws_e('sensoren');
    $aus = ['temp' => 'temp', 'tempMax' => 'temp', 'tempMin' => 'temp', 'feuchte' => 'feuchte', 'taupunkt' => 'taupunkt', 'druck' => 'druck', 'druckTendenz' => 'druck',
        'wind' => 'wind', 'boe' => 'boe', 'richtung' => 'richtung', 'regenHeute' => 'regen', 'regenRate' => 'regenrate', 'solar' => 'solar', 'uv' => 'uv', 'schnee' => 'schnee',
        'tempInnen' => 'innen', 'feuchteInnen' => 'innen'];
    $o = ['station' => ws_tx(ws_e('station.titel')), 'ort' => (string)ws_e('station.ort'), 'hoehe' => (int)ws_e('station.hoehe'), 'quelle' => $art, 'zeit' => null];
    foreach ($G as $k => $g) {
        $x = is_array($v) && isset($v[$k]) && is_numeric($v[$k]) ? (float)$v[$k] : null;
        if ($x !== null && ($x < $g[0] || $x > $g[1])) $x = null;
        if (!$roh && empty($S[$aus[$k]])) $x = null;
        $o[$k] = $x === null ? null : round($x, $R[$k]);
    }
    if ($o['taupunkt'] === null && (!empty($S['taupunkt']) || $roh) && ($tp = ws_taupunkt($o['temp'], $o['feuchte'])) !== null) $o['taupunkt'] = round($tp, 1);
    $z = is_array($v) && !empty($v['zeit']) ? (int)$v['zeit'] : (int)$dz;
    if ($z > time() + 3600 || $z < time() - 400 * 86400) $z = (int)$dz ?: null;
    $o['zeit'] = $z ?: null;
    $o['veraltet'] = $o['zeit'] ? (time() - $o['zeit'] > 60 * max(5, (int)ws_e('veraltet_minuten'))) : true;
    if ($fehler) $o['fehler'] = $fehler;
    if (!$roh) {
        if ($o['schnee'] === null && ($sh = ws_schnee_hand_aktuell())) { $o['schnee'] = round($sh[0], 0); $o['schneeHand'] = $sh[1]; }   // Handmessung (kern/eigene.php)
        $e = ws_eigene_werte(); if ($e) $o['eigene'] = $e;   // eigene Sensoren
        $C[$st] = $o;
    }
    return $o;
}
