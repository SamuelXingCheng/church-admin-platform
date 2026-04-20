<?php
declare(strict_types=1);
require_once BASE_PATH . '/config/database.php';

class DispatchGroup 
{
    public static function create(string $groupName, string $vendorName, array $ticketNos): string 
    {
        $db = Database::getConnection();
        $token = bin2hex(random_bytes(16));
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("INSERT INTO dispatch_groups (group_name, vendor_name, token) VALUES (?, ?, ?)");
            $stmt->execute([$groupName, $vendorName, $token]);
            $groupId = $db->lastInsertId();

            $stmtTick = $db->prepare("INSERT IGNORE INTO dispatch_group_tickets (group_id, ticket_no) VALUES (?, ?)");
            foreach ($ticketNos as $no) {
                $stmtTick->execute([$groupId, $no]);
            }
            $db->commit();
            return $token;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public static function getAll(): array 
    {
        $db = Database::getConnection();
        $stmt = $db->query("
            SELECT dg.*, 
                   COUNT(dgt.ticket_no) as ticket_count,
                   GROUP_CONCAT(dgt.ticket_no SEPARATOR ', ') as ticket_list
            FROM dispatch_groups dg
            LEFT JOIN dispatch_group_tickets dgt ON dg.id = dgt.group_id
            GROUP BY dg.id
            ORDER BY dg.id DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function addTickets(int $groupId, array $ticketNos): bool 
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("INSERT IGNORE INTO dispatch_group_tickets (group_id, ticket_no) VALUES (?, ?)");
        foreach ($ticketNos as $no) {
            $stmt->execute([$groupId, $no]);
        }
        return true;
    }

    public static function getTicketsByToken(string $token): ?array 
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, vendor_name FROM dispatch_groups WHERE token = ?");
        $stmt->execute([$token]);
        $group = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$group) return null;

        $stmtTick = $db->prepare("SELECT ticket_no FROM dispatch_group_tickets WHERE group_id = ?");
        $stmtTick->execute([$group['id']]);
        $ticketNos = $stmtTick->fetchAll(PDO::FETCH_COLUMN);

        if (empty($ticketNos)) return ['vendor_name' => $group['vendor_name'], 'tickets' => []];

        require_once BASE_PATH . '/app/Models/Ticket.php';
        $tickets = Ticket::getMultipleByNos($ticketNos);
        return ['vendor_name' => $group['vendor_name'], 'tickets' => $tickets];
    }
}