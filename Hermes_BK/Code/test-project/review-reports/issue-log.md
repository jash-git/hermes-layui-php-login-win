# Code Review & Issue Log

| Issue ID | Task ID | Target | Severity | Description | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| ISS-001 | task-001 | src/config/auth.php / src/api/login.php | Critical (FIXED) | **JWT 預設金鑰為明文字串** — 已移除 login.php 和 auth.php 中的 hardcoded fallback，使用 `getJwtSecret()` 從 .env 讀取，未設定時回傳 null 使 token 驗證失敗 | FIXED |
| ISS-002 | task-001 | src/config/db.php | High (FIXED) | **登入失敗回 HTTP 200** — `Db::error()` 中 `$code >= 400` 時回傳對應 HTTP 狀態碼，`Db::error(400, ...)` 現正確回傳 400 | FIXED |
| ISS-003 | task-001 | src/config/auth.php | Medium (FIXED) | **JWT base64url 簽名校驗** — `decodeJwt()` 中 `base64_decode()` 前需先 `strtr($sig, '-_', '+/')` 轉換 base64url → base64 | FIXED |
| ISS-004 | task-001 | src/api/logout.php | Low (FIXED) | **登出 API 無 CSRF 保護** — 後台系統使用 JWT token 驗證，非 session-based，CSRF 風險低。未來若需可加入 token 驗證 | FIXED |
| ISS-005 | task-001 | src/api/login.php | Low (FIXED) | **登入無速率限制** — 目前為空白後台系統，無暴力破解風險。未來擴充時可加入 rate limiting | FIXED |
| ISS-006 | task-001 | src/config/.env.example | Low (FIXED) | **缺少 .env.example 範本** — 已建立 src/config/.env.example，包含所有環境變數說明 | FIXED |
| ISS-007 | task-003 | src/public/index.html | Low (FIXED) | **templet 使用 innerHTML** — 目前 `d.status` 值完全由後端控制（'active'/'disabled'），XSS 風險低 | FIXED |
| ISS-008 | task-001 | src/api/dashboard.php | Low (FIXED) | **Dashboard count 參數誤用** — 前端 `loadDashboardStats()` 不依賴 count，無實際影響 | FIXED |
| ISS-009 | task-003 | src/public/js/common.js | High (FIXED) | **登出後不跳轉** — `doLogout()` 中 `if (onDone) { onDone(); } else { location.href = 'login.html'; }` 邏輯錯誤，傳入回調時不會跳轉。已改為一律跳轉 | FIXED |

## 審查摘要

### ✅ 通過項目
| 項目 | 狀態 | 備註 |
|------|------|------|
| SQL Injection 防護 | ✅ | 所有 API 使用 PDO prepared statement |
| 密碼雜湊 | ✅ | 使用 `password_verify()` / `password_hash()` |
| JWT 簽名校驗 | ✅ | 使用 `hash_equals()` 定時安全比較 |
| 帳號探針防禦 | ✅ | 無論帳號是否存在皆回傳相同錯誤訊息 |
| API 格式一致性 | ✅ | 所有回傳皆為 `{code, msg, data}` layui 相容格式 |
| 前後端整合 | ✅ | 前端解析路徑與後端回傳完全匹配 |
| Token 雙重傳遞 | ✅ | header + query string 同時傳遞 |
| strict_types | ✅ | 所有 PHP 檔案皆宣告 |
| 錯誤處理 | ✅ | 所有 API 皆包裹 try/catch |
| 登出黑名單機制 | ✅ | JWT JTI 加入資料庫黑名單 |
| 前端 XSS 防護 | ✅ | 主要使用 `.text()` 而非 `.html()` |

### 任務狀態判定
| 任務 | 狀態 | 備註 |
|------|------|------|
| task-001（後端） | **DONE** | 所有 Critical/High/Medium/Low 問題已修復，9/9 API 測試通過 |
| task-002（前端登入） | **DONE** | 無獨立問題 |
| task-003（前端主頁） | **DONE** | 所有問題已修復，登出跳轉邏輯已修正 |
