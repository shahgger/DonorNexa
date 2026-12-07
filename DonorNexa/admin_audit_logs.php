<?php
/**
 * admin_audit_logs.php - Full audit trail (?action=, ?q=, ?page=)
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\AdminController;

(new AdminController())->auditLogs();
