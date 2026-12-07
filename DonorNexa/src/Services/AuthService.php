<?php
namespace App\Services;

use PDO;
use App\Models\User;
use App\Exceptions\AuthException;
use App\Exceptions\ValidationException;

class AuthService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function validateCsrfToken(?string $token): bool
    {
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public function login(string $email, string $password, bool $remember = false): User
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => strtolower(trim($email))]);
        $userData = $stmt->fetch();

        if (!$userData || !self::verifyPassword($password, $userData['password_hash'])) {
            throw new AuthException("Invalid email address or password provided.");
        }

        // Hospital rejected by the admin (HospitalRepository::updateVerification sets user status to 'blocked')
        if ($userData['role'] === 'hospital') {
            $hStmt = $this->db->prepare("SELECT verification_status FROM hospitals WHERE user_id = :uid LIMIT 1");
            $hStmt->execute(['uid' => $userData['id']]);
            $verification = $hStmt->fetchColumn();

            if ($verification === 'rejected') {
                throw new AuthException("Your hospital registration was rejected by the DonorNexa administration. Please contact support with a valid healthcare licence.");
            }
        }

        if ($userData['status'] === 'blocked') {
            throw new AuthException("Your account has been suspended by administration. Please contact support.");
        }

        if ($userData['role'] === 'hospital' && $userData['status'] === 'pending') {
            throw new AuthException("Your hospital account registration is currently pending admin verification.");
        }

        // Session fixation protection
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int)$userData['id'];
        $_SESSION['user_name'] = $userData['name'];
        $_SESSION['user_email'] = $userData['email'];
        $_SESSION['user_role'] = $userData['role'];
        $_SESSION['user_status'] = $userData['status'];

        // Remember Me token
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $update = $this->db->prepare("UPDATE users SET remember_token = :token WHERE id = :id");
            $update->execute(['token' => hash('sha256', $token), 'id' => $userData['id']]);

            $cookieValue = base64_encode($userData['id'] . ':' . $token);
            setcookie('dn_remember', $cookieValue, [
                'expires' => time() + (86400 * 30), // 30 days
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
            ]);
        }

        return new User($userData);
    }

    public function logout(): void
    {
        if (isset($_SESSION['user_id'])) {
            $update = $this->db->prepare("UPDATE users SET remember_token = NULL WHERE id = :id");
            $update->execute(['id' => $_SESSION['user_id']]);
        }

        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();

        if (isset($_COOKIE['dn_remember'])) {
            setcookie('dn_remember', '', time() - 3600, '/', '', false, true);
        }
    }

    public static function getCurrentUser(): ?User
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        return new User([
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'] ?? '',
            'email' => $_SESSION['user_email'] ?? '',
            'role' => $_SESSION['user_role'] ?? 'donor',
            'status' => $_SESSION['user_status'] ?? 'active'
        ]);
    }

    public static function validateCnic(string $cnic): bool
    {
        // Pakistani CNIC format: 42101-1234567-1
        return (bool)preg_match('/^\d{5}-\d{7}-\d{1}$/', trim($cnic));
    }

    public static function validatePhone(string $phone): bool
    {
        // Pakistani mobile formats: 0300-1234567 or 03001234567
        $cleaned = trim($phone);
        return (bool)preg_match('/^(03\d{2}-\d{7}|03\d{9})$/', $cleaned);
    }

    public static function validateEmail(string $email): bool
    {
        return (bool)filter_var(trim($email), FILTER_VALIDATE_EMAIL);
    }
}
