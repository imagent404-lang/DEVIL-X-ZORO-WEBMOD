<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';
start_app_session();
$loggedIn = !empty($_SESSION['user_key_id']);
$csrf = csrf_token();
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#050505"><title>DEVIL — Temporary File Transfer</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="scanlines"></div>
<header class="topbar"><a class="brand-mini" href="./">DEVIL</a><button class="lang" type="button" aria-label="Language">◎ EN</button></header>
<main class="shell">
<?php if (!$loggedIn): ?>
<section class="login-screen">
  <div class="hero">
    <img class="devil-logo" src="assets/devil-logo.png" alt="DEVIL">
    <p class="tagline">PRIVATE FILE TRANSFER. NO ACCOUNT. JUST YOUR KEY.</p>
  </div>
  <form id="keyForm" class="key-area">
    <label for="accessKey"><span class="square"></span> ACCESS KEY</label>
    <div class="key-input-wrap">
      <input id="accessKey" name="key" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="DVIL-XXXX-XXXX-XXXX" maxlength="40" required>
      <button type="button" id="pasteBtn" class="paste-btn">PASTE</button>
    </div>
    <input type="hidden" name="csrf" value="<?=htmlspecialchars($csrf, ENT_QUOTES)?>">
    <button class="unlock-btn" type="submit">UNLOCK <span>↗</span></button>
    <p class="login-help">no key? contact your administrator.</p>
    <p class="login-note">your time starts when you connect.</p>
    <p id="loginMessage" class="message" role="status"></p>
  </form>
</section>
<?php else: ?>
<section class="app-screen">
  <div class="dash-head"><div><p class="eyebrow">SECURE TRANSFER NODE</p><h1>WELCOME TO <em>DEVIL</em></h1></div><button id="logoutBtn" class="outline-btn">LOG OUT</button></div>
  <div class="tabs"><button class="tab active" data-tab="upload">UPLOAD FILE</button><button class="tab" data-tab="files">MY UPLOADS</button></div>
  <section id="uploadPanel" class="panel">
    <div class="panel-title"><span class="red-dot"></span><h2>DROP YOUR FILE</h2></div>
    <p class="muted">Files are stored privately and automatically deleted when they expire.</p>
    <label class="dropzone" for="fileInput"><span class="upload-icon">↑</span><strong>SELECT FILES</strong><small>Tap to browse your Android storage</small><input id="fileInput" type="file" multiple></label>
    <div class="settings-row"><label>EXPIRES IN<select id="expiry"><option value="900">15 MINUTES</option><option value="3600">1 HOUR</option><option value="21600">6 HOURS</option><option value="43200">12 HOURS</option><option value="86400" selected>24 HOURS</option><option value="259200">3 DAYS</option><option value="604800">7 DAYS</option></select></label></div>
    <button id="uploadBtn" class="primary-btn" disabled>UPLOAD FILES</button>
    <div id="uploadProgress" class="progress-wrap hidden"><div class="progress-track"><div id="progressBar"></div></div><p id="progressText">0%</p></div>
    <p id="uploadMessage" class="message"></p>
  </section>
  <section id="filesPanel" class="panel hidden">
    <div class="panel-title"><span class="red-dot"></span><h2>MY UPLOADS</h2><button id="refreshBtn" class="outline-btn">REFRESH</button></div>
    <div id="fileList" class="file-list"><p class="muted">Loading files…</p></div>
  </section>
  <footer class="dash-foot">DEVIL FILE TRANSFER <span>•</span> TEMPORARY BY DESIGN</footer>
</section>
<?php endif; ?>
</main>
<script>window.DEVIL_CSRF = <?=json_encode($csrf)?>;</script>
<script src="assets/app.js" defer></script>
</body></html>