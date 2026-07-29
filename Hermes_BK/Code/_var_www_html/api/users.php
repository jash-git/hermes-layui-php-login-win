<?php
/**
 * 使用者列表 API — GET /api/users.php
 * 回傳使用者資料表（需要有效 token）
 * layui table.render 相容格式
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

use Config\Db;

// 驗證 token
try {
    validateJwtToken();
} catch (Exception $e) {
    error_log("Users API error: " . $e->getMessage());
    Db::error(500, '伺服器錯誤');
    exit;
}

try {
    $pdo = Db::getInstance();

    // 取得分頁參數
    $page  = isset($_GET['page'])  ? (int) $_GET['page']  : 1;
    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;
    if ($page < 1) $page = 1;
    if ($limit < 1 || $limit > 100) $limit = 10;
    $offset = ($page - 1) * $limit;

    // 總筆數
    $stmt = $pdo->query('SELECT COUNT(*) AS cnt FROM users');
    $total = (int) $stmt->fetch()['cnt'];

    // 使用者列表
    $stmt = $pdo->prepare(
        'SELECT id, username, role, status, created_at FROM users ORDER BY id ASC LIMIT :limit OFFSET :offset'
    );
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $users = $stmt->fetchAll();

    // 格式化 data 陣列
    $data = [];
    foreach ($users as $u) {
        $data[] = [
            'id'         => (int) $u['id'],
            'username'   => $u['username'],
            'role'       => $u['role'],
            'status'     => (int) $u['status'] === 1 ? 'active' : 'disabled',
            'created_at' => $u['created_at'],
        ];
    }

    Db::success('success', $data, $total);

} catch (Exception $e) {
    error_log("Users API error: " . $e->getMessage());
    Db::error(500, '伺服器錯誤');
}
