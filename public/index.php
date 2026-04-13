<?php
/**
 * Church Admin Platform - Front Controller
 */

// 啟用嚴格型別與錯誤回報 (正式環境應關閉錯誤回報)
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');

// 設定專案根目錄路徑
define('BASE_PATH', dirname(__DIR__));

// TODO: 載入 Composer Autoloader (後續執行 composer init 後啟用)
// require BASE_PATH . '/vendor/autoload.php';

// TODO: 載入環境變數解析邏輯
// 此處將實作讀取 .env 檔案並載入 $_ENV 的邏輯

// TODO: 基礎路由系統 (Routing System)
// 根據 URL 導向對應的 Controller

echo "System Initialized. Awaiting core logic integration.";