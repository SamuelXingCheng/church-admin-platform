<?php
declare(strict_types=1);
require_once BASE_PATH . '/app/Models/Asset.php';

class AssetController
{
    public function getConsumables(): void {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $data = Asset::getConsumables();
            echo json_encode(['status' => 'success', 'data' => $data]);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function updateStock(): void {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            Asset::updateConsumableStock((int)$input['id'], $input['action'], (int)$input['amount']);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function createConsumable(): void {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            Asset::addConsumable($input['item_name'], (int)$input['stock_quantity'], $input['unit'], (int)$input['min_threshold']);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    // ==========================================
    // 固定資產 API 接口
    // ==========================================

    public function getAssets(): void {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $data = Asset::getAssets();
            echo json_encode(['status' => 'success', 'data' => $data]);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function createAsset(): void {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            Asset::addAsset(
                $input['asset_name'] ?? '',
                $input['location'] ?? '',
                $input['model_no'] ?? '',
                (int)($input['install_year'] ?? date('Y')),
                $input['vendor_info'] ?? ''
            );
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }

    public function deleteAsset(): void {
        header('Content-Type: application/json; charset=utf-8');
        $input = json_decode(file_get_contents('php://input'), true);
        try {
            Asset::deleteAsset((int)$input['id']);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            http_response_code(500); echo json_encode(['error' => $e->getMessage()]);
        }
    }
}