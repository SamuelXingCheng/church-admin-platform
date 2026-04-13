<?php

declare(strict_types=1);

class AiParserService
{
    public static function parse(string $message): array
    {
        $apiKey = $_ENV['LLM_API_KEY'] ?? '';
        $modelVersion = $_ENV['LLM_MODEL_VERSION'] ?? 'gemini-1.5-pro';
        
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
}