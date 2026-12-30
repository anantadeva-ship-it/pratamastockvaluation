<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function respond(int $status, array $data): void { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); exit; }
$market = $_GET['market'] ?? 'US';
if (!in_array($market, ['US','ID'], true)) respond(400, ['ok'=>false,'message'=>'Pasar tidak valid']);
if ($market === 'ID') respond(200, ['ok'=>true,'data'=>[],'message'=>'Data IDX gratis belum tersambung. Pasang penyedia data IDX yang berlisensi pada backend untuk feed otomatis.']);
$configFile = __DIR__.'/config.php';
$config = is_file($configFile) ? require $configFile : require __DIR__.'/config.example.php';
$key = trim((string)(getenv('FINNHUB_API_KEY') ?: ($config['FINNHUB_API_KEY'] ?? '')));
if ($key === '') respond(200, ['ok'=>true,'data'=>[],'message'=>'FINNHUB_API_KEY belum diatur. Gunakan form manual atau pasang API key pada api/config.php.']);
if (!function_exists('curl_init')) respond(500, ['ok'=>false,'message'=>'Ekstensi PHP cURL belum aktif pada server.']);
// Allowlist menghindari endpoint menjadi open proxy dan mengurangi kuota API.
$symbols=['AAPL','MSFT','NVDA','GOOGL','AMZN','META','TSLA','BRK.B','JPM','V','MA','WMT','COST','KO','PEP','JNJ','UNH','LLY','ABBV','HD','PG','DIS','NFLX','AMD'];
$max = max(1, min(24, (int)($config['MAX_SYMBOLS_PER_REFRESH'] ?? 24)));
$symbols=array_slice($symbols,0,$max);
$ttl=max(300, min(3600,(int)($config['CACHE_SECONDS'] ?? 900)));
$cacheDir=sys_get_temp_dir().'/pratama-finnhub-'.hash('sha256',__DIR__);
if (!is_dir($cacheDir)) @mkdir($cacheDir,0700,true);
$out=[];$errors=0;
foreach ($symbols as $symbol) {
    $cachePath=$cacheDir.'/'.preg_replace('/[^a-zA-Z0-9_.-]/','_',$symbol).'.json';
    if (is_file($cachePath) && (time()-filemtime($cachePath))<$ttl) {
        $cached=json_decode((string)file_get_contents($cachePath),true);
        if (is_array($cached)) {$out[]=$cached;continue;}
    }
    $url='https://finnhub.io/api/v1/quote?symbol='.rawurlencode($symbol).'&token='.rawurlencode($key);
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true]);
    $response=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    $j=is_string($response)?json_decode($response,true):null;
    if ($code!==200 || !is_array($j)||!isset($j['c'])||!is_numeric($j['c'])||(float)$j['c']<=0) {$errors++;continue;}
    $stamp=isset($j['t'])&&(int)$j['t']>0?(int)$j['t']:null;
    $item=['symbol'=>$symbol,'price'=>(float)$j['c'],'priceDate'=>$stamp?gmdate('Y-m-d',$stamp):null,'source'=>'Finnhub · quote '.($stamp?gmdate('Y-m-d H:i:s \U\T\C',$stamp):'timestamp unavailable')];
    $out[]=$item;@file_put_contents($cachePath,json_encode($item),LOCK_EX);
    // EPS TTM memang TIDAK ditarik dari quote karena endpoint quote tidak menyediakannya.
}
respond(200,['ok'=>true,'data'=>$out,'message'=>count($out).' harga dari Finnhub. '.($errors?"$errors permintaan gagal/terbatas. ":'').'EPS diinput terpisah, tidak diisi otomatis oleh quote.']);
