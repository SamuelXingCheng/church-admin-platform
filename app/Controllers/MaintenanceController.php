<?php
declare(strict_types=1);
require_once BASE_PATH . '/app/Models/Maintenance.php';

class MaintenanceController
{
    public function save(): void {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            Maintenance::saveSchedule(
                (int)($input['id'] ?? 0),
                $input['title'] ?? '',
                $input['category'] ?? 'internal',
                $input['frequency'] ?? 'monthly',
                $input['vendor_name'] ?? '',
                $input['next_due_date'] ?? date('Y-m-d')
            );
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function delete(): void {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            Maintenance::deleteSchedule((int)$input['id']);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function complete(): void {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            Maintenance::completeTask((int)$input['id']);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }
}