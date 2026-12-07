<?php
// Run this file from a hosting control-panel cron task every 10-30 minutes.
// Prefer CLI execution. Protect it from public web access at the hosting level.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require_once __DIR__.'/lib.php';
try { echo 'Deleted '.clean_expired_files()." expired file(s).\n"; }
catch(Throwable $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
