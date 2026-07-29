<?php
/**
 * 登出 API — POST /api/logout.php
 * 將 token 加入黑名單，使其失效
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

use Config\Db;

// 只接受 POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Db::error(405, '方法不允許');
}

try {
    $decoded = validateJwtToken();

    $jti = $decoded['jti'] ?? '';
    $expiredAt = $decoded['exp'] ?? 0;

    // 將 jti 加入黑名單
    addToJwtBlacklist($jti, $expiredAt);

    Db::success('登出成功');

} catch (Exception $e) {
    error_log("Logout error: " . $e->getMessage());
    Db::error(401, '未登入或 token 已過期');
}
