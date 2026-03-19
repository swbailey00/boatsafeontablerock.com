<?php
declare(strict_types=1);
header('Content-Type: application/json');
$config = require __DIR__ . '/../../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
  exit;
}

$auth = $_SERVER['HTTP_X_API_KEY'] ?? '';
if (!hash_equals($config['api_key'], $auth)) {
  http_response_code(401);
  echo json_encode(['success' => false, 'error' => 'Unauthorized']);
  exit;
}

$body = file_get_contents('php://input');
$data = json_decode($body, true);
if (!is_array($data)) {
  http_response_code(400);
  echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
  exit;
}

$lake   = $data['lake'] ?? 'Table Rock';
$elev   = $data['elevation_ft_ngvd29'] ?? null;
$hint   = $data['observed_at_hint'] ?? null;
$srcUrl = $data['source_url'] ?? null;

if (!is_numeric($elev)) {
  http_response_code(422);
  echo json_encode(['success' => false, 'error' => 'elevation_ft_ngvd29 required']);
  exit;
}

try {
  $pdo = new PDO($config['dsn'], $config['user'], $config['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  $stmt = $pdo->prepare('
    INSERT INTO lake_levels (lake_name, elevation_ft_ngvd29, observed_at_hint, source_url)
    VALUES (:lake, :elev, :hint, :src)
  ');
  $stmt->execute([
    ':lake' => $lake,
    ':elev' => $elev,
    ':hint' => $hint,
    ':src'  => $srcUrl,
  ]);
  echo json_encode(['success' => true]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'DB error']);
}
