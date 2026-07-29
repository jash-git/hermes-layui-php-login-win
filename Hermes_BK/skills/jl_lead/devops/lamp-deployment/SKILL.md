---
name: lamp-deployment
description: "Deploy PHP/MySQL web applications to a test LAMP environment — DB setup, code deployment, permissions, and post-deploy verification."
version: 1.0.0
author: jl_lead
tags: [deployment, lamp, php, mysql, apache]
---

# LAMP Deployment Skill

Deploy a PHP + MySQL application to a test environment following the standard 3-stage process.

## Prerequisites

- Apache2 installed with `mod_rewrite` enabled
- PHP 8+ with `pdo_mysql` extension
- MySQL/MariaDB with a dedicated application user
- `sudo` access for permission changes

## Pre-Deployment Offline Verification Gate ⚠️ MANDATORY

**Before any deployment stage begins, this gate MUST pass.** If any check fails, **abort deployment immediately** and return the task to jl_ui for remediation.

### Gate 1: CDN Scan
```bash
grep -rn "cdnjs\|unpkg\|cdn\.js\|googleapis\|fonts\.gstatic\|bootcdn\|lfcdn\|cdn\.jsdelivr" src/public/
# Result must be 0 lines. Any match = FAIL.
```

### Gate 2: External URL Scan
```bash
grep -rn "https://\|http://" src/public/*.html src/public/*.js src/public/*.css 2>/dev/null
# Result must be 0 lines (except localhost or relative paths). Any match = FAIL.
```

### Gate 3: Local File Integrity
```bash
test -f src/public/layui/css/layui.css && echo "OK: layui.css"
test -f src/public/layui/js/layui.js && echo "OK: layui.js"
test -f src/public/layui/font/iconfont.eot && echo "OK: iconfont.eot"
test -f src/public/layui/font/iconfont.ttf && echo "OK: iconfont.ttf"
test -f src/public/layui/font/iconfont.woff && echo "OK: iconfont.woff"
test -f src/public/layui/font/iconfont.woff2 && echo "OK: iconfont.woff2"
# All must pass. Any missing = FAIL.
```

**If any gate fails:**
1. Abort deployment
2. Report the specific failure to the user
3. Return the task to jl_ui for remediation
4. Re-run the gate checks after remediation

## 3-Stage Deployment Process

### Stage 1: Database Setup

1. Create the database:
   ```bash
   mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS <db_name> CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

2. Import schema:
   ```bash
   mysql -u <user> -p<pass> <db_name> < path/to/schema.sql
   ```

3. Verify tables:
   ```bash
   mysql -u <user> -p<pass> -e "USE <db_name>; SHOW TABLES;"
   ```

### Stage 2: Code Deployment

1. **Clear existing content:**
   ```bash
   sudo rm -rf /var/www/html/*
   ```

2. **Copy project files (CRITICAL — do NOT use `cp -r src/*`):**
   ```bash
   # WRONG — this copies src/public/ as a subdirectory:
   # sudo cp -r src/* /var/www/html/   ← NEVER DO THIS

   # CORRECT — copy each subdirectory separately:
   sudo cp -r src/api /var/www/html/
   sudo cp -r src/config /var/www/html/
   # Expand src/public/ contents to root (no public/ subdirectory):
   sudo cp src/public/* /var/www/html/
   sudo cp -a src/public/.[!.]* /var/www/html/ 2>/dev/null || true
   ```
   **Reason:** `cp -r src/*` copies the literal `src/public/` directory into `/var/www/html/public/`, creating an extra nesting level. Frontend files must land at the document root (`/var/www/html/index.html`), NOT at `/var/www/html/public/index.html`.

3. **Verify structure** — ensure frontend files (login.php, index.php) are at the root level, NOT in a `public/` subdirectory.

### Stage 3: Linux Permissions

```bash
sudo chown -R www-data:www-data /var/www/html/
find /var/www/html/ -type d -exec sudo chmod 755 {} \;
find /var/www/html/ -type f -exec sudo chmod 644 {} \;
```

## Pitfalls & Troubleshooting

### Apache .htaccess Not Working

**Symptom:** API routes return 404, `mod_rewrite` is enabled but `.htaccess` is ignored.

**Cause:** Apache's `AllowOverride` is set to `None` for the document root.

**Fix:** Edit `/etc/apache2/sites-enabled/000-default.conf`:
```apache
<Directory /var/www/html>
    AllowOverride All
    Require all granted
</Directory>
```
Then: `sudo systemctl restart apache2`

**Fallback:** If you cannot modify Apache config, create individual PHP files per API endpoint (e.g., `api/login.php`, `api/verify.php`) and update frontend to call these directly.

### .env File Path Resolution

**Symptom:** `Access denied for user 'webapp'@'localhost' (using password: NO)` — PDO connects but with empty password.

**Cause:** The `.env` path in PHP code uses a development-relative path that breaks after deployment.

**Wrong (dev-only):** `$envPath = dirname(__DIR__, 2) . '/src/config/.env';`

**Correct (portable):** `$envPath = __DIR__ . '/../config/.env';`

**Always use `__DIR__` relative paths in deployed code**, never `dirname(__DIR__, N)` which assumes the original project layout.

### PHP OPcache

**Symptom:** Code changes don't take effect after deployment.

**Fix:** Restart Apache: `sudo systemctl restart apache2`

**Incremental fix pattern:** When only a few PHP files changed (not a full redeploy), you can copy just those files and restart Apache. This is faster than a full redeploy. However, OPcache may still serve stale bytecode — always restart Apache after ANY PHP source change, not just full deployments.

### chmod Permission Pitfall on Root Directory

**Symptom:** `chmod 755 /var/www/html/` fails with "Operation not permitted" even though `sudo` is used.

**Cause:** `/var/www/html/` is owned by `root` and the `www-data` user doesn't have permission to change the root directory's permissions.

**Fix:** Use `cd /var/www/html && sudo find . ...` to operate inside the directory, not on the parent. Or use `sudo chmod 755 /var/www/html/` directly (not via `find` on the root).

### Apache `HTTP_AUTHORIZATION` Header Not Available

**Symptom:** Frontend sets `Authorization: Bearer <token>` header, but PHP `$_SERVER['HTTP_AUTHORIZATION']` is empty. Token validation fails.

**Cause:** Apache (unlike PHP-FPM) does NOT automatically pass the `Authorization` header into `$_SERVER`. This is a well-known Apache behavior.

**Fix — Option A (preferred):** Enable in Apache config:
```apache
SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1
```
Add to `.htaccess` or VirtualHost config, then restart Apache.

**Fix — Option B (fallback):** Use query string token passing. Wrap jQuery AJAX to append `?token=xxx` to all API URLs. Check token via `$_GET['token']` first in PHP, then fall back to `$_SERVER['HTTP_AUTHORIZATION']`.

**Pattern for PHP token extraction (always check GET first):**
```php
private static function extractToken(): ?string
{
    // Priority 1: query string (works in Apache without config changes)
    if (isset($_GET['token']) && is_string($_GET['token'])) {
        return trim($_GET['token']);
    }
    // Priority 2: Authorization header (works with PHP-FPM or configured Apache)
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
        return trim($matches[1]);
    }
    return null;
}
```

### jQuery AJAX Wrapper Must Handle Both Calling Conventions

**Symptom:** AJAX wrapper works for `$.ajax({url, ...})` but fails for `$.ajax(url, options)`.

**Cause:** jQuery's `$.ajax` can be called two ways:
- `$.ajax(optionsObject)` — single argument
- `$.ajax(url, optionsObject)` — two arguments

**Fix:** Always handle both forms in the wrapper:
```javascript
var originalAjax = $.ajax;
$.ajax = function(url, options) {
    if (typeof url === 'string') {
        // $.ajax(url, options) form
        url += '?token=' + localStorage.getItem(TOKEN_KEY);
        return originalAjax.call(this, url, options);
    } else {
        // $.ajax(options) form
        if (url.url) {
            url.url += '?token=' + localStorage.getItem(TOKEN_KEY);
        }
        return originalAjax.call(this, url);
    }
};
```

### API Returns Empty Response

**Symptom:** `curl` returns empty body with HTTP 500.

**Check:**
1. Apache error log: `tail -10 /var/log/apache2/error.log`
2. PHP file permissions (must be readable by www-data)
3. `.env` file is readable: `curl http://localhost/test_env.php`

### JWT Logout Blacklist Not Working

**Symptom:** User logs out, but can still access protected endpoints (verify returns code=0).

**Cause:** Login JWT payload does NOT include `jti` (JWT ID). Logout generates a random jti, which never matches the payload's missing jti.

**Fix:** Always include `jti` in the login JWT payload:
```php
$payload = [
    'sub'      => (int) $user['id'],
    'username' => $user['username'],
    'role'     => $user['role'],
    'jti'      => bin2hex(random_bytes(16)),  // ← REQUIRED
];
$token = JWT::encode($payload);
```

The verify endpoint checks `$payload['jti']` against the blacklist — if jti is null, the check is skipped entirely.

### Frontend Variable Declaration Order

**Symptom:** Page flashes and redirects back to login immediately after successful login.

**Cause:** `TOKEN_KEY` and `USER_KEY` are declared AFTER `localStorage.getItem(TOKEN_KEY)` is called, so the variable is undefined.

**Fix:** Declare keys BEFORE checking token:
```javascript
// ✅ Correct order
var TOKEN_KEY = 'admin_token';
var USER_KEY  = 'admin_user';

var token = localStorage.getItem(TOKEN_KEY);
if (!token) {
    window.location.href = 'login.php';
    return;
}

// ❌ Wrong — TOKEN_KEY undefined at this point
var token = localStorage.getItem(TOKEN_KEY);  // TOKEN_KEY is undefined!
var TOKEN_KEY = 'admin_token';
```

### JWT 相關（鐵律）

- **JWT payload 必須包含 `jti`**（JWT ID），否則登出黑名單機制失效
- **`.env` 中的 `JWT_SECRET` 必須使用隨機金鑰**（`secrets.token_urlsafe(64)`）
- **嚴禁在程式碼中使用 hardcoded fallback JWT 金鑰**
- **JWT base64url 簽名校驗**：`base64_decode()` 前必須先 `strtr($sig, '-_', '+/')` 轉換
  - 錯誤：`base64_decode($base64UrlSignature, true)`
  - 正確：`base64_decode(strtr($base64UrlSignature, '-_', '+/'), true)`
- 所有 JWT 驗證函式使用 `getJwtSecret()` 從 `.env` 讀取，未設定時回傳 `null`

### HTTP 狀態碼（鐵律）

- `Db::error()` 中 `$code >= 400` 時回傳對應 HTTP 狀態碼
- 錯誤：`http_response_code($code === 401 ? 401 : 200)`
- 正確：`http_response_code($code >= 400 ? $code : 200)`
- 登入失敗（錯誤密碼、不存在帳號）使用 `Db::error(400, '帳號或密碼錯誤')`

### 登出流程（鐵律）

- `doLogout()` 中**一律跳轉**到登入頁，不可用 `else` 條件
- 錯誤：`if (onDone) { onDone(); } else { location.href = 'login.html'; }`
- 正確：`if (onDone) { onDone(); } location.href = 'login.html';`

### OPcache 管理

- 部署 PHP 檔案後，**必須**重啟 Apache 或清除 OPcache
- `sudo systemctl restart apache2` 或 `php -r "if (function_exists('opcache_reset')) { opcache_reset(); }"`
- 測試時若發現 PHP 行為與預期不符，優先檢查 OPcache 快取

### .env 解析鐵律

- **`parse_ini_string($content, true)` 對 flat `.env` 會失敗** — 第二參數 `true` 假設有 `[section]` 標題
- **正確寫法**：`parse_ini_string($content)` 或 `parse_ini_string($content, false)`
- 所有 API 讀取 `.env` 時必須使用此寫法

### 全局函數呼叫鐵律

- **全局函數（不在 class 內）不能用 `self::` 呼叫**
- 錯誤：`self::generateJwt()`、`self::verifyJwt()`
- 正確：`generateJwt()`、`verifyJwt()`
- Subagent 常犯此錯誤，派單時必須提醒

### Subagent Dispatch Instructions

When delegating to subagents for a new project, prepend these constraints:

> ⚠️ **團隊目錄與職責約束 (主管禁令)：**
> 1. `jl_php`：`.env` 路徑一律使用 `__DIR__ . '/../config/.env'`，嚴禁 `dirname(__DIR__, 2)`。JWT payload 必須包含 `jti`。API 端點支援 `$_GET['token']` 優先。**JWT 簽名校驗必須 `strtr($sig, '-_', '+/')`**。`Db::error()` 使用 `$code >= 400` 回傳 HTTP 狀態碼。**嚴禁 hardcoded JWT fallback**。**`.env` 解析必須 `parse_ini_string($content)`（無第二參數）**。**全局函數不能用 `self::` 呼叫**。工作目錄僅限 `src/api/` 與 `src/config/`。
> 2. `jl_ui`：前端頁面在網站根目錄，API 路徑為 `/api/login.php`, `/api/verify.php`, `/api/logout.php`, `/api/dashboard.php`。必須包裝 `$.ajax` 自動附加 query string token。`TOKEN_KEY` 和 `USER_KEY` 必須在 `localStorage.getItem()` 之前宣告。**`doLogout()` 一律跳轉，不可用 else**。**部署後必須重啟 Apache 清除 OPcache**。工作目錄僅限 `src/public/`。
> 3. 完成後將 `docs/task_board.json` 中你的 Task 狀態更新為 `REVIEW`。

## Verification Checklist

- [ ] Database tables exist and seed data is present
- [ ] Frontend pages load at root URL (not in subdirectory)
- [ ] API endpoints return valid JSON (test with curl)
- [ ] Login flow works end-to-end
- [ ] Token-based auth works (verify endpoint)
- [ ] File permissions are correct (www-data ownership, 644/755)
