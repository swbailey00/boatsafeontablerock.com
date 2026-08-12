<?php
require_once 'database.php';

$db = new Database();
$pdo = $db->getPdo();

$base_url = 'https://www.boatsafeontablerock.com/';

header('Content-Type: application/xml; charset=utf-8');

echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

// Static pages
$static_pages = [
    'index.html',
    'about.html',
    'classes.php',
    'safety-tips.html',
    'lake-info.html',
    'contact.php'
];

foreach ($static_pages as $page) {
    echo '<url>';
    echo '<loc>' . $base_url . $page . '</loc>';
    echo '<changefreq>weekly</changefreq>';
    echo '</url>';
}

// Dynamic class pages
$stmt = $pdo->query('SELECT id FROM classes WHERE published = 1');
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo '<url>';
    echo '<loc>' . $base_url . 'class.php?id=' . $row['id'] . '</loc>';
    echo '<changefreq>weekly</changefreq>';
    echo '</url>';
}

echo '</urlset>';
?>