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
        
        // 修正：改撈取攤平後的新欄位，不再使用 data_json
        $stmt = $db->prepare("
            SELECT a.id as approval_id, a.token, a.status as approval_status, a.role_name, a.approver_name,
                   t.ticket_no, t.applicant_name, t.type, t.status as ticket_status,
                   td.project_name, td.start_date, td.end_date, td.pax, td.remarks, td.itinerary_json,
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
            // 將新欄位重新打包成 details 陣列給前端使用
            $row['details'] = [
                'project_name' => $row['project_name'],
                'start_date'   => $row['start_date'],
                'end_date'     => $row['end_date'],
                'pax'          => $row['pax'],
                'remarks'      => $row['remarks'],
                'itinerary'    => !empty($row['itinerary_json']) ? json_decode($row['itinerary_json'], true) : []
            ];
            unset($row['project_name'], $row['start_date'], $row['end_date'], $row['pax'], $row['remarks'], $row['itinerary_json']);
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

            $stmtApp = $db->prepare("UPDATE approvals SET role_name = ?, approver_name = ?, status = 'approved' WHERE token = ?");
            $stmtApp->execute([$roleName, $approverName, $token]);

            $stmtGet = $db->prepare("SELECT ticket_id FROM approvals WHERE token = ?");
            $stmtGet->execute([$token]);
            $ticketId = $stmtGet->fetchColumn();

            if ($ticketId) {
                // 將工單改為「已審核 (approved)」，等待後續正式訂車
                $stmtTk = $db->prepare("UPDATE tickets SET status = 'approved' WHERE id = ?");
                $stmtTk->execute([$ticketId]);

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