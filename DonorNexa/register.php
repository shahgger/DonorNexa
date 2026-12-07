<?php
/**
 * register.php - Account registration (Donor or Hospital)
 *   GET  -> shows both registration forms (tabs)
 *   POST -> hidden field "register_as" decides which form was submitted
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\AuthController;

$controller = new AuthController();

if (is_post()) {
    $registerAs = $_POST['register_as'] ?? 'donor';

    if ($registerAs === 'hospital') {
        $controller->processRegisterHospital();
    } else {
        $controller->processRegisterDonor();
    }
} else {
    $controller->showRegister();
}
