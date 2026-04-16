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
     * 撈取單一工單詳細資料
     */
    public static function getByNo(string $ticketNo): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT t.id, t.ticket_no, t.type, t.sub_category, t.status, t.applicant_name, t.created_at, td.data_json,
                   (SELECT vendor_name_manual FROM quotes WHERE ticket_id = t.id ORDER BY is_selected DESC, id DESC LIMIT 1) as vendor_name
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
     * 更新工單狀態
     */
    public static function updateStatus(string $ticketNo, string $status): bool
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE tickets SET status = ? WHERE ticket_no = ?");
        return $stmt->execute([$status, $ticketNo]);
    }
}