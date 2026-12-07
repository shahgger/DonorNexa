<?php
/**
 * api/stats.php - JSON: live counters for the home page (polled every 30s)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

use App\Controllers\ApiController;

(new ApiController())->stats();
