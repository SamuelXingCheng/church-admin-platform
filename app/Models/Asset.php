<?php
declare(strict_types=1);
require_once BASE_PATH . '/config/database.php';

class Asset
{
    // 取得所有消耗品清單
    public static function getConsumables(): array {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM consumables ORDER BY item_name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 更新庫存 (進貨 or 領用)
    public static function updateConsumableStock(int $id, string $action, int $amount): bool {
        $db = Database::getConnection();
        if ($action === 'add') {
            // 進貨：增加數量，並更新最後進貨日
            $stmt = $db->prepare("UPDATE consumables SET stock_quantity = stock_quantity + ?, last_restock_date = CURRENT_DATE WHERE id = ?");
            return $stmt->execute([$amount, $id]);
        } elseif ($action === 'deduct') {
            // 領用：扣除數量 (使用 GREATEST 確保不會扣成負數)
            $stmt = $db->prepare("UPDATE consumables SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?");
            return $stmt->execute([$amount, $id]);
        }
        return false;
    }

    // 新增全新消耗品品項
    public static function addConsumable(string $name, int $qty, string $unit, int $minThreshold): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT INTO consumables (item_name, stock_quantity, unit, min_threshold, last_restock_date) VALUES (?, ?, ?, ?, CURRENT_DATE)");
        return $stmt->execute([$name, $qty, $unit, $minThreshold]);
    }
}