#!/bin/bash
# deploy.sh - 標準化佈署腳本
# 用途：將 src/ 內容佈署到測試環境
# 規範：src/public/ 的內容必須展開到目標根目錄，不能多出一層 public/

set -e

# 讀取環境變數（從腳本所在目錄的 src/config/.env 讀取）
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
ENV_FILE="$SCRIPT_DIR/src/config/.env"
if [ ! -f "$ENV_FILE" ]; then
    echo "ERROR: src/config/.env not found"
    exit 1
fi
source "$ENV_FILE"

DEPLOY_PATH="${DEPLOY_TEST_PATH}"

if [ -z "$DEPLOY_PATH" ]; then
    echo "ERROR: DEPLOY_TEST_PATH not set in src/config/.env"
    exit 1
fi

echo "=== 第一階段：清空測試環境 ==="
rm -rf "$DEPLOY_PATH"/*
rm -rf "$DEPLOY_PATH"/.[!.]* 2>/dev/null || true
echo "已清空 $DEPLOY_PATH"

echo "=== 第二階段：複製檔案 ==="
# 1. 複製 src/api/ -> 目標/api/
cp -r "$SCRIPT_DIR/src/api" "$DEPLOY_PATH/"
echo "已複製 src/api/"

# 2. 複製 src/config/ -> 目標/config/
cp -r "$SCRIPT_DIR/src/config" "$DEPLOY_PATH/"
echo "已複製 src/config/"

# 3. 複製 src/public/* -> 目標根目錄 (展開，不留 public/ 目錄)
# 注意：cp 不會遞迴複製子目錄，必須手動處理 css/、js/ 等子目錄
cp "$SCRIPT_DIR/src/public/"* "$DEPLOY_PATH/" 2>/dev/null || true
# 複製子目錄（css/, js/ 等）
for dir in "$SCRIPT_DIR/src/public/"*/; do
    [ -d "$dir" ] || continue
    dirname=$(basename "$dir")
    cp -r "$dir" "$DEPLOY_PATH/$dirname/"
done
# 複製隱藏檔案（如 .htaccess）
cp -a "$SCRIPT_DIR/src/public/."[!.]* "$DEPLOY_PATH/" 2>/dev/null || true
echo "已複製 src/public/ (展開到根目錄)"

echo "=== 第三階段：權限配置 ==="
# 檢查 www-data 是否存在，不存在則用 apache
WEB_USER=$(getent passwd www-data > /dev/null 2>&1 && echo "www-data" || echo "apache")
chown -R "$WEB_USER:$WEB_USER" "$DEPLOY_PATH"
find "$DEPLOY_PATH" -type d -exec chmod 755 {} \;
find "$DEPLOY_PATH" -type f -exec chmod 644 {} \;
echo "已設定權限 (Owner: $WEB_USER)"

echo "=== 佈署完成 ==="
echo "目標路徑: $DEPLOY_PATH"
echo "檔案列表:"
find "$DEPLOY_PATH" -type f | sort
