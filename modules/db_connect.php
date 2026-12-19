<?php

require_once __DIR__ . '/../vendor/autoload.php';

// Load .env variables
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->safeLoad();

/**
 * Automatically applies and verifies schema updates whenever new code is pulled from GitHub.
 * Computes a hash of the migration files so any future git pull automatically triggers a check,
 * and only writes the lock file after verifying all required columns exist in the database.
 */
function ensureDatabaseSchemaUpToDate(mysqli $conn): void
{
    static $checkedInRequest = false;
    if ($checkedInRequest) {
        return;
    }
    $checkedInRequest = true;

    $migrationFile = __DIR__ . '/../database_migration_v2.php';
    $schemaHash = md5(
        (is_file($migrationFile) ? (string)@md5_file($migrationFile) : '') .
        ':' . (string)@md5_file(__FILE__) .
        ':dtr-history-v1'
    );
    $lockFile = __DIR__ . '/../uploads/.db_schema_version.lock';

    // Fast path: if lock file already matches current file hash + DB host/name, skip
    $dbHost = $_ENV['DB_HOST'] ?? 'localhost';
    $dbName = $_ENV['DB_NAME'] ?? 'time';
    $expectedToken = $dbHost . '/' . $dbName . ':' . $schemaHash;
    if (is_file($lockFile) && trim((string)@file_get_contents($lockFile)) === $expectedToken) {
        return;
    }

    try {
        $allVerified = true;

        // 1. Ensure core tables from v2 migration exist
        $tableQueries = [
            "CREATE TABLE IF NOT EXISTS `calendar_schedules` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `schedule_date` DATE NOT NULL,
                `start_time` TIME NOT NULL,
                `end_time` TIME NOT NULL,
                `is_rest_day` TINYINT(1) DEFAULT 0,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS `holidays` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `branch_id` INT NULL DEFAULT NULL,
                `holiday_date` DATE NOT NULL,
                `holiday_name` VARCHAR(255) NOT NULL,
                `type` VARCHAR(50) NOT NULL DEFAULT 'Regular',
                `is_paid` TINYINT(1) NOT NULL DEFAULT 1,
                `department_id` INT NULL,
                `description` VARCHAR(500) NULL DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL
            )",
            "CREATE TABLE IF NOT EXISTS `department_rules` (
                `department_id` INT PRIMARY KEY,
                `is_open_schedule` TINYINT(1) DEFAULT 0,
                `overtime_allowed` TINYINT(1) DEFAULT 0,
                `overtime_start_time` TIME NULL,
                `overtime_end_time` TIME NULL,
                `max_overtime_hours` DECIMAL(5,2) DEFAULT 0.00
            )",
            "CREATE TABLE IF NOT EXISTS `overtime_requests` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `date` DATE NOT NULL,
                `status` ENUM('Pending', 'Approved', 'Denied') DEFAULT 'Pending',
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS `available_shifts` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `shift_name` VARCHAR(255) NOT NULL,
                `schedule_date` DATE NOT NULL,
                `start_time` TIME NOT NULL,
                `end_time` TIME NOT NULL,
                `max_users` INT NULL COMMENT 'NULL means no limitation',
                `department_id` INT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS `shift_claims` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `available_shift_id` INT NOT NULL,
                `user_id` INT NOT NULL,
                `status` ENUM('Claimed', 'Assigned') DEFAULT 'Claimed',
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS `leave_requests` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `acc_no` INT NOT NULL,
                `user_id` VARCHAR(20) NOT NULL,
                `leave_type` VARCHAR(50) NOT NULL,
                `start_date` DATE NOT NULL,
                `end_date` DATE NOT NULL,
                `reason` TEXT NOT NULL,
                `status` VARCHAR(50) DEFAULT 'pending',
                `manager_id` VARCHAR(20) NULL,
                `manager_remarks` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY `idx_acc_no` (`acc_no`),
                KEY `idx_user_id` (`user_id`),
                KEY `idx_status` (`status`)
            )",
            "CREATE TABLE IF NOT EXISTS `user_face_biometrics` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `branch_id` INT NOT NULL,
                `user_id` VARCHAR(20) NOT NULL,
                `model_name` VARCHAR(64) NOT NULL DEFAULT 'face-api-resnet34-128d',
                `embedding_dim` SMALLINT NOT NULL DEFAULT 128,
                `embedding_cipher` MEDIUMTEXT NOT NULL,
                `embedding_iv` VARCHAR(32) NOT NULL,
                `embedding_tag` VARCHAR(32) NOT NULL,
                `embedding_sha256` CHAR(64) NULL DEFAULT NULL,
                `key_version` VARCHAR(20) NOT NULL DEFAULT 'v1',
                `liveness_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `quality_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `challenges_passed` VARCHAR(255) NOT NULL DEFAULT '',
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `registered_by` VARCHAR(50) NULL,
                `registered_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uq_face_branch_user` (`branch_id`, `user_id`),
                UNIQUE KEY `uq_face_embedding_sha256` (`embedding_sha256`),
                KEY `idx_face_branch_active` (`branch_id`, `is_active`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            "CREATE TABLE IF NOT EXISTS `face_registration_challenges` (
                `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                `nonce` VARCHAR(64) NOT NULL,
                `branch_id` INT NOT NULL,
                `target_user_id` VARCHAR(20) NOT NULL,
                `actor_id` VARCHAR(50) NOT NULL,
                `challenges_json` VARCHAR(255) NOT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'issued',
                `ip_address` VARCHAR(45) NULL,
                `expires_at` DATETIME NOT NULL,
                `used_at` DATETIME NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uq_face_nonce` (`nonce`),
                KEY `idx_face_actor_time` (`actor_id`, `created_at`),
                KEY `idx_face_target_time` (`branch_id`, `target_user_id`, `created_at`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            "CREATE TABLE IF NOT EXISTS `face_attendance_nonces` (
                `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                `nonce` VARCHAR(64) NOT NULL,
                `branch_id` INT NOT NULL,
                `challenges_json` VARCHAR(255) NOT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'issued',
                `ip_address` VARCHAR(45) NULL,
                `expires_at` DATETIME NOT NULL,
                `used_at` DATETIME NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uq_fan_nonce` (`nonce`),
                KEY `idx_fan_branch_time` (`branch_id`, `created_at`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            "CREATE TABLE IF NOT EXISTS `face_attendance_logs` (
                `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                `branch_id` INT NOT NULL,
                `user_id` VARCHAR(20) NULL,
                `punch_type` VARCHAR(20) NOT NULL,
                `similarity_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `liveness_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `quality_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `status` VARCHAR(20) NOT NULL DEFAULT 'accepted',
                `reason` VARCHAR(255) NULL,
                `ip_address` VARCHAR(45) NULL,
                `capture_image` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY `idx_fal_branch_date` (`branch_id`, `created_at`),
                KEY `idx_fal_user` (`user_id`, `created_at`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            "CREATE TABLE IF NOT EXISTS `cooperative_deductions` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `branch_id` INT NOT NULL,
                `user_id` VARCHAR(20) NOT NULL,
                `deduction_type` VARCHAR(80) NOT NULL,
                `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `frequency` VARCHAR(30) NOT NULL DEFAULT 'per_cutoff',
                `effective_from` DATE NULL DEFAULT NULL,
                `effective_to` DATE NULL DEFAULT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'active',
                `remarks` VARCHAR(500) NULL DEFAULT NULL,
                `created_by` VARCHAR(50) NULL DEFAULT NULL,
                `updated_by` VARCHAR(50) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                KEY `idx_coop_branch_status` (`branch_id`, `status`),
                KEY `idx_coop_branch_user` (`branch_id`, `user_id`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            "CREATE TABLE IF NOT EXISTS `overtime_requests` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `acc_no` INT NOT NULL,
                `user_id` VARCHAR(20) NOT NULL,
                `overtime_date` DATE NOT NULL,
                `start_time` TIME NOT NULL,
                `end_time` TIME NOT NULL,
                `total_hours` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                `reason` TEXT NOT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
                `manager_id` VARCHAR(20) NULL DEFAULT NULL,
                `manager_remarks` VARCHAR(500) NULL DEFAULT NULL,
                `reviewed_at` DATETIME NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                KEY `idx_ot_acc_status` (`acc_no`, `status`),
                KEY `idx_ot_acc_user_date` (`acc_no`, `user_id`, `overtime_date`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
            "CREATE TABLE IF NOT EXISTS `dtr_history` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `branch_id` INT NOT NULL,
                `user_id` VARCHAR(20) NOT NULL,
                `employee_name` VARCHAR(255) NOT NULL,
                `username` VARCHAR(120) NOT NULL,
                `dept_name` VARCHAR(150) NULL DEFAULT NULL,
                `date_from` DATE NOT NULL,
                `date_to` DATE NOT NULL,
                `tz_name` VARCHAR(80) NOT NULL DEFAULT 'Asia/Manila',
                `rows_count` INT NOT NULL DEFAULT 0,
                `days_work` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
                `rate` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `total_late_min` INT NOT NULL DEFAULT 0,
                `total_overbreak_min` INT NOT NULL DEFAULT 0,
                `deduction` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `net_payout` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `currency` VARCHAR(10) NOT NULL DEFAULT '₱',
                `payload_json` LONGTEXT NOT NULL,
                `generated_by` VARCHAR(60) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                KEY `idx_dtrh_branch_created` (`branch_id`, `created_at`),
                KEY `idx_dtrh_branch_user` (`branch_id`, `user_id`, `date_from`, `date_to`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        ];

        foreach ($tableQueries as $q) {
            try {
                @$conn->query($q);
            } catch (\Throwable $ignored) {
            }
        }

        // 2. Ensure column type fixes
        $alterModifyQueries = [
            "ALTER TABLE `users` MODIFY `created_by` VARCHAR(50) NULL",
            "ALTER TABLE `attendance_shift` MODIFY `user_id` VARCHAR(20) NOT NULL",
            "ALTER TABLE `attendance_shift` MODIFY `created_by` VARCHAR(20) NULL",
            "ALTER TABLE `attendance_shift` MODIFY `updated_by` VARCHAR(20) NULL",
            "ALTER TABLE `user_weekly_schedule` MODIFY `user_id` VARCHAR(20) NOT NULL",
            "ALTER TABLE `departments` MODIFY `created_by` VARCHAR(50) NULL",
            "ALTER TABLE `departments` MODIFY `updated_by` VARCHAR(50) NULL",
            "ALTER TABLE `departments` MODIFY `deleted_by` VARCHAR(50) NULL",
            "ALTER TABLE `holidays` MODIFY `type` VARCHAR(50) NOT NULL DEFAULT 'Regular'",
        ];
        foreach ($alterModifyQueries as $q) {
            try {
                @$conn->query($q);
            } catch (\Throwable $ignored) {
            }
        }

        // 3. Ensure Geolocation Area and Theme columns on `users`
        $userColumns = [
            'track_location' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'geo_lat'        => 'DECIMAL(10, 7) NULL DEFAULT NULL',
            'geo_lng'        => 'DECIMAL(10, 7) NULL DEFAULT NULL',
            'geo_radius'     => 'INT NOT NULL DEFAULT 100',
            'geo_address'    => 'VARCHAR(500) NULL DEFAULT NULL',
            'theme'            => "VARCHAR(50) NOT NULL DEFAULT 'light'",
            'monthly_salary'   => 'DECIMAL(12, 2) NULL DEFAULT NULL',
            'is_part_time'      => 'TINYINT(1) NOT NULL DEFAULT 0',
            'is_flexible_time'  => 'TINYINT(1) NOT NULL DEFAULT 0',
            'allow_web_timein'  => 'TINYINT(1) NOT NULL DEFAULT 1',
            'allow_face_timein' => 'TINYINT(1) NOT NULL DEFAULT 1',
        ];
        foreach ($userColumns as $col => $def) {
            try {
                $check = $conn->query("SHOW COLUMNS FROM `users` LIKE '{$col}'");
                if ($check && $check->num_rows === 0) {
                    $conn->query("ALTER TABLE `users` ADD COLUMN `{$col}` {$def}");
                }
                $verify = $conn->query("SHOW COLUMNS FROM `users` LIKE '{$col}'");
                if (!$verify || $verify->num_rows === 0) {
                    $allVerified = false;
                }
            } catch (\Throwable $e) {
                $allVerified = false;
            }
        }

        // 4. Ensure Time-In GPS columns on `attendance_shift`
        $shiftColumns = [
            'time_in_lat'      => 'DECIMAL(10, 7) NULL DEFAULT NULL',
            'time_in_lng'      => 'DECIMAL(10, 7) NULL DEFAULT NULL',
            'time_in_accuracy' => 'DECIMAL(10, 2) NULL DEFAULT NULL',
            'time_in_address'  => 'VARCHAR(500) NULL DEFAULT NULL',
        ];
        foreach ($shiftColumns as $col => $def) {
            try {
                $check = $conn->query("SHOW COLUMNS FROM `attendance_shift` LIKE '{$col}'");
                if ($check && $check->num_rows === 0) {
                    $conn->query("ALTER TABLE `attendance_shift` ADD COLUMN `{$col}` {$def}");
                }
                $verify = $conn->query("SHOW COLUMNS FROM `attendance_shift` LIKE '{$col}'");
                if (!$verify || $verify->num_rows === 0) {
                    $allVerified = false;
                }
            } catch (\Throwable $e) {
                $allVerified = false;
            }
        }

        // 5. Ensure manager_remarks on `leave_requests`
        $leaveColumns = [
            'manager_remarks' => 'TEXT NULL DEFAULT NULL',
        ];
        foreach ($leaveColumns as $col => $def) {
            try {
                $check = $conn->query("SHOW COLUMNS FROM `leave_requests` LIKE '{$col}'");
                if ($check && $check->num_rows === 0) {
                    $conn->query("ALTER TABLE `leave_requests` ADD COLUMN `{$col}` {$def}");
                }
                $verify = $conn->query("SHOW COLUMNS FROM `leave_requests` LIKE '{$col}'");
                if (!$verify || $verify->num_rows === 0) {
                    $allVerified = false;
                }
            } catch (\Throwable $e) {
                $allVerified = false;
            }
        }

        // 6. Ensure per-day schedule geolocation columns on `user_weekly_schedule`
        $scheduleColumns = [
            'track_location' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'location_mode'  => "VARCHAR(20) NOT NULL DEFAULT 'default'",
            'geo_lat'        => 'DECIMAL(10, 7) NULL DEFAULT NULL',
            'geo_lng'        => 'DECIMAL(10, 7) NULL DEFAULT NULL',
            'geo_radius'     => 'INT NOT NULL DEFAULT 100',
            'geo_address'    => 'VARCHAR(500) NULL DEFAULT NULL',
        ];
        foreach ($scheduleColumns as $col => $def) {
            try {
                $check = $conn->query("SHOW COLUMNS FROM `user_weekly_schedule` LIKE '{$col}'");
                if ($check && $check->num_rows === 0) {
                    $conn->query("ALTER TABLE `user_weekly_schedule` ADD COLUMN `{$col}` {$def}");
                }
                $verify = $conn->query("SHOW COLUMNS FROM `user_weekly_schedule` LIKE '{$col}'");
                if (!$verify || $verify->num_rows === 0) {
                    $allVerified = false;
                }
            } catch (\Throwable $e) {
                $allVerified = false;
            }
        }

        // 7. Ensure holiday registration columns (branch_id, is_paid, description, updated_at) on `holidays`
        $holidayColumns = [
            'branch_id'   => 'INT NULL DEFAULT NULL',
            'is_paid'     => 'TINYINT(1) NOT NULL DEFAULT 1',
            'description' => 'VARCHAR(500) NULL DEFAULT NULL',
            'updated_at'  => 'DATETIME NULL DEFAULT NULL',
        ];
        foreach ($holidayColumns as $col => $def) {
            try {
                $check = $conn->query("SHOW COLUMNS FROM `holidays` LIKE '{$col}'");
                if ($check && $check->num_rows === 0) {
                    $conn->query("ALTER TABLE `holidays` ADD COLUMN `{$col}` {$def}");
                }
                $verify = $conn->query("SHOW COLUMNS FROM `holidays` LIKE '{$col}'");
                if (!$verify || $verify->num_rows === 0) {
                    $allVerified = false;
                }
            } catch (\Throwable $e) {
                $allVerified = false;
            }
        }

        // 8. Ensure global uniqueness hash & index on `user_face_biometrics`
        try {
            $chkSha = $conn->query("SHOW COLUMNS FROM `user_face_biometrics` LIKE 'embedding_sha256'");
            if ($chkSha && $chkSha->num_rows === 0) {
                $conn->query("ALTER TABLE `user_face_biometrics` ADD COLUMN `embedding_sha256` CHAR(64) NULL DEFAULT NULL AFTER `embedding_tag`");
            }
            $chkIdx = $conn->query("SHOW INDEX FROM `user_face_biometrics` WHERE Key_name = 'uq_face_embedding_sha256'");
            if ($chkIdx && $chkIdx->num_rows === 0) {
                $conn->query("ALTER TABLE `user_face_biometrics` ADD UNIQUE KEY `uq_face_embedding_sha256` (`embedding_sha256`)");
            }
        } catch (\Throwable $e) {
            $allVerified = false;
        }

        // 8b. Upgrade legacy `overtime_requests` table columns if needed
        try {
            $otCols = [];
            $otRes = $conn->query("SHOW COLUMNS FROM `overtime_requests`");
            while ($otRes && ($r = $otRes->fetch_assoc())) {
                $otCols[strtolower((string)$r['Field'])] = $r;
            }
            if (!empty($otCols)) {
                if (isset($otCols['user_id']) && stripos((string)$otCols['user_id']['Type'], 'varchar') === false) {
                    @$conn->query("ALTER TABLE `overtime_requests` MODIFY COLUMN `user_id` VARCHAR(20) NOT NULL");
                }
                if (isset($otCols['status']) && stripos((string)$otCols['status']['Type'], 'varchar') === false) {
                    @$conn->query("ALTER TABLE `overtime_requests` MODIFY COLUMN `status` VARCHAR(20) NOT NULL DEFAULT 'pending'");
                }
                if (isset($otCols['date']) && strtoupper((string)$otCols['date']['Null']) === 'NO') {
                    @$conn->query("ALTER TABLE `overtime_requests` MODIFY COLUMN `date` DATE NULL DEFAULT NULL");
                }
                $otNeeded = [
                    'acc_no'          => 'INT NOT NULL DEFAULT 1',
                    'overtime_date'   => 'DATE NULL DEFAULT NULL',
                    'start_time'      => 'TIME NULL DEFAULT NULL',
                    'end_time'        => 'TIME NULL DEFAULT NULL',
                    'total_hours'     => 'DECIMAL(5,2) NOT NULL DEFAULT 0.00',
                    'reason'          => 'TEXT NULL',
                    'manager_id'      => 'VARCHAR(20) NULL DEFAULT NULL',
                    'manager_remarks' => 'VARCHAR(500) NULL DEFAULT NULL',
                    'reviewed_at'     => 'DATETIME NULL DEFAULT NULL',
                    'updated_at'      => 'DATETIME NULL DEFAULT NULL',
                ];
                foreach ($otNeeded as $col => $def) {
                    if (!isset($otCols[$col])) {
                        @$conn->query("ALTER TABLE `overtime_requests` ADD COLUMN `{$col}` {$def}");
                    }
                }
            }
        } catch (\Throwable $ignored) {
        }

        // 9. Normalize collation on all database tables to utf8mb4_general_ci (MySQL 8 compatibility)
        try {
            $tRes = $conn->query("SHOW TABLE STATUS");
            if ($tRes) {
                while ($tRow = $tRes->fetch_assoc()) {
                    $tblName = (string)($tRow['Name'] ?? '');
                    $engine  = (string)($tRow['Engine'] ?? '');
                    $coll    = strtolower((string)($tRow['Collation'] ?? ''));
                    if ($tblName !== '' && $engine !== '' && $coll !== '' && $coll !== 'utf8mb4_general_ci') {
                        $safeTbl = str_replace('`', '``', $tblName);
                        @$conn->query("ALTER TABLE `{$safeTbl}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
                    }
                }
            }
        } catch (\Throwable $ignored) {
        }

        // Only write version lock file if every required column is verified present
        if ($allVerified) {
            $lockDir = dirname($lockFile);
            if (!is_dir($lockDir)) {
                @mkdir($lockDir, 0775, true);
            }
            @file_put_contents($lockFile, $expectedToken);
        }
    } catch (\Throwable $ignored) {
        // Never block app connection if migration check encounters a non-fatal issue
    }
}

function getDatabaseConnection() {
    $host = $_ENV['DB_HOST'] ?? 'localhost';
    $user = $_ENV['DB_USER'] ?? 'root';
    $pass = $_ENV['DB_PASS'] ?? '';
    $name = $_ENV['DB_NAME'] ?? 'time';

    $conn = new mysqli($host, $user, $pass, $name);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    @$conn->set_charset('utf8mb4');
    @$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");
    ensureDatabaseSchemaUpToDate($conn);

    return $conn;
}
