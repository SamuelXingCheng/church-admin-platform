<?php
declare(strict_types=1);
require_once BASE_PATH . '/config/database.php';

class Maintenance
{
    // 取得所有未封存的保養排程
    public static function getAllSchedules(): array {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM maintenance_schedules WHERE is_active = 1 ORDER BY next_due_date ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 新增或更新排程
    public static function saveSchedule(int $id, string $title, string $category, string $frequency, string $vendor, string $nextDate): bool {
        $db = Database::getConnection();
        if ($id > 0) {
            $stmt = $db->prepare("UPDATE maintenance_schedules SET title=?, category=?, frequency=?, vendor_name=?, next_due_date=? WHERE id=?");
            return $stmt->execute([$title, $category, $frequency, $vendor, $nextDate, $id]);
        } else {
            $stmt = $db->prepare("INSERT INTO maintenance_schedules (title, category, frequency, vendor_name, next_due_date) VALUES (?, ?, ?, ?, ?)");
            return $stmt->execute([$title, $category, $frequency, $vendor, $nextDate]);
        }
    }

    // 刪除排程 (軟刪除)
    public static function deleteSchedule(int $id): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE maintenance_schedules SET is_active = 0 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // 確認完工，自動展延下一個週期
    public static function completeTask(int $id): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT frequency, next_due_date FROM maintenance_schedules WHERE id = ?");
        $stmt->execute([$id]);
        $task = $stmt->fetch();

        if (!$task) return false;

        $lastDate = $task['next_due_date'];
        $freq = $task['frequency'];
        
        $interval = '1 month';
        switch($freq) {
            case 'weekly': $interval = '1 week'; break;
            case 'monthly': $interval = '1 month'; break;
            case 'quarterly': $interval = '3 months'; break;
            case 'yearly': $interval = '1 year'; break;
        }
        $nextDate = date('Y-m-d', strtotime($lastDate . " + " . $interval));

        $update = $db->prepare("UPDATE maintenance_schedules SET last_done_date = ?, next_due_date = ? WHERE id = ?");
        return $update->execute([$lastDate, $nextDate, $id]);
    }
}