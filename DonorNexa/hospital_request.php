<?php
/**
 * hospital_request.php?id=N - One blood request and its ranked donors
 *   GET  -> ranked donor list (phones masked until donor accepts)
 *   POST -> form_action = complete_donation | cancel_request
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\HospitalController;

$controller = new HospitalController();

if (is_post()) {
    switch ($_POST['form_action'] ?? '') {
        case 'complete_donation':
            $controller->completeDonation();
            break;
        case 'cancel_request':
            $controller->cancelRequest();
            break;
        default:
            header('Location: ' . url('hospital_dashboard.php'));
            exit;
    }
} else {
    $controller->viewRequest();
}
