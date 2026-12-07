<?php
namespace App\Repositories;

use PDO;
use App\Contracts\FindableByIdInterface;
use App\Models\Donor;

class DonorRepository implements FindableByIdInterface
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findByUserId(int $userId): ?Donor
    {
        $stmt = $this->db->prepare("
            SELECT d.*, u.name, u.email, c.city_name, c.province,
                   (SELECT COUNT(*) FROM donations don JOIN request_matches rm ON don.match_id = rm.id WHERE rm.donor_id = d.id) as total_donations
            FROM donors d
            JOIN users u ON d.user_id = u.id
            JOIN cities c ON d.city_id = c.id
            WHERE d.user_id = :user_id
        ");
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ? new Donor($row) : null;
    }

    public function findById(int $id): ?Donor
    {
        $stmt = $this->db->prepare("
            SELECT d.*, u.name, u.email, c.city_name, c.province,
                   (SELECT COUNT(*) FROM donations don JOIN request_matches rm ON don.match_id = rm.id WHERE rm.donor_id = d.id) as total_donations
            FROM donors d
            JOIN users u ON d.user_id = u.id
            JOIN cities c ON d.city_id = c.id
            WHERE d.id = :id
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new Donor($row) : null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO donors (user_id, blood_group, dob, weight, city_id, phone, cnic, last_donation_date, is_available, photo, created_at)
            VALUES (:user_id, :blood_group, :dob, :weight, :city_id, :phone, :cnic, :last_donation_date, :is_available, :photo, NOW())
        ");
        $stmt->execute([
            'user_id' => $data['user_id'],
            'blood_group' => $data['blood_group'],
            'dob' => $data['dob'],
            'weight' => $data['weight'],
            'city_id' => $data['city_id'],
            'phone' => $data['phone'],
            'cnic' => $data['cnic'],
            'last_donation_date' => $data['last_donation_date'] ?? null,
            'is_available' => $data['is_available'] ?? 1,
            'photo' => $data['photo'] ?? null
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateProfile(int $donorId, array $data): bool
    {
        $fields = [];
        $params = ['id' => $donorId];

        if (isset($data['weight'])) {
            $fields[] = "weight = :weight";
            $params['weight'] = $data['weight'];
        }
        if (isset($data['city_id'])) {
            $fields[] = "city_id = :city_id";
            $params['city_id'] = $data['city_id'];
        }
        if (isset($data['phone'])) {
            $fields[] = "phone = :phone";
            $params['phone'] = $data['phone'];
        }
        if (isset($data['photo'])) {
            $fields[] = "photo = :photo";
            $params['photo'] = $data['photo'];
        }
        if (isset($data['is_available'])) {
            $fields[] = "is_available = :is_available";
            $params['is_available'] = $data['is_available'];
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE donors SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function toggleAvailability(int $donorId): bool
    {
        $stmt = $this->db->prepare("UPDATE donors SET is_available = NOT is_available WHERE id = :id");
        return $stmt->execute(['id' => $donorId]);
    }

    public function getMatchedRequests(int $donorId): array
    {
        $stmt = $this->db->prepare("
            SELECT rm.id AS match_id, rm.score, rm.status AS match_status, rm.responded_at,
                   br.id AS request_id, br.blood_group, br.units_needed, br.units_fulfilled,
                   br.urgency, br.required_by, br.ward_notes, br.status AS request_status,
                   h.hospital_name, c.city_name, c.province
            FROM request_matches rm
            JOIN blood_requests br ON rm.request_id = br.id
            JOIN hospitals h ON br.hospital_id = h.id
            JOIN cities c ON h.city_id = c.id
            WHERE rm.donor_id = :donor_id
            ORDER BY rm.id DESC
        ");
        $stmt->execute(['donor_id' => $donorId]);
        return $stmt->fetchAll();
    }

    public function getDonationHistory(int $donorId): array
    {
        $stmt = $this->db->prepare("
            SELECT d.*, br.blood_group, h.hospital_name, c.city_name, u.name AS verifier_name
            FROM donations d
            JOIN request_matches rm ON d.match_id = rm.id
            JOIN blood_requests br ON rm.request_id = br.id
            JOIN hospitals h ON br.hospital_id = h.id
            JOIN cities c ON h.city_id = c.id
            LEFT JOIN users u ON d.verified_by = u.id
            WHERE rm.donor_id = :donor_id
            ORDER BY d.donated_on DESC
        ");
        $stmt->execute(['donor_id' => $donorId]);
        return $stmt->fetchAll();
    }

    public function search(array $filters, int $limit = 20, int $offset = 0): array
    {
        $sql = "
            SELECT d.*, u.name, u.email, c.city_name, c.province,
                   TIMESTAMPDIFF(YEAR, d.dob, CURDATE()) as age
            FROM donors d
            JOIN users u ON d.user_id = u.id
            JOIN cities c ON d.city_id = c.id
            WHERE u.status = 'active'
        ";
        $params = [];

        if (!empty($filters['blood_group'])) {
            $sql .= " AND d.blood_group = :bg";
            $params['bg'] = $filters['blood_group'];
        }
        if (!empty($filters['city_id'])) {
            $sql .= " AND d.city_id = :city";
            $params['city'] = $filters['city_id'];
        }
        if (isset($filters['is_available']) && $filters['is_available'] !== '') {
            $sql .= " AND d.is_available = :avail";
            $params['avail'] = (int)$filters['is_available'];
        }
        if (!empty($filters['q'])) {
            $sql .= " AND (u.name LIKE :q1 OR d.phone LIKE :q2 OR c.city_name LIKE :q3)";
            $like = "%{$filters['q']}%";
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }

        $sql .= " ORDER BY d.id DESC LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $results = [];
        while ($row = $stmt->fetch()) {
            $results[] = new Donor($row);
        }
        return $results;
    }
}
