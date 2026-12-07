<?php
/**
 * api/donors.php - JSON: debounced donor search (?blood_group=&city_id=&q=)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

use App\Controllers\ApiController;

(new ApiController())->searchDonors();
