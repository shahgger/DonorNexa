<?php
namespace App\Repositories;

use PDO;
use App\Models\AuditLog;

class AuditRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getLogs(int $limit = 50, int $offset = 0, ?string $action = null, ?string $search = null): array
    {
        $sql = "
            SELECT a.*, u.name as user_name, u.email as user_email, u.role as user_role
            FROM audit_logs a
            LEFT JOIN users u ON a.user_id = u.id
            WHERE 1=1
        ";
        $params = [];

        if ($action) {
            $sql .= " AND a.action = :action";
            $params['action'] = $action;
        }

        if ($search) {
            $sql .= " AND (a.entity LIKE :search_entity OR a.new_value LIKE :search_value OR u.name LIKE :search_name)";
            $params['search_entity'] = "%{$search}%";
            $params['search_value']  = "%{$search}%";
            $params['search_name']   = "%{$search}%";
        }

        $sql .= " ORDER BY a.id DESC LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $results = [];
        while ($row = $stmt->fetch()) {
            $results[] = new AuditLog($row);
        }
        return $results;
    }

    public function countLogs(?string $action = null, ?string $search = null): int
    {
        $sql = "
            SELECT COUNT(*) 
            FROM audit_logs a
            LEFT JOIN users u ON a.user_id = u.id
            WHERE 1=1
        ";
        $params = [];

        if ($action) {
            $sql .= " AND a.action = :action";
            $params['action'] = $action;
        }

        if ($search) {
            $sql .= " AND (a.entity LIKE :search_entity OR a.new_value LIKE :search_value OR u.name LIKE :search_name)";
            $params['search_entity'] = "%{$search}%";
            $params['search_value']  = "%{$search}%";
            $params['search_name']   = "%{$search}%";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Dashboard Statistics & Aggregations (Section 4.4 & 6):
     * 1. Live platform statistics (active requests, registered donors, units fulfilled)
     * 2. Requests per week
     * 3. Blood group demand vs supply
     * 4. Fulfilment rate
     */
    public function getLiveStats(): array
    {
        // Active open requests
        $activeReqs = (int)$this->db->query("SELECT COUNT(*) FROM blood_requests WHERE status = 'open'")->fetchColumn();

        // Total registered active donors
        $activeDonors = (int)$this->db->query("SELECT COUNT(*) FROM donors d JOIN users u ON d.user_id = u.id WHERE u.status = 'active'")->fetchColumn();

        // Units fulfilled total
        $fulfilledUnits = (int)$this->db->query("SELECT COALESCE(SUM(units), 0) FROM donations")->fetchColumn();

        // Total registered hospitals
        $totalHospitals = (int)$this->db->query("SELECT COUNT(*) FROM hospitals WHERE verification_status = 'verified'")->fetchColumn();

        return [
            'active_requests' => $activeReqs,
            'registered_donors' => $activeDonors,
            'units_fulfilled' => $fulfilledUnits,
            'verified_hospitals' => $totalHospitals
        ];
    }

    public function getRequestsPerWeek(): array
    {
        $stmt = $this->db->query("
            SELECT 
                DATE_FORMAT(created_at, '%Y-%u') AS year_week,
                DATE(MIN(created_at)) AS week_start,
                COUNT(*) AS request_count
            FROM blood_requests
            GROUP BY year_week
            ORDER BY year_week DESC
            LIMIT 8
        ");
        return array_reverse($stmt->fetchAll());
    }

    public function getDemandVsSupply(): array
    {
        $stmt = $this->db->query("
            SELECT 
                bg.blood_group,
                COALESCE(dem.total_demanded, 0) AS units_demanded,
                COALESCE(sup.total_supplied, 0) AS units_supplied
            FROM (
                SELECT 'A+' AS blood_group UNION SELECT 'A-' UNION 
                SELECT 'B+' UNION SELECT 'B-' UNION 
                SELECT 'AB+' UNION SELECT 'AB-' UNION 
                SELECT 'O+' UNION SELECT 'O-'
            ) bg
            LEFT JOIN (
                SELECT blood_group, SUM(units_needed) AS total_demanded
                FROM blood_requests
                GROUP BY blood_group
            ) dem ON bg.blood_group = dem.blood_group
            LEFT JOIN (
                SELECT blood_group, SUM(units_available) AS total_supplied
                FROM blood_inventory
                GROUP BY blood_group
            ) sup ON bg.blood_group = sup.blood_group
            ORDER BY bg.blood_group ASC
        ");
        return $stmt->fetchAll();
    }

    public function getFulfilmentRate(): float
    {
        $stmt = $this->db->query("
            SELECT 
                COALESCE(SUM(units_fulfilled), 0) AS fulfilled,
                COALESCE(SUM(units_needed), 1) AS needed
            FROM blood_requests
        ");
        $data = $stmt->fetch();
        $rate = ($data['fulfilled'] / max(1, $data['needed'])) * 100.0;
        return round($rate, 1);
    }
}
