<?php
declare(strict_types=1);
header('Content-Type: application/json');
$config = require __DIR__ . '/../../config.php';
$lake = $_GET['lake'] ?? 'Table Rock';
try {
  $pdo = new PDO($config['dsn'], $config['user'], $config['pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  $stmt = $pdo->prepare('SELECT elevation_ft_ngvd29 AS elev, created_at FROM lake_levels WHERE lake_name = :lake ORDER BY created_at DESC LIMIT 1');
  $stmt->execute([':lake'=>$lake]); $latest = $stmt->fetch();
  if(!$latest){ http_response_code(404); echo json_encode(['success'=>false,'error'=>'No data']); exit; }
  $stmt = $pdo->prepare('SELECT elevation_ft_ngvd29 AS elev, created_at FROM lake_levels WHERE lake_name = :lake AND created_at <= (NOW() - INTERVAL 24 HOUR) ORDER BY created_at DESC LIMIT 1');
  $stmt->execute([':lake'=>$lake]); $prior = $stmt->fetch();
  if(!$prior){ echo json_encode(['success'=>true,'data'=>['delta_ft'=>null,'latest_at'=>$latest['created_at'],'prior_at'=>null]]); exit; }
  $delta = (float)$latest['elev'] - (float)$prior['elev'];
  echo json_encode(['success'=>true,'data'=>['delta_ft'=>round($delta,2),'latest_at'=>$latest['created_at'],'prior_at'=>$prior['created_at']]]);
} catch(Throwable $e){ http_response_code(500); echo json_encode(['success'=>false,'error'=>'DB error']); }
