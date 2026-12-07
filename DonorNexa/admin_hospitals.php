<?php
/**
 * admin_hospitals.php - Hospital licence verification queue
 *   GET  -> list (filter with ?status=pending|verified|rejected)
 *   POST -> form_action = verify_hospital
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\AdminController;

$controller = new AdminController();

if (is_post() && ($_POST['form_action'] ?? '') === 'verify_hospital') {
    $controller->verifyHospital();
} else {
    $controller->hospitals();
}
