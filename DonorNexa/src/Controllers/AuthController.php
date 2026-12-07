<?php
namespace App\Controllers;

use Exception;
use App\Services\AuthService;
use App\Services\AuditService;
use App\Repositories\UserRepository;
use App\Repositories\DonorRepository;
use App\Repositories\HospitalRepository;
use App\Exceptions\AuthException;
use App\Exceptions\ValidationException;

class AuthController extends BaseController
{
    private AuthService $authService;
    private UserRepository $userRepo;
    private DonorRepository $donorRepo;
    private HospitalRepository $hospitalRepo;
    private AuditService $auditService;

    public function __construct()
    {
        parent::__construct();
        $this->authService = new AuthService($this->db);
        $this->userRepo = new UserRepository($this->db);
        $this->donorRepo = new DonorRepository($this->db);
        $this->hospitalRepo = new HospitalRepository($this->db);
        $this->auditService = new AuditService($this->db);
    }

    public function showLogin(): void
    {
        if ($this->currentUser) {
            $this->redirectBasedOnRole($this->currentUser->role);
        }

        $this->render('auth/login', [
            'pageTitle' => 'Sign In to DonorNexa'
        ]);
    }

    public function processLogin(): void
    {
        $this->validateCsrf();

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);

        try {
            $user = $this->authService->login($email, $password, $remember);
            $this->auditService->log($user->id, 'USER_LOGIN', 'users:' . $user->id, null, "Logged in from {$_SERVER['REMOTE_ADDR']}");
            $this->setFlash('success', "Welcome back, {$user->name}!");
            $this->redirectBasedOnRole($user->role);
        } catch (AuthException $e) {
            $this->setFlash('error', $e->getMessage());
            $this->render('auth/login', [
                'pageTitle' => 'Sign In to DonorNexa',
                'oldEmail' => $email
            ]);
        }
    }

    public function showRegister(): void
    {
        if ($this->currentUser) {
            $this->redirectBasedOnRole($this->currentUser->role);
        }

        $cities = $this->db->query("SELECT * FROM cities ORDER BY city_name ASC")->fetchAll();
        $this->render('auth/register', [
            'pageTitle' => 'Register with DonorNexa',
            'cities' => $cities
        ]);
    }

    public function processRegisterDonor(): void
    {
        $this->validateCsrf();

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';
        $bloodGroup = $_POST['blood_group'] ?? '';
        $dob = $_POST['dob'] ?? '';
        $weight = (float)($_POST['weight'] ?? 0);
        $cityId = (int)($_POST['city_id'] ?? 0);
        $phone = trim($_POST['phone'] ?? '');
        $cnic = trim($_POST['cnic'] ?? '');

        $errors = [];

        if (empty($name) || strlen($name) < 3) {
            $errors[] = "Full name must be at least 3 characters.";
        }
        if (!AuthService::validateEmail($email)) {
            $errors[] = "Please provide a valid email address.";
        }
        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters long.";
        }
        if ($password !== $passwordConfirm) {
            $errors[] = "Passwords do not match.";
        }
        if (!AuthService::validatePhone($phone)) {
            $errors[] = "Mobile number must be in standard Pakistani format (03XX-XXXXXXX or 03XXXXXXXXX).";
        }
        if (!AuthService::validateCnic($cnic)) {
            $errors[] = "CNIC must follow the 13-digit format (XXXXX-XXXXXXX-X).";
        }
        if ($weight < 50.0) {
            $errors[] = "Weight must be at least 50 kg for blood donation eligibility.";
        }

        // Age calculation
        if (!empty($dob)) {
            $birthYear = (int)date('Y', strtotime($dob));
            $age = (int)date('Y') - $birthYear;
            if ($age < 18 || $age > 60) {
                $errors[] = "Donor must be between 18 and 60 years of age.";
            }
        } else {
            $errors[] = "Date of birth is required.";
        }

        // Check if email or cnic exists
        if ($this->userRepo->findByEmail($email)) {
            $errors[] = "An account with this email address already exists.";
        }

        if (!empty($errors)) {
            $cities = $this->db->query("SELECT * FROM cities ORDER BY city_name ASC")->fetchAll();
            $this->setFlash('error', implode('<br>', $errors));
            $this->render('auth/register', [
                'pageTitle' => 'Register with DonorNexa',
                'cities' => $cities,
                'old' => $_POST,
                'activeTab' => 'donor'
            ]);
            return;
        }

        // Create User & Donor profile inside transaction
        $this->db->beginTransaction();
        try {
            $userId = $this->userRepo->create([
                'name' => $name,
                'email' => $email,
                'password_hash' => AuthService::hashPassword($password),
                'role' => 'donor',
                'status' => 'active'
            ]);

            $this->donorRepo->create([
                'user_id' => $userId,
                'blood_group' => $bloodGroup,
                'dob' => $dob,
                'weight' => $weight,
                'city_id' => $cityId,
                'phone' => $phone,
                'cnic' => $cnic,
                'is_available' => 1
            ]);

            $this->auditService->log($userId, 'REGISTER_DONOR', 'donors:' . $userId, null, "Registered donor {$name} ({$bloodGroup})");
            $this->db->commit();

            $this->setFlash('success', 'Registration successful! You may now sign in.');
            $this->redirect('login.php');
        } catch (Exception $e) {
            $this->db->rollBack();
            $this->setFlash('error', 'Registration failed: ' . $e->getMessage());
            $this->redirect('register.php');
        }
    }

    public function processRegisterHospital(): void
    {
        $this->validateCsrf();

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $hospitalName = trim($_POST['hospital_name'] ?? '');
        $licenceNo = trim($_POST['licence_no'] ?? '');
        $cityId = (int)($_POST['city_id'] ?? 0);
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        $errors = [];

        if (empty($hospitalName) || empty($licenceNo)) {
            $errors[] = "Hospital name and government licence number are required.";
        }
        if (!AuthService::validateEmail($email)) {
            $errors[] = "Valid hospital official email is required.";
        }
        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters long.";
        }
        if ($this->userRepo->findByEmail($email)) {
            $errors[] = "An account with this email address already exists.";
        }

        // Validate License Document PDF upload
        if (empty($_FILES['licence_file']['name']) || $_FILES['licence_file']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "A valid hospital healthcare commission license document (PDF format, max 5MB) is required.";
        } else {
            $fileInfo = $_FILES['licence_file'];
            if ($fileInfo['size'] > 5 * 1024 * 1024) {
                $errors[] = "License PDF file size exceeds 5MB limit.";
            }

            // MIME type check
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $fileInfo['tmp_name']);
            finfo_close($finfo);

            if ($mime !== 'application/pdf') {
                $errors[] = "Uploaded licence file must be a verified PDF document.";
            }
        }

        if (!empty($errors)) {
            $cities = $this->db->query("SELECT * FROM cities ORDER BY city_name ASC")->fetchAll();
            $this->setFlash('error', implode('<br>', $errors));
            $this->render('auth/register', [
                'pageTitle' => 'Register with DonorNexa',
                'cities' => $cities,
                'old' => $_POST,
                'activeTab' => 'hospital'
            ]);
            return;
        }

        // Upload and rename license PDF
        $ext = pathinfo($_FILES['licence_file']['name'], PATHINFO_EXTENSION);
        $newFilename = 'licence_' . time() . '_' . bin2hex(random_bytes(6)) . '.pdf';
        $uploadTarget = __DIR__ . '/../../uploads/licenses/' . $newFilename;
        $relPath = 'uploads/licenses/' . $newFilename;

        if (!move_uploaded_file($_FILES['licence_file']['tmp_name'], $uploadTarget)) {
            $this->setFlash('error', 'Failed to save licence document file.');
            $this->redirect('register.php');
            return;
        }

        $this->db->beginTransaction();
        try {
            $userId = $this->userRepo->create([
                'name' => $name,
                'email' => $email,
                'password_hash' => AuthService::hashPassword($password),
                'role' => 'hospital',
                'status' => 'pending' // Stays pending until Admin verification
            ]);

            $hospId = $this->hospitalRepo->create([
                'user_id' => $userId,
                'hospital_name' => $hospitalName,
                'licence_no' => $licenceNo,
                'licence_file' => $relPath,
                'city_id' => $cityId,
                'phone' => $phone,
                'address' => $address,
                'verification_status' => 'pending'
            ]);

            // Notify Admin
            $adminUser = $this->userRepo->findByEmail('admin@donornexa.com');
            if ($adminUser) {
                $notifStmt = $this->db->prepare("
                    INSERT INTO notifications (user_id, message, link, is_read, created_at)
                    VALUES (:uid, :msg, 'admin_hospitals.php', 0, NOW())
                ");
                $notifStmt->execute([
                    'uid' => $adminUser->id,
                    'msg' => "New Hospital Registration: {$hospitalName} (Licence #{$licenceNo}) is awaiting document accreditation."
                ]);
            }

            $this->auditService->log($userId, 'REGISTER_HOSPITAL', 'hospitals:' . $hospId, null, "Hospital registered in Pending status");
            $this->db->commit();

            $this->setFlash('info', 'Your hospital registration has been received! Our administrator team will review your licensing documentation. You will receive an email once verified.');
            $this->redirect('login.php');
        } catch (Exception $e) {
            $this->db->rollBack();
            $this->setFlash('error', 'Registration error: ' . $e->getMessage());
            $this->redirect('register.php');
        }
    }

    public function logout(): void
    {
        $this->authService->logout();
        $this->setFlash('info', 'You have been successfully signed out.');
        $this->redirect('login.php');
    }

    private function redirectBasedOnRole(string $role): void
    {
        switch ($role) {
            case 'admin':
                $this->redirect('admin_dashboard.php');
                break;
            case 'hospital':
                $this->redirect('hospital_dashboard.php');
                break;
            case 'donor':
                $this->redirect('donor_dashboard.php');
                break;
            default:
                $this->redirect('index.php');
                break;
        }
    }
}
