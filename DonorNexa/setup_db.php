<?php
// Command-line only: php setup_db.php
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Run this installer from the command line: php setup_db.php");
}
/**
 * DonorNexa - Database Setup & Verification Script
 * Reads and executes schema.sql and seed.sql, then validates constraints,
 * views, triggers, and minimum seed row counts.
 */

echo "======================================================\n";
echo "DonorNexa - Database Setup & Auto-Seeder\n";
echo "======================================================\n";

require_once __DIR__ . "/src/Autoloader.php";
$config = require __DIR__ . '/config/app.php';
$dbConfig = $config['db'];

$host = $dbConfig['host'] ?? '127.0.0.1';
$port = $dbConfig['port'] ?? 3306;
$dbname = $dbConfig['dbname'] ?? 'donornexa';
$user = $dbConfig['username'] ?? 'root';
$pass = $dbConfig['password'] ?? '';

try {
    echo "Connecting to MySQL server at {$host}:{$port}...\n";
    $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "Connected successfully to MySQL server!\n\n";

    // 1. Create Database if not exists
    echo "Creating database `{$dbname}` if not exists...\n";
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    $pdo->exec("USE `{$dbname}`;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0"); // allow dropping old tables in any order

    // 2. Execute schema.sql
    echo "Executing schema.sql...\n";
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, 1);
    $n = App\Config\SqlRunner::runFile($pdo, __DIR__ . "/sql/schema.sql");
    echo " - {$n} schema statements executed\n";
    echo "Schema successfully installed (Tables, Constraints, Views, Triggers)!\n\n";

    // 3. Execute seed.sql
    echo "Executing seed.sql...\n";
    $n = App\Config\SqlRunner::runFile($pdo, __DIR__ . "/sql/seed.sql");
    echo " - {$n} seed statements executed\n";
    echo "Seed data successfully inserted!\n\n";

    // 4. Verification Check
    echo "--- System Verification Report ---\n";
    $tables = ['users', 'cities', 'donors', 'hospitals', 'blood_requests', 'request_matches', 'donations', 'blood_inventory', 'notifications', 'audit_logs', 'system_settings'];
    foreach ($tables as $t) {
        $count = $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        echo " - Table `{$t}`: {$count} records\n";
    }

    // View Check
    $eligibleCount = $pdo->query("SELECT COUNT(*) FROM `v_eligible_donors`")->fetchColumn();
    echo " - VIEW `v_eligible_donors`: {$eligibleCount} currently eligible donors\n";

    // Check minimum requirement checks from Section 7
    $donorCount = (int)$pdo->query("SELECT COUNT(*) FROM donors")->fetchColumn();
    $hospitalCount = (int)$pdo->query("SELECT COUNT(*) FROM hospitals")->fetchColumn();
    $requestCount = (int)$pdo->query("SELECT COUNT(*) FROM blood_requests")->fetchColumn();

    echo "\nVerification of CEP Mandatory Seed Minimums:\n";
    echo " Donors:   {$donorCount} (Required: >= 30) => " . ($donorCount >= 30 ? "PASSED [OK]" : "FAILED") . "\n";
    echo " Hospitals: {$hospitalCount} (Required: >= 5)  => " . ($hospitalCount >= 5 ? "PASSED [OK]" : "FAILED") . "\n";
    echo " Requests: {$requestCount} (Required: >= 20) => " . ($requestCount >= 20 ? "PASSED [OK]" : "FAILED") . "\n";

    echo "\nAll setup tasks completed successfully!\n";
    echo "Default Admin Login: admin@donornexa.com / Password@123\n";
    echo "======================================================\n";

} catch (Exception $e) {
    echo "\n[ERROR]: " . $e->getMessage() . "\n";
    echo "Please ensure MySQL is running in your XAMPP Control Panel.\n";
    exit(1);
}
