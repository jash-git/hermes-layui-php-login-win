<?php
/**
 * 驗證 Token API — GET /api/verify.php
 * 檢查 JWT token 有效性
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

use Config\Db;

try {
    $decoded = validateJwtToken();

    $responseData = [
        'user'   => [
            'id'       => (int) $decoded['sub'],
            'username' => $decoded['username'],
            'role'     => $decoded['role'],
        ],
    ];

    Db::success('success', $responseData);

} catch (Exception $e) {
    error_log("Verify error: " . $e->getMessage());
    Db::error(401, '未登入或 token 已過期');
}
