<?php
/**
 * DonorNexa - Page Bootstrap
 * ------------------------------------------------------------------
 * Every individual page (index.php, login.php, donor_dashboard.php ...)
 * starts with:   require_once __DIR__ . '/includes/bootstrap.php';
 *
 * It loads the autoloader + config, starts the session, works out the
 * base URL of the project folder (so links work at
 * http://localhost/DonorNexa/ in XAMPP *and* at http://localhost:8000/
 * with PHP's built-in server) and installs a global error handler.
 */

define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/src/Autoloader.php';
$appConfig = require_once APP_ROOT . '/config/app.php';

use App\Services\AuthService;

/* ------------------------------------------------------------------
 * Base URL detection
 * SCRIPT_NAME is e.g. /DonorNexa/login.php or /DonorNexa/api/stats.php.
 * We strip the file name and any sub-folders below the project root.
 * ------------------------------------------------------------------ */
function detect_base_url(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $scriptFile = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
    $root       = str_replace('\\', '/', realpath(APP_ROOT) ?: APP_ROOT);

    // How many folders deep is the running script inside the project? (api/stats.php = 1)
    $depth = 0;
    if ($scriptFile !== '' && stripos($scriptFile, $root . '/') === 0) {
        $relative = substr($scriptFile, strlen($root) + 1);
        $depth = substr_count($relative, '/');
    }

    $dir = dirname($scriptName);
    for ($i = 0; $i < $depth; $i++) {
        $dir = dirname($dir);
    }
    $dir = rtrim(str_replace('\\', '/', $dir), '/.');
    return $dir === '' ? '' : $dir;
}

define('BASE_URL', detect_base_url());

/**
 * Builds a link to a page or file inside the project.
 *   url()                      -> /DonorNexa/
 *   url('login.php')           -> /DonorNexa/login.php
 *   url('uploads/photos/a.jpg') -> /DonorNexa/uploads/photos/a.jpg
 */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Escapes output for HTML (short alias used in templates). */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Renders the shared error page (used by the exception handler and 404s).
 */
function render_error_page(int $code, string $title, string $message): void
{
    if (!headers_sent()) {
        http_response_code($code);
    }
    $currentUser  = AuthService::getCurrentUser();
    $csrfToken    = AuthService::generateCsrfToken();
    $pageTitle    = "{$code} {$title} - DonorNexa";
    $errorCode    = $code;
    $errorTitle   = $title;
    $errorMessage = $message;

    ob_start();
    require APP_ROOT . '/templates/errors/error.php';
    $content = ob_get_clean();
    require APP_ROOT . '/templates/layout.php';
}

/* Any uncaught exception (e.g. MySQL not started) shows a friendly page. */
set_exception_handler(function (Throwable $e) {
    error_log('[Application Error] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    // JSON endpoints answer in JSON
    if (strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/api/') !== false) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        return;
    }

    render_error_page(500, 'System Notice', $e->getMessage());
});
