<?php
/**
 * index.php - Public home page
 * Live stats, Active Emergencies board and debounced donor search.
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\HomeController;

(new HomeController())->index();
