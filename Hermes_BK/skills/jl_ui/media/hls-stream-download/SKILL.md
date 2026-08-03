---
name: hls-stream-download
description: 從網頁播放器抓取 m3u8 串流、下載所有片段並合併成 MP4 的完整流程
---

# HLS Stream Download

從網頁播放器抓取 m3u8 串流、驗證時長、下載所有片段並合併成 MP4。

## 觸發條件
- 用戶要求從網頁下載影片/戲劇
- 需要抓取 m3u8 串流並轉存為 MP4
- 需要處理斷點續傳和重試

## 步驟

### 1. 瀏覽網頁並切換片源
1. 使用 `browser_navigate` 打開目標網址
2. 使用 `browser_snapshot` 取得頁面快照
3. 找到片源切換按鈕（通常標示為「片源1」、「片源2」等）
4. 逐一點擊每個片源（`browser_click`）

### 2. 檢查每個片源的影片時長
1. 點擊片源後，使用 `browser_console` 執行：
   ```javascript
   document.querySelector('video')?.duration || 'no video yet'
   ```
2. 若時長大於 1800 秒（30分鐘），則該片源符合條件
3. 若不符合，繼續點擊下一個片源

### 3. 取得 m3u8 URL
1. 對符合條件的片源，使用 `browser_console` 執行：
   ```javascript
   const video = document.querySelector('video');
   video ? JSON.stringify({src: video.src, currentSrc: video.currentSrc}) : 'no video tag'
   ```
2. 從結果中取得 m3u8 URL

### 4. 分析 m3u8 串流
1. 使用 `curl` 下載 m3u8 主清單：
   ```bash
   curl -s -o /tmp/m3u8_master.m3u8 "<master_url>"
   ```
2. 檢查是否為多質量選擇（指向另一個 m3u8），若是則跟進
3. 下載實際片段清單：
   ```bash
   curl -s -o /tmp/m3u8_segments.m3u8 "<segment_url>"
   ```
4. 統計片段數和總時長：
   ```bash
   grep -c '^#EXTINF:' /tmp/m3u8_segments.m3u8
   grep '^#EXTINF:' /tmp/m3u8_segments.m3u8 | awk -F: '{sum += $2} END {print "Total segments: " NR ", Total duration: " sum " seconds (" sum/60 " minutes)"}'
   ```

### 5. 下載並合併
1. 建立下載腳本 `/tmp/download_hls.py`（參考以下模板）
2. 執行下載：
   ```bash
   python3 /tmp/download_hls.py 2>&1
   ```
3. 使用 `terminal(background=true, notify_on_complete=true)` 執行
4. 使用 `process(action='wait')` 等待完成

### 6. 驗證 MP4 檔案
1. 使用 `ffprobe` 驗證：
   ```bash
   ffprobe -v error -show_entries format=duration,size -show_entries format=format_name -of default=noprint_wrappers=1 "<output_file>"
   ```
2. 確認時長和格式正確

### 7. 清理暫存
1. 詢問用戶是否清理暫存資料
2. 若同意，執行：
   ```bash
   rm -rf /tmp/hls_segments /tmp/m3u8_playlist.m3u8 /tmp/m3u8_master.m3u8 /tmp/m3u8_segments.m3u8 /tmp/download_hls.py
   ```

## 下載腳本模板

```python
#!/usr/bin/env python3
"""HLS downloader with resume and retry."""
import os, sys, time, subprocess, re
from urllib.parse import urljoin

M3U8_URL = "<m3u8_url>"
BASE_URL = "<base_url>"
OUTPUT_DIR = "/tmp/hls_segments"
OUTPUT_FILE = os.path.expanduser("~/drama_episode1.mp4")
MAX_RETRIES = 10
RETRY_DELAY = 5

def parse_m3u8(url):
    result = subprocess.run(["curl", "-s", "--max-time", "30", "-o", "-", url],
                          capture_output=True, text=True)
    if result.returncode != 0:
        return None
    content = result.stdout
    if "#EXTM3U" not in content:
        if content.strip().endswith(".m3u8") or "/hls/" in content.strip():
            new_url = urljoin(url, content.strip())
            return parse_m3u8(new_url)
        return None
    segments = []
    current_duration = None
    for line in content.split('\n'):
        line = line.strip()
        if line.startswith('#EXTINF:'):
            match = re.search(r'#EXTINF:(\d+\.?\d*)', line)
            if match:
                current_duration = float(match.group(1))
        elif line.startswith('#') or line == '':
            continue
        else:
            segments.append((line, current_duration))
            current_duration = None
    return segments

def download_segment(url, output_path, max_retries=MAX_RETRIES):
    for attempt in range(1, max_retries + 1):
        result = subprocess.run(
            ["curl", "-s", "--max-time", "60", "--retry", "3", "--retry-delay", "2",
             "-o", output_path, url],
            capture_output=True, text=True)
        if result.returncode == 0 and os.path.exists(output_path) and os.path.getsize(output_path) > 0:
            return True
        if attempt < max_retries:
            time.sleep(RETRY_DELAY)
    return False

def verify_segment(path):
    if not os.path.exists(path):
        return False
    try:
        with open(path, 'rb') as f:
            return f.read(1) == b'\x47'
    except:
        return False

def main():
    os.makedirs(OUTPUT_DIR, exist_ok=True)
    segments = parse_m3u8(M3U8_URL)
    if not segments:
        sys.exit(1)
    
    downloaded = []
    for i, (filename, duration) in enumerate(segments):
        local_name = filename.split('?')[0] if '?' in filename else filename
        local_path = os.path.join(OUTPUT_DIR, local_name)
        
        if os.path.exists(local_path) and verify_segment(local_path):
            downloaded.append(local_path)
            continue
        
        print(f"[{i+1}/{len(segments)}] Downloading: {filename[:60]}...")
        if download_segment(urljoin(BASE_URL, filename), local_path):
            if verify_segment(local_path):
                downloaded.append(local_path)
                print(f"  [✓] ({os.path.getsize(local_path)} bytes)")
            else:
                print(f"  [✗] Invalid segment")
        else:
            print(f"  [✗] Failed")
    
    # Merge with ffmpeg
    list_file = os.path.join(OUTPUT_DIR, "filelist.txt")
    with open(list_file, 'w') as f:
        for seg in downloaded:
            f.write(f"file '{seg}'\n")
    
    cmd = ["ffmpeg", "-y", "-f", "concat", "-safe", "0", "-i", list_file,
           "-c", "copy", "-movflags", "+faststart", OUTPUT_FILE]
    result = subprocess.run(cmd, capture_output=True, text=True, timeout=3600)
    
    if result.returncode == 0:
        print(f"[✓] Done: {OUTPUT_FILE} ({os.path.getsize(OUTPUT_FILE)/(1024*1024):.1f} MB)")
    else:
        print(f"[!] FFmpeg error: {result.stderr[-500:]}")

if __name__ == "__main__":
    main()
```

## 注意事項
- 某些串流有 hash 驗證，必須保留完整 URL（包含 ?hash=...）
- 部分網站有反爬蟲機制，可能需要調整 curl 參數
- 下載過程可能很長（756 個片段約需 10-20 分鐘），使用 background 模式
- 腳本已內建斷點續傳：已下載的 .ts 檔案會被跳過
- 每個片段最多重試 10 次，每次間隔 5 秒
- 合併前驗證每個片段的 MPEG-TS magic byte (0x47)
