<?php

declare(strict_types=1);

require_once BASE_PATH . '/config/database.php';

class Approval
{
    /**
     * 透過 Token 獲取完整的簽核、工單與報價單資訊
     */
    public static function getByToken(string $token): ?array
    {
        $db = Database::getConnection();
        
        // 透過 ticket_id 關聯 quotes，並取得最新的一筆報價
        $stmt = $db->prepare("
            SELECT a.id as approval_id, a.token, a.status as approval_status, a.role_name, a.approver_name,
                   t.ticket_no, t.applicant_name, t.type, t.status as ticket_status, td.data_json,
                   q.id as quote_id, q.vendor_name_manual as vendor_name, q.amount, q.quote_file_path
            FROM approvals a
            JOIN tickets t ON a.ticket_id = t.id
            LEFT JOIN ticket_details td ON t.id = td.ticket_id
            LEFT JOIN quotes q ON t.id = q.ticket_id
            WHERE a.token = ?
            ORDER BY q.id DESC 
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $row['details'] = !empty($row['data_json']) ? json_decode($row['data_json'], true) : [];
            unset($row['data_json']);
            return $row;
        }
        return null;
    }

    /**
     * 執行簽核，並連動更新工單與報價單狀態
     */
    public static function sign(string $token, string $roleName, string $approverName): bool
    {
        $db = Database::getConnection();
        
        try {
            $db->beginTransaction();

            // 1. 寫入簽名資訊並更改簽核狀態為已核准
            $stmtApp = $db->prepare("UPDATE approvals SET role_name = ?, approver_name = ?, status = 'approved' WHERE token = ?");
            $stmtApp->execute([$roleName, $approverName, $token]);

            // 2. 獲取對應的 ticket_id
            $stmtGet = $db->prepare("SELECT ticket_id FROM approvals WHERE token = ?");
            $stmtGet->execute([$token]);
            $ticketId = $stmtGet->fetchColumn();

            if ($ticketId) {
                // 3. 更新工單狀態為「已訂車/確認」 (confirmed)
                $stmtTk = $db->prepare("UPDATE tickets SET status = 'confirmed' WHERE id = ?");
                $stmtTk->execute([$ticketId]);

                // 4. 將該工單最新的報價單設為「得標」 (is_selected = 1)
                $stmtQt = $db->prepare("UPDATE quotes SET is_selected = 1 WHERE ticket_id = ? ORDER BY id DESC LIMIT 1");
                $stmtQt->execute([$ticketId]);
            }

            $db->commit();
            return true;

        } catch (Exception $e) {
            $db->rollBack();
            throw new Exception("簽核流程資料庫寫入失敗：" . $e->getMessage());
        }
    }
}