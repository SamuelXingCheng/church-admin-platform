<?php
declare(strict_types=1);

require_once BASE_PATH . '/config/database.php';

class Contract {
    public static function getAll(): array {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM contracts ORDER BY next_due_date ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}