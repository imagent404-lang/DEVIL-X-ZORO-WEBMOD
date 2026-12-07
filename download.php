<?php
declare(strict_types=1);
require_once __DIR__.'/lib.php';
start_app_session();
$token=(string)($_GET['t'] ?? '');
if (!preg_match('/^[a-f0-9]{64}$/',$token)) { http_response_code(404); exit('Download link not found.'); }
$pdo=db();
$q=$pdo->prepare("SELECT * FROM files WHERE download_token=? AND expires_at>NOW() LIMIT 1");
$q->execute([hash('sha256',$token)]); $f=$q->fetch();
if (!$f) { http_response_code(410); exit('This download link has expired or was revoked.'); }
$path=storage_dir().'/'.$f['stored_name'];
if (!is_file($path)) { http_response_code(404); exit('File is unavailable.'); }
$pdo->prepare("UPDATE files SET active_downloads=active_downloads+1, download_count=download_count+1 WHERE id=?")->execute([$f['id']]);
try {
    $size=(int)filesize($path); $start=0; $end=$size-1; $status=200;
    if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/',$_SERVER['HTTP_RANGE'],$m)) {
        if ($m[1] === '' && $m[2] !== '') { $start=max(0,$size-(int)$m[2]); }
        else { $start=(int)$m[1]; if ($m[2] !== '') $end=min($end,(int)$m[2]); }
        if ($start>$end || $start >= $size) { header('Content-Range: bytes */'.$size); http_response_code(416); exit; }
        $status=206;
    }
    http_response_code($status);
    header('Content-Type: '.($f['mime_type'] ?: 'application/octet-stream'));
    header('Content-Disposition: attachment; filename*=UTF-8\'\''.rawurlencode($f['original_name']));
    header('Accept-Ranges: bytes');
    header('Content-Length: '.($end-$start+1));
    header('X-Content-Type-Options: nosniff');
    if ($status===206) header("Content-Range: bytes $start-$end/$size");
    $fp=fopen($path,'rb'); fseek($fp,$start); $remaining=$end-$start+1;
    while ($remaining>0 && !feof($fp)) {
        $chunk=fread($fp,min(1024*1024,$remaining));
        if ($chunk===false || $chunk==='') break;
        echo $chunk; $remaining-=strlen($chunk);
        if (connection_aborted()) break;
    }
    fclose($fp);
} finally {
    $pdo->prepare("UPDATE files SET active_downloads=GREATEST(active_downloads-1,0) WHERE id=?")->execute([$f['id']]);
    log_event((int)$f['access_key_id'],(int)$f['id'],'download',$f['original_name']);
}
