<?php
declare(strict_types=1);
require_once __DIR__.'/lib.php';
start_app_session();
$admin=require_admin();
$action=$_GET['action'] ?? '';
try {
 if ($action==='keys') {
  $rows=db()->query("SELECT id,label,created_at,expires_at,revoked_at FROM access_keys ORDER BY id DESC LIMIT 200")->fetchAll();
  json_out(['keys'=>$rows]);
 }
 if ($action==='create') {
  require_csrf(); $label=trim((string)($_POST['label'] ?? '')); $days=(int)($_POST['days'] ?? 7);
  $key='DVIL-'.strtoupper(bin2hex(random_bytes(2))).'-'.strtoupper(bin2hex(random_bytes(2))).'-'.strtoupper(bin2hex(random_bytes(2)));
  $exp=$days>0?date('Y-m-d H:i:s',time()+min(365,$days)*86400):null;
  $q=db()->prepare("INSERT INTO access_keys (key_hash,label,created_at,expires_at) VALUES (?,?,NOW(),?)");
  $q->execute([hash('sha256',$key),$label,$exp]);
  json_out(['key'=>$key,'expires_at'=>$exp]);
 }
 if ($action==='revoke') {
  require_csrf(); $id=(int)($_POST['id'] ?? 0);
  db()->prepare("UPDATE access_keys SET revoked_at=NOW() WHERE id=?")->execute([$id]);
  json_out(['ok'=>true]);
 }
 if ($action==='stats') {
  $count=(int)db()->query("SELECT COUNT(*) FROM files")->fetchColumn();
  $bytes=(int)db()->query("SELECT COALESCE(SUM(file_size),0) FROM files")->fetchColumn();
  $keys=(int)db()->query("SELECT COUNT(*) FROM access_keys WHERE revoked_at IS NULL AND (expires_at IS NULL OR expires_at>NOW())")->fetchColumn();
  json_out(['files'=>$count,'bytes'=>$bytes,'active_keys'=>$keys]);
 }
 json_out(['error'=>'Unknown action'],404);
} catch(Throwable $e) { error_log($e->getMessage()); json_out(['error'=>'Admin operation failed.'],500); }
