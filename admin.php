<?php
declare(strict_types=1);
require_once __DIR__.'/lib.php';
start_app_session();
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['login'])) {
    $u=(string)($_POST['username'] ?? ''); $p=(string)($_POST['password'] ?? '');
    $q=db()->prepare("SELECT id,password_hash FROM administrators WHERE username=? LIMIT 1"); $q->execute([$u]); $a=$q->fetch();
    if ($a && password_verify($p,$a['password_hash'])) { session_regenerate_id(true); $_SESSION['admin_id']=(int)$a['id']; $_SESSION['csrf']=bin2hex(random_bytes(32)); header('Location: admin.php'); exit; }
    $error='Incorrect administrator credentials.';
}
$logged=!empty($_SESSION['admin_id']);
if ($logged && isset($_GET['logout'])) { unset($_SESSION['admin_id']); session_regenerate_id(true); header('Location: admin.php'); exit; }
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>DEVIL Admin</title><link rel="stylesheet" href="assets/style.css"></head><body><main class="admin-shell"><img class="admin-logo" src="assets/devil-logo.png" alt="DEVIL"><h1>ADMIN CONTROL</h1><?php if(!$logged):?><form method="post" class="admin-login"><input name="username" placeholder="Admin username" required><input name="password" type="password" placeholder="Password" required><button class="unlock-btn" name="login" value="1">SIGN IN</button><?php if(!empty($error)):?><p class="message"><?=htmlspecialchars($error)?></p><?php endif;?></form><?php else: ?><div class="admin-top"><p>Signed in as administrator</p><a href="?logout=1">LOG OUT</a></div><section class="panel"><h2>CREATE ACCESS KEY</h2><form id="createKey"><input name="label" placeholder="Key label / customer"><select name="days"><option value="1">1 day</option><option value="7" selected>7 days</option><option value="30">30 days</option><option value="0">No expiry</option></select><button class="primary-btn">GENERATE KEY</button></form><div id="newKey" class="message"></div></section><section class="panel"><h2>ACTIVE ACCESS KEYS</h2><div id="keysList">Loading…</div></section><section class="panel"><h2>STORAGE OVERVIEW</h2><div id="stats">Loading…</div></section><p class="muted">Admin API is protected by your administrator session and CSRF token.</p><?php endif;?></main><?php if($logged):?><script>window.DEVIL_CSRF=<?=json_encode(csrf_token())?>;</script><script src="assets/admin.js" defer></script><?php endif;?></body></html>
