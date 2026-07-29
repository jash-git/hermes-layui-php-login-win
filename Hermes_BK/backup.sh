#!/bin/bash
# Backup Hermes skills and memories to /home/vblinux/Hermes_BK/
# Called by agent whenever skills/memories are added, modified, or deleted
# Also runnable standalone for full backup

BK_BASE="/home/vblinux/Hermes_BK"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)

# Ensure backup directories exist
mkdir -p "$BK_BASE/skills" "$BK_BASE/memories" "$BK_BASE/global_skills" "$BK_BASE/global_memories"

echo "=== Hermes Backup at $TIMESTAMP ==="

# --- Profile-level: jl_lead skills ---
if [ -d "/home/vblinux/.hermes/profiles/jl_lead/skills" ]; then
    rm -rf "$BK_BASE/skills/jl_lead"
    cp -r "/home/vblinux/.hermes/profiles/jl_lead/skills" "$BK_BASE/skills/jl_lead"
    echo "[OK] jl_lead skills backed up"
fi

# --- Profile-level: jl_lead memories ---
if [ -d "/home/vblinux/.hermes/profiles/jl_lead/memories" ]; then
    rm -rf "$BK_BASE/memories/jl_lead"
    cp -r "/home/vblinux/.hermes/profiles/jl_lead/memories" "$BK_BASE/memories/jl_lead"
    echo "[OK] jl_lead memories backed up"
fi

# --- Global skills ---
if [ -d "/home/vblinux/.hermes/skills" ]; then
    rm -rf "$BK_BASE/global_skills"
    cp -r "/home/vblinux/.hermes/skills" "$BK_BASE/global_skills"
    echo "[OK] global skills backed up"
fi

# --- Global memories ---
if [ -d "/home/vblinux/.hermes/memories" ]; then
    rm -rf "$BK_BASE/global_memories"
    cp -r "/home/vblinux/.hermes/memories" "$BK_BASE/global_memories"
    echo "[OK] global memories backed up"
fi

# --- config.yaml ---
if [ -f "/home/vblinux/.hermes/config.yaml" ]; then
    cp "/home/vblinux/.hermes/config.yaml" "$BK_BASE/config.yaml"
    echo "[OK] config.yaml backed up"
fi

# --- Profile config.yaml ---
if [ -f "/home/vblinux/.hermes/profiles/jl_lead/config.yaml" ]; then
    cp "/home/vblinux/.hermes/profiles/jl_lead/config.yaml" "$BK_BASE/config_jl_lead.yaml"
    echo "[OK] jl_lead config.yaml backed up"
fi

# --- Profile SOUL.md files (all profiles) ---
mkdir -p "$BK_BASE/人格檔"
for profile_dir in /home/vblinux/.hermes/profiles/*/; do
    profile_name=$(basename "$profile_dir")
    if [ -f "$profile_dir/SOUL.md" ]; then
        rm -f "$BK_BASE/人格檔/${profile_name}_SOUL.md"
        cp "$profile_dir/SOUL.md" "$BK_BASE/人格檔/${profile_name}_SOUL.md"
        echo "[OK] ${profile_name} SOUL.md backed up"
    fi
done

# --- Global SOUL.md (if any) ---
if [ -f "/home/vblinux/.hermes/SOUL.md" ]; then
    rm -f "$BK_BASE/人格檔/global_SOUL.md"
    cp "/home/vblinux/.hermes/SOUL.md" "$BK_BASE/人格檔/global_SOUL.md"
    echo "[OK] global SOUL.md backed up"
fi

echo "=== Backup complete ==="
