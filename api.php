<?php
declare(strict_types=1);
require_once __DIR__.'/lib.php';
start_app_session();
$action = $_GET['action'] ?? '';
try {
    if ($action === 'login') {
        require_csrf();
        $key = strtoupper(trim((string)($_POST['key'] ?? '')));
        if (strlen($key) < 8 || strlen($key) > 40) json_out(['error'=>'Enter a valid access key.'],422);
        $q=db()->prepare("SELECT id, expires_at, revoked_at FROM access_keys WHERE key_hash=? LIMIT 1");
        $q->execute([hash('sha256',$key)]);
        $row=$q->fetch();
        if (!$row || $row['revoked_at'] || ($row['expires_at'] && strtotime($row['expires_at']) <= time())) json_out(['error'=>'Invalid, expired or revoked access key.'],403);
        session_regenerate_id(true);
        $_SESSION['user_key_id']=(int)$row['id'];
        $_SESSION['csrf']=bin2hex(random_bytes(32));
        log_event((int)$row['id'],null,'key_login');
        json_out(['ok'=>true]);
    }
    if ($action === 'logout') {
        require_csrf();
        unset($_SESSION['user_key_id']);
        session_regenerate_id(true);
        $_SESSION['csrf']=bin2hex(random_bytes(32));
        json_out(['ok'=>true]);
    }
    if ($action === 'upload') {
        $keyId=require_user(); require_csrf();
        if (empty($_FILES['files'])) json_out(['error'=>'Choose at least one file.'],422);
        $cfg=app_config(); $max=(int)($cfg['max_upload_bytes'] ?? 104857600);
        $expiry=max(900,min(604800,(int)($_POST['expiry'] ?? 86400)));
        $names=$_FILES['files']['name']; $tmps=$_FILES['files']['tmp_name']; $sizes=$_FILES['files']['size']; $errors=$_FILES['files']['error'];
        $out=[];
        foreach ($names as $i=>$original) {
            if ($errors[$i] !== UPLOAD_ERR_OK) { $out[]=['name'=>$original,'error'=>'Upload failed (code '.$errors[$i].').']; continue; }
            if ($sizes[$i] < 1 || $sizes[$i] > $max) { $out[]=['name'=>$original,'error'=>'File is empty or exceeds the upload limit.']; continue; }
            $base=basename(str_replace('\\','/',(string)$original));
            $base=preg_replace('/[\x00-\x1F\x7F]/u','',$base);
            $base=mb_substr($base,0,180);
            $stored=bin2hex(random_bytes(24));
            $dest=storage_dir().'/'.$stored;
            if (!move_uploaded_file($tmps[$i],$dest)) { $out[]=['name'=>$base,'error'=>'Could not store file.']; continue; }
            chmod($dest,0600);
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($dest) ?: 'application/octet-stream';
            $sha=hash_file('sha256',$dest);
            $token=bin2hex(random_bytes(32));
            try {
                $q=db()->prepare("INSERT INTO files (access_key_id,original_name,stored_name,mime_type,file_size,sha256,download_token,expires_at,created_at) VALUES (?,?,?,?,?,?,?,DATE_ADD(NOW(), INTERVAL ? SECOND),NOW())");
                $q->execute([$keyId,$base,$stored,$mime,(int)$sizes[$i],$sha,hash('sha256',$token),$expiry]);
                $id=(int)db()->lastInsertId();
                log_event($keyId,$id,'upload',$base);
                $scheme=(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off')?'https':'http';
                $host=$_SERVER['HTTP_HOST'] ?? 'localhost';
                $out[]=['name'=>$base,'url'=>$scheme.'://'.$host.dirname($_SERVER['SCRIPT_NAME']).'/download.php?t='.$token,'size'=>(int)$sizes[$i],'sha256'=>$sha];
            } catch(Throwable $e) { @unlink($dest); throw $e; }
        }
        json_out(['results'=>$out]);
    }
    if ($action === 'files') {
        $keyId=require_user();
        clean_expired_files();
        $q=db()->prepare("SELECT id,original_name,file_size,expires_at,download_count,created_at FROM files WHERE access_key_id=? ORDER BY created_at DESC LIMIT 100");
        $q->execute([$keyId]);
        json_out(['files'=>$q->fetchAll()]);
    }
    if ($action === 'delete') {
        $keyId=require_user(); require_csrf();
        $id=(int)($_POST['id'] ?? 0);
        $q=db()->prepare("SELECT stored_name FROM files WHERE id=? AND access_key_id=?");
        $q->execute([$id,$keyId]); $f=$q->fetch();
        if (!$f) json_out(['error'=>'File not found.'],404);
        $pdo=db(); $pdo->prepare("DELETE FROM files WHERE id=?")->execute([$id]);
        $p=storage_dir().'/'.$f['stored_name']; if(is_file($p)) @unlink($p);
        log_event($keyId,$id,'delete');
        json_out(['ok'=>true]);
    }
    json_out(['error'=>'Unknown action.'],404);
} catch(Throwable $e) {
    error_log('DEVIL API: '.$e->getMessage());
    json_out(['error'=>'Server error. Check hosting error logs.'],500);
}
