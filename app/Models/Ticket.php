<?php

declare(strict_types=1);

require_once BASE_PATH . '/config/database.php';

class Ticket
{
    public static function create(string $type, string $subCategory, string $applicantName, array $details): string
    {
        $db = Database::getConnection();
        $ticketNo = 'TKT-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
        $totalSteps = ($subCategory === 'internal_building') ? 1 : 3;

        try {
            $db->beginTransaction();

            $stmt = $db->prepare("INSERT INTO tickets (ticket_no, type, sub_category, status, current_step, total_steps, applicant_name) VALUES (:ticket_no, :type, :sub_category, 'pending', 1, :total_steps, :applicant_name)");
            $stmt->execute([
                ':ticket_no'      => $ticketNo,
                ':type'           => $type,
                ':sub_category'   => $subCategory,
                ':total_steps'    => $totalSteps,
                ':applicant_name' => $applicantName
            ]);
            $ticketId = (int) $db->lastInsertId();

            $stmtDetails = $db->prepare("
                INSERT INTO ticket_details 
                (ticket_id, project_name, start_date, end_date, pax, bus_count, bus_captain, remarks, itinerary_json) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtDetails->execute([
                $ticketId,
                $details['project_name'] ?? null,
                $details['start_date'] ?? null,
                $details['end_date'] ?? null,
                $details['pax'] ?? null,
                $details['bus_count'] ?? 1,
                $details['bus_captain'] ?? null,
                $details['remarks'] ?? null,
                json_encode($details['itinerary'] ?? [], JSON_UNESCAPED_UNICODE)
            ]);

            $db->commit();
            return $ticketNo;
        } catch (Exception $e) {
            $db->rollBack();
            throw new Exception("Failed to create ticket: " . $e->getMessage());
        }
    }

    public static function getAll(): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT t.id, t.ticket_no, t.type, t.sub_category, t.status, t.applicant_name, t.created_at, 
                   td.project_name, td.start_date, td.end_date, td.pax, td.bus_count, td.bus_captain, td.remarks, td.itinerary_json,
                   td.driver_name, td.driver_phone, td.license_plate,
                   (SELECT vendor_name_manual FROM quotes WHERE ticket_id = t.id ORDER BY is_selected DESC, id DESC LIMIT 1) as vendor_name
            FROM tickets t
            LEFT JOIN ticket_details td ON t.id = td.ticket_id
            /* 【核心修改】：在這裡過濾掉所有修繕類型的工單 */
            WHERE t.type NOT IN ('repair', 'building_repair')
            ORDER BY t.id DESC
        ");
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($results as &$row) {
            $row['details'] = [
                'project_name' => $row['project_name'],
                'start_date'   => $row['start_date'],
                'end_date'     => $row['end_date'],
                'pax'          => $row['pax'],
                'bus_count'    => $row['bus_count'],
                'bus_captain'  => $row['bus_captain'],
                'remarks'      => $row['remarks'],
                'driver_name'  => $row['driver_name'],
                'driver_phone' => $row['driver_phone'],
                'license_plate'=> $row['license_plate'],
                'itinerary'    => !empty($row['itinerary_json']) ? json_decode($row['itinerary_json'], true) : []
            ];
            $row['created_at'] = $row['created_at'] ?? ''; 
            unset($row['project_name'], $row['start_date'], $row['end_date'], $row['pax'], $row['bus_count'], $row['bus_captain'], $row['remarks'], $row['itinerary_json'], $row['driver_name'], $row['driver_phone'], $row['license_plate']);
        }
        return $results;
    }

    public static function getByNo(string $ticketNo): ?array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT t.id, t.ticket_no, t.type, t.sub_category, t.status, t.applicant_name, t.created_at, 
                   td.project_name, td.start_date, td.end_date, td.pax, td.bus_count, td.bus_captain, td.remarks, td.itinerary_json,
                   td.driver_name, td.driver_phone, td.license_plate,
                   (SELECT vendor_name_manual FROM quotes WHERE ticket_id = t.id ORDER BY is_selected DESC, id DESC LIMIT 1) as vendor_name,
                   (SELECT token FROM approvals WHERE ticket_id = t.id ORDER BY id DESC LIMIT 1) as approval_token,
                   (SELECT status FROM approvals WHERE ticket_id = t.id ORDER BY id DESC LIMIT 1) as approval_status
            FROM tickets t
            LEFT JOIN ticket_details td ON t.id = td.ticket_id
            WHERE t.ticket_no = ?
        ");
        $stmt->execute([$ticketNo]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $row['details'] = [
                'project_name' => $row['project_name'],
                'start_date'   => $row['start_date'],
                'end_date'     => $row['end_date'],
                'pax'          => $row['pax'],
                'bus_count'    => $row['bus_count'],
                'bus_captain'  => $row['bus_captain'],
                'remarks'      => $row['remarks'],
                'driver_name'  => $row['driver_name'],
                'driver_phone' => $row['driver_phone'],
                'license_plate'=> $row['license_plate'],
                'itinerary'    => !empty($row['itinerary_json']) ? json_decode($row['itinerary_json'], true) : []
            ];
            $row['created_at'] = $row['created_at'] ?? ''; 
            unset($row['project_name'], $row['start_date'], $row['end_date'], $row['pax'], $row['bus_count'], $row['bus_captain'], $row['remarks'], $row['itinerary_json'], $row['driver_name'], $row['driver_phone'], $row['license_plate']);
            return $row;
        }
        return null;
    }

    public static function updateBasic(string $ticketNo, string $applicantName, array $newDetails): bool
    {
        $db = Database::getConnection();
        $stmtFind = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
        $stmtFind->execute([$ticketNo]);
        $ticketId = $stmtFind->fetchColumn();
        if (!$ticketId) return false;

        $db->beginTransaction();
        try {
            $stmtTk = $db->prepare("UPDATE tickets SET applicant_name = ? WHERE id = ?");
            $stmtTk->execute([$applicantName, $ticketId]);

            $stmtUp = $db->prepare("
                UPDATE ticket_details 
                SET project_name = ?, start_date = ?, end_date = ?, pax = ?, bus_count = ?, bus_captain = ?, remarks = ?
                WHERE ticket_id = ?
            ");
            $stmtUp->execute([
                $newDetails['project_name'] ?? null,
                $newDetails['start_date'] ?? null,
                $newDetails['end_date'] ?? null,
                $newDetails['pax'] ?? null,
                $newDetails['bus_count'] ?? 1,
                $newDetails['bus_captain'] ?? null,
                $newDetails['remarks'] ?? null,
                $ticketId
            ]);

            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw new Exception("更新基本資訊失敗：" . $e->getMessage());
        }
    }

    public static function updateItinerary(string $ticketNo, array $newItinerary): bool
    {
        $db = Database::getConnection();
        $stmtFind = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
        $stmtFind->execute([$ticketNo]);
        $ticketId = $stmtFind->fetchColumn();
        if (!$ticketId) return false;

        $stmtUp = $db->prepare("UPDATE ticket_details SET itinerary_json = ? WHERE ticket_id = ?");
        return $stmtUp->execute([json_encode($newItinerary, JSON_UNESCAPED_UNICODE), $ticketId]);
    }

    public static function updateStatus(string $ticketNo, string $status, string $processedBy = '系統管理員'): bool
    {
        $db = Database::getConnection();
        
        try {
            $db->beginTransaction();

            // 1. 更新工單狀態
            $stmt = $db->prepare("UPDATE tickets SET status = ? WHERE ticket_no = ?");
            $stmt->execute([$status, $ticketNo]);

            // 2. 如果是結案 (closed)，自動寫入維修日誌
            if ($status === 'closed') {
                $stmtId = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
                $stmtId->execute([$ticketNo]);
                $tid = $stmtId->fetchColumn();

                if ($tid) {
                    $stmtLog = $db->prepare("INSERT INTO maintenance_logs (ticket_id, staff_name, content) VALUES (?, ?, ?)");
                    // 寫入日誌，標記由誰完工結案
                    $stmtLog->execute([$tid, $processedBy, "【完工結案】此案件已確認維修完成。"]);
                }
            }

            $db->commit();
            return true;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw new Exception("狀態更新失敗：" . $e->getMessage());
        }
    }

    public static function getProjectNames(): array
    {
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT DISTINCT project_name 
            FROM ticket_details 
            WHERE project_name IS NOT NULL AND TRIM(project_name) != '' 
            ORDER BY project_name ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function getMultipleByNos(array $ticketNos): array
    {
        if (empty($ticketNos)) return [];
        $db = Database::getConnection();
        $inQuery = implode(',', array_fill(0, count($ticketNos), '?'));
        
        $stmt = $db->prepare("
            SELECT t.id, t.ticket_no, t.type, t.sub_category, t.status, t.applicant_name, 
                   td.project_name, td.start_date, td.end_date, td.pax, td.bus_count, td.bus_captain, td.remarks, td.itinerary_json,
                   td.driver_name, td.driver_phone, td.license_plate
            FROM tickets t
            LEFT JOIN ticket_details td ON t.id = td.ticket_id
            WHERE t.ticket_no IN ($inQuery)
            ORDER BY td.start_date ASC
        ");
        $stmt->execute($ticketNos);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($results as &$row) {
            $row['details'] = [
                'project_name' => $row['project_name'],
                'start_date'   => $row['start_date'],
                'end_date'     => $row['end_date'],
                'pax'          => $row['pax'],
                'bus_count'    => $row['bus_count'],
                'bus_captain'  => $row['bus_captain'],
                'remarks'      => $row['remarks'],
                'driver_name'  => $row['driver_name'],
                'driver_phone' => $row['driver_phone'],
                'license_plate'=> $row['license_plate'],
                'itinerary'    => !empty($row['itinerary_json']) ? json_decode($row['itinerary_json'], true) : []
            ];
            unset($row['project_name'], $row['start_date'], $row['end_date'], $row['pax'], $row['bus_count'], $row['bus_captain'], $row['remarks'], $row['itinerary_json'], $row['driver_name'], $row['driver_phone'], $row['license_plate']);
        }
        return $results;
    }

    public static function updateDriverInfo(string $ticketNo, string $driverName, string $driverPhone, string $licensePlate): bool
    {
        $db = Database::getConnection();
        $stmtFind = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
        $stmtFind->execute([$ticketNo]);
        $ticketId = $stmtFind->fetchColumn();
        if (!$ticketId) return false;

        $stmtUp = $db->prepare("UPDATE ticket_details SET driver_name = ?, driver_phone = ?, license_plate = ? WHERE ticket_id = ?");
        return $stmtUp->execute([$driverName, $driverPhone, $licensePlate, $ticketId]);
    }

    public static function delete(string $ticketNo): bool
    {
        $db = Database::getConnection();
        $stmtFind = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
        $stmtFind->execute([$ticketNo]);
        $ticketId = $stmtFind->fetchColumn();
        
        if (!$ticketId) return false;

        try {
            $db->beginTransaction();
            $db->prepare("DELETE FROM dispatch_group_tickets WHERE ticket_no = ?")->execute([$ticketNo]);
            $db->prepare("DELETE FROM quotes WHERE ticket_id = ?")->execute([$ticketId]);
            $db->prepare("DELETE FROM approvals WHERE ticket_id = ?")->execute([$ticketId]);
            $db->prepare("DELETE FROM ticket_details WHERE ticket_id = ?")->execute([$ticketId]);
            $db->prepare("DELETE FROM tickets WHERE id = ?")->execute([$ticketId]);
            $db->commit();
            return true;
        } catch (Exception $e) {
            $db->rollBack();
            throw new Exception("刪除失敗：" . $e->getMessage());
        }
    }

    /**
     * 透過申請人姓名撈取該人員的所有工單 (包含司機資訊與簽核憑證)
     */
    public static function getByApplicant(string $applicantName): array
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT t.id, t.ticket_no, t.type, t.sub_category, t.status, t.applicant_name, t.created_at, 
                   td.project_name, td.start_date, td.end_date, td.pax, td.bus_count, td.bus_captain, td.remarks, td.itinerary_json,
                   td.driver_name, td.driver_phone, td.license_plate,
                   (SELECT vendor_name_manual FROM quotes WHERE ticket_id = t.id ORDER BY is_selected DESC, id DESC LIMIT 1) as vendor_name,
                   (SELECT token FROM approvals WHERE ticket_id = t.id ORDER BY id DESC LIMIT 1) as approval_token
            FROM tickets t
            LEFT JOIN ticket_details td ON t.id = td.ticket_id
            WHERE t.applicant_name = ?
            ORDER BY td.start_date DESC
        ");
        $stmt->execute([$applicantName]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($results as &$row) {
            $row['details'] = [
                'project_name' => $row['project_name'],
                'start_date'   => $row['start_date'],
                'end_date'     => $row['end_date'],
                'pax'          => $row['pax'],
                'bus_count'    => $row['bus_count'],
                'bus_captain'  => $row['bus_captain'],
                'remarks'      => $row['remarks'],
                'driver_name'  => $row['driver_name'],
                'driver_phone' => $row['driver_phone'],
                'license_plate'=> $row['license_plate'],
                'itinerary'    => !empty($row['itinerary_json']) ? json_decode($row['itinerary_json'], true) : []
            ];
            // 保留 approval_token 在外層方便前端讀取
            unset($row['project_name'], $row['start_date'], $row['end_date'], $row['pax'], $row['bus_count'], $row['bus_captain'], $row['remarks'], $row['itinerary_json'], $row['driver_name'], $row['driver_phone'], $row['license_plate']);
        }
        return $results;
    }

    /**
     * 取得所有不重複的申請人列表與統計資訊
     */
    public static function getUniqueApplicants(): array
    {
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT applicant_name, COUNT(*) as ticket_count, MAX(created_at) as last_ticket_date
            FROM tickets
            WHERE applicant_name IS NOT NULL AND TRIM(applicant_name) != ''
            GROUP BY applicant_name
            ORDER BY last_ticket_date DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * 專門抓取大樓內部修繕 (Track C) 的工單
     */
    public static function getBuildingRepairs(): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("
            SELECT t.ticket_no, t.status, t.applicant_name, t.created_at, 
                   td.project_name, 
                   td.start_date, td.remarks,  /* 【重要】：把 remarks(備註) 抓出來供前端判斷週期 */
                   (SELECT vendor_name_manual FROM quotes WHERE ticket_id = t.id AND is_selected = 1 LIMIT 1) as vendor_name,
                   (SELECT amount FROM quotes WHERE ticket_id = t.id AND is_selected = 1 LIMIT 1) as amount /* 【新增】：將報價總金額抓出來 */
            FROM tickets t
            JOIN ticket_details td ON t.id = td.ticket_id
            /* 【修正】：加入 'repair' 類型，相容我們稍早修正的公開報修單類型 */
            WHERE t.type IN ('repair', 'building_repair') OR t.sub_category = 'internal_building'
            ORDER BY t.id DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ==========================================
    // 修繕與採購專用：深度編輯與結案操作
    // ==========================================

    /**
     * 更新修繕單詳情 (深度編輯)
     */
    public static function updateFacilityDetail($ticketNo, $vendorName, $amount, $repairDate, $frequency = 'none', $customWeeks = '') {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
        $stmt->execute([$ticketNo]);
        $ticketId = $stmt->fetchColumn();
        
        if (!$ticketId) return false;

        if (!empty($repairDate)) {
            $db->prepare("UPDATE ticket_details SET start_date = ? WHERE ticket_id = ?")->execute([$repairDate, $ticketId]);
        }

        $qStmt = $db->prepare("SELECT id FROM quotes WHERE ticket_id = ? AND is_selected = 1");
        $qStmt->execute([$ticketId]);
        $quoteId = $qStmt->fetchColumn();

        if ($quoteId) {
            $db->prepare("UPDATE quotes SET vendor_name_manual = ?, amount = ? WHERE id = ?")->execute([$vendorName, $amount, $quoteId]);
        } else {
            $db->prepare("INSERT INTO quotes (ticket_id, vendor_name_manual, amount, is_selected) VALUES (?, ?, ?, 1)")->execute([$ticketId, $vendorName, $amount]);
        }

        // 【新增】：處理週期設定並寫入備註
        if ($frequency !== 'none') {
            $freqMap = ['daily'=>'每天', 'weekly'=>'每週', 'monthly'=>'每月', 'quarterly'=>'每季', 'yearly'=>'每年', 'custom'=>'自訂'];
            $fName = $freqMap[$frequency] ?? $frequency;
            if ($frequency === 'custom' && !empty($customWeeks)) {
                $fName = "每 " . $customWeeks . " 週";
            }
            $freqText = "\n\n【週期設定】：固定 " . $fName . " 執行";
            
            $db->prepare("UPDATE ticket_details SET remarks = CONCAT(IFNULL(remarks, ''), ?) WHERE ticket_id = ?")->execute([$freqText, $ticketId]);
        }
        return true;
    }

    /**
     * 已處理 (結案) 並自動展延週期任務 - 固定原定日期基準版
     */
    public static function resolveFacilityRepair($ticketNo, $amount, $resolveDate, $note, $processedBy) {
        $db = Database::getConnection();
        
        // 1. 取得原始工單資料 (包含 start_date 作為下次推算基準)
        $stmt = $db->prepare("
            SELECT t.id, t.type, t.sub_category, t.applicant_name, 
                   d.project_name, d.remarks, d.start_date,
                   (SELECT vendor_name_manual FROM quotes WHERE ticket_id = t.id AND is_selected = 1 LIMIT 1) as vendor_name
            FROM tickets t
            LEFT JOIN ticket_details d ON t.id = d.ticket_id
            WHERE t.ticket_no = ?
        ");
        $stmt->execute([$ticketNo]);
        $ticketData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$ticketData) return false;
        $ticketId = $ticketData['id'];

        // 2. 執行結案邏輯 (更新狀態、金額、結案備註)
        $db->prepare("UPDATE tickets SET status = 'closed', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$ticketId]);

        if (!empty($resolveDate)) {
            $db->prepare("UPDATE ticket_details SET end_date = ? WHERE ticket_id = ?")->execute([$resolveDate, $ticketId]);
        }

        if ($amount !== '' && $amount !== null) {
            $qStmt = $db->prepare("SELECT id FROM quotes WHERE ticket_id = ? AND is_selected = 1");
            $qStmt->execute([$ticketId]);
            $quoteId = $qStmt->fetchColumn();
            
            if ($quoteId) {
                $db->prepare("UPDATE quotes SET amount = ? WHERE id = ?")->execute([$amount, $quoteId]);
            } else {
                $db->prepare("INSERT INTO quotes (ticket_id, vendor_name_manual, amount, is_selected) VALUES (?, '內部維修', ?, 1)")->execute([$ticketId, $amount]);
            }
        }

        if (!empty($note)) {
            $db->prepare("UPDATE ticket_details SET remarks = CONCAT(IFNULL(remarks, ''), '\n[結案紀錄 ', CURRENT_DATE, ']: ', ?) WHERE ticket_id = ?")->execute([$note, $ticketId]);
        }

        // 3. 自動展延週期任務 (建立下一期新單，以「原預計日期」為基準)
        if (!empty($ticketData['remarks']) && strpos($ticketData['remarks'], '【週期設定】：固定') !== false) {
            preg_match('/【週期設定】：固定 (.*?) 執行/', $ticketData['remarks'], $matches);
            if (!empty($matches[1])) {
                $cycleText = trim($matches[1]);
                $nextDateStr = '';
                
                if ($cycleText === '每天') $nextDateStr = '+1 day';
                elseif ($cycleText === '每週') $nextDateStr = '+1 week';
                elseif ($cycleText === '每月') $nextDateStr = '+1 month';
                elseif ($cycleText === '每季') $nextDateStr = '+3 months';
                elseif ($cycleText === '每年') $nextDateStr = '+1 year';
                elseif (preg_match('/每 (\d+) 週/', $cycleText, $weekMatches)) {
                    $nextDateStr = '+' . $weekMatches[1] . ' weeks';
                }

                if ($nextDateStr !== '') {
                    // 【核心修改】：使用原始預計日期 (start_date) 作為基準，而非實際完成日
                    $baseDate = !empty($ticketData['start_date']) ? $ticketData['start_date'] : date('Y-m-d');
                    $nextDate = date('Y-m-d', strtotime($baseDate . ' ' . $nextDateStr));

                    $newTicketNo = 'TKT-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
                    
                    $stmtNew = $db->prepare("INSERT INTO tickets (ticket_no, type, sub_category, status, current_step, total_steps, applicant_name) VALUES (?, ?, ?, 'pending', 1, 1, ?)");
                    $stmtNew->execute([$newTicketNo, $ticketData['type'], $ticketData['sub_category'], $ticketData['applicant_name']]);
                    $newTicketId = $db->lastInsertId();

                    $stmtNewDetails = $db->prepare("INSERT INTO ticket_details (ticket_id, project_name, start_date, remarks) VALUES (?, ?, ?, ?)");
                    $stmtNewDetails->execute([$newTicketId, $ticketData['project_name'], $nextDate, $ticketData['remarks']]);

                    $vendor = $ticketData['vendor_name'] ?: '內部維修';
                    $stmtNewQuote = $db->prepare("INSERT INTO quotes (ticket_id, vendor_name_manual, amount, is_selected) VALUES (?, ?, 0, 1)");
                    $stmtNewQuote->execute([$newTicketId, $vendor]);
                }
            }
        }

        return true;
    }

    // ==========================================
    // 修繕與採購專用：單據封存與刪除
    // ==========================================

    /**
     * 封存修繕單 (隱藏但不刪除資料)
     */
    public static function archiveFacilityTicket($ticketNo) {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE tickets SET status = 'archived' WHERE ticket_no = ?");
        return $stmt->execute([$ticketNo]);
    }

    /**
     * 永久刪除修繕單與相關報價紀錄
     */
    public static function deleteFacilityTicket($ticketNo) {
        $db = Database::getConnection();
        
        // 先取得 ticket_id
        $stmt = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
        $stmt->execute([$ticketNo]);
        $ticketId = $stmt->fetchColumn();
        
        if ($ticketId) {
            // 刪除附屬的報價單與明細，再刪除主單據
            $db->prepare("DELETE FROM quotes WHERE ticket_id = ?")->execute([$ticketId]);
            $db->prepare("DELETE FROM ticket_details WHERE ticket_id = ?")->execute([$ticketId]);
            return $db->prepare("DELETE FROM tickets WHERE id = ?")->execute([$ticketId]);
        }
        return false;
    }
}