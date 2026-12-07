<?php
declare(strict_types=1);
$done=is_file(__DIR__.'/config.php');
$message='';
if ($_SERVER['REQUEST_METHOD']==='POST' && !$done) {
    $host=trim($_POST['db_host'] ?? 'localhost'); $name=trim($_POST['db_name'] ?? '');
    $user=trim($_POST['db_user'] ?? ''); $pass=(string)($_POST['db_pass'] ?? '');
    $admin=trim($_POST['admin_user'] ?? 'admin'); $pw=(string)($_POST['admin_pass'] ?? '');
    $storage=trim($_POST['storage_path'] ?? dirname(__DIR__).'/devil-private-storage');
    try {
        if (!$name || !$user || strlen($pw)<12 || !filter_var($admin,FILTER_VALIDATE_EMAIL) && strlen($admin)<3) throw new RuntimeException('Enter database details, a valid admin name/email, and an admin password of at least 12 characters.');
        $dsn='mysql:host='.$host.';dbname='.$name.';charset=utf8mb4';
        $pdo=new PDO($dsn,$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $schema=file_get_contents(__DIR__.'/schema.sql');
        foreach (array_filter(array_map('trim',explode(';',$schema))) as $sql) $pdo->exec($sql);
        if (!is_dir($storage) && !mkdir($storage,0700,true)) throw new RuntimeException('Cannot create private storage directory. Choose a writable path outside public_html.');
        if (!is_writable($storage)) throw new RuntimeException('Private storage directory is not writable.');
        $q=$pdo->prepare("INSERT INTO administrators (username,password_hash,created_at) VALUES (?,?,NOW())");
        $q->execute([$admin,password_hash($pw,PASSWORD_DEFAULT)]);
        $config="<?php\nreturn ".var_export(['db'=>['host'=>$host,'name'=>$name,'user'=>$user,'pass'=>$pass,'charset'=>'utf8mb4'],'storage_path'=>$storage,'base_url'=>'','max_upload_bytes'=>104857600,'session_name'=>'DEVILSESSID'],true).";\n";
        if (file_put_contents(__DIR__.'/config.php',$config,LOCK_EX)===false) throw new RuntimeException('Could not write config.php. Check folder permissions.');
        @chmod(__DIR__.'/config.php',0600);
        $done=true; $message='Installation complete. Delete install.php now, then open admin.php.';
    } catch(Throwable $e) { $message=$e->getMessage(); }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install DEVIL</title><link rel="stylesheet" href="assets/style.css"></head><body><main class="installer"><img src="assets/devil-logo.png" alt="DEVIL"><h1>INSTALLATION</h1><?php if($message):?><p class="message"><?=htmlspecialchars($message)?></p><?php endif;?><?php if($done):?><p>Setup finished. Remove <code>install.php</code> from your hosting file manager.</p><a class="primary-link" href="admin.php">OPEN ADMIN PANEL</a><?php else: ?><form method="post" class="install-form"><h2>DATABASE</h2><input name="db_host" placeholder="Database host" value="localhost" required><input name="db_name" placeholder="Database name" required><input name="db_user" placeholder="Database username" required><input name="db_pass" type="password" placeholder="Database password"><h2>ADMINISTRATOR</h2><input name="admin_user" placeholder="Admin username or email" required><input name="admin_pass" type="password" minlength="12" placeholder="Strong password (12+ characters)" required><h2>PRIVATE STORAGE</h2><input name="storage_path" value="<?=htmlspecialchars(dirname(__DIR__).'/devil-private-storage')?>" required><button class="unlock-btn">INSTALL DEVIL</button></form><?php endif;?></main></body></html>
