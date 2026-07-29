# QA Rejection Patterns

Documented QA rejection patterns from project reviews. Use as a checklist for future code reviews.

## Critical Issues (Must Fix Before Merge)

### Data Path Mismatch
- **Symptom:** Frontend always shows `--` for statistics/dashboard data
- **Root cause:** Frontend reads `res.data.users` but backend returns `res.data.stats.total_users`
- **Fix:** Verify API response structure matches frontend expectations exactly
- **Checklist:** Map every API field to its frontend consumer path

### API Returns Empty Body on 500
- **Symptom:** `curl` returns empty body with HTTP 500
- **Root cause:** PHP fatal error, error output suppressed by Apache
- **Fix:** Check `/var/log/apache2/error.log` for PHP fatal errors

## Medium Issues (Security / Reliability)

### Account Enumeration via Error Messages
- **Symptom:** Different error messages for "account not found" vs "wrong password"
- **Risk:** Attackers can enumerate valid usernames
- **Fix:** Return unified message "帳號或密碼錯誤" for ALL login failures
- **Defense:** Also run `password_verify()` on a dummy hash when account doesn't exist (timing attack prevention)

### JWT Key Instability
- **Symptom:** All tokens become invalid after server restart
- **Root cause:** `JWT_SECRET` defaults to `bin2hex(random_bytes(32))` when not in .env
- **Fix:** Use a fixed default value in code, require .env override in production
- **Checklist:** Verify `.env` contains `JWT_SECRET`

### .env Path Resolution After Deployment
- **Symptom:** `Access denied for user 'webapp'@'localhost' (using password: NO)`
- **Root cause:** Code uses `dirname(__DIR__, 2) . '/src/config/.env'` which breaks after deployment
- **Fix:** Use `__DIR__ . '/../config/.env'` (relative to the PHP file)
- **Checklist:** Test .env path in both dev and deployed environments

## Low Issues (Best Practices)

### Code Duplication
- **Symptom:** `extractToken()` and `loadEnv()` duplicated across multiple controllers
- **Fix:** Extract to a shared utility class

### Table API Placeholder
- **Symptom:** `table.render` references `/api/activity/list` which doesn't exist
- **Fix:** Document as "future work" or return empty data array

### localStorage Token Risk
- **Symptom:** JWT stored in `localStorage` (vulnerable to XSS)
- **Mitigation:** Add CSP headers, consider httpOnly cookies for production