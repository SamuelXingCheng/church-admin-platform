<?php
declare(strict_types=1);
require_once BASE_PATH . '/app/Models/DispatchGroup.php';

class DispatchGroupController 
{
    public function create(): void {
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            $token = DispatchGroup::create($input['group_name'], $input['vendor_name'], $input['ticket_nos']);
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
            $url = "{$protocol}://{$_SERVER['HTTP_HOST']}/admin/public/index.php/vendor?token={$token}";
            echo json_encode(['status' => 'success', 'url' => $url]);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function list(): void {
        echo json_encode(['status' => 'success', 'data' => DispatchGroup::getAll()]);
    }

    public function addTickets(): void {
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            DispatchGroup::addTickets((int)$input['group_id'], $input['ticket_nos']);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function getByToken(): void {
        $token = $_GET['token'] ?? '';
        try {
            $data = DispatchGroup::getTicketsByToken($token);
            if (!$data) { http_response_code(404); echo json_encode(['error' => '無效的安全憑證']); return; }
            echo json_encode(['status' => 'success', 'data' => $data['tickets'], 'vendor' => $data['vendor_name']]);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function updateDriver(): void {
        $input = json_decode(file_get_contents('php://input'), true);
        $token = $input['token'] ?? '';
        $ticketNo = $input['ticket_no'] ?? '';
        
        require_once BASE_PATH . '/config/database.php';
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT dg.id FROM dispatch_groups dg JOIN dispatch_group_tickets dgt ON dg.id = dgt.group_id WHERE dg.token = ? AND dgt.ticket_no = ?");
        $stmt->execute([$token, $ticketNo]);
        if (!$stmt->fetchColumn()) {
            http_response_code(403); echo json_encode(['error' => '無權限修改此工單']); return;
        }

        require_once BASE_PATH . '/app/Models/Ticket.php';
        Ticket::updateDriverInfo($ticketNo, $input['driver_name']??'', $input['driver_phone']??'', $input['license_plate']??'');
        echo json_encode(['status' => 'success']);
    }
}