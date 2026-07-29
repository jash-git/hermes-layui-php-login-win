---
name: fullstack-lamp-workflow
description: "Full-stack LAMP (PHP 8 + MySQL 8 + layui) development workflow with QA review cycle, task board tracking, and automated deployment."
version: 1.0.0
author: Hermes Agent (jl_lead)
license: MIT
metadata:
  hermes:
    tags: [fullstack, lamp, php, layui, mysql, qa-review, deployment]
    related_skills: [subagent-driven-development, requesting-code-review, lamp-stack-installation]
---

# Full-Stack LAMP Development Workflow

End-to-end workflow for building PHP 8 + MySQL 8 + layui web applications with systematic QA review and deployment.

## When to Use

- Building a new web application or feature set with PHP backend + layui frontend
- The stack is: PHP 8 (Strict Types), MySQL 8 (PDO), layui v2.9+, Apache
- QA review is expected before deployment
- Multiple subtasks can be parallelized (backend API + frontend pages simultaneously)

## Team Roles (3-person squad)

| Role | Responsibility | Working Directory |
|------|---------------|-------------------|
| **jl_lead** (you) | Requirements analysis, API spec, task decomposition, QA oversight, final deployment | Global |
| **jl_php** | Backend API, DB schema, JWT/auth, controller logic | `src/api/` + `src/config/` |
| **jl_ui** | Frontend pages, layui components, Ajax calls, responsive design | `src/public/` |
| **jl_qa** | Code review, security scan, integration testing | `review-reports/` |

## Step 0 — Environment Bootstrap

Initialize the project structure:

```
docs/                    # Task board + API specs
  task_board.json        # JSON task tracking
  api-spec.json          # API endpoint specifications
review-reports/
  issue-log.md           # QA review findings
src/
  api/                   # PHP backend (jl_php)
  config/                # DB schema + .env
  public/                # Frontend pages (jl_ui)
```

Initialize `docs/task_board.json`:
```json
{
  "project": "project-name",
  "version": "1.0.0",
  "tasks": []
}
```

Initialize `src/config/.env`:
```ini
DB_HOST=localhost
DB_PORT=3306
DB_NAME=webapp_db
DB_USER=webapp
DB_PASS=webapp_password_123
WEB_BASE_URL=http://localhost
DEPLOY_TEST_PATH=/var/www/html
JWT_SECRET=your-secret-key-here
JWT_EXPIRE=86400
SITE_NAME=Your Site Name
```
JWT_EXPIRE=86400
SITE_NAME=Your Site Name
```

## Step 1 — Requirements & API Specification

1. Parse user requirements into RESTful API endpoints
2. Write API spec to `docs/api-spec.json` with:
   - Endpoint path + HTTP method
   - Request format (body, headers, params)
   - Response format (layui-compatible: `{"code":0, "msg":"success", "data":{...}}`)
3. Create tasks in `task_board.json`, assign to jl_php and jl_ui
4. Set initial status to `TODO`

**API Response Format (layui-compatible):**
```json
{ "code": 0, "msg": "success", "data": { ... } }
// For table rendering:
{ "code": 0, "msg": "success", "count": 100, "data": [ ... ] }
```

## Step 2 — Parallel Dispatch (Backend + Frontend)

Dispatch jl_php and jl_ui simultaneously with complete context:

### Dispatch Template for jl_php:
```
- Work directory: ONLY src/api/ and src/config/
- Read DB credentials from src/config/.env (NEVER hardcode)
- Use PDO prepared statements for ALL database queries
- Use JWT (HS256) or session-based auth
- Output: layui-compatible JSON format
- Create DB schema (schema.sql) with default admin user
- After completion: update task_board.json status to REVIEW
```

### Dispatch Template for jl_ui:
```
- Work directory: ONLY src/public/
- Use layui v2.9+ — CDN IS PROHIBITED. Download all assets locally first (see pitfall below).
- Store token in localStorage
- All API calls carry: Authorization: Bearer <token>
- Verify login status on protected pages, redirect to login.php if not authenticated
- After completion: update task_board.json status to REVIEW
```

## Step 3 — QA Review Cycle

When tasks reach `REVIEW` status:

1. Dispatch jl_qa for code review, OR perform manual review as lead
2. QA checks:
   - **Offline Compliance (MANDATORY first check):**
     - Search ALL HTML/JS/CSS for CDN references (cdnjs, unpkg, cdnjs, cdn.jsdelivr.net, googleapis, fonts.gstatic, bootcdn, lfcdn)
     - If ANY CDN found → IMMEDIATE REJECT. No exceptions.
     - All external assets must be downloaded to `src/public/` and referenced via relative paths
   - **Security:** SQL injection (PDO prepared), XSS (textContent vs innerHTML), JWT signature, password hashing
   - **Integration:** Frontend data paths match backend response structure exactly
   - **Logic:** Login flow, token verification, logout flow
   - **Code Quality:** Strict Types, error handling, no hardcoded credentials

### Common QA Rejection Patterns (Pitfalls)

| # | Issue | Severity | Fix |
|---|-------|----------|-----|
| 1 | Account enumeration via separate error messages | High | Return unified "Invalid credentials" for both user-not-found and wrong-password |
| 2 | JWT secret uses `random_bytes()` as fallback | High | Use stable default string; require override in production .env |
| 3 | Frontend data path mismatch (`d.users` vs `d.stats.total_users`) | Critical | Always verify exact JSON path between backend response and frontend consumption |
| 4 | Hardcoded DB credentials in PHP source | Critical | Read from .env only |
| 5 | Missing input validation on API endpoints | High | Validate all user inputs before DB queries |
| 6 | JWT token lacks `jti` (JWT ID) | High | Include `'jti' => bin2hex(random_bytes(16))` in login payload so logout can blacklist the exact token |
| 7 | `TOKEN_KEY` / `USER_KEY` defined AFTER `localStorage.getItem()` | Critical | Define constants BEFORE any localStorage access on page load |
| 8 | Apache ignores `Authorization` header | Medium | Use query string fallback: check `$_GET['token']` before `$_SERVER['HTTP_AUTHORIZATION']` |
| 9 | jQuery AJAX wrapper only handles `$.ajax(options)` | Medium | Handle both `$.ajax(url, options)` and `$.ajax(options)` calling conventions |
| 10 | Frontend API paths don't match deployed files | Critical | Deployed paths like `/api/verify.php` must match frontend `url: '/api/verify.php'` — not `/api/auth/verify` |

### Handling Rejections

**When QA returns REJECTED:**
- Read the issue log in `review-reports/issue-log.md`
- Patch issues directly (faster than re-dispatching for targeted fixes)
- Update task_board.json status back to REVIEW
- Re-submit for QA

**When QA returns PASS:**
- Update task_board.json status to DONE
- Proceed to deployment

## Step 4 — Deployment (Lead Executes)

When ALL tasks are DONE, deploy to test environment:

### Phase 1: Database Setup
```bash
# Import schema
mysql -u webapp -p webapp_db < src/config/schema.sql
```

### Phase 2: Clean Deployment
```bash
# Read DEPLOY_TEST_PATH from .env (default: /var/www/html)
# Clear existing contents (may need sudo for pre-existing files)
sudo rm -rf /var/www/html/*
# Copy src/ contents directly (NO extra directories)
sudo cp -r src/* /var/www/html/

# ⚠️ CRITICAL: Frontend files from src/public/ end up at /var/www/html/public/
#    but they MUST be at the web root /var/www/html/
sudo mv /var/www/html/public/* /var/www/html/ 2>/dev/null || true
sudo rmdir /var/www/html/public 2>/dev/null || true
```

### Phase 3: Linux Permissions
```bash
# Owner/Group: web server user
chown -R www-data:www-data /var/www/html/
# Directories: 755
find /var/www/html/ -type d -exec chmod 755 {} \;
# Files: 644
find /var/www/html/ -type f -exec chmod 644 {} \;

# ⚠️ Pitfall: after `cp -r`, some files may retain 600 permissions
#    (especially if the source was created by a subagent with umask)
#    Fix explicitly:
sudo chmod 644 /var/www/html/api/*.php
sudo chmod 644 /var/www/html/config/.env
sudo chmod 644 /var/www/html/login.php /var/www/html/index.php
```

### Phase 4: API Routing (.htaccess)
```bash
# Deploy .htaccess for Apache mod_rewrite (single-entry router pattern)
sudo cp src/api/.htaccess /var/www/html/api/.htaccess
sudo chmod 644 /var/www/html/api/.htaccess
```

**api/.htaccess template:**
```apache
RewriteEngine On
RewriteBase /api/
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ router.php [QSA,L]
```

## Task Board Workflow

```
TODO → IN_PROGRESS → REVIEW → (PASS → DONE)
                          ↘ (REJECTED → patch → REVIEW)
```

## Integration with Other Skills

- **subagent-driven-development:** This workflow IS the subagent-driven approach adapted for full-stack LAMP
- **requesting-code-review:** The QA review step follows this skill's security scanning patterns
- **lamp-stack-installation:** Prerequisite for setting up the server environment

## Pitfalls

- **Never dispatch a subagent to review its OWN work** — always use a separate reviewer (jl_qa or manual)
- **Frontend-backend data path mismatch is the #1 silent failure** — always verify the exact JSON structure
- **Don't skip the .env check** — JWT_SECRET must be set or the app breaks on restart
- **Account enumeration is a real security vulnerability** — never differentiate "user not found" from "wrong password"
- **Deploy to test path, not production** — always read DEPLOY_TEST_PATH from .env
- **Cron watchdog for long-running subagents** — set up monitoring every 3 minutes, rebuild if stuck for 6+ minutes
- **Frontend API paths must match deployed files exactly** — e.g., `/api/verify.php` not `/api/auth/verify`
- **JWT tokens must include `jti` for proper logout/blacklisting** — without it, logout generates a random jti that never matches
- **Apache does NOT pass Authorization header to PHP** — always use query string fallback for token passing
- **jQuery AJAX wrapper must handle both calling conventions** — `$.ajax(url, options)` AND `$.ajax(options)`
- **`.env` parsing: `parse_ini_string($content, true)` FAILS for flat `.env` files** — the second param `true` assumes section headers `[section]`. Use `parse_ini_string($content)` (no second param) or `parse_ini_string($content, false)` for flat key=value files.
- **Global function called as `self::methodName()` causes fatal error** — when a subagent creates a bare global function (not inside a class), calling it as `self::generateJwt()` or `self::verifyJwt()` throws "Using $this when not in object context". Must call as bare `generateJwt()`.
- **layui `minlength` validator: `lay-verify="required|minlength[3]"` is INVALID** — layui does not support `minlength[X]` in lay-verify. Use `lay-verify="required"` + HTML `minlength="3"` attribute.
- **layui table format: `{code:0, msg:"success", count:N, data:[...]}` — `res.data` is the ARRAY, not an object** — never read `res.data.count` (undefined). Read `res.count` directly. The `data` field is the row array.
- **`src/public/` files land at `/var/www/html/public/` after `cp -r src/*`** — must `mv /var/www/html/public/* /var/www/html/` then `rmdir /var/www/html/public`. Same for any other subdirectories under `src/` (e.g., `assets/`).
- **Ubuntu MySQL `root` uses `auth_socket`** — `mysql -u root` fails with "Access denied". Must use `sudo mysql` instead.
- **`chmod` on `/var/www/html/` root may be denied if owned by root** — use `cd /var/www/html && sudo find . ...` to operate inside the directory, not on the parent.
- **Subagent completes but produces ZERO output** — a subagent can finish without error yet create no files (e.g., jl_ui got stuck on file move and returned nothing). After any subagent completes, ALWAYS verify the expected files exist before proceeding. If files are missing, do NOT wait for another watchdog cycle — intervene immediately and create the files manually.
- **Third-party library downloads land in versioned directories** — e.g., `layui-v2.9.22/layui/` not `layui/`. After any download, flatten the directory: move contents from `versioned-dir/lib/` to `lib/` and remove the versioned wrapper. Always check the actual directory structure before writing HTML/JS that references these assets.
- **Manual frontend fallback for jl_ui failures** — if jl_ui produces no HTML/JS files, jl_lead should create them directly rather than re-dispatching. This saves 5+ minutes. Create all 4 files: `login.html`, `index.html`, `table-demo.html`, `js/common.js` in one batch.
- **`require_once` in API files causes the included file's endpoint logic to execute** — when `dashboard.php` does `require_once verify.php`, verify.php's full endpoint logic (including `Db::success()` output and `exit()`) runs, so the API-specific code below never executes. FIX: extract shared JWT functions (decodeJwt, getJwtToken, isJwtBlacklisted, addToJwtBlacklist, validateJwtToken) into a separate `config/auth.php` utility file. Each API then `require_once '../config/auth.php'` and calls `validateJwtToken()` for auth. Keep `verify.php` as a thin wrapper only.
- **`Db::success()` double-wraps JSON response** — when `success()` builds a result array then passes it to `jsonResponse()` which wraps it in another `data` layer, the frontend gets `{"code":0,"msg":"...","data":{"code":0,"msg":"...","data":...}}` instead of the expected flat structure. FIX: `success()` and `error()` should output JSON directly (echo + exit) instead of calling `jsonResponse()`. Use `$count > 0 && is_array($data)` to decide between table format `{code, msg, count, data}` and general format `{code, msg, data}`.
- **`hash_equals()` throws TypeError when `base64_decode()` returns false** — when JWT signature is invalid, `base64_decode($sig, true)` returns `false`, and `hash_equals($expected, false)` throws "Argument #2 must be of type string". FIX: always check `$actualSignature === false || !hash_equals(...)` with the false check first.
- **Database table schema mismatch from previous projects** — `token_blacklist` from a prior project had different columns (`expires_at` vs `expired_at`, extra `id`/`created_at` columns). Always `DESCRIBE` the table after import and verify column names match the PHP code before testing.
- **OPcache stale bytecode after file updates** — Apache may still serve old cached PHP bytecode after updating files. After any PHP source change, restart Apache (`sudo systemctl restart apache2`) or clear OPcache. This is especially important when deploying incremental fixes.
- **`require_once verify.php` in other API files causes verify's endpoint logic to execute first** — when `dashboard.php` or `users.php` does `require_once verify.php`, verify.php's full endpoint logic (including `Db::success()` output and `exit()`) runs, so the API-specific code below never executes. FIX: extract shared JWT functions (decodeJwt, getJwtToken, isJwtBlacklisted, addToJwtBlacklist, validateJwtToken) into a separate `config/auth.php` utility file. Each API then `require_once '../config/auth.php'` and calls `validateJwtToken()` for auth, keeping verify.php as a thin wrapper.
- **`Db::success()` double-wraps JSON response** — when `success()` builds a result array then passes it to `jsonResponse()` which wraps it in another `data` layer, the frontend gets `{"code":0,"msg":"...","data":{"code":0,"msg":"...","data":...}}` instead of the expected flat structure. FIX: `success()` and `error()` should output JSON directly (echo + exit) instead of calling `jsonResponse()`. Use `$count > 0 && is_array($data)` to decide between table format `{code, msg, count, data}` and general format `{code, msg, data}`.
- **`hash_equals()` throws TypeError when `base64_decode()` returns false** — when JWT signature is invalid, `base64_decode($sig, true)` returns `false`, and `hash_equals($expected, false)` throws "Argument #2 must be of type string". FIX: always check `$actualSignature === false || !hash_equals(...)` with the false check first.
- **Database table schema mismatch from previous projects** — `token_blacklist` from a prior project had different columns (`expires_at` vs `expired_at`, extra `id`/`created_at` columns). Always `DESCRIBE` the table after import and verify column names match the PHP code before testing.
- **OPcache stale bytecode after file updates** — Apache may still serve old cached PHP bytecode after updating files. After any PHP source change, restart Apache (`sudo systemctl restart apache2`) or clear OPcache. This is especially important when deploying incremental fixes.
- **Apache `AllowOverride` may block `.htaccess`** — if API routes return 404 despite `mod_rewrite` being enabled, check `/etc/apache2/sites-enabled/000-default.conf` for `AllowOverride All` in the document root `<Directory>` block. Without it, `.htaccess` is ignored.
- **Dispatch template contradiction with jl_ui SOUL.md** — the dispatch template must NEVER say "CDN or local" for layui. jl_ui's SOUL.md explicitly forbids all CDN usage. The template must say "CDN IS PROHIBITED. Download all assets locally." If the template contradicts a subagent's SOUL.md, the subagent will ignore its own rules and use CDN anyway. Always verify dispatch templates align with subagent constraints before sending.
- **QA must check offline compliance BEFORE any other check** — a subagent can produce perfect functional code but still fail the fundamental offline requirement. QA's first check must be a blanket CDN grep across all HTML/JS/CSS. If any CDN found, reject immediately without proceeding to security or integration checks. This saves review cycles and enforces the constraint at the gate.
- **Task status trap: tasks can get stuck in REVIEW when they should be DONE** — after subagent confirms completion and the lead verifies the work, the lead must actively update task status to DONE before proceeding to deployment. Do not wait for a separate QA review cycle if the work has already been verified. Stale REVIEW status blocks deployment. Always check `docs/task_board.json` for all DONE statuses before starting the deployment process.
- **Deployment must include pre-deployment offline verification gate** — before any deployment stage, run CDN scan, external URL scan, and local file integrity checks. If any gate fails, abort deployment immediately. See `lamp-deployment` skill for the gate procedure.
