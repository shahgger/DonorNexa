<?php
namespace App\Repositories;

use PDO;
use App\Contracts\FindableByIdInterface;
use App\Models\User;

class UserRepository implements FindableByIdInterface
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findById(int $id): ?User
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? new User($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ? new User($row) : null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO users (name, email, password_hash, role, status, created_at)
            VALUES (:name, :email, :password_hash, :role, :status, NOW())
        ");
        $stmt->execute([
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'password_hash' => $data['password_hash'],
            'role' => $data['role'],
            'status' => $data['status'] ?? 'active'
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET status = :status WHERE id = :id");
        return $stmt->execute(['status' => $status, 'id' => $id]);
    }

    public function getAll(int $limit = 50, int $offset = 0, ?string $role = null, ?string $search = null): array
    {
        $sql = "SELECT * FROM users WHERE 1=1";
        $params = [];

        if ($role) {
            $sql .= " AND role = :role";
            $params['role'] = $role;
        }

        if ($search) {
            $sql .= " AND (name LIKE :search_name OR email LIKE :search_email)";
            $params['search_name']  = "%{$search}%";
            $params['search_email'] = "%{$search}%";
        }

        $sql .= " ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $results = [];
        while ($row = $stmt->fetch()) {
            $results[] = new User($row);
        }
        return $results;
    }

    public function count(?string $role = null, ?string $search = null): int
    {
        $sql = "SELECT COUNT(*) FROM users WHERE 1=1";
        $params = [];

        if ($role) {
            $sql .= " AND role = :role";
            $params['role'] = $role;
        }

        if ($search) {
            $sql .= " AND (name LIKE :search_name OR email LIKE :search_email)";
            $params['search_name']  = "%{$search}%";
            $params['search_email'] = "%{$search}%";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }
}
