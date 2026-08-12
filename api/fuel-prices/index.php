<?php
declare(strict_types=1);
header('Content-Type: application/json');

require_once __DIR__ . '/../../secure-config.php';

$cacheFile = sys_get_temp_dir() . '/table_rock_fuel_prices.json';
$cacheTtl  = 3600; // 1 hour — EIA updates weekly

if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
    echo file_get_contents($cacheFile);
    exit;
}

if (!function_exists('curl_init')) {
    http_response_code(502);
    echo json_encode(['success' => false, 'error' => 'cURL unavailable']);
    exit;
}

$apiKey = defined('EIA_API_KEY') ? EIA_API_KEY : '';

if (empty($apiKey)) {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => 'EIA API key not configured']);
    exit;
}

// Table Rock marinas sell premium-grade fuel (or charge premium prices).
// We apply a $1.00/gal markup over the Midwest retail premium average — typical
// for inland lake marinas where fuel is delivered by truck to the dock.
const MARINA_MARKUP = 1.00;

// Midwest (PADD 2) weekly retail premium price — EIA series code:
//   EMM_EPMP_PTE_R20_DPG  = Midwest Premium All Formulations Retail ($/gal)
function fetchEiaSeries(string $series, string $apiKey): array {
    $params = http_build_query([
        'api_key'              => $apiKey,
        'frequency'            => 'weekly',
        'data[0]'              => 'value',
        'facets[series][0]'    => $series,
        'sort[0][column]'      => 'period',
        'sort[0][direction]'   => 'desc',
        'length'               => 1,
    ]);

    $ch = curl_init("https://api.eia.gov/v2/petroleum/pri/gnd/data/?{$params}");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT      => 'BoatSafeOnTableRock/1.0',
    ]);
    $body     = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200 || !$body) {
        return ['value' => null, 'period' => null];
    }

    $parsed = json_decode($body, true);
    $row    = $parsed['response']['data'][0] ?? [];

    return [
        'value'  => isset($row['value']) ? (float) $row['value'] : null,
        'period' => $row['period'] ?? null,
    ];
}

$pre = fetchEiaSeries('EMM_EPMP_PTE_R20_DPG', $apiKey);

if ($pre['value'] === null) {
    http_response_code(502);
    echo json_encode(['success' => false, 'error' => 'EIA data unavailable']);
    exit;
}

$result = json_encode([
    'success' => true,
    'data'    => [
        'pumpPremium'    => round($pre['value'], 3),
        'marinaEstimate' => round($pre['value'] + MARINA_MARKUP, 3),
        'marinaMarkup'   => MARINA_MARKUP,
        'period'         => $pre['period'],
        'source'         => 'U.S. Energy Information Administration (Midwest premium retail avg)',
    ],
]);

@file_put_contents($cacheFile, $result);
echo $result;
