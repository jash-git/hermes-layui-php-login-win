---
name: deployment-offline-verification
description: 佈署前離線化驗證 — 確保所有前端資源已本地化，無 CDN 引用
---

# 佈署前離線化驗證 (Deployment Offline Verification)

## 適用場景
每次將程式碼佈署至測試環境前，**必須**執行此驗證流程。

## 執行步驟

### Step 1: 佈署結構檢查
```bash
# 確認正確目錄結構
test -d /var/www/html/api && echo "OK: api/"
test -d /var/www/html/config && echo "OK: config/"
test -f /var/www/html/index.html && echo "OK: index.html"
# 隱藏檔案必須存在
test -f /var/www/html/config/.env && echo "OK: .env"
```

### Step 2: CDN 掃描檢查
```bash
grep -rn "cdnjs\|unpkg\|cdn\.js\|googleapis\|fonts\.gstatic\|bootcdn\|lfcdn\|cdn\.jsdelivr" src/public/
# 結果必須為 0 筆
```

### Step 3: 檔案複製注意
```bash
# 錯誤：cp src/config/* 不會複製 .env
# 正確：使用 cp -a 或明確指定
sudo cp -a src/config/.env /var/www/html/config/
# 或
sudo cp src/config/.env src/config/.env.example /var/www/html/config/
```

### Step 4: 佈署前檢查表
- [ ] `.env` 檔案已複製至 config/
- [ ] CDN 掃描結果為 0 筆
- [ ] 所有必要本地檔案存在且非空
- [ ] 所有引用路徑為相對路徑

## 違規處置
若任一檢查未通過，**立即中止佈署**。