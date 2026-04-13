<?php

declare(strict_types=1);

class EnvLoader
{
    /**
     * 載入並解析 .env 檔案
     *
     * @param string $path .env 檔案的絕對路徑
     * @throws Exception 當檔案不存在時拋出例外
     */
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            throw new Exception("Environment file not found: {$path}");
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            // 略過註解行
            if (strpos(trim($line), '#') === 0) {
                continue;
            }

            // 解析鍵值對
            list($name, $value) = explode('=', $line, 2) + [NULL, NULL];
            
            if ($name !== NULL && $value !== NULL) {
                $name = trim($name);
                // 移除頭尾空白與雙引號
                $value = trim($value, " \t\n\r\0\x0B\""); 
                
                // 寫入環境變數
                if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                    putenv(sprintf('%s=%s', $name, $value));
                    $_ENV[$name] = $value;
                    $_SERVER[$name] = $value;
                }
            }
        }
    }
}