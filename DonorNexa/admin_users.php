<?php
/**
 * admin_users.php - User directory with search + pagination
 *   GET  -> list (?q=, ?role=, ?page=)
 *   POST -> form_action = toggle_user_status (block / unblock)
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\AdminController;

$controller = new AdminController();

if (is_post() && ($_POST['form_action'] ?? '') === 'toggle_user_status') {
    $controller->toggleUserStatus();
} else {
    $controller->users();
}
