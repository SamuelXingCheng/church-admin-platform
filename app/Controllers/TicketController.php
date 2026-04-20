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

        try {
            if (empty($ticketNo) || empty($status)) throw new Exception("缺少必要參數");
            Ticket::updateStatus($ticketNo, $status);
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
}