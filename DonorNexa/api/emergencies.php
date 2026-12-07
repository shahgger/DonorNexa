<?php
/**
 * api/emergencies.php - JSON: public active emergencies board
 */
require_once __DIR__ . '/../includes/bootstrap.php';

use App\Controllers\ApiController;

(new ApiController())->emergencies();
