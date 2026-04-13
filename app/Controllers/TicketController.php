<?php

declare(strict_types=1);

require_once BASE_PATH . '/app/Services/AiParserService.php';
require_once BASE_PATH . '/app/Models/Ticket.php';

class TicketController
{
    /**
     * 第一階段：僅解析訊息，不寫入資料庫
     */
    public function parseOnly(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

        $input = json_decode(file_get_contents('php://input'), true);
        $message = $input['message'] ?? '';

        try {
            $parsedData = AiParserService::parse($message);
            echo json_encode(['status' => 'success', 'data' => $parsedData]);
        } catch (Exception $e) {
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
}