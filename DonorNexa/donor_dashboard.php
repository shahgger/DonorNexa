<?php
/**
 * donor_dashboard.php - Donor portal (role: donor)
 *   GET  -> dashboard (matches, cooldown, badges, history, profile)
 *   POST -> hidden field "form_action" picks the action:
 *           toggle_availability | respond_match | update_profile
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\DonorController;

$controller = new DonorController(); // role guard runs in the constructor

if (is_post()) {
    switch ($_POST['form_action'] ?? '') {
        case 'toggle_availability':
            $controller->toggleAvailability();
            break;
        case 'respond_match':
            $controller->respondMatch();
            break;
        case 'update_profile':
            $controller->updateProfile();
            break;
        default:
            header('Location: ' . url('donor_dashboard.php'));
            exit;
    }
} else {
    $controller->dashboard();
}
