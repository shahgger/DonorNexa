<?php
/**
 * login.php - Sign-in page
 *   GET  -> shows the login form
 *   POST -> checks credentials and sends the user to their dashboard
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\AuthController;

$controller = new AuthController();

if (is_post()) {
    $controller->processLogin();
} else {
    $controller->showLogin();
}
