<?php
/**
 * compatibility.php - ABO / Rh blood compatibility matrix
 */
require_once __DIR__ . '/includes/bootstrap.php';

use App\Controllers\HomeController;

(new HomeController())->compatibility();
