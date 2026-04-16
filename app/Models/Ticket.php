<?php

declare(strict_types=1);

require_once BASE_PATH . '/config/database.php';

class Ticket
{
    /**
     * 建立新工單
     */
    public static function create(string $type, string $subCategory, string $applicantName, array $detailsJson): string
    {
        $db = Database::getConnection();
        $ticketNo = 'TKT-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
        $totalSteps = ($subCategory === 'internal_building') ? 1 : 3;

        try {
            $db->beginTransaction();

            $stmt = $db->prepare("
                INSERT INTO tickets (ticket_no, type, sub_category, status, current_step, total_steps, applicant_name) 
                VALUES (:ticket_no, :type, :sub_category, 'pending', 1, :total_steps, :applicant_name)
            ");
            $stmt->execute([
                ':ticket_no'      => $ticketNo,
                ':type'           => $type,
                ':sub_category'   => $subCategory,
                ':total_steps'    => $totalSteps,
                ':applicant_name' => $applicantName
            ]);
            $ticketId = (int) $db->lastInsertId();

            $stmtDetails = $db->prepare("INSERT INTO ticket_details (ticket_id, data_json) VALUES (:ticket_id, :data_json)");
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

    /**
     * 撈取所有工單 (包含明細與得標廠商名稱)
     */
    public static function getAll(): array
    {
        $db = Database::getConnection();
        
        // 加入子查詢：自動抓取該工單下最新或已得標的廠商名稱
        $stmt = $db->prepare("
            SELECT t.id, t.ticket_no, t.type, t.sub_category, t.status, t.applicant_name, t.created_at, td.data_json,
                   (SELECT vendor_name_manual FROM quotes WHERE ticket_id = t.id ORDER BY is_selected DESC, id DESC LIMIT 1) as vendor_name
            FROM tickets t
            LEFT JOIN ticket_details td ON t.id = td.ticket_id
            ORDER BY t.id DESC
        ");
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($results as &$row) {
            $row['details'] = !empty($row['data_json']) ? json_decode($row['data_json'], true) : [];
            $row['created_at'] = $row['created_at'] ?? ''; 
            unset($row['data_json']); 
        }
        
        return $results;
    }

    /**
     * 撈取單一工單詳細資料 (加入 approval_token 抓取)
     */
    public static function getByNo(string $ticketNo): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT t.id, t.ticket_no, t.type, t.sub_category, t.status, t.applicant_name, t.created_at, td.data_json,
                   (SELECT vendor_name_manual FROM quotes WHERE ticket_id = t.id ORDER BY is_selected DESC, id DESC LIMIT 1) as vendor_name,
                   (SELECT token FROM approvals WHERE ticket_id = t.id AND status = 'approved' ORDER BY id DESC LIMIT 1) as approval_token
            FROM tickets t
            LEFT JOIN ticket_details td ON t.id = td.ticket_id
            WHERE t.ticket_no = ?
        ");
        $stmt->execute([$ticketNo]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $row['details'] = !empty($row['data_json']) ? json_decode($row['data_json'], true) : [];
            $row['created_at'] = $row['created_at'] ?? ''; 
            unset($row['data_json']);
            return $row;
        }
        return null;
    }

    /**
     * 更新 JSON 明細中的行程
     */
    public static function updateItinerary(string $ticketNo, array $newItinerary): bool
    {
        $db = Database::getConnection();
        
        $stmtFind = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
        $stmtFind->execute([$ticketNo]);
        $ticketId = $stmtFind->fetchColumn();
        if (!$ticketId) return false;

        $stmtData = $db->prepare("SELECT data_json FROM ticket_details WHERE ticket_id = ?");
        $stmtData->execute([$ticketId]);
        $json = $stmtData->fetchColumn();
        
        $details = $json ? json_decode($json, true) : [];
        $details['itinerary'] = $newItinerary; // 覆蓋舊行程

        $stmtUp = $db->prepare("UPDATE ticket_details SET data_json = ? WHERE ticket_id = ?");
        return $stmtUp->execute([json_encode($details, JSON_UNESCAPED_UNICODE), $ticketId]);
    }

    /**
     * 更新工單狀態
     */
    public static function updateStatus(string $ticketNo, string $status): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE tickets SET status = ? WHERE ticket_no = ?");
        return $stmt->execute([$status, $ticketNo]);
    }

    /**
     * 更新工單基本資訊 (包含主檔與 JSON 明細)
     */
    public static function updateBasic(string $ticketNo, string $applicantName, array $newDetails): bool
    {
        $db = Database::getConnection();
        
        $stmtFind = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
        $stmtFind->execute([$ticketNo]);
        $ticketId = $stmtFind->fetchColumn();
        if (!$ticketId) return false;

        $db->beginTransaction();
        try {
            // 1. 更新主檔的申請人名稱
            $stmtTk = $db->prepare("UPDATE tickets SET applicant_name = ? WHERE id = ?");
            $stmtTk->execute([$applicantName, $ticketId]);

            // 2. 獲取並更新 JSON 明細
            $stmtData = $db->prepare("SELECT data_json FROM ticket_details WHERE ticket_id = ?");
            $stmtData->execute([$ticketId]);
            $json = $stmtData->fetchColumn();

            $details = $json ? json_decode($json, true) : [];
            $details['project_name'] = $newDetails['project_name'] ?? $details['project_name'] ?? '';
            $details['start_date'] = $newDetails['start_date'] ?? $details['start_date'] ?? '';
            $details['end_date'] = $newDetails['end_date'] ?? $details['end_date'] ?? '';
            $details['pax'] = $newDetails['pax'] ?? $details['pax'] ?? '';
            $details['remarks'] = $newDetails['remarks'] ?? $details['remarks'] ?? '';

            $stmtUp = $db->prepare("UPDATE ticket_details SET data_json = ? WHERE ticket_id = ?");
            $stmtUp->execute([json_encode($details, JSON_UNESCAPED_UNICODE), $ticketId]);

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw new Exception("更新基本資訊失敗：" . $e->getMessage());
        }
    }
}