<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/Models/Approval.php';

class ApprovalController
{
    /**
     * 讀取簽核頁面所需資料
     */
    public function get(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $token = $_GET['token'] ?? '';

        if (empty($token)) {
            http_response_code(400);
            echo json_encode(['error' => '缺少有效的安全憑證 (Token)']);
            return;
        }

        try {
            $data = Approval::getByToken($token);
            if (!$data) throw new Exception("該簽核連結無效或已被註銷");

            echo json_encode(['status' => 'success', 'data' => $data]);
        } catch (Exception $e) {
            http_response_code(404);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * 送出簽核與姓名 (並儲存簽名圖檔)
     */
    public function sign(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $input = json_decode(file_get_contents('php://input'), true);
        $token = $input['token'] ?? '';
        $roleName = $input['role_name'] ?? '';
        $approverName = $input['approver_name'] ?? '';
        $signatureImage = $input['signature_image'] ?? '';

        try {
            if (empty($token) || empty($approverName)) {
                throw new Exception("職稱或姓名欄位不可為空");
            }

            // 1. 執行冪等性防呆檢查
            $existing = Approval::getByToken($token);
            if ($existing && $existing['approval_status'] === 'approved') {
                throw new Exception("此單據已由 {$existing['role_name']} {$existing['approver_name']} 簽核完畢。");
            }

            // 2. 處理並儲存手寫簽名圖檔 (免改資料庫，依賴 token 命名)
            if (!empty($signatureImage)) {
                $uploadDir = BASE_PATH . '/public/uploads/signatures/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                // 移除 base64 宣告字首 (data:image/png;base64,)
                $parts = explode(',', $signatureImage);
                $base64Data = end($parts);
                $decodedData = base64_decode($base64Data);

                if ($decodedData !== false) {
                    $filePath = $uploadDir . 'signature_' . $token . '.png';
                    file_put_contents($filePath, $decodedData);
                }
            }

            // 3. 更新資料庫狀態
            Approval::sign($token, $roleName, $approverName);
            echo json_encode(['status' => 'success']);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
}