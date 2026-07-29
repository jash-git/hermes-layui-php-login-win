---
name: deployment-offline-verification
description: 佈署前離線化驗證 — 確保所有前端資源已本地化，無 CDN 引用
---

# 佈署前離線化驗證 (Deployment Offline Verification)

## 適用場景
每次將前端程式碼佈署至測試環境前，**必須**執行此驗證流程。

## 執行步驟

### Step 1: CDN 掃描檢查
```bash
grep -rn "cdnjs\|unpkg\|cdn\.js\|googleapis\|fonts\.gstatic\|bootcdn\|lfcdn\|cdn\.jsdelivr" src/public/
# 結果必須為 0 筆，否則佈署失敗
```

### Step 2: 外部 URL 檢查
```bash
grep -rn "https://\|http://\|//" src/public/*.html src/public/*.js src/public/*.css
# 結果必須為 0 筆（除 localhost 或相對路徑外）
```

### Step 3: 本地檔案完整性檢查
```bash
test -f src/public/layui/css/layui.css && echo "OK: layui.css"
test -f src/public/layui/js/layui.js && echo "OK: layui.js"
test -f src/public/layui/font/iconfont.eot && echo "OK: iconfont.eot"
test -f src/public/layui/font/iconfont.ttf && echo "OK: iconfont.ttf"
test -f src/public/layui/font/iconfont.woff && echo "OK: iconfont.woff"
test -f src/public/layui/font/iconfont.woff2 && echo "OK: iconfont.woff2"
```

### Step 4: 佈署前檢查表
- [ ] CDN 掃描結果為 0 筆
- [ ] 外部 URL 檢查結果為 0 筆（除 localhost/相對路徑）
- [ ] 所有必要本地檔案存在且非空
- [ ] 所有引用路徑為相對路徑（非絕對 URL）
- [ ] 測試環境斷網測試可正常載入（可選但建議）

## 違規處置
若任一檢查未通過：
1. **立即中止佈署**
2. 回報使用者具體違規項目
3. 退回 jl_ui 重修
4. 重修後重新執行驗證
