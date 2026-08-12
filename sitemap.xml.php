<?php
require_once __DIR__ . '/database.php';

$db  = new Database();
$pdo = $db->getConnection();

$base = 'https://boatsafeontablerock.com';

header('Content-Type: application/xml; charset=utf-8');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// Static pages with priority and change frequency
$static_pages = [
    ['/',               '1.0',  'weekly'],
    ['/classes',        '0.9',  'weekly'],
    ['/register',       '0.9',  'weekly'],
    ['/about',          '0.6',  'monthly'],
    ['/contact',        '0.7',  'monthly'],
    ['/safety-tips',    '0.7',  'monthly'],
    ['/lake-info',      '0.6',  'daily'],
    ['/privacy-policy', '0.3',  'yearly'],
];

foreach ($static_pages as [$path, $priority, $changefreq]) {
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($base . $path) . "</loc>\n";
    echo "    <changefreq>{$changefreq}</changefreq>\n";
    echo "    <priority>{$priority}</priority>\n";
    echo "  </url>\n";
}

echo '</urlset>' . "\n";
