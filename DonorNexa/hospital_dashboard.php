<?php
/**
 * hospital_dashboard.php - Hospital portal (role: hospital)
 *   GET  -> inventory, request form, list of broadcast requests
 *   POST -> form_action = create_request (runs the matching engine)
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\HospitalController;

$controller = new HospitalController();

if (is_post() && ($_POST['form_action'] ?? '') === 'create_request') {
    $controller->createRequest();
} else {
    $controller->dashboard();
}
