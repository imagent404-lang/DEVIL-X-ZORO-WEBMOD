# DEVIL File Transfer

A PHP 8.2+ / MySQL temporary file-sharing application designed for Android browsers and ordinary HTTPS hosting. The login screen uses the supplied DEVIL red logo and a dark scanline visual style.

## What is included

- Access-key login (no end-user password/account required)
- Admin login and access-key generation/revocation
- Multi-file uploads with browser upload progress
- Private server-side storage outside the public web directory
- Random storage names and SHA-256 integrity metadata
- Private download tokens, filename preservation and HTTP Range support
- Per-file expiration (15 minutes through 7 days)
- User-owned file listing and deletion
- CSRF checks, password hashing, prepared SQL statements, secure session cookies, MIME detection and basic security headers
- CLI cleanup script for hosting cron

## Requirements

- PHP 8.2+ with PDO MySQL, fileinfo, mbstring and standard file upload support
- MySQL 5.7+/MariaDB 10.3+
- HTTPS strongly recommended and required before production use
- Writable private storage directory outside `public_html` / web root
- Hosting upload limits (`upload_max_filesize`, `post_max_size`) must be at least as large as the app's configured limit

## Install from Android

1. Create a MySQL database and database user in your hosting control panel.
2. Upload and extract this ZIP into your domain's document root (for example `public_html`).
3. Open `https://YOUR-DOMAIN/install.php`.
4. Enter the database credentials, administrator username, strong password (12+ characters), and a private storage path. The default storage path is one directory above the web root; use a path your hosting provider permits.
5. After successful installation, delete `install.php` using your hosting file manager.
6. Open `https://YOUR-DOMAIN/admin.php`, sign in, and create an access key.
7. Open the homepage on the user's device and enter that key.

If your host does not permit writing `config.php`, create it from `config.sample.php` using the hosting file manager and set the database and private storage values manually. Keep `config.php` private.

## Automatic cleanup

Set a hosting cron task to run every 10–30 minutes:

`php /absolute/path/to/public_html/cron_cleanup.php`

The cleanup script is CLI-only and deletes expired records/files when no active download is recorded. If your host has no cron feature, expired files are also cleaned when a user opens the My Uploads tab; this fallback is not immediate and is not a substitute for cron.

## Upload limits

The application default is 100 MiB. Change `max_upload_bytes` in `config.php` to adjust the application limit. PHP and web-server limits also apply. For example, `upload_max_filesize` and `post_max_size` must be configured by the host at or above the desired size. Shared hosting may impose its own hard limits.

## Security and production notes

- Enable HTTPS before issuing keys.
- Use a strong, unique administrator password.
- Keep `config.php` and the private storage folder outside public access.
- Back up the database and private storage together.
- Configure rate limiting at the hosting/WAF layer; shared hosting rules differ.
- Review your host's PHP execution and cron permissions.
- For high-volume or hostile public deployments, add malware scanning, resumable chunked uploads, download quotas, admin audit views and server-level rate limiting.
- SHA-256 is stored for integrity verification/administration; the app does not currently re-hash each download stream.
- Admin dashboard currently provides key management and a storage summary; detailed event-log browsing and editable global settings are not included in this starter release.
- VMess/VLESS/V2Ray clients only provide a network route. The website does not configure VPN apps, intercept traffic, or install files into game/app directories.

## Test checklist

1. Install on a staging domain with HTTPS.
2. Generate a key in `admin.php`.
3. Unlock the user page and upload a small TXT file.
4. Copy the generated link and download it in a second browser/device.
5. Verify the original filename and file contents.
6. Delete a file from My Uploads and verify its link is revoked.
7. Create a short-lived test upload and run the cleanup cron after expiry.
8. Verify that direct web access to the private storage path is impossible.

This package is source code, not a claim of deployment. Hosting-specific permissions, PHP limits, HTTPS and cron must be verified on your provider.
