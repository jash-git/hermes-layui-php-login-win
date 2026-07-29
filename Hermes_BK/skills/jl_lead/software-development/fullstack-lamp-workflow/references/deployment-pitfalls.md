# Deployment Pitfalls & Fixes

Session-specific lessons from production deployment experience.

## Frontend Files End Up in Wrong Directory

**Symptom:** After `cp -r src/* /var/www/html/`, frontend files (login.php, index.php) are at `/var/www/html/public/` instead of `/var/www/html/`.

**Root Cause:** `src/public/` is a subdirectory, so `cp -r src/*` copies the `public/` directory itself into the target.

**Fix:**
```bash
sudo mv /var/www/html/public/* /var/www/html/ 2>/dev/null || true
sudo rmdir /var/www/html/public 2>/dev/null || true
```

## PHP Files Retain 600 Permissions After cp

**Symptom:** PHP files show `-rw-------` (600) permissions after deployment. Apache/PHP cannot read them, resulting in 403 Forbidden.

**Root Cause:** Subagents create files with restrictive umask (077).

**Fix:**
```bash
sudo chmod 644 /var/www/html/api/*.php
sudo chmod 644 /var/www/html/config/.env
sudo chmod 644 /var/www/html/login.php /var/www/html/index.php
```

## Missing .htaccess for API Router

**Symptom:** API routes return 404 because Apache doesn't know to route to `router.php`.

**Fix:** Deploy `.htaccess` to `/var/www/html/api/.htaccess`:
```apache
RewriteEngine On
RewriteBase /api/
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ router.php [QSA,L]
```

## sudo Required for /var/www/html/

**Symptom:** `rm -rf /var/www/html/*` fails with "Permission denied" on pre-existing files (e.g., `index.html`, `info.php`).

**Fix:** Use `sudo` for operations on `/var/www/html/`:
```bash
sudo rm -rf /var/www/html/*
sudo cp -r src/* /var/www/html/
```

## .env Must Include JWT_SECRET Before Deployment

**Symptom:** JWT uses `random_bytes()` fallback, causing all tokens to invalidate on every server restart.

**Fix:** Ensure `.env` has `JWT_SECRET=your-stable-key` before deployment.
