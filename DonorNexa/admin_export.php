<?php
/**
 * admin_export.php?type=requests|donors|audit - CSV download
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\AdminController;

(new AdminController())->exportCsv();
