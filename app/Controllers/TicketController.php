<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/Services/AiParserService.php';
require_once BASE_PATH . '/app/Models/Ticket.php';

class TicketController
{
    /**
     * 解析純文字或圖片需求 (不建立工單)
     */
    public function parseOnly(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        // 支援原始的 JSON 輸入 (若其他系統串接)
        $message = $_POST['message'] ?? '';
        $imagePath = null;

        if (empty($_POST) && empty($_FILES)) {
            $input = json_decode(file_get_contents('php://input'), true);
            $message = $input['message'] ?? '';
        }

        // 處理圖片上傳
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['image'];
            $uploadDir = BASE_PATH . '/public/uploads/temp/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $imagePath = $uploadDir . 'temp_itinerary_' . uniqid() . '.jpg';
            move_uploaded_file($file['tmp_name'], $imagePath);
        }

        if (empty($message) && !$imagePath) {
            http_response_code(400);
            echo json_encode(['error' => '未提供解析的文字或圖片。']);
            return;
        }

        try {
            require_once BASE_PATH . '/app/Services/AiParserService.php';
            // 呼叫支援視覺的解析方法
            $parsedDetails = AiParserService::parseTicketWithVision($message, $imagePath);
            
            // 解析完成後刪除暫存圖檔，節省空間
            if ($imagePath && file_exists($imagePath)) {
                unlink($imagePath); 
            }
            
            echo json_encode(['status' => 'success', 'data' => ['details' => $parsedDetails]]);
        } catch (Exception $e) {
            if ($imagePath && file_exists($imagePath)) unlink($imagePath);
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * 第二階段：接收前端修改確認後的資料，寫入資料庫
     */
    public function confirmCreate(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $input = json_decode(file_get_contents('php://input'), true);
        
        try {
            $type = $input['category'] ?? 'bus';
            $subCategory = $input['sub_category'] ?? 'district';
            $applicantName = $input['applicant_name'] ?? '系統管理員';
            $details = $input['details'] ?? [];

            $ticketNo = Ticket::create($type, $subCategory, $applicantName, $details);

            echo json_encode(['status' => 'success', 'ticket_no' => $ticketNo]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * 獲取工單列表
     */
    public function list(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            return;
        }

        try {
            $tickets = Ticket::getAll();
            echo json_encode(['status' => 'success', 'data' => $tickets]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * 獲取單一工單
     */
    public function get(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $ticketNo = $_GET['no'] ?? '';
        
        try {
            $ticket = Ticket::getByNo($ticketNo);
            if (!$ticket) throw new Exception("找不到該工單");
            echo json_encode(['status' => 'success', 'data' => $ticket]);
        } catch (Exception $e) {
            http_response_code(404);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * 更新工單狀態
     */
    public function update(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $input = json_decode(file_get_contents('php://input'), true);
        $ticketNo = $input['ticket_no'] ?? '';
        $status = $input['status'] ?? '';
        
        // 【新增】：接收前端傳來的使用者名稱 (若無則預設為系統管理員)
        $processedBy = $input['processed_by'] ?? '系統管理員';

        try {
            if (empty($ticketNo) || empty($status)) throw new Exception("缺少必要參數");
            
            // 呼叫 Ticket 模型的靜態方法，傳入第三個參數 (處理人)
            Ticket::updateStatus($ticketNo, $status, $processedBy);
            
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function updateItinerary(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        $input = json_decode(file_get_contents('php://input'), true);
        
        try {
            Ticket::updateItinerary($input['ticket_no'], $input['itinerary']);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * 接收並更新工單基本資訊
     */
    public function updateBasic(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        $input = json_decode(file_get_contents('php://input'), true);
        
        try {
            require_once BASE_PATH . '/app/Models/Ticket.php';
            Ticket::updateBasic($input['ticket_no'], $input['applicant_name'], [
                'project_name' => $input['project_name'] ?? '',
                'start_date'   => $input['start_date'] ?? '',
                'end_date'     => $input['end_date'] ?? '',
                'pax'          => $input['pax'] ?? '',
                'bus_count'    => (int)($input['bus_count'] ?? 1), // 新增這行：接收車輛數
                'bus_captain'  => $input['bus_captain'] ?? '',
                'remarks'      => $input['remarks'] ?? ''
            ]);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); 
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * 獲取所有專案(行程)名稱
     */
    public function getProjects(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            require_once BASE_PATH . '/app/Models/Ticket.php';
            $projects = Ticket::getProjectNames();
            echo json_encode(['status' => 'success', 'data' => $projects]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    public function generateVendorLink(): void 
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $ticketNos = $input['ticket_nos'] ?? [];
        $vendorName = $input['vendor_name'] ?? '';
        
        if(empty($ticketNos) || empty($vendorName)) {
            http_response_code(400); echo json_encode(['error'=>'參數錯誤']); return;
        }
        
        $tStr = implode(',', $ticketNos);
        $secret = $_ENV['HASH_SECRET_KEY'] ?? 'default_church_secret';
        $sign = hash_hmac('sha256', $tStr . '|' . $vendorName, $secret);
        
        $url = "/admin/public/index.php/vendor?t=" . urlencode($tStr) . "&v=" . urlencode($vendorName) . "&s=" . $sign;
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $domain = $_SERVER['HTTP_HOST'];
        
        echo json_encode(['status'=>'success', 'url' => "{$protocol}://{$domain}{$url}"]);
    }

    public function getVendorBatch(): void 
    {
        $t = $_GET['t'] ?? '';
        $v = $_GET['v'] ?? '';
        $s = $_GET['s'] ?? '';
        $secret = $_ENV['HASH_SECRET_KEY'] ?? 'default_church_secret';
        
        if(hash_hmac('sha256', $t . '|' . $v, $secret) !== $s) {
            http_response_code(403); echo json_encode(['error'=>'安全簽章驗證失敗，這是無效或遭竄改的連結。']); return;
        }
        
        require_once BASE_PATH . '/app/Models/Ticket.php';
        $tickets = Ticket::getMultipleByNos(explode(',', $t));
        echo json_encode(['status'=>'success', 'data'=>$tickets, 'vendor'=>$v]);
    }

    public function updateDriverInfo(): void 
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $t = $input['t'] ?? '';
        $v = $input['v'] ?? '';
        $s = $input['s'] ?? '';
        $secret = $_ENV['HASH_SECRET_KEY'] ?? 'default_church_secret';
        
        if(hash_hmac('sha256', $t . '|' . $v, $secret) !== $s) {
            http_response_code(403); echo json_encode(['error'=>'無權限修改']); return;
        }
        
        if(!in_array($input['ticket_no'], explode(',', $t))) {
            http_response_code(403); echo json_encode(['error'=>'不允許修改此工單']); return;
        }
        
        require_once BASE_PATH . '/app/Models/Ticket.php';
        Ticket::updateDriverInfo($input['ticket_no'], $input['driver_name']??'', $input['driver_phone']??'', $input['license_plate']??'');
        echo json_encode(['status'=>'success']);
    }

    /**
     * 匯出已結案之財務請款報表 (CSV格式)
     */
    public function exportFinance(): void
    {
        $month = $_GET['month'] ?? ''; // 接收 YYYY-MM 格式的月份過濾
        
        require_once BASE_PATH . '/config/database.php';
        $db = Database::getConnection();
        
        // 篩選：抓取 status 為 'closed'(結案) 或 'confirmed'(已訂車) 的工單
        $sql = "
            SELECT t.ticket_no, t.applicant_name, td.project_name, td.start_date, td.end_date, 
                   td.bus_count, td.pax, td.bus_captain,
                   q.vendor_name_manual as vendor_name, q.amount
            FROM tickets t
            LEFT JOIN ticket_details td ON t.id = td.ticket_id
            LEFT JOIN quotes q ON t.id = q.ticket_id AND q.is_selected = 1
            WHERE t.status IN ('closed', 'confirmed')
        ";
        
        $params = [];
        if ($month) {
            $sql .= " AND td.start_date LIKE ?";
            $params[] = $month . '%';
        }
        $sql .= " ORDER BY td.start_date ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $filename = "財務請款報表_" . ($month ?: '全部') . "_" . date('YmdHi') . ".csv";
        
        // 設定 HTTP Header，告訴瀏覽器這是一個要下載的 CSV 檔案
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        // 寫入 UTF-8 BOM 標記 (確保微軟 Excel 開啟時中文不會亂碼)
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); 
        
        // 寫入表頭 (新增「單車報價(元)」)
        fputcsv($output, ['系統單號', '用車起始日', '用車結束日', '申請人', '行程/專案名稱', '車型與數量', '車長', '請款對象(廠商)', '單車報價(元)', '請款總額(元)']);
        
        // 寫入資料
        foreach ($rows as $r) {
            // 確保數量至少為 1
            $busCount = (int)($r['bus_count'] ?: 1);
            $paxInfo = ($r['pax'] ?: '未填寫') . " (共 " . $busCount . " 台)";
            
            // 取得單台報價
            $unitPrice = (float)($r['amount'] ?: 0);
            
            // 計算總請款金額 (單車報價 x 車輛數量)
            $totalAmount = $unitPrice * $busCount;

            fputcsv($output, [
                $r['ticket_no'],
                $r['start_date'],
                $r['end_date'],
                $r['applicant_name'],
                $r['project_name'] ?: '一般工單',
                $paxInfo,
                $r['bus_captain'] ?: '未指派',
                $r['vendor_name'] ?: '無得標廠商',
                $unitPrice,      // 單台報價
                $totalAmount     // 總金額
            ]);
        }
        fclose($output);
        exit;
    }

    /**
     * API: 刪除工單
     */
    public function delete(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
        
        $input = json_decode(file_get_contents('php://input'), true);
        $ticketNo = $input['ticket_no'] ?? '';
        
        if (!$ticketNo) {
            http_response_code(400);
            echo json_encode(['error' => '缺少單號參數']);
            return;
        }

        try {
            require_once BASE_PATH . '/app/Models/Ticket.php';
            $success = Ticket::delete($ticketNo);
            
            if ($success) {
                echo json_encode(['status' => 'success']);
            } else {
                http_response_code(404);
                echo json_encode(['error' => '找不到該筆工單']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * API: 產生申請人專屬入口連結
     */
    public function generateRequesterLink(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $applicantName = $input['applicant_name'] ?? '';
        
        if (empty($applicantName)) {
            http_response_code(400); echo json_encode(['error' => '請輸入申請人名稱']); return;
        }
        
        $secret = $_ENV['HASH_SECRET_KEY'] ?? 'default_church_secret';
        $sign = hash_hmac('sha256', $applicantName, $secret);
        
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $url = "{$protocol}://{$_SERVER['HTTP_HOST']}/admin/public/index.php/requester?u=" . urlencode($applicantName) . "&s=" . $sign;
        
        echo json_encode(['status' => 'success', 'url' => $url]);
    }

    /**
     * API: 讀取專屬申請人的所有工單
     */
    public function getRequesterTickets(): void
    {
        $u = $_GET['u'] ?? '';
        $s = $_GET['s'] ?? '';
        $secret = $_ENV['HASH_SECRET_KEY'] ?? 'default_church_secret';
        
        if (hash_hmac('sha256', $u, $secret) !== $s) {
            http_response_code(403); echo json_encode(['error' => '安全簽章驗證失敗，無效的連結。']); return;
        }
        
        require_once BASE_PATH . '/app/Models/Ticket.php';
        $tickets = Ticket::getByApplicant($u);
        echo json_encode(['status' => 'success', 'data' => $tickets, 'applicant' => $u]);
    }

    /**
     * API: 申請人自行建立新工單
     */
    public function createFromRequester(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $u = $input['u'] ?? '';
        $s = $input['s'] ?? '';
        $secret = $_ENV['HASH_SECRET_KEY'] ?? 'default_church_secret';
        
        if (hash_hmac('sha256', $u, $secret) !== $s) {
            http_response_code(403); echo json_encode(['error' => '權限驗證失敗']); return;
        }

        try {
            require_once BASE_PATH . '/app/Models/Ticket.php';
            $ticketNo = Ticket::create('bus', 'transport', $u, [
                'project_name' => $input['project_name'] ?? '一般行程',
                'start_date'   => $input['start_date'] ?? '',
                'end_date'     => $input['end_date'] ?? '',
                'pax'          => $input['pax'] ?? '',
                'bus_count'    => (int)($input['bus_count'] ?? 1),
                'remarks'      => $input['remarks'] ?? '',
                'itinerary'    => [['date' => $input['start_date'] ?? '', 'time' => '08:00', 'location' => $input['route_summary'] ?? '', 'action' => '自動建單摘要']]
            ]);
            echo json_encode(['status' => 'success', 'ticket_no' => $ticketNo]);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * API: 取得所有 VIP 申請人列表，並自動計算他們的專屬網址
     */
    public function getApplicants(): void
    {
        require_once BASE_PATH . '/app/Models/Ticket.php';
        $applicants = Ticket::getUniqueApplicants();
        
        $secret = $_ENV['HASH_SECRET_KEY'] ?? 'default_church_secret';
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $baseUrl = "{$protocol}://{$_SERVER['HTTP_HOST']}/admin/public/index.php/requester";

        foreach ($applicants as &$app) {
            $name = $app['applicant_name'];
            $sign = hash_hmac('sha256', $name, $secret);
            $app['vip_url'] = "{$baseUrl}?u=" . urlencode($name) . "&s=" . $sign;
        }

        echo json_encode(['status' => 'success', 'data' => $applicants]);
    }

    // ==========================================
    // 大樓營運管理 (Track C & D) 共用 API
    // ==========================================

    public function getFacilityOverview() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            // 確保有引入兩個模型
            require_once BASE_PATH . '/app/Models/Ticket.php';
            require_once BASE_PATH . '/app/Models/Maintenance.php'; 

            $data = [
                // 抓取修繕單
                'repairs' => Ticket::getBuildingRepairs(),
                
                // 【核心修復】：抓取定期保養排程
                'contracts' => Maintenance::getAllSchedules() 
            ];
            
            echo json_encode(['status' => 'success', 'data' => $data]);
        } catch (Exception $e) {
            http_response_code(500); 
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * API: 接收報修申請 (支援手動指派廠商與週期設定)
     */
    public function submitPublicRepair(): void {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        
        try {
            // 【新增】：處理前端傳來的週期設定，自動轉成中文備註
            $freqText = '';
            if (!empty($input['frequency']) && $input['frequency'] !== 'none') {
                $freqMap = [
                    'daily' => '每天', 
                    'weekly' => '每週', 
                    'monthly' => '每月', 
                    'quarterly' => '每季', 
                    'yearly' => '每年', 
                    'custom' => '自訂'
                ];
                $fName = $freqMap[$input['frequency']] ?? $input['frequency'];
                
                // 處理自訂週數
                if ($input['frequency'] === 'custom' && !empty($input['custom_weeks'])) {
                    $fName = "每 " . $input['custom_weeks'] . " 週";
                }
                $freqText = "\n\n【週期設定】：固定 " . $fName . " 執行";
            }

            // 1. 建立基礎工單 (將週期備註自動串接到問題描述後方)
            $ticketNo = Ticket::create('repair', 'internal_building', $input['reporter'], [
                'project_name' => $input['location'],
                'remarks' => "問題描述：" . $input['description'] . $freqText
            ]);

            // 2. 取得資料庫連線，為這筆新工單補上「廠商資料」
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
            $stmt->execute([$ticketNo]);
            $tid = $stmt->fetchColumn();

            if ($tid) {
                $vendorName = $input['manual_vendor'] ?? '內部維修';
                $stmtQuote = $db->prepare("INSERT INTO quotes (ticket_id, vendor_name_manual, amount, is_selected) VALUES (?, ?, 0, 1)");
                $stmtQuote->execute([$tid, $vendorName]);
            }

            echo json_encode(['status' => 'success', 'ticket_no' => $ticketNo]);
        } catch (Exception $e) {
            http_response_code(500); 
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    /**
     * API: 新增維修工作日誌並更新狀態為處理中
     */
    public function addWorkLog(): void {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        $db = Database::getConnection();
        
        try {
            $db->beginTransaction();
            // 1. 查出 ticket_id
            $stmt = $db->prepare("SELECT id FROM tickets WHERE ticket_no = ?");
            $stmt->execute([$input['ticket_no']]);
            $tid = $stmt->fetchColumn();

            // 2. 寫入日誌表
            $stmtLog = $db->prepare("INSERT INTO maintenance_logs (ticket_id, staff_name, content) VALUES (?, ?, ?)");
            $stmtLog->execute([$tid, $input['staff_name'], $input['content']]);

            // 3. 【核心更新】自動更新工單狀態為 'processing'
            $stmtUpdate = $db->prepare("UPDATE tickets SET status = 'processing' WHERE id = ?");
            $stmtUpdate->execute([$tid]);

            $db->commit();
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            $db->rollBack();
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    // ==========================================
    // 修繕與採購專用：API 接口
    // ==========================================

    public function updateFacilityDetail() {
        header('Content-Type: application/json; charset=utf-8');
        $ticketNo = $_POST['ticket_no'] ?? '';
        $vendorName = $_POST['vendor_name'] ?? '內部維修';
        $amount = $_POST['amount'] ?? null;
        $repairDate = $_POST['repair_date'] ?? null;
        
        // 【新增】：抓取週期設定
        $frequency = $_POST['frequency'] ?? 'none';
        $customWeeks = $_POST['custom_weeks'] ?? '';

        try {
            Ticket::updateFacilityDetail($ticketNo, $vendorName, $amount, $repairDate, $frequency, $customWeeks);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); 
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function resolveFacilityRepair() {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        
        try {
            Ticket::resolveFacilityRepair(
                $input['ticket_no'], 
                $input['amount'], 
                $input['resolve_date'], 
                $input['note'] ?? '', 
                $input['processed_by']
            );
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); 
            echo json_encode(['error' => $e->getMessage()]);
        }
    }

    // ==========================================
    // 修繕與採購專用：封存與刪除 API
    // ==========================================

    public function archiveFacilityTicket() {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            Ticket::archiveFacilityTicket($input['ticket_no']);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function deleteFacilityTicket() {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            Ticket::deleteFacilityTicket($input['ticket_no']);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

}