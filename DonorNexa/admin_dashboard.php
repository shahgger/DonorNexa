<?php
/**
 * admin_dashboard.php - Admin analytics (role: admin)
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\AdminController;

(new AdminController())->dashboard();
