# JWT Auth Utility Pattern for LAMP APIs

## The Problem

When multiple API endpoints (dashboard.php, users.php, logout.php, etc.) do `require_once verify.php`, verify.php's full endpoint logic executes first — including `Db::success()` output and `exit()` — so the API-specific code below never runs.

**Wrong pattern:**
```php
// dashboard.php — WRONG
require_once __DIR__ . '/verify.php';  // verify.php outputs JSON and exits!
// This code NEVER runs:
$pdo = Db::getInstance();
// ... dashboard-specific logic
```

## The Solution: Shared Auth Utility

Extract JWT functions into a separate utility file. Each API calls `require_once` the utility and uses `validateJwtToken()` for auth.

### File: config/auth.php

```php
<?php
declare(strict_types=1);

/**
 * 從 header 或 query string 取得 token
 */
function getJwtToken(): ?string
{
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
        return $matches[1];
    }
    if (isset($_GET['token']) && $_GET['token'] !== '') {
        return $_GET['token'];
    }
    return null;
}

/**
 * 解碼並驗證 JWT（HS256）
 * @return array|null 解碼後的 payload，驗證失敗回傳 null
 */
function decodeJwt(string $token): ?array
{
    // 讀取 .env 中的 JWT_SECRET
    // 解析 token 三個部分
    // 驗證 signature (注意: base64_decode 可能回傳 false)
    // 檢查過期時間
    // return $payload;
}

/**
 * 檢查 token 是否在黑名單中
 */
function isJwtBlacklisted(string $jti): bool
{
    // PDO query token_blacklist WHERE jti = :jti
}

/**
 * 將 token jti 加入黑名單
 */
function addToJwtBlacklist(string $jti, int $expiredAt): void
{
    // PDO INSERT INTO token_blacklist
}

/**
 * 驗證 token 有效性（共用驗證邏輯）
 * 失敗時呼叫 Db::error 並 exit；成功時回傳 decoded payload
 * @return array decoded JWT payload
 */
function validateJwtToken(): array
{
    $token = getJwtToken();
    if (empty($token)) {
        \Config\Db::error(401, '未登入或 token 已過期');
    }
    $decoded = decodeJwt($token);
    if ($decoded === null) {
        \Config\Db::error(401, '未登入或 token 已過期');
    }
    $jti = $decoded['jti'] ?? '';
    if (isJwtBlacklisted($jti)) {
        \Config\Db::error(401, '未登入或 token 已過期');
    }
    return $decoded;
}
```

### File: api/verify.php (thin wrapper)

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

use Config\Db;

try {
    $decoded = validateJwtToken();
    Db::success('success', ['user' => [...]]);
} catch (Exception $e) {
    Db::error(401, '未登入或 token 已過期');
}
```

### File: api/dashboard.php (uses auth utility)

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

use Config\Db;

try {
    validateJwtToken();  // ← only validates, does NOT output
    // Dashboard-specific logic runs here
    $pdo = Db::getInstance();
    // ...
} catch (Exception $e) {
    Db::error(500, '伺服器錯誤');
}
```

### File: api/users.php (uses auth utility)

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

use Config\Db;

try {
    validateJwtToken();
    // Users list logic
} catch (Exception $e) {
    Db::error(500, '伺服器錯誤');
}
```

### File: api/logout.php (uses auth utility)

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

use Config\Db;

try {
    $decoded = validateJwtToken();
    addToJwtBlacklist($decoded['jti'] ?? '', $decoded['exp'] ?? 0);
    Db::success('登出成功');
} catch (Exception $e) {
    Db::error(401, '未登入或 token 已過期');
}
```

## Key Design Principles

1. **`auth.php` only defines functions, never outputs JSON** — it's a pure utility
2. **`validateJwtToken()` is the auth gate** — call it at the top of every protected endpoint
3. **`verify.php` is a thin wrapper** — it uses `validateJwtToken()` and outputs user info
4. **Other APIs use `validateJwtToken()` but do their own thing** — dashboard stats, users list, etc.
5. **Each API has its own `Db::success()` call** — no shared output logic between endpoints
