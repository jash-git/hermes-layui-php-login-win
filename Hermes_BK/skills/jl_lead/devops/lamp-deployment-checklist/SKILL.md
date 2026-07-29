---
name: lamp-deployment-checklist
description: LAMP 環境全新佈署必查清單 — 避免常見陷阱（隱藏檔案、jQuery 全域、目錄結構）
---

# LAMP 環境全新佈署必查清單

## 適用場景
- 全新伺服器環境首次佈署
- 重新佈署到新的測試環境
- 任何需要將 `src/` 複製到 `/var/www/html/` 的場景

---

## 一、目錄結構（最容易出錯）

PHP 程式碼中的 `require` 路徑決定了目錄結構。例如：
```php
// api/login.php 中有這行：
require_once __DIR__ . '/../config/db.php';
```

這表示結構必須是：
```
/var/www/html/
├── api/              ← PHP 檔案（login.php, verify.php...）
├── config/           ← 設定檔（db.php, auth.php, .env）
├── index.html        ← 前端
├── login.html        ← 前端
├── css/              ← 前端
├── js/               ← 前端
└── layui/            ← 前端
```

**錯誤示範：** 把 `api/` 和 `config/` 都放在 `api/` 底下 → `__DIR__ . '/../config/'` 找不到檔案

---

## 二、隱藏檔案（`.env`）— 90% 的新手會踩的坑

**錯誤寫法：**
```bash
cp src/config/* /var/www/html/config/   # ✗ 不會複製 .env！
```

**正確寫法（三選一）：**
```bash
# 方法 1：明確指定隱藏檔案
sudo cp /home/vblinux/test-project/src/config/.env /var/www/html/config/.env
sudo cp /home/vblinux/test-project/src/config/.env.example /var/www/html/config/.env.example

# 方法 2：使用 cp -a（保留所有屬性）
sudo cp -a /home/vblinux/test-project/src/config/.env /var/www/html/config/

# 方法 3：使用 rsync（推薦）
sudo rsync -a /home/vblinux/test-project/src/config/ /var/www/html/config/
```

**佈署後必查：**
```bash
test -f /var/www/html/config/.env && echo "OK: .env exists" || echo "FAIL: .env missing!"
```

---

## 三、Layui jQuery 全域掛載 — 前端 AJAX 不運作的元凶

Layui 的 jQuery 不會自動掛載到全域 `$`。如果 `common.js` 或任何外部 JS 使用 `$.ajax()`，會報 `TypeError: $ is not defined`。

**修正方式（在每個 HTML 的 `<script>` 區塊中）：**
```javascript
layui.use(['form', 'jquery'], function () {
  var form = layui.form;
  var $ = layui.jquery;
  
  // ★ 必加這行：掛載到全域
  window.$ = $;
});
```

**需要修正的檔案：**
- `login.html`
- `index.html`
- 任何使用 `$.ajax()` 或 `$.get()` 的 HTML 檔案

**檢查方式：** 在瀏覽器開發者工具 Console 輸入 `typeof $`，應該回傳 `"function"` 而非 `"undefined"`

---

## 四、權限配置（標準化）

```bash
# 1. 設定擁有者（Ubuntu/Debian 用 www-data，CentOS 用 apache）
sudo chown -R www-data:www-data /var/www/html/

# 2. 目錄權限
sudo find /var/www/html/ -type d -exec chmod 755 {} \;

# 3. 檔案權限
sudo find /var/www/html/ -type f -exec chmod 644 {} \;
```

**注意：** `.env` 檔案建議設定 `600` 或 `640`，不要給 644（避免其他使用者讀取密碼）

---

## 五、Apache 設定檢查

```bash
# 1. 確認 Apache 正在運行
sudo systemctl status apache2

# 2. 確認 PHP 模組已啟用
apache2ctl -M | grep php

# 3. 確認 DocumentRoot 指向正確
grep DocumentRoot /etc/apache2/sites-enabled/*.conf
```

---

## 六、佈署後驗證腳本（自動化檢查）

```bash
#!/bin/bash
echo "=== 佈署後驗證 ==="

# 1. 檢查必要檔案
FILES=(
  "/var/www/html/config/.env"
  "/var/www/html/api/login.php"
  "/var/www/html/index.html"
  "/var/www/html/login.html"
  "/var/www/html/layui/js/layui.js"
  "/var/www/html/layui/css/layui.css"
)

for f in "${FILES[@]}"; do
  if [ -f "$f" ]; then
    echo "OK: $f"
  else
    echo "FAIL: $f 不存在！"
    exit 1
  fi
done

# 2. 檢查 API
echo ""
echo "=== API 測試 ==="
RESULT=$(curl -s -X POST http://localhost/api/login.php \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}')
echo "$RESULT"

# 3. 檢查前端
echo ""
echo "=== 前端測試 ==="
curl -s -o /dev/null -w "index.html: %{http_code}\n" http://localhost/index.html
curl -s -o /dev/null -w "login.html: %{http_code}\n" http://localhost/login.html
```

---

## 七、下屬交代事項（給 jl_ui 和 jl_php）

### 給 jl_ui 的提醒：
1. **所有 HTML 檔案必須在 `layui.use()` 中加入 `window.$ = $;`** — 否則 `common.js` 的 `$.ajax()` 無法運作
2. **嚴禁使用 CDN 引用** — 所有資源必須本地化
3. **使用 `layui.$` 而非全域 `$`** — 在全域 `$` 掛載之前

### 給 jl_php 的提醒：
1. **`require` 路徑要確認** — `api/login.php` 用 `../config/db.php`，結構不能錯
2. **`.env` 必須存在** — API 會讀取 `../config/.env`，佈署時不能遺漏
3. **錯誤訊息要友善** — 資料庫連線失敗時給出明確提示

---

## 八、常見錯誤對照表

| 現象 | 原因 | 解法 |
|------|------|------|
| API 回傳 "資料庫連線失敗" | `.env` 未複製 | 手動複製 `.env` 到 `config/` |
| 登入按鈕按了沒反應 | jQuery 未掛載全域 | 加入 `window.$ = $;` |
| Console 報 `$ is not defined` | 同上 | 同上 |
| API 回傳 "方法不允許" | 目錄結構錯誤 | 確認 `api/` 和 `config/` 是兄弟目錄 |
| 403 Forbidden | 權限錯誤 | `chown -R www-data:www-data` + `chmod 755/644` |
| Apache 不執行 PHP | PHP 模組未啟用 | `sudo a2enmod php` + `sudo systemctl restart apache2` |
| .env 權限過開 | 安全風險 | `.env` 設定 600 或 640，不要 644 |