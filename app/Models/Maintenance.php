<?php
class Maintenance {
    /**
     * 取得所有週期任務 (Track D)
     */
    public static function getAllSchedules(): array {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM maintenance_schedules WHERE is_active = 1 ORDER BY next_due_date ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * 當一個任務被勾選「完成」時，自動計算下一個週期日期
     */
    public static function completeTask($id): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT frequency, next_due_date FROM maintenance_schedules WHERE id = ?");
        $stmt->execute([$id]);
        $task = $stmt->fetch();

        $lastDate = $task['next_due_date'];
        $freq = $task['frequency'];
        
        // 計算新日期
        $nextDate = date('Y-m-d', strtotime($lastDate . " + " . self::getInterval($freq)));

        $update = $db->prepare("UPDATE maintenance_schedules SET last_done_date = ?, next_due_date = ? WHERE id = ?");
        return $update->execute([$lastDate, $nextDate, $id]);
    }

    private static function getInterval($freq) {
        switch($freq) {
            case 'weekly': return '1 week';
            case 'monthly': return '1 month';
            case 'quarterly': return '3 months';
            case 'yearly': return '1 year';
            default: return '1 month';
        }
    }
}