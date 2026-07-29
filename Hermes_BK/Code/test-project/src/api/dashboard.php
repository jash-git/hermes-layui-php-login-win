<?php
/**
 * 儀表板 API — GET /api/dashboard.php
 * 回傳系統統計資訊（需要有效 token）
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

use Config\Db;

try {
    // 驗證 token
    validateJwtToken();

    $pdo = Db::getInstance();

    // 總使用者數
    $stmt = $pdo->query('SELECT COUNT(*) AS cnt FROM users');
    $totalUsers = (int) $stmt->fetch()['cnt'];

    // 最後一次登入時間（任意使用者）
    $stmt = $pdo->query('SELECT MAX(created_at) AS last_login FROM users');
    $row = $stmt->fetch();
    $lastLogin = $row['last_login'] ?? '無';

    $responseData = [
        ['stat' => '總使用者數', 'value' => $totalUsers],
        ['stat' => '系統狀態', 'value' => '正常'],
        ['stat' => '最後登入時間', 'value' => $lastLogin],
    ];

    Db::success('success', $responseData);

} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    Db::error(500, '伺服器錯誤');
}
