<?php
/**
 * JWT 驗證工具函式庫
 * 供各 API 端點共用，不輸出任何回應
 */

declare(strict_types=1);

/**
 * 從 header 或 query string 取得 token
 */
function getJwtToken(): ?string
{
    // 優先 Authorization: Bearer ***
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
        return $matches[1];
    }

    // 其次 query string ?token=
    if (isset($_GET['token']) && $_GET['token'] !== '') {
        return $_GET['token'];
    }

    return null;
}

/**
 * 從 .env 讀取 JWT_SECRET
 * @return string|null JWT secret，若未設定回傳 null
 */
function getJwtSecret(string $envFile): ?string
{
    if (!file_exists($envFile)) {
        return null;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (str_starts_with($line, 'JWT_SECRET=')) {
            $secret = trim(substr($line, 11));
            // 去掉首尾引號
            if ((str_starts_with($secret, '"') && str_ends_with($secret, '"'))
                || (str_starts_with($secret, "'") && str_ends_with($secret, "'"))
            ) {
                $secret = substr($secret, 1, -1);
            }
            return $secret;
        }
    }

    return null;
}

/**
 * Base64Url 解碼
 */
function base64UrlDecode(string $data): string
{
    $pad = strlen($data) % 4;
    if ($pad > 0) {
        $data .= str_repeat('=', 4 - $pad);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}

/**
 * 解碼並驗證 JWT（HS256）
 * @return array|null 解碼後的 payload，驗證失敗回傳 null
 */
function decodeJwt(string $token): ?array
{
    $envFile = __DIR__ . '/../config/.env';
    $secret  = getJwtSecret($envFile);

    if ($secret === null) {
        return null;
    }

    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return null;
    }

    [$base64UrlHeader, $base64UrlPayload, $base64UrlSignature] = $parts;

    // 驗證 signature
    $expectedSignature = hash_hmac('sha256', "{$base64UrlHeader}.{$base64UrlPayload}", $secret, true);
    // Convert base64url to base64 before decoding (replace -_ with +/)
    $actualSignature   = base64_decode(strtr($base64UrlSignature, '-_', '+/'), true);

    if ($actualSignature === false || !hash_equals($expectedSignature, $actualSignature)) {
        return null;
    }

    // 解碼 payload
    $payload = json_decode(base64UrlDecode($base64UrlPayload), true);
    if (!is_array($payload)) {
        return null;
    }

    // 檢查過期
    if (isset($payload['exp']) && $payload['exp'] < time()) {
        return null;
    }

    return $payload;
}

/**
 * 檢查 token 是否在黑名單中
 */
function isJwtBlacklisted(string $jti): bool
{
    try {
        $pdo = \Config\Db::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM token_blacklist WHERE jti = :jti LIMIT 1');
        $stmt->execute([':jti' => $jti]);
        return $stmt->fetch() !== false;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * 將 token jti 加入黑名單
 */
function addToJwtBlacklist(string $jti, int $expiredAt): void
{
    try {
        $pdo = \Config\Db::getInstance();
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO token_blacklist (jti, expired_at) VALUES (:jti, FROM_UNIXTIME(:expired_at))'
        );
        $stmt->execute([
            ':jti'        => $jti,
            ':expired_at' => $expiredAt,
        ]);
    } catch (Exception $e) {
        error_log("Blacklist insert failed: " . $e->getMessage());
    }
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
