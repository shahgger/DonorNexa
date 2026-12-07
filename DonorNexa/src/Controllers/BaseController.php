<?php
namespace App\Controllers;

use PDO;
use App\Models\User;
use App\Services\AuthService;
use App\Config\Database;

abstract class BaseController
{
    protected PDO $db;
    protected ?User $currentUser = null;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->currentUser = AuthService::getCurrentUser();
    }

    /**
     * Renders a view inside the main layout.
     */
    protected function render(string $viewPath, array $data = []): void
    {
        // Extract variables for view access
        extract($data);

        $currentUser = $this->currentUser;
        $csrfToken = AuthService::generateCsrfToken();
        $flashSuccess = $this->getFlash('success');
        $flashError = $this->getFlash('error');
        $flashInfo = $this->getFlash('info');

        // Capture view content
        ob_start();
        $fullPath = __DIR__ . '/../../templates/' . ltrim($viewPath, '/') . '.php';
        if (file_exists($fullPath)) {
            require $fullPath;
        } else {
            echo "<div class='alert alert-danger'>Template [{$viewPath}] not found!</div>";
        }
        $content = ob_get_clean();

        // Render main layout
        require __DIR__ . '/../../templates/layout.php';
    }

    /**
     * Outputs JSON response with proper HTTP headers.
     */
    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    /**
     * Redirects to another page of the project, e.g. redirect('login.php').
     * url() (includes/bootstrap.php) adds the project folder, so this works
     * at http://localhost/DonorNexa/ as well as http://localhost:8000/.
     */
    protected function redirect(string $page): void
    {
        header('Location: ' . url($page));
        exit;
    }

    /**
     * Sets a session flash message.
     */
    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'][$type] = $message;
    }

    /**
     * Retrieves and clears a session flash message.
     */
    protected function getFlash(string $type): ?string
    {
        if (!empty($_SESSION['flash'][$type])) {
            $msg = $_SESSION['flash'][$type];
            unset($_SESSION['flash'][$type]);
            return $msg;
        }
        return null;
    }

    /**
     * Enforces CSRF token check on state-changing requests.
     */
    protected function validateCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!AuthService::validateCsrfToken($token)) {
            render_error_page(403, 'Form Expired', 'Invalid or expired security token. Please go back, refresh the page and try again.');
            exit;
        }
    }

    /**
     * Role guard to protect controller actions.
     */
    protected function requireRole(string ...$roles): void
    {
        if (!$this->currentUser) {
            $this->setFlash('error', 'Please log in to access this page.');
            $this->redirect('login.php');
        }

        if (!in_array($this->currentUser->role, $roles, true)) {
            http_response_code(403);
            $this->render('errors/error', [
                'errorCode' => 403,
                'errorTitle' => 'Access Denied',
                'errorMessage' => 'You do not have permission to view this resource.'
            ]);
            exit;
        }
    }
}
