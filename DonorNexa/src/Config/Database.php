<?php
namespace App\Config;

use PDO;
use PDOException;
use App\Exceptions\DatabaseException;

class Database
{
    private static ?PDO $instance = null;
    private static array $config = [];

    public static function init(array $config): void
    {
        self::$config = $config;
    }

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            if (empty(self::$config)) {
                $appConfig = require __DIR__ . '/../../config/app.php';
                self::$config = $appConfig['db'] ?? [];
            }

            $host = self::$config['host'] ?? '127.0.0.1';
            $port = self::$config['port'] ?? 3306;
            $dbname = self::$config['dbname'] ?? 'donornexa';
            $charset = self::$config['charset'] ?? 'utf8mb4';
            $username = self::$config['username'] ?? 'root';
            $password = self::$config['password'] ?? '';

            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE utf8mb4_unicode_ci"
            ];

            try {
                self::$instance = new PDO($dsn, $username, $password, $options);
            } catch (PDOException $e) {
                // If database donornexa does not exist, connect without dbname and create it
                if ($e->getCode() == 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
                    try {
                        $initDsn = "mysql:host={$host};port={$port};charset={$charset}";
                        $initPdo = new PDO($initDsn, $username, $password, $options);
                        $initPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
                        self::$instance = new PDO($dsn, $username, $password, $options);
                    } catch (PDOException $ex) {
                        error_log("[Database Connection Error]: " . $ex->getMessage());
                        throw new DatabaseException("Unable to initialize database '{$dbname}'. Detail: " . $ex->getMessage());
                    }
                } else {
                    error_log("[Database Connection Error]: " . $e->getMessage());
                    throw new DatabaseException("Cannot connect to MySQL server at {$host}:{$port}. Please make sure MySQL is started in your XAMPP Control Panel. Error: " . $e->getMessage());
                }
            }

            // Auto-seed if tables don't exist yet
            self::ensureTablesSeeded(self::$instance);
        }

        return self::$instance;
    }

    /**
     * Builds the database the first time the site is opened.
     * It (re)installs when the tables are missing OR a previous install
     * stopped half-way (no hospitals / settings rows), then verifies it.
     */
    private static function ensureTablesSeeded(PDO $pdo): void
    {
        if (self::isFullyInstalled($pdo)) {
            return;
        }

        error_log('[Database] donornexa missing, incomplete or from an older version - rebuilding from sql/schema.sql + sql/seed.sql');

        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0'); // lets old tables be dropped in any order
        try {
            SqlRunner::runFile($pdo, __DIR__ . '/../../sql/schema.sql');
            SqlRunner::runFile($pdo, __DIR__ . '/../../sql/seed.sql');
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        }

        if (!self::isFullyInstalled($pdo)) {
            throw new DatabaseException("Database setup finished but the seed data is incomplete. Run: php setup_db.php");
        }
    }

    /**
     * Columns this version of the code relies on. If an older / different
     * `donornexa` database is found (other column names), it is rebuilt.
     */
    private const REQUIRED_COLUMNS = [
        'users'           => ['id', 'name', 'email', 'password_hash', 'role', 'status', 'remember_token'],
        'cities'          => ['id', 'city_name', 'province'],
        'donors'          => ['id', 'user_id', 'blood_group', 'dob', 'weight', 'city_id', 'phone', 'last_donation_date', 'is_available', 'photo'],
        'hospitals'       => ['id', 'user_id', 'hospital_name', 'licence_no', 'licence_file', 'city_id', 'verification_status', 'trust_score'],
        'blood_requests'  => ['id', 'hospital_id', 'blood_group', 'units_needed', 'units_fulfilled', 'urgency', 'required_by', 'status', 'ward_notes'],
        'request_matches' => ['id', 'request_id', 'donor_id', 'score', 'status', 'decline_reason'],
        'donations'       => ['id', 'match_id', 'units', 'donated_on'],
        'blood_inventory' => ['hospital_id', 'blood_group', 'units_available'],
        'notifications'   => ['id', 'user_id', 'message', 'link'],
        'audit_logs'      => ['id', 'user_id', 'action', 'entity', 'old_value', 'new_value', 'ip_address'],
        'system_settings' => ['setting_key', 'setting_value'],
    ];

    /** True when every table/column exists and the seed data is present. */
    public static function isFullyInstalled(PDO $pdo): bool
    {
        $stmt = $pdo->query("
            SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
        ");
        $existing = [];
        foreach ($stmt->fetchAll() as $row) {
            $existing[$row['TABLE_NAME']][$row['COLUMN_NAME']] = true;
        }

        foreach (self::REQUIRED_COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                if (empty($existing[$table][$column])) {
                    return false; // missing or old-structure table
                }
            }
        }
        if (empty($existing['v_eligible_donors'])) {
            return false; // view missing
        }

        $hospitals = (int)$pdo->query("SELECT COUNT(*) AS c FROM hospitals")->fetch()['c'];
        $settings  = (int)$pdo->query("SELECT COUNT(*) AS c FROM system_settings")->fetch()['c'];
        return $hospitals > 0 && $settings > 0;
    }
}
