<?php
namespace App\Controllers;

use App\Repositories\HospitalRepository;
use App\Repositories\UserRepository;
use App\Repositories\DonorRepository;
use App\Repositories\RequestRepository;
use App\Repositories\AuditRepository;
use App\Services\AuditService;

class AdminController extends BaseController
{
    private HospitalRepository $hospitalRepo;
    private UserRepository $userRepo;
    private DonorRepository $donorRepo;
    private RequestRepository $requestRepo;
    private AuditRepository $auditRepo;
    private AuditService $auditService;

    public function __construct()
    {
        parent::__construct();
        $this->requireRole('admin');
        $this->hospitalRepo = new HospitalRepository($this->db);
        $this->userRepo = new UserRepository($this->db);
        $this->donorRepo = new DonorRepository($this->db);
        $this->requestRepo = new RequestRepository($this->db);
        $this->auditRepo = new AuditRepository($this->db);
        $this->auditService = new AuditService($this->db);
    }

    public function dashboard(): void
    {
        $stats = $this->auditRepo->getLiveStats();
        $requestsPerWeek = $this->auditRepo->getRequestsPerWeek();
        $demandSupply = $this->auditRepo->getDemandVsSupply();
        $fulfilmentRate = $this->auditRepo->getFulfilmentRate();

        $pendingHospitals = $this->hospitalRepo->getAll(10, 0, 'pending');
        $recentAudits = $this->auditRepo->getLogs(10, 0);

        $this->render('admin/dashboard', [
            'pageTitle' => 'Admin Mission Control - DonorNexa',
            'stats' => $stats,
            'requestsPerWeek' => $requestsPerWeek,
            'demandSupply' => $demandSupply,
            'fulfilmentRate' => $fulfilmentRate,
            'pendingHospitals' => $pendingHospitals,
            'recentAudits' => $recentAudits
        ]);
    }

    public function hospitals(): void
    {
        $status = $_GET['status'] ?? null;
        $hospitals = $this->hospitalRepo->getAll(50, 0, $status);

        $this->render('admin/hospitals', [
            'pageTitle' => 'Hospital Verification & Management',
            'hospitals' => $hospitals,
            'currentFilter' => $status
        ]);
    }

    public function verifyHospital(): void
    {
        $this->validateCsrf();

        $hospitalId = (int)($_POST['hospital_id'] ?? 0);
        $decision = $_POST['decision'] ?? 'verified'; // 'verified' or 'rejected'

        $this->hospitalRepo->updateVerification($hospitalId, $decision);
        $this->auditService->log(
            $this->currentUser->id,
            'VERIFY_HOSPITAL',
            'hospitals:' . $hospitalId,
            'verification_status:pending',
            "verification_status:{$decision}"
        );

        $this->setFlash('success', "Hospital status updated to {$decision}.");
        $this->redirect('admin_hospitals.php');
    }

    public function users(): void
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $role = $_GET['role'] ?? null;
        $search = $_GET['q'] ?? null;

        $users = $this->userRepo->getAll($limit, $offset, $role, $search);
        $totalUsers = $this->userRepo->count($role, $search);
        $totalPages = ceil($totalUsers / $limit);

        $this->render('admin/users', [
            'pageTitle' => 'User Management & Role Access',
            'users' => $users,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'role' => $role,
            'search' => $search
        ]);
    }

    public function toggleUserStatus(): void
    {
        $this->validateCsrf();

        $userId = (int)($_POST['user_id'] ?? 0);
        $newStatus = $_POST['status'] ?? 'active'; // 'active' or 'blocked'

        $this->userRepo->updateStatus($userId, $newStatus);
        $this->auditService->log(
            $this->currentUser->id,
            'UPDATE_USER_STATUS',
            'users:' . $userId,
            null,
            "status:{$newStatus}"
        );

        $this->setFlash('success', "User account status changed to {$newStatus}.");
        $this->redirect('admin_users.php');
    }

    public function auditLogs(): void
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 25;
        $offset = ($page - 1) * $limit;
        $action = $_GET['action'] ?? null;
        $search = $_GET['q'] ?? null;

        $logs = $this->auditRepo->getLogs($limit, $offset, $action, $search);
        $totalLogs = $this->auditRepo->countLogs($action, $search);
        $totalPages = ceil($totalLogs / $limit);

        $this->render('admin/audit_logs', [
            'pageTitle' => 'System Audit Logs & Traceability',
            'logs' => $logs,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'currentAction' => $action,
            'search' => $search
        ]);
    }

    public function settings(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();

            $cooldown = (int)($_POST['cooldown_days'] ?? 90);
            $criticalMax = (int)($_POST['critical_max_open'] ?? 3);

            $stmt = $this->db->prepare("UPDATE system_settings SET setting_value = :val WHERE setting_key = :k");
            $stmt->execute(['val' => (string)$cooldown, 'k' => 'cooldown_days']);
            $stmt->execute(['val' => (string)$criticalMax, 'k' => 'critical_max_open']);

            $this->auditService->log($this->currentUser->id, 'UPDATE_SETTINGS', 'system_settings', null, "cooldown: {$cooldown}, max_critical: {$criticalMax}");
            $this->setFlash('success', 'System business rules updated successfully.');
            $this->redirect('admin_settings.php');
        }

        $stmt = $this->db->query("SELECT * FROM system_settings");
        $settings = $stmt->fetchAll();

        $this->render('admin/settings', [
            'pageTitle' => 'Configurable Business Rules & Settings',
            'settings' => $settings
        ]);
    }

    public function exportCsv(): void
    {
        $type = $_GET['type'] ?? 'requests';
        $filename = "donornexa_{$type}_" . date('Y-m-d') . ".csv";

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        if ($type === 'requests') {
            fputcsv($output, ['Request ID', 'Hospital Name', 'Blood Group', 'Units Needed', 'Units Fulfilled', 'Urgency', 'Required By', 'Status', 'Created At']);
            $stmt = $this->db->query("
                SELECT br.id, h.hospital_name, br.blood_group, br.units_needed, br.units_fulfilled, br.urgency, br.required_by, br.status, br.created_at
                FROM blood_requests br
                JOIN hospitals h ON br.hospital_id = h.id
                ORDER BY br.id DESC
            ");
            while ($row = $stmt->fetch()) {
                fputcsv($output, $row);
            }
        } elseif ($type === 'donors') {
            fputcsv($output, ['Donor ID', 'Name', 'Email', 'Blood Group', 'Phone', 'City', 'Province', 'Last Donation', 'Is Available', 'Status']);
            $stmt = $this->db->query("
                SELECT d.id, u.name, u.email, d.blood_group, d.phone, c.city_name, c.province, d.last_donation_date, d.is_available, u.status
                FROM donors d
                JOIN users u ON d.user_id = u.id
                JOIN cities c ON d.city_id = c.id
                ORDER BY d.id DESC
            ");
            while ($row = $stmt->fetch()) {
                fputcsv($output, $row);
            }
        } elseif ($type === 'audit') {
            fputcsv($output, ['Log ID', 'User ID', 'User Name', 'Action', 'Entity', 'Old Value', 'New Value', 'IP Address', 'Timestamp']);
            $stmt = $this->db->query("
                SELECT a.id, a.user_id, u.name, a.action, a.entity, a.old_value, a.new_value, a.ip_address, a.created_at
                FROM audit_logs a
                LEFT JOIN users u ON a.user_id = u.id
                ORDER BY a.id DESC
            ");
            while ($row = $stmt->fetch()) {
                fputcsv($output, $row);
            }
        }

        fclose($output);
        exit;
    }
}
