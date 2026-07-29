<?php
/**
 * PDO 連線單例 — 從 .env 讀取 DB 連線資訊
 * 禁止硬編碼資料庫帳號密碼
 */

declare(strict_types=1);

namespace Config;

use PDO;
use PDOException;

class Db
{
    private static ?PDO $instance = null;

    /**
     * 從 .env 讀取 DB 連線參數
     */
    private static function getEnv(): array
    {
        $envPath = __DIR__ . '/.env';
        $vars    = [];

        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                // 跳過註解
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $pos = strpos($line, '=');
                if ($pos === false) {
                    continue;
                }
                $key   = trim(substr($line, 0, $pos));
                $value = trim(substr($line, $pos + 1));
                // 去掉首尾引號
                if ((str_starts_with($value, '"') && str_ends_with($value, '"'))
                    || (str_starts_with($value, "'") && str_ends_with($value, "'"))
                ) {
                    $value = substr($value, 1, -1);
                }
                $vars[$key] = $value;
            }
        }

        return $vars;
    }

    /**
     * 取得 PDO 連線（單例）
     */
    public static function getInstance(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $env = self::getEnv();

        $host    = $env['DB_HOST'] ?? 'localhost';
        $port    = $env['DB_PORT'] ?? '3306';
        $dbname  = $env['DB_NAME'] ?? 'webapp_db';
        $user    = $env['DB_USER'] ?? 'root';
        $pass    = $env['DB_PASS'] ?? '';

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

        try {
            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // 生產環境不要暴露詳細錯誤訊息
            error_log("DB connection failed: " . $e->getMessage());
            self::jsonResponse(500, '資料庫連線失敗', null);
        }

        return self::$instance;
    }

    /**
     * 清除單例（用於測試）
     */
    public static function clearInstance(): void
    {
        self::$instance = null;
    }

    /**
     * 統一的 JSON 回傳（layui 相容格式）
     */
    private static function jsonResponse(int $code, string $msg, mixed $data = null): void
    {
        http_response_code($code >= 400 ? $code : 200);
        header('Content-Type: application/json; charset=utf-8');
        $result = [
            'code' => $code,
            'msg'  => $msg,
        ];
        if ($data !== null) {
            $result['data'] = $data;
        }
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * 成功回傳（layui 相容格式）
     * 若 $count 有值，回傳 table 格式 {code, msg, count, data}
     * 否則回傳一般格式 {code, msg, data}
     */
    public static function success(string $msg = 'success', mixed $data = null, int $count = 0): void
    {
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        $result = [
            'code' => 0,
            'msg'  => $msg,
        ];
        if ($count > 0 && is_array($data)) {
            // table.render 格式
            $result['count'] = $count;
            $result['data']  = $data;
        } elseif ($data !== null) {
            $result['data'] = $data;
        }
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * 錯誤回傳
     */
    public static function error(int $code, string $msg): void
    {
        http_response_code($code >= 400 ? $code : 200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['code' => $code, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
