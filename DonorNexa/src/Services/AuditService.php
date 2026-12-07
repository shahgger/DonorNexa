<?php
namespace App\Services;

use PDO;

class AuditService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function log(?int $userId, string $action, string $entity, ?string $oldValue = null, ?string $newValue = null): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $this->db->prepare("
            INSERT INTO audit_logs (user_id, action, entity, old_value, new_value, ip_address, created_at)
            VALUES (:user_id, :action, :entity, :old_val, :new_val, :ip, NOW())
        ");
        $stmt->execute([
            'user_id' => $userId,
            'action' => $action,
            'entity' => $entity,
            'old_val' => $oldValue,
            'new_val' => $newValue,
            'ip' => $ip
        ]);
    }
}
