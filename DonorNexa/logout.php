<?php
/**
 * logout.php - Ends the session and returns to the login page
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\AuthController;

(new AuthController())->logout();
