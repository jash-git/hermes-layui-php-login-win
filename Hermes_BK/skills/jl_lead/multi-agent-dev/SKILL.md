---
name: multi-agent-dev
description: "Orchestrate multi-agent development with delegation, cron watchdog monitoring, QA review cycle, and revision management."
version: 1.0.0
author: jl_lead
tags: [delegation, multi-agent, qa, workflow, cron]
---

# Multi-Agent Development Skill

Orchestrate a team of specialized subagents (frontend, backend, QA) through a complete development lifecycle.

## Team Roles

| Role | Responsibility | Working Directory |
|------|---------------|-------------------|
| `jl_php` | PHP 8 API, DB Schema, JWT auth | `src/api/`, `src/config/` |
| `jl_ui` | layui v2.9+ frontend pages | `src/public/` |
| `jl_qa` | Code review, security audit | `review-reports/` |

## Workflow

### Step 1: Environment Bootstrap

Check and initialize directory structure:
- `docs/` — task board + API specs
- `src/api/` — backend code
- `src/config/` — DB schema + env
- `src/public/` — frontend pages
- `review-reports/` — QA reports

Initialize:
- `docs/task_board.json` with task entries
- `review-reports/issue-log.md` with markdown table header
- `src/config/.env` with connection settings

### Step 2: Requirement Analysis & Dispatch

1. Read existing `task_board.json` and `issue-log.md`
2. Check for duplicate/completed work (avoid blind rework)
3. Create tasks in `task_board.json` with status `TODO`
4. Dispatch subagents via `delegate_task`

### Step 3: Cron Watchdog Monitoring

Create a cron job that checks task status every 30 minutes:
- Monitors `docs/task_board.json` for state changes
- If a task is stuck (no updates for 10+ minutes): report status
- If status changes to `REVIEW`: trigger QA dispatch
- If status changes to `REJECTED`: dispatch revision to original assignee

### Step 4: QA Review Cycle

When tasks reach `REVIEW` status:
1. Dispatch `jl_qa` for code review
2. QA reads all source files and produces a report
3. QA updates `task_board.json`:
   - `DONE` — if all checks pass
   - `REJECTED` — if issues found, with specific problem IDs in `review_result`
4. QA writes detailed report to `review-reports/issue-log.md`

### Step 5: Revision Loop

When tasks are `REJECTED`:
1. Read the rejection report from `issue-log.md`
2. Identify specific issues by ID (e.g., `[T001-P1]`)
3. Fix issues directly using `patch` (faster than re-dispatching for small fixes)
4. If major rework needed, re-dispatch to original assignee
5. Update task status back to `REVIEW`
6. Re-trigger QA review

### Step 6: Deployment

When all tasks are `DONE`:
1. Execute database setup (SQL import)
2. Clear and deploy code
3. Configure Linux permissions (www-data ownership, 755/644)
4. Verify deployment

## Task Board Format

```json
{
  "project": "project-name",
  "version": "1.0.0",
  "tasks": [
    {
      "id": "T001",
      "title": "Task title",
      "assignee": "jl_php",
      "status": "TODO",
      "priority": "high",
      "description": "Detailed description",
      "created_at": "2026-07-27T21:40:00Z",
      "completed_at": "2026-07-27T22:00:00Z",
      "reviewed_at": "2026-07-27T22:15:00Z",
      "review_result": "PASS"
    }
  ]
}
```

Status values: `TODO` → `IN_PROGRESS` → `REVIEW` → `DONE` / `REJECTED`

## Pitfalls

### Cron Watchdog Delay

Subagents may take 10+ minutes to complete. The watchdog should use a 30-minute interval, not 3 minutes, to avoid premature failure detection.

### Manual QA Review

If a QA subagent doesn't return in time, perform manual code review yourself. Read all source files, check security concerns, verify API contract compliance, and update task status accordingly.

### File Path Changes After Deployment

Code paths that work in the development directory structure may break after deployment. Always use `__DIR__` relative paths in PHP code, never `dirname(__DIR__, N)` which assumes a specific project layout.

### Sibling Subagent File Conflicts

When multiple subagents modify the same file (e.g., `task_board.json`), use `terminal` to read the latest version before writing. The `read_file` tool may return stale content if a sibling subagent modified it.

### Rejected Tasks Need Revision Notes

When rejecting tasks, always include:
- Specific problem IDs (e.g., `[T001-P1]`)
- File locations (path + line numbers)
- Severity level (Critical/Medium/Low)
- Concrete fix suggestions

This enables faster revision cycles.

## Dispatch Prompt Template

When dispatching a subagent, include these constraints:

```
⚠️ 團隊目錄與職責約束 (主管禁令)：
1. 請嚴格在指定目錄產出檔案（jl_php 僅限 src/api/ 與 src/config/；jl_ui 僅限 src/public/）
2. 連線一律解析 src/config/.env，嚴禁在程式碼中硬編碼帳號密碼
3. 嚴禁隨意建立非必要的子目錄或臨時檔
4. 完成後請將 docs/task_board.json 中你的 Task (T00X) 狀態更新為 REVIEW
```
