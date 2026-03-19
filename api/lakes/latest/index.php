<?php
declare(strict_types=1);
header('Content-Type: application/json');
$config = require __DIR__ . '/../../config.php';

$lake = $_GET['lake'] ?? 'Table Rock';

try {
  $pdo = new PDO($config['dsn'], $config['user'], $config['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  $stmt = $pdo->prepare('
    SELECT lake_name, elevation_ft_ngvd29, observed_at_hint, source_url, created_at
    FROM lake_levels_latest
    WHERE lake_name = :lake
    LIMIT 1
  ');
  $stmt->execute([':lake' => $lake]);
  $row = $stmt->fetch();
  if (!$row) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'No data']);
    exit;
  }
  echo json_encode(['success' => true, 'data' => $row]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'DB error']);
}
