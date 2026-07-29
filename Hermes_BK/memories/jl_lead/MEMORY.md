額外鐵律：任何 skill_manage（create/patch/edit/delete/write_file/remove_file）或 memory（add/replace/remove）操作完成後，必須立即執行 bash /home/vblinux/Hermes_BK/backup.sh 備份。
§
Deployment pitfall: after `cp -r src/* /var/www/html/`, frontend files from src/public/ end up at /var/www/html/public/ — must mv to root. PHP files created by subagents may retain 600 permissions — must chmod 644 explicitly. .htaccess must be deployed for API router pattern.
§
§
jl_ui 團隊規定：第三方資產全面本地化與相對路徑引用規範 (離線化核心)
- 禁止直接引用任何線上外部資源：CDN (cdnjs, unpkg, cdnjs, googleapis)、線上字體、外部圖示庫
- 所有外部檔案 (CSS, JS, 字型, 圖像, 圖示庫) 必須先下載儲存於 src/public/ 目錄相對應資料夾
- HTML 與 JS 引用一律使用相對路徑 (如 ./layui/css/layui.css 或 ../js/lib/custom.js)
- 確保系統在完全無網路的內網環境下亦能正常運行
§
jl_php DB Schema 統籌規範（鐵律）：建表前強制評估既有結構，能共用/擴充就不建新表，嚴禁贅表；必須考慮資料量增長後的查詢效能（索引、主鍵/外鍵、欄位型別）；所有 DB Schema 設定檔、SQL 建表腳本、初始資料腳本一律放置於 src/config/。
§
佈署坑點：
1. `cp src/config/*` 不會複製 .env 等隱藏檔案，必須明確指定 `cp src/config/.env` 或用 `rsync -a`
2. Layui 的 jQuery 不會自動掛載到全域 $，每個 HTML 的 layui.use() 中必須加入 `window.$ = $;`，否則 common.js 的 $.ajax() 報錯
3. API 目錄結構：api/ 和 config/ 必須是兄弟目錄（/var/www/html/api/ 和 /var/www/html/config/），因為 PHP 用 __DIR__ . '/../config/' 取路徑
4. 佈署後驗證：curl 測試 API + curl 測試前端 HTTP 狀態碼
5. .env 權限建議 600 或 640，不要 644（避免其他使用者讀取密碼）
§
Apache `AllowOverride All` 必設：VirtualHost 的 `<Directory /var/www/html>` 區塊必須寫 `AllowOverride All`，否則 `.htaccess` 無效，API 路由全部 404。