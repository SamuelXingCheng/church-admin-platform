<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/Services/AiParserService.php';

class QuoteController
{
    /**
     * 接收檔案並進行 AI 視覺解析
     */
    public function parseAi(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        if (!isset($_FILES['quote_file']) || $_FILES['quote_file']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['error' => '請上傳有效的報價單檔案。']);
            return;
        }

        try {
            $file = $_FILES['quote_file'];
            $uploadDir = BASE_PATH . '/public/uploads/quotes/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $newFileName = 'quote_' . date('YmdHis') . '_' . substr(uniqid(), -5) . '.' . $extension;
            $destination = $uploadDir . $newFileName;

            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                throw new Exception("檔案儲存失敗。");
            }

            $aiResult = AiParserService::parseQuoteDocument($destination);
            $publicUrl = '/admin/public/uploads/quotes/' . $newFileName;
            
            echo json_encode([
                'status' => 'success',
                'data' => [
                    'vendor_name' => $aiResult['vendor_name'] ?? '',
                    'amount' => $aiResult['amount'] ?? '',
                    'file_url' => $publicUrl
                ]
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * 儲存報價單並生成簽核 Token
     */
    public function submit(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $input = json_decode(file_get_contents('php://input'), true);
        $ticketNo = $input['ticket_no'] ?? '';
        $vendorName = $input['vendor_name'] ?? '';
        $amount = $input['amount'] ?? 0;
        $fileUrl = $input['file_url'] ?? '';

        try {
            require_once BASE_PATH . '/config/database.php';
            $db = Database::getConnection();
            $db->beginTransaction();

            // 1. 查出 ticket_id
            $stmtFind = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
            $stmtFind->execute([$ticketNo]);
            $ticketId = $stmtFind->fetchColumn();

            if (!$ticketId) throw new Exception("找不到對應的工單主檔");

            // 2. 寫入報價單 quotes
            $stmt = $db->prepare("INSERT INTO quotes (ticket_id, vendor_name_manual, amount, quote_file_path) VALUES (?, ?, ?, ?)");
            $stmt->execute([$ticketId, $vendorName, $amount, $fileUrl]);

            // 3. 生成安全 Token
            $secret = $_ENV['HASH_SECRET_KEY'] ?? 'default_secret';
            $token = hash_hmac('sha256', uniqid((string)mt_rand(), true), $secret);

            // 4. 寫入簽核歷程 approvals (加入 role_name 與 approver_name 的空字串以符合資料庫嚴格模式)
            $stmtApp = $db->prepare("INSERT INTO approvals (ticket_id, step_number, role_name, approver_name, status, token) VALUES (?, 1, '', '', 'pending', ?)");
            $stmtApp->execute([$ticketId, $token]);

            // 5. 更新工單狀態為「待簽核」
            $stmtTk = $db->prepare("UPDATE tickets SET status = 'approving' WHERE id = ?");
            $stmtTk->execute([$ticketId]);

            $db->commit();

            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
            $domain = $_SERVER['HTTP_HOST'];
            $approvalUrl = "{$protocol}://{$domain}/admin/public/index.php/approve?token={$token}";

            echo json_encode(['status' => 'success', 'approval_url' => $approvalUrl]);

        } catch (Exception $e) {
            if (isset($db)) $db->rollBack();
            http_response_code(500);
            echo json_encode(['error' => '資料庫寫入失敗：' . $e->getMessage()]);
        }
    }

    /**
     * 獲取特定工單的所有報價紀錄
     */
    public function listByTicket(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $ticketNo = $_GET['ticket_no'] ?? '';

        try {
            require_once BASE_PATH . '/config/database.php';
            $db = Database::getConnection();

            $stmt = $db->prepare("
                SELECT q.id, q.vendor_name_manual as vendor_name, q.amount, q.quote_file_path, q.is_selected, q.created_at
                FROM quotes q
                JOIN tickets t ON q.ticket_id = t.id
                WHERE t.ticket_no = ?
                ORDER BY q.id DESC
            ");
            $stmt->execute([$ticketNo]);
            $quotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['status' => 'success', 'data' => $quotes]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * 手動上傳報價單圖檔並生成簽核
     */
    public function submitManual(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $ticketNo = $_POST['ticket_no'] ?? '';
        $vendorName = $_POST['vendor_name'] ?? '';
        $amount = $_POST['amount'] ?? 0;

        if (!isset($_FILES['quote_file']) || $_FILES['quote_file']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400); echo json_encode(['error' => '請上傳報價單圖檔。']); return;
        }

        try {
            // 1. 儲存檔案
            $file = $_FILES['quote_file'];
            $uploadDir = BASE_PATH . '/public/uploads/quotes/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $newFileName = 'quote_' . date('YmdHis') . '_' . substr(uniqid(), -5) . '.' . $extension;
            if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
                throw new Exception("檔案儲存失敗");
            }
            $fileUrl = '/admin/public/uploads/quotes/' . $newFileName;

            require_once BASE_PATH . '/config/database.php';
            $db = Database::getConnection();
            $db->beginTransaction();

            $stmtFind = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
            $stmtFind->execute([$ticketNo]);
            $ticketId = $stmtFind->fetchColumn();

            // 2. 寫入報價與簽核
            $stmt = $db->prepare("INSERT INTO quotes (ticket_id, vendor_name_manual, amount, quote_file_path) VALUES (?, ?, ?, ?)");
            $stmt->execute([$ticketId, $vendorName, $amount, $fileUrl]);

            $secret = $_ENV['HASH_SECRET_KEY'] ?? 'default_secret';
            $token = hash_hmac('sha256', uniqid((string)mt_rand(), true), $secret);

            $stmtApp = $db->prepare("INSERT INTO approvals (ticket_id, step_number, role_name, approver_name, status, token) VALUES (?, 1, '', '', 'pending', ?)");
            $stmtApp->execute([$ticketId, $token]);

            $stmtTk = $db->prepare("UPDATE tickets SET status = 'approving' WHERE id = ?");
            $stmtTk->execute([$ticketId]);

            $db->commit();

            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
            $domain = $_SERVER['HTTP_HOST'];
            echo json_encode(['status' => 'success', 'approval_url' => "{$protocol}://{$domain}/admin/public/index.php/approve?token={$token}"]);

        } catch (Exception $e) {
            if (isset($db)) $db->rollBack();
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }
}