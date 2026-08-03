---
name: layui-development
description: Layui v2.9+ frontend development workflows, pitfalls, and best practices. Covers local resource setup, CDN migration, jQuery bundling, and module loading.
category: software-development
---

# Layui Development Skill

Layui v2.9+ frontend development workflows, pitfalls, and best practices.

## Prerequisites

- Layui v2.9.3+ (prefer local files over CDN for offline/intranet environments)
- jQuery is bundled inside `layui.js` — see pitfall below

## Pitfalls

### layui.js 內建 jQuery，不需要額外下載

Layui 2.9.3 的 `layui.js` 已經內建 jQuery（約 87KB）。當從 CDN 遷移到本地檔案時：

- **只需要下載** `layui.js`、`layui.css`、`font/` 目錄
- **不需要**另外下載 jQuery
- 在 HTML 中只需引用 `lib/layui/layui.js`，jQuery 會隨之自動載入
- 程式碼中使用 `layui.$` 或 `layui.jquery` 即可操作 jQuery

### CDN 資源必須本地化

離線/內網環境不能使用外部 CDN。所有 layui 資源應放在 `src/public/lib/layui/` 下：

```
src/public/lib/
├── layui/
│   ├── css/layui.css
│   ├── layui.js
│   └── font/（iconfont.eot, svg, ttf, woff, woff2）
```

HTML 引用改為相對路徑：
```html
<link rel="stylesheet" href="lib/layui/css/layui.css">
<script src="lib/layui/layui.js"></script>
```

### layui.use() 模組載入

使用 `layui.use(['element', 'layer', 'jquery'], callback)` 載入所需模組。jQuery 模組名稱是 `'jquery'`，但因為已內建，不需要額外 script 標籤。

### 登入頁面版權文字不要用 flex 子元素

登入頁面的 `.login-wrapper` 使用 `display: flex; align-items: center; justify-content: center;` 來垂直置中登入卡片。如果版權文字（`.login-footer`）放在 `.login-wrapper` 裡面作為子元素，flex 會把它們排成**水平並排**而非上下排列。

**正確做法**：
1. 把 `.login-footer` 放在 `.login-wrapper` **外面**，成為 body 的直接子元素。
2. CSS 使用 `position: fixed; bottom: 0; left: 0; right: 0;` 固定在頁面最底部。
3. 顏色建議用白色半透明（`rgba(255,255,255,0.6)`）以配合漸層背景。
4. 加上 `pointer-events: none;` 避免版權文字阻擋點擊。

錯誤範例（並排）：
```html
<div class="login-wrapper">
  <div class="login-card">...</div>
  <div class="login-footer">© 2025 ...</div>  <!-- ❌ 會並排 -->
</div>
```

正確範例（固定底部）：
```html
<div class="login-wrapper">
  <div class="login-card">...</div>
</div>
<div class="login-footer">© 2025 ...</div>  <!-- ✅ 在 wrapper 外面 -->
```
```css
.login-footer {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  text-align: center;
  padding: 16px 0;
  color: rgba(255, 255, 255, 0.6);
  font-size: 13px;
  pointer-events: none;
}
```

### 側邊欄 nav 事件 — lay-id 在子元素上，elem 是父元素

`element.on('nav(sideMenu)')` 觸發時，`elem` 是 `<li>` 元素，但 `lay-id` 通常設在子 `<a>` 上（尤其是嵌套選單的 dd 項目）。直接使用 `elem.getAttribute('lay-id')` 會回傳 null。

**錯誤寫法**：
```javascript
element.on('nav(sideMenu)', function (elem) {
    var layId = elem.getAttribute('lay-id');  // ❌ null，lay-id 在子 <a> 上
    if (!layId) return;
    // ...
});
```

**正確寫法**（使用 jQuery）：
```javascript
element.on('nav(sideMenu)', function (elem) {
    var layId = $(elem).attr('lay-id');
    if (!layId) {
        // 尋找子 <a> 上的 lay-id
        var child = $(elem).find('> a[lay-id]');
        if (child.length) layId = child.attr('lay-id');
    }
    if (!layId) return;
    // ...
});
```

**適用場景**：所有使用 `lay-filter` + `element.on('nav')` 的側邊欄選單。如果選單有巢狀結構（父項目展開子項目），lay-id 幾乎一定在子 `<a>` 上。

**檢查清單**：在 code review 時，檢查所有 `element.on('nav')` 的 handler，確認有處理 lay-id 在子元素上的情況。

### XSS 防護 — 彈窗表單中禁止直接拼接使用者輸入

在 `layer.open` 的 `content` 字串中，所有從後端取得的資料（如 `info.username`、`info.role` 等）**必須經過 HTML escape 後才能拼接進 HTML 字串**。直接拼接會導致 XSS 攻擊。

**錯誤寫法**（第 250 行常見）：
```javascript
'<input type="text" name="username" value="' + (info.username || '') + '">'
```

**正確寫法**：
```javascript
function escapeHtml(str) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
}
// 使用：
'<input type="text" name="username" value="' + escapeHtml(info.username || '') + '">'
```

**適用場景**：所有 `layer.open` 的 `content` 字串拼接、所有 `innerHTML` 賦值、所有 `document.write`。只要資料來源是後端 API 回應，就必須 escape。

**檢查清單**：在 code review 時，搜尋所有 `+` 拼接 HTML 字串的地方，確認每個變數都用 `escapeHtml()` 處理過。