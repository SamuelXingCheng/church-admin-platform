<?php

declare(strict_types=1);

require_once BASE_PATH . '/config/database.php';

class Ticket
{
    /**
     * 建立新工單 (包含主檔與 JSON 明細)
     *
     * @param string $type 業務類型 (bus/repair/procurement)
     * @param string $subCategory 次分類 (district/bsh/internal_building)
     * @param string $applicantName 申請人姓名
     * @param array $detailsJson 解析後的細節資料
     * @return string 回傳系統產生之單號
     * @throws Exception
     */
    public static function create(string $type, string $subCategory, string $applicantName, array $detailsJson): string
    {
        $db = Database::getConnection();
        
        // 產生單號 (例如：TKT-20260413-XXXX)
        $ticketNo = 'TKT-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
        
        // 預設簽核關卡 (此處為簡化範例，實際可由參數化設定檔讀取)
        $totalSteps = ($subCategory === 'internal_building') ? 1 : 3;

        try {
            $db->beginTransaction();

            // 1. 寫入主檔
            $stmt = $db->prepare("
                INSERT INTO tickets (ticket_no, type, sub_category, status, current_step, total_steps, applicant_name) 
                VALUES (:ticket_no, :type, :sub_category, 'draft', 1, :total_steps, :applicant_name)
            ");
            $stmt->execute([
                ':ticket_no'      => $ticketNo,
                ':type'           => $type,
                ':sub_category'   => $subCategory,
                ':total_steps'    => $totalSteps,
                ':applicant_name' => $applicantName
            ]);

            $ticketId = (int) $db->lastInsertId();

            // 2. 寫入明細檔 (JSON)
            $stmtDetails = $db->prepare("
                INSERT INTO ticket_details (ticket_id, data_json) 
                VALUES (:ticket_id, :data_json)
            ");
            $stmtDetails->execute([
                ':ticket_id' => $ticketId,
                ':data_json' => json_encode($detailsJson, JSON_UNESCAPED_UNICODE)
            ]);

            $db->commit();
            return $ticketNo;

        } catch (PDOException $e) {
            $db->rollBack();
            throw new Exception("Failed to create ticket: " . $e->getMessage());
        }
    }
}