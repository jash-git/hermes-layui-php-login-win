使用 Hermes AI agent 在LINUX建立layui+PHP簡易登入後台雛形 和 CodeX修改SQL讓他能在WINDOWS輕易佈署(hermes-layui-php-login-win)

環境硬體需求:AMD MAX+395
環境軟體需求(本地大模型都是使用):WIN11+LM Studio+Qwen3.6-35B-A3B

程式碼:
    01.LINUX版本
    02.WINDOWS版本
其他:
    Hermes的人格檔
	Hermes的記憶檔
	Hermes的技能檔
	
///////////////////////////////////////////////////////////////////

線上AI產出Hermes Agent人格檔雛形:

我要用 Hermes Agent 建構一個擅長技能如下

前端: layui 

後端: PHP8+MYSQL

的團隊 來處理 各種網站和線上API服務提供 開發/審查/修正/除錯 的等所有問題

其中layui是比較小眾的前端套件其官方網址:https://layui.dev/ 請先去閱讀了解後再開始

因為我會透過 "hermes profile create ..." 命令建立每個獨立 Hermes Agent 配置

先幫我規劃出可用的簡潔團隊成員和依照團隊成員會修改/產生的檔案與對應於hermes目錄結構

======================= 

LINUX建立對應團隊指令

hermes profile create jl_lead --clone
hermes profile create jl_ui --clone
hermes profile create jl_php --clone
hermes profile create jl_qa --clone

cd member_project/ #空白工作目錄
hermes -p jl_lead chat


=======================
命令提示詞

以後只要有 技能或是記憶 新增或異動 都要備份到 /home/vblinux/Hermes_BK
這是額外鐵律規則 請記住

開發一個【通用可擴充功能的後台系統 】的空白主頁+可用的登入頁面。包含前端 layui 表單與表格，以及後端 PHP 8 PDO API。
//請幫我開發一個【會員管理系統 】的空白主頁+可用的登入頁面。包含前端 layui 表單與表格，以及後端 PHP 8 PDO API。

'未開自爆模式'
這一次佈署過程 你不僅大量配置伺服器設定 和修改對應程式碼
應該記取這次經驗建立對應技能或記憶 方便下次全新環境配置 或 當下次分配工作 交代下屬注意 藉此提升效率

'已經讓SUDO不用輸入密碼 ~開啟自爆模式 後'
這一次佈署過程 你不僅配置伺服器設定 而且大量修改對應程式碼
應該記取這次經驗建立對應技能或記憶 方便下次分配工作時提醒下屬不要再犯這類錯誤 藉此整體提升效率

我剛才發現 在 /var/www/html 目錄下的檔案數量與目錄結構 和現在工作目錄內src下的資料沒有完全一模一樣
但是/var/www/html內的資料是最近要你修改確定會動的最終版
我給你的規定不是要讓你在佈署程式時時要是直接複製嗎 為何現在會有這等落差


