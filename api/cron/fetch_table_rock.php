<?php
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '0');

// SEC-16: Cron scripts must only run from the CLI — block HTTP access
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

$DOMAIN = 'https://boatsafeontablerock.com';
$INGEST_URL = rtrim($DOMAIN, '/') . '/api/lakes/ingest/';
$CONFIG = require __DIR__ . '/../config.php';
$API_KEY = $CONFIG['api_key'] ?? '';
if ($API_KEY === '') { fwrite(STDERR, "[ERR] Missing api_key in api/config.php\n"); exit(2); }

$UA = 'BoatSafeBot/1.0 (+https://boatsafeontablerock.com)';
$TIMEOUT = 20;
$ELEV_MIN = 880.0; $ELEV_MAX = 935.0;

function http_get(string $url, int $timeout, string $ua): array {
  $ch = curl_init($url);
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_FOLLOWLOCATION=>true, CURLOPT_MAXREDIRS=>5, CURLOPT_CONNECTTIMEOUT=>$timeout, CURLOPT_TIMEOUT=>$timeout, CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2, CURLOPT_HTTPHEADER=>["User-Agent: $ua","Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8"]]);
  $body=curl_exec($ch); $status=curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $err=curl_error($ch); curl_close($ch); return [$status,$body,$err];
}
function http_post_json(string $url, array $payload, string $apiKey, int $timeout, string $ua): array {
  $ch=curl_init($url); $json=json_encode($payload);
  curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$json,CURLOPT_HTTPHEADER=>["Content-Type: application/json","X-API-Key: $apiKey","User-Agent: $ua"],CURLOPT_CONNECTTIMEOUT=>$timeout,CURLOPT_TIMEOUT=>$timeout,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
  $body=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE); $err=curl_error($ch); curl_close($ch); return [$status,$body,$err];
}
function valid_elev(float $e,float $min,float $max):bool{ return ($e>=$min && $e<=$max); }

function parse_usace_table_latest(string $html,string $sourceUrl):?array{
  $dom=new DOMDocument(); libxml_use_internal_errors(true); if(!$dom->loadHTML($html)) return null; libxml_clear_errors();
  $tables=$dom->getElementsByTagName('table'); if($tables->length===0) return null; $table=$tables->item(0);
  $rows=$table->getElementsByTagName('tr'); if($rows->length<2) return null;
  $headerCells=$rows->item(0)->getElementsByTagName('th'); if($headerCells->length===0) $headerCells=$rows->item(0)->getElementsByTagName('td');
  $headers=[]; foreach($headerCells as $cell){ $headers[]=trim(preg_replace('/\s+/', ' ', $cell->textContent ?? '')); }
  $elevIdx=-1; foreach($headers as $i=>$h){ if(preg_match('/elevation/i',$h)){ $elevIdx=$i; break; } }
  if($elevIdx<0) return null;
  $latest=null;
  for($ri=1;$ri<$rows->length;$ri++){
    $cells=$rows->item($ri)->getElementsByTagName('td'); if($cells->length===0) continue;
    $vals=[]; foreach($cells as $cell){ $vals[]=trim(preg_replace('/\s+/', ' ', $cell->textContent ?? '')); }
    if(!isset($vals[$elevIdx])) continue;
    $elevRaw=preg_replace('/[^0-9.\-]/','',$vals[$elevIdx]); if($elevRaw===''||!is_numeric($elevRaw)) continue;
    $latest=['date'=>$vals[0]??'','time'=>$vals[1]??'','elevation'=>(float)$elevRaw];
  }
  if(!$latest) return null;
  return ['source'=>'USACE','lake'=>'Table Rock','elevation_ft_ngvd29'=>$latest['elevation'],'observed_at_hint'=>trim(($latest['date']??'').' '.($latest['time']??'')),'source_url'=>$sourceUrl];
}
function parse_nws_sgf(string $html,string $sourceUrl):?array{
  if(preg_match('/Table\s*Rock\s*Lake.*?(\d{3,4}\.\d)\s*feet/i',$html,$m)){
    $elev=(float)$m[1];
    return ['source'=>'NWS','lake'=>'Table Rock','elevation_ft_ngvd29'=>$elev,'observed_at_hint'=>'NWS daily summary','source_url'=>$sourceUrl];
  }
  return null;
}

$tried=[]; $winner=null;
[$st,$body,$err]=http_get('https://www.swl-wc.usace.army.mil/pages/data/tabular/htm/tab7d.htm',$TIMEOUT,$UA);
$tried[]="USACE 7-day: HTTP $st".($err?" ($err)":"");
if($st>=200 && $st<300 && $body){ $p=parse_usace_table_latest($body,'https://www.swl-wc.usace.army.mil/pages/data/tabular/htm/tab7d.htm'); if($p && valid_elev((float)$p['elevation_ft_ngvd29'],$ELEV_MIN,$ELEV_MAX)) $winner=$p; }
if(!$winner){
  [$st,$body,$err]=http_get('https://www.swl-wc.usace.army.mil/pages/data/tabular/htm/tabrock.htm',$TIMEOUT,$UA);
  $tried[]="USACE tabrock: HTTP $st".($err?" ($err)":"");
  if($st>=200 && $st<300 && $body){ $p=parse_usace_table_latest($body,'https://www.swl-wc.usace.army.mil/pages/data/tabular/htm/tabrock.htm'); if($p && valid_elev((float)$p['elevation_ft_ngvd29'],$ELEV_MIN,$ELEV_MAX)) $winner=$p; }
}
if(!$winner){
  [$st,$body,$err]=http_get('https://www.weather.gov/sgf/lake_levels',$TIMEOUT,$UA);
  $tried[]="NWS SGF: HTTP $st".($err?" ($err)":"");
  if($st>=200 && $st<300 && $body){ $p=parse_nws_sgf($body,'https://www.weather.gov/sgf/lake_levels'); if($p && valid_elev((float)$p['elevation_ft_ngvd29'],$ELEV_MIN,$ELEV_MAX)) $winner=$p; }
}
if(!$winner){ fwrite(STDERR,"[ERR] No valid source. Tried:\n  - ".implode("\n  - ",$tried)."\n"); exit(1); }

[$pst,$pbody,$perr]=http_post_json($INGEST_URL,$winner,$API_KEY,$TIMEOUT,$UA);
if($pst>=200 && $pst<300 && $pbody && strpos($pbody,'"success":true')!==false){ echo "[OK] Saved elevation {$winner['elevation_ft_ngvd29']} ft from {$winner['source_url']}\n"; exit(0); }
fwrite(STDERR,"[ERR] Ingest failed: HTTP $pst ".($perr?"($perr) ":"")."Body: $pbody\n"); exit(3);
