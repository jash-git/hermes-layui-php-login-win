---
name: hermes-backup
description: "Hermes 備份流程 — 任何技能或記憶的增刪改操作後，自動執行備份至 /home/vblinux/Hermes_BK。"
version: "1.0.0"
author: "jl_lead"
license: MIT
platforms: [linux]
metadata:
  hermes:
    tags: [backup, iron-rule, hermes, skill-management, memory]
---

# Hermes 備份鐵律 (Backup Iron Rule)

## 觸發條件
以下任何操作完成後，**必須立即**執行備份：
- `memory` 工具：add、replace、remove 任何動作
- `skill_manage` 工具：create、patch、edit、delete、write_file、remove_file 任何動作
- 人格檔案（SOUL.md）任何修改
- 使用者明確要求備份

## 執行步驟

### 1. 執行備份腳本
```bash
bash /home/vblinux/Hermes_BK/backup.sh
```

### 2. 確認備份成功
檢查 `exit_code == 0`。預期輸出：
```
=== Hermes Backup at YYYYMMDD_HHMMSS ===
[OK] jl_lead skills backed up
[OK] jl_lead memories backed up
[OK] global skills backed up
[OK] global memories backed up
[OK] config.yaml backed up
[OK] jl_lead config.yaml backed up
=== Backup complete ===
```

### 3. 回報使用者
確認備份完成。

## 備份路徑
- jl_lead profile skills → `/home/vblinux/Hermes_BK/skills/jl_lead/`
- jl_lead profile memories → `/home/vblinux/Hermes_BK/memories/jl_lead/`
- global skills → `/home/vblinux/Hermes_BK/global_skills/`
- global memories → `/home/vblinux/Hermes_BK/global_memories/`
- 人格檔 → `/home/vblinux/Hermes_BK/人格檔/`
- config.yaml → `/home/vblinux/Hermes_BK/config.yaml`

## 注意事項
- 備份失敗時**必須回報使用者，不可忽略**
- 備份是覆蓋式複製，非增量
- 此鐵律寫入人格檔案，每次啟動自動載入

## Pitfalls
- 備份腳本路徑是 `/home/vblinux/Hermes_BK/backup.sh`，若在其他環境請確認路徑是否存在
- 備份腳本必須可執行（`chmod +x`）
- 如果備份腳本不存在，先確認路徑並回報使用者，不要跳過