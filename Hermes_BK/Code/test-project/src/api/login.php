<?php
/**
 * 登入 API — POST /api/login.php
 * 驗證帳號密碼，回傳 JWT token
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

use Config\Db;

// 只接受 POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Db::error(405, '方法不允許');
}

// 讀取 JSON body
$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)
    || empty($input['username'])
    || empty($input['password'])
) {
    Db::error(400, '帳號或密碼錯誤');
}

$username = $input['username'];
$password = $input['password'];

try {
    $pdo = Db::getInstance();

    $stmt = $pdo->prepare(
        'SELECT id, username, password, role FROM users WHERE username = :username AND status = 1 LIMIT 1'
    );
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    // 無論使用者是否存在，都走相同的驗證路徑（防止帳號探針）
    if ($user === false || !password_verify($password, $user['password'])) {
        Db::error(400, '帳號或密碼錯誤');
    }

    // 產生 JWT
    $token = generateJwt($user['id'], $user['username'], $user['role']);

    $responseData = [
        'token'  => $token,
        'user'   => [
            'id'       => (int) $user['id'],
            'username' => $user['username'],
            'role'     => $user['role'],
        ],
    ];

    Db::success('登入成功', $responseData);

} catch (Exception $e) {
    error_log("Login error: " . $e->getMessage());
    Db::error(400, '帳號或密碼錯誤');
}

/**
 * 產生 JWT token（HS256）
 */
function generateJwt(int $sub, string $username, string $role): string
{
    $envFile = __DIR__ . '/../config/.env';
    $secret  = getJwtSecret($envFile);

    if ($secret === null) {
        error_log("JWT secret not configured in .env");
        $err = json_encode(['code' => 500, 'msg' => '伺服器設定錯誤'], JSON_UNESCAPED_UNICODE);
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo $err;
        exit;
    }

    $now     = time();
    $exp     = $now + 86400; // 24 小時
    $jti     = bin2hex(random_bytes(16));

    $header = ['alg' => 'HS256', 'typ' => 'JWT'];
    $payload = [
        'sub'     => $sub,
        'username' => $username,
        'role'    => $role,
        'iat'     => $now,
        'exp'     => $exp,
        'jti'     => $jti,
    ];

    $base64UrlHeader    = base64UrlEncode(json_encode($header));
    $base64UrlPayload   = base64UrlEncode(json_encode($payload));

    $signature = hash_hmac('sha256', "{$base64UrlHeader}.{$base64UrlPayload}", $secret, true);
    $base64UrlSignature = base64UrlEncode($signature);

    return "{$base64UrlHeader}.{$base64UrlPayload}.{$base64UrlSignature}";
}

/**
 * Base64Url 編碼（RFC 4648 §5）
 */
function base64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
