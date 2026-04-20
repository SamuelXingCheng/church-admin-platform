<?php

declare(strict_types=1);

class AiParserService
{
    public static function parse(string $message): array
    {
        $apiKey = $_ENV['LLM_API_KEY'] ?? '';
        $modelVersion = $_ENV['LLM_MODEL_VERSION'] ?? 'gemini-3-flash-preview';
        
        if (empty($apiKey)) {
            throw new Exception("LLM API Key is missing in .env configuration.");
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelVersion}:generateContent?key={$apiKey}";

        // 升級版系統提示詞：強制輸出動態行程陣列，並加入邏輯推演規則
        $prompt = "
            你是一位專業的教會與大樓行政派車調度員。請分析以下使用者傳來的行程訊息，擷取關鍵資訊，並嚴格以 JSON 格式回傳。
            請勿包含任何 markdown 標記 (如 ```json) 或多餘的說明文字。
            
            【邏輯推論與格式要求】
            1. 行程串連：請依據時間先後順序，將所有上車點、停留點、目的地理成一個 itinerary 陣列。
            2. 終點回程推論：若訊息最後提到「賦歸」、「回程」、「回出發地」等，請自動將該節點的 location 設為與「第一筆發車點」相同的地點名稱。
            3. 日期格式：嚴格使用 YYYY-MM-DD。若訊息未提供年份，請預設為今年 (2026年)。若有跨日行程，請正確設定 end_date。
            4. 時間格式：嚴格使用 24 小時制之 HH:mm (例如下午3點請轉為 15:00)。
            
            【JSON 必須嚴格符合以下結構】
            {
              \"category\": \"bus\",
              \"sub_category\": \"district\",
              \"details\": {
                \"start_date\": \"YYYY-MM-DD (出發日期)\",
                \"end_date\": \"YYYY-MM-DD (結束日期，若無過夜則與出發日相同)\",
                \"pax\": \"人數或車型需求\",
                \"remarks\": \"其他備註事項\",
                \"itinerary\": [
                  { 
                    \"time\": \"HH:mm\", 
                    \"location\": \"地點名稱與地址\", 
                    \"action\": \"動作描述 (如：發車 / 聚會 / 景點遊覽 / 賦歸)\" 
                  }
                ]
              }
            }
            
            原始訊息：
            {$message}
        ";

        $payload = [
            "contents" => [
                ["parts" => [["text" => $prompt]]]
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false) {
            $errorDetails = $response ? $response : 'No response from Google API.';
            throw new Exception("LLM API request failed. HTTP Code: {$httpCode}. Error: {$errorDetails}");
        }

        $responseData = json_decode($response, true);
        $generatedText = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? '';
        
        // 確保回傳內容為有效 JSON
        $parsedJson = json_decode(trim($generatedText), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Failed to parse LLM response into JSON. Raw response: " . $generatedText);
        }

        return $parsedJson;
    }

    /**
     * 解析實體報價單 (圖檔或 PDF)
     */
    public static function parseQuoteDocument(string $filePath): array
    {
        $apiKey = $_ENV['LLM_API_KEY'] ?? '';
        $modelVersion = $_ENV['LLM_MODEL_VERSION'] ?? 'gemini-3-flash-preview';
        
        if (empty($apiKey)) {
            throw new Exception("LLM API Key is missing.");
        }

        // 讀取檔案並轉換為 Base64
        if (!file_exists($filePath)) {
            throw new Exception("找不到上傳的檔案。");
        }
        $mimeType = mime_content_type($filePath);
        $base64Data = base64_encode(file_get_contents($filePath));

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelVersion}:generateContent?key={$apiKey}";

        // 視覺辨識專用 Prompt
        $prompt = "
            你是一位嚴謹的財務審核員。請分析這份估價單/報價單的文件影像，擷取關鍵資訊。
            請嚴格以 JSON 格式回傳，不可包含任何 Markdown 標記 (如 ```json)。
            
            JSON 結構必須為：
            {
              \"vendor_name\": \"廠商或公司名稱 (若無則填寫 '未載明')\",
              \"amount\": 總計金額 (請將金額轉換為純數字，例如 12000，絕對不要包含逗號、貨幣符號或中文字)
            }
        ";

        // Gemini Vision 支援 inline_data 傳遞圖片與 PDF
        $payload = [
            "contents" => [
                [
                    "parts" => [
                        ["text" => $prompt],
                        [
                            "inline_data" => [
                                "mime_type" => $mimeType,
                                "data" => $base64Data
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false) {
            throw new Exception("LLM Vision API 請求失敗。 HTTP Code: {$httpCode}");
        }

        $responseData = json_decode($response, true);
        $generatedText = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? '{}';
        
        $parsedJson = json_decode(trim($generatedText), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("AI 回傳格式非標準 JSON。");
        }

        return $parsedJson;
    }

    /**
     * 同時解析文字與圖片 (支援行程截圖)
     */
    public static function parseTicketWithVision(string $text, ?string $imagePath): array
    {
        $apiKey = $_ENV['LLM_API_KEY'] ?? '';
        // 抓取目前設定的模型版本
        $modelVersion = $_ENV['LLM_MODEL_VERSION'] ?? 'gemini-3-flash-preview';
        
        if (empty($apiKey)) {
            throw new Exception("LLM API Key is missing.");
        }

        $prompt = "
            你是一位專業的行政調度員。請解析使用者提供的「對話文字」或「行程截圖照片」，提取出標準的 JSON 格式資料。
            若同時提供文字與圖片，請綜合兩者資訊（以圖片中的行程細節為主）。
            絕對不可回傳 Markdown 標記，僅回傳合法的 JSON 字串。
            
            格式必須為：
            {
                \"start_date\": \"YYYY-MM-DD\",
                \"end_date\": \"YYYY-MM-DD\",
                \"pax\": \"人數或需求車型 (若無則留空)\",
                \"remarks\": \"備註或特殊需求\",
                \"itinerary\": [
                    {\"date\": \"YYYY-MM-DD\", \"time\": \"HH:MM\", \"location\": \"地點\", \"action\": \"動作或說明\"}
                ]
            }
        ";

        $parts = [
            ["text" => $prompt . "\n\n使用者提供的文字說明：" . ($text ?: "無")]
        ];

        // 若有圖片，轉為 base64 附加到 Prompt 之中
        if ($imagePath && file_exists($imagePath)) {
            $mimeType = mime_content_type($imagePath);
            $base64Data = base64_encode(file_get_contents($imagePath));
            $parts[] = [
                "inline_data" => [
                    "mime_type" => $mimeType,
                    "data" => $base64Data
                ]
            ];
        }

        $payload = [
            "contents" => [
                [
                    "parts" => $parts
                ]
            ]
        ];

        $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/{$modelVersion}:generateContent?key={$apiKey}");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false) {
            // 【修改點 1】HTTP 錯誤時印出使用的模型與狀態碼
            throw new Exception("AI 視覺解析失敗 (使用模型：{$modelVersion}，HTTP 狀態碼：{$httpCode})。回應內容：" . substr((string)$response, 0, 150));
        }

        $responseData = json_decode($response, true);
        $generatedText = $responseData['candidates'][0]['content']['parts'][0]['text'] ?? '{}';
        
        // 強壯版：安全濾除可能殘留的 Markdown 標記，不影響原本就乾淨的 JSON
        $generatedText = str_replace(['```json', '```'], '', $generatedText);
        $generatedText = trim($generatedText);

        $parsedJson = json_decode($generatedText, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            // 【修改點 2】JSON 格式錯誤時印出使用的模型
            throw new Exception("AI 回傳格式非標準 JSON (使用模型：{$modelVersion})。錯誤原因：" . json_last_error_msg() . "。原文片段：" . substr($generatedText, 0, 100));
        }

        return $parsedJson;
    }
}