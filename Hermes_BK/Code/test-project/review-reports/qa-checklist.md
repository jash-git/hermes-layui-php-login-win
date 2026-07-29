# QA 審查檢查清單 (Code Review Checklist)

## 一、離線化規範 (Offline Compliance) ⚠️ 高優先級
- [ ] HTML/JS 中無任何 CDN 引用 (cdnjs, unpkg, cdnjs, cdn.jsdelivr.net, googleapis, fonts.gstatic, bootcdn, lfcdn)
- [ ] 所有外部檔案 (CSS, JS, 字型, 圖像, 圖示庫) 已下載至 `src/public/` 相對資料夾
- [ ] 所有靜態資源引用使用相對路徑 (如 `./layui/css/layui.css`, `../js/lib/custom.js`)
- [ ] 確認系統在完全無網路環境下可正常載入

## 二、前端規範 (Frontend Standards)
- [ ] 使用 `layui.use(['module'], function(){})` 模組化載入
- [ ] jQuery 使用 `layui.$` 而非全域 `$`
- [ ] AJAX 呼叫在 `layui.use` 閉包內執行
- [ ] `table.render()` 正確對接 API 格式 `{"code":0, "msg":"", "count":100, "data":[...]}`
- [ ] 使用者輸入使用 `layui.util.escape()` 轉義

## 三、後端規範 (Backend Standards)
- [ ] 資料庫連線使用 `src/config/.env`，無硬編碼帳號密碼
- [ ] 所有 SQL 使用 PDO 預處理語句 (Prepared Statements)
- [ ] API 回傳格式為 `{"code":0, "msg":"success", "count":100, "data":[...]}`
- [ ] 無 SQL Injection 漏洞
- [ ] 無 XSS 漏洞

## 四、安全性 (Security)
- [ ] 無 XSS 漏洞 (使用者輸入轉義)
- [ ] 無 SQL Injection (預處理語句)
- [ ] 無硬編碼密碼或金鑰
- [ ] Token 驗證機制完整

## 五、檔案結構 (File Structure)
- [ ] `jl_ui` 產出僅限 `src/public/`
- [ ] `jl_php` 產出僅限 `src/api/` 與 `src/config/`
- [ ] 無不必要的子目錄或臨時檔

## 六、佈署前離線化驗證 (Deployment Offline Verification) ⚠️ 必查

佈署至測試環境前，**必須執行以下自動化檢查**：

### 6.1 CDN 掃描檢查
```bash
# 搜尋 src/public/ 下所有檔案的 CDN 引用
grep -rn "cdnjs\|unpkg\|cdn\.js\|googleapis\|fonts\.gstatic\|bootcdn\|lfcdn\|cdn\.jsdelivr" src/public/
# 結果必須為 0 筆
```

### 6.2 外部 URL 檢查
```bash
# 搜尋 src/public/ 下所有 HTML/JS/CSS 的外部 URL 引用
grep -rn "https://\|http://\|//" src/public/*.html src/public/*.js src/public/*.css
# 結果必須為 0 筆（除 localhost 或相對路徑外）
```

### 6.3 本地檔案完整性檢查
```bash
# 確認必要本地檔案存在
test -f src/public/layui/css/layui.css && echo "OK: layui.css"
test -f src/public/layui/js/layui.js && echo "OK: layui.js"
test -f src/public/layui/font/iconfont.eot && echo "OK: iconfont.eot"
test -f src/public/layui/font/iconfont.ttf && echo "OK: iconfont.ttf"
test -f src/public/layui/font/iconfont.woff && echo "OK: iconfont.woff"
test -f src/public/layui/font/iconfont.woff2 && echo "OK: iconfont.woff2"
```

### 6.4 佈署前檢查表
- [ ] CDN 掃描結果為 0 筆
- [ ] 外部 URL 檢查結果為 0 筆（除 localhost/相對路徑）
- [ ] 所有必要本地檔案存在且非空
- [ ] 所有引用路徑為相對路徑（非絕對 URL）
- [ ] 測試環境斷網測試可正常載入（可選但建議）

---
**審查結果：**
- PASS: 所有項目通過
- REJECTED: 任一項目未通過，需退回重修
