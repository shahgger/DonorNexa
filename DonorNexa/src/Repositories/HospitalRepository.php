<?php
namespace App\Repositories;

use PDO;
use App\Contracts\FindableByIdInterface;
use App\Models\Hospital;

class HospitalRepository implements FindableByIdInterface
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findByUserId(int $userId): ?Hospital
    {
        $stmt = $this->db->prepare("
            SELECT h.*, u.email, c.city_name, c.province,
                   (SELECT COUNT(*) FROM blood_requests br WHERE br.hospital_id = h.id AND br.urgency = 'Critical' AND br.status = 'open') AS open_critical_count
            FROM hospitals h
            JOIN users u ON h.user_id = u.id
            JOIN cities c ON h.city_id = c.id
            WHERE h.user_id = :user_id
        ");
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ? new Hospital($row) : null;
    }

    public function findById(int $id): ?Hospital
    {
        $stmt = $this->db->prepare("
            SELECT h.*, u.email, c.city_name, c.province,
                   (SELECT COUNT(*) FROM blood_requests br WHERE br.hospital_id = h.id AND br.urgency = 'Critical' AND br.status = 'open') AS open_critical_count
            FROM hospitals h
            JOIN users u ON h.user_id = u.id
            JOIN cities c ON h.city_id = c.id
            WHERE h.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new Hospital($row) : null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO hospitals (user_id, hospital_name, licence_no, licence_file, city_id, phone, address, verification_status, trust_score, created_at)
            VALUES (:user_id, :hospital_name, :licence_no, :licence_file, :city_id, :phone, :address, :verification_status, 100, NOW())
        ");
        $stmt->execute([
            'user_id' => $data['user_id'],
            'hospital_name' => $data['hospital_name'],
            'licence_no' => $data['licence_no'],
            'licence_file' => $data['licence_file'],
            'city_id' => $data['city_id'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'verification_status' => $data['verification_status'] ?? 'pending'
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateVerification(int $id, string $status): bool
    {
        $stmt = $this->db->prepare("UPDATE hospitals SET verification_status = :status WHERE id = :id");
        $success = $stmt->execute(['status' => $status, 'id' => $id]);

        // Also update corresponding user status
        $userStatus = ($status === 'verified') ? 'active' : (($status === 'rejected') ? 'blocked' : 'pending');
        $updUser = $this->db->prepare("UPDATE users SET status = :status WHERE id = (SELECT user_id FROM hospitals WHERE id = :id)");
        $updUser->execute(['status' => $userStatus, 'id' => $id]);

        return $success;
    }

    public function adjustTrustScore(int $id, int $delta): bool
    {
        $stmt = $this->db->prepare("UPDATE hospitals SET trust_score = GREATEST(0, LEAST(100, trust_score + :delta)) WHERE id = :id");
        return $stmt->execute(['delta' => $delta, 'id' => $id]);
    }

    public function getInventory(int $hospitalId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM blood_inventory WHERE hospital_id = :hid ORDER BY blood_group ASC");
        $stmt->execute(['hid' => $hospitalId]);
        return $stmt->fetchAll();
    }

    public function updateInventoryUnit(int $hospitalId, string $bloodGroup, int $units): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO blood_inventory (hospital_id, blood_group, units_available, updated_at)
            VALUES (:hid, :bg, :units, NOW())
            ON DUPLICATE KEY UPDATE units_available = GREATEST(0, units_available + :units_add), updated_at = NOW()
        ");
        return $stmt->execute(['hid' => $hospitalId, 'bg' => $bloodGroup, 'units' => max(0, $units), 'units_add' => $units]);
    }

    public function getAll(int $limit = 50, int $offset = 0, ?string $status = null): array
    {
        $sql = "
            SELECT h.*, u.email, u.status as user_status, c.city_name, c.province
            FROM hospitals h
            JOIN users u ON h.user_id = u.id
            JOIN cities c ON h.city_id = c.id
        ";
        $params = [];

        if ($status) {
            $sql .= " WHERE h.verification_status = :status";
            $params['status'] = $status;
        }

        $sql .= " ORDER BY h.id DESC LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $results = [];
        while ($row = $stmt->fetch()) {
            $results[] = new Hospital($row);
        }
        return $results;
    }
}
