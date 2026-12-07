<?php
/**
 * admin_settings.php - Business rules (cooldown days, max critical requests)
 * GET shows the form, POST saves it (handled inside settings()).
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\AdminController;

(new AdminController())->settings();
