<?php
declare(strict_types=1);
header('Content-Type: application/json');

// 24-hour file cache to avoid hammering the USACE ArcGIS service on every page load.
$cacheFile = sys_get_temp_dir() . '/usace_table_rock_ramps.json';
$cacheTtl  = 86400;

if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
    echo file_get_contents($cacheFile);
    exit;
}

if (!function_exists('curl_init')) {
    http_response_code(502);
    echo json_encode(['success' => false, 'error' => 'cURL unavailable']);
    exit;
}

// USACE ArcGIS FeatureServer — Table Rock Lake (CWIS 18030, District SWL).
// Filters to facilities that have a boat ramp field populated.
$fields = implode(',', [
    'featureName',
    'PSA_Entrance_XY_FY20_EntranceLat',
    'PSA_Entrance_XY_FY20_EntranceLong',
    'AreaStatus',
    'Boat',
    'Camp',
    'Beach',
    'Notes',
    'managingAgency',
    'PSA_Entrance_XY_FY20_Phone',
]);

$params = http_build_query([
    'where'             => "CWIS=18030 AND Boat IS NOT NULL AND Boat <> ''",
    'outFields'         => $fields,
    'resultRecordCount' => 100,
    'f'                 => 'json',
]);

$url = "https://geospatial.sec.usace.army.mil/server/rest/services/Recreation/Recreation_Site/FeatureServer/0/query?{$params}";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_USERAGENT      => 'BoatSafeOnTableRock/1.0',
    CURLOPT_HTTPHEADER     => ['Referer: https://boatsafeontablerock.com/'],
]);
$body     = curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || !$body) {
    http_response_code(502);
    echo json_encode(['success' => false, 'error' => 'USACE API unavailable']);
    exit;
}

$raw = json_decode($body, true);
if (!isset($raw['features'])) {
    http_response_code(502);
    echo json_encode(['success' => false, 'error' => 'Unexpected USACE response format']);
    exit;
}

$ramps = [];
foreach ($raw['features'] as $feature) {
    $a    = $feature['attributes'] ?? [];
    $name = trim((string)($a['featureName'] ?? ''));

    // Skip private marinas and private boat docks — USACE data includes these
    // but they are privately managed and have no public ramp access details.
    if (preg_match('/\b(MARINA|BOAT\s+DOCK)\b/i', $name)) {
        continue;
    }

    $lat = $a['PSA_Entrance_XY_FY20_EntranceLat']  ?? null;
    $lon = $a['PSA_Entrance_XY_FY20_EntranceLong'] ?? null;
    if (!$lat || !$lon) {
        continue;
    }

    $boatStatus = (string)($a['Boat']       ?? '');
    $areaStatus = (string)($a['AreaStatus'] ?? '');
    $notes      = trim((string)($a['Notes'] ?? ''));

    // Determine display status:
    // boat-only = ramp is open but camping/facilities are permanently closed
    // open      = full facility open
    // closed    = ramp itself is closed or unknown
    if ($boatStatus === 'Open' && ($areaStatus === 'Closed' || stripos($notes, 'boat access only') !== false)) {
        $displayStatus = 'boat-only';
    } elseif ($boatStatus === 'Open') {
        $displayStatus = 'open';
    } else {
        $displayStatus = 'closed';
    }

    $ramps[] = [
        'name'          => ucwords(strtolower($name)),
        'lat'           => (float) $lat,
        'lon'           => (float) $lon,
        'boatStatus'    => $boatStatus,
        'areaStatus'    => $areaStatus,
        'displayStatus' => $displayStatus,
        'notes'         => $notes,
        'phone'         => trim((string)($a['PSA_Entrance_XY_FY20_Phone'] ?? '')),
        'managedBy'     => 'U.S. Army Corps of Engineers',
    ];
}

$result = json_encode([
    'success'  => true,
    'data'     => $ramps,
    'source'   => 'USACE ArcGIS FeatureServer (CWIS 18030)',
    'cachedAt' => date('c'),
]);

@file_put_contents($cacheFile, $result);
echo $result;
