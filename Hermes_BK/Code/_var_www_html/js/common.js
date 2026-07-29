/**
 * 共用 JavaScript — 通用可擴充功能的後台系統
 * 提供 token 驗證、API 包裝、登出等共用功能
 */

/* ============================================================
   Token 驗證
   ============================================================ */

/** 檢查 localStorage 中是否有有效的 admin_token */
function hasToken() {
  return !!localStorage.getItem('admin_token');
}

/**
 * 驗證 token 是否有效
 * @param {Function} onValid   token 有效時的回調
 * @param {Function} onInvalid token 無效時的回調（預設跳轉回 login.html）
 */
function verifyToken(onValid, onInvalid) {
  var token = localStorage.getItem('admin_token');
  if (!token) {
    location.href = 'login.html';
    return;
  }

  $.ajax({
    url: '/api/verify.php?token=' + encodeURIComponent(token),
    type: 'GET',
    success: function (res) {
      if (res && res.code === 0) {
        // 同步更新 localStorage 中的使用者資訊
        if (res.data && res.data.user) {
          localStorage.setItem('admin_user', JSON.stringify(res.data.user));
        }
        if (onValid) onValid(res);
      } else {
        clearAuth();
        location.href = 'login.html';
      }
    },
    error: function () {
      clearAuth();
      location.href = 'login.html';
    }
  });
}

/** 清除所有認證資料 */
function clearAuth() {
  localStorage.removeItem('admin_token');
  localStorage.removeItem('admin_user');
}

/** 取得目前登入的使用者資訊 */
function getCurrentUser() {
  var raw = localStorage.getItem('admin_user');
  if (!raw) return null;
  try {
    return JSON.parse(raw);
  } catch (e) {
    return null;
  }
}

/* ============================================================
   API 呼叫包裝
   ============================================================ */

/**
 * 包裝 AJAX 呼叫，自動附加 token（header + query string 雙重保障）
 * @param {Object} options - jQuery.ajax 選項
 * @returns {jqXHR}
 */
function apiRequest(options) {
  var token = localStorage.getItem('admin_token');
  if (token && !options.headers) {
    options.headers = {};
  }
  if (token) {
    options.headers['Authorization'] = 'Bearer ' + token;
    // Apache 相容：同時附加 query string（Authorization header 在 Apache 下可能遺失）
    if (options.url.indexOf('?') === -1) {
      options.url += '?token=' + encodeURIComponent(token);
    } else {
      options.url += '&token=' + encodeURIComponent(token);
    }
  }

  // 預設 JSON 內容類型
  if (!options.contentType) {
    options.contentType = 'application/json';
  }
  // 預設接受 JSON
  if (!options.accepts) {
    options.accepts = { '*': 'application/json' };
  }

  return $.ajax(options);
}

/**
 * 通用登入請求
 * @param {string} username
 * @param {string} password
 * @returns {jqXHR}
 */
function apiLogin(username, password) {
  return apiRequest({
    url: '/api/login.php',
    type: 'POST',
    data: JSON.stringify({ username: username, password: password })
  });
}

/**
 * 通用登出請求
 * @returns {jqXHR}
 */
function apiLogout() {
  return apiRequest({
    url: '/api/logout.php',
    type: 'POST'
  });
}

/**
 * 通用儀表板請求
 * @returns {jqXHR}
 */
function apiDashboard() {
  return apiRequest({
    url: '/api/dashboard.php',
    type: 'GET'
  });
}

/* ============================================================
   登出功能
   ============================================================ */

/**
 * 執行登出流程
 * @param {Function} onDone 登出完成後的回調（預設跳轉到 login.html）
 */
function doLogout(onDone) {
  apiLogout().always(function () {
    clearAuth();
    if (onDone) {
      onDone();
    }
    // 無論是否有回調，一律跳轉到登入頁
    location.href = 'login.html';
  });
}

/* ============================================================
   工具函式
   ============================================================ */

/** 格式化日期時間 */
function formatDate(dateStr) {
  if (!dateStr) return '—';
  var d = new Date(dateStr);
  if (isNaN(d.getTime())) return dateStr;
  var Y = d.getFullYear();
  var M = ('0' + (d.getMonth() + 1)).slice(-2);
  var D = ('0' + d.getDate()).slice(-2);
  var h = ('0' + d.getHours()).slice(-2);
  var m = ('0' + d.getMinutes()).slice(-2);
  var s = ('0' + d.getSeconds()).slice(-2);
  return Y + '-' + M + '-' + D + ' ' + h + ':' + m + ':' + s;
}
