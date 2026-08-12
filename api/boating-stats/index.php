<?php
declare(strict_types=1);
header('Content-Type: application/json');

// Known annual statistics keyed by MSHP edition year.
// Edition year = data year + 1 (e.g. "2025 Edition" covers 2024 data).
$knownStats = [
    2025 => [
        'dataYear'      => 2024,
        'accidents'     => 128,
        'fatalities'    => 14,
        'alcoholCrashes'=> 22,
        'pdfUrl'        => 'https://apps.mshp.dps.mo.gov/MSHPWeb/SAC/pdf/2025BoatingAndDrowningStats.pdf',
    ],
];

$currentEdition = 2025;
$nextEdition    = $currentEdition + 1;
$nextPdfUrl     = "https://apps.mshp.dps.mo.gov/MSHPWeb/SAC/pdf/{$nextEdition}BoatingAndDrowningStats.pdf";

// Check temp-file cache (24-hour TTL) before hitting MSHP.
$cacheFile  = sys_get_temp_dir() . '/mshp_boating_stats_check.json';
$cacheTtl   = 86400;
$newerAvailable = false;
$newerPdfUrl    = null;

$cached = null;
if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
    $cached = json_decode((string)file_get_contents($cacheFile), true);
}

if ($cached !== null) {
    $newerAvailable = (bool)($cached['newerAvailable'] ?? false);
    $newerPdfUrl    = $cached['newerPdfUrl'] ?? null;
} elseif (function_exists('curl_init')) {
    $ch = curl_init($nextPdfUrl);
    curl_setopt_array($ch, [
        CURLOPT_NOBODY         => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $newerAvailable = ($httpCode === 200);
    $newerPdfUrl    = $newerAvailable ? $nextPdfUrl : null;

    @file_put_contents($cacheFile, json_encode([
        'newerAvailable' => $newerAvailable,
        'newerPdfUrl'    => $newerPdfUrl,
        'checkedAt'      => time(),
    ]));
}

$stats = $knownStats[$currentEdition];

echo json_encode([
    'success' => true,
    'data'    => [
        'editionYear'        => $currentEdition,
        'dataYear'           => $stats['dataYear'],
        'accidents'          => $stats['accidents'],
        'fatalities'         => $stats['fatalities'],
        'alcoholCrashes'     => $stats['alcoholCrashes'],
        'sourcePdfUrl'       => $stats['pdfUrl'],
        'newerAvailable'     => $newerAvailable,
        'newerPdfUrl'        => $newerPdfUrl,
        'mshpPublicationsUrl'=> 'https://apps.mshp.dps.mo.gov/MSHPWeb/SAC/publication_boating_stats_960grid.html',
    ],
]);
