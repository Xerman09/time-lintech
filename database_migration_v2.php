<?php
require_once __DIR__ . '/modules/db_connect.php';

$isCli = (php_sapi_name() === 'cli');
$nl = $isCli ? PHP_EOL : "<br>\n";

try {
    // Delete the lock file so ensureDatabaseSchemaUpToDate() forces a fresh check
    $lockFile = __DIR__ . '/uploads/.db_schema_version.lock';
    if (is_file($lockFile)) {
        @unlink($lockFile);
    }

    $conn = getDatabaseConnection();

    $queries = [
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
            `holiday_date` DATE NOT NULL,
            `holiday_name` VARCHAR(255) NOT NULL,
            `type` ENUM('Regular', 'Working') NOT NULL,
            `department_id` INT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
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
        )"
    ];

    foreach ($queries as $query) {
        if ($conn->query($query) === TRUE) {
            echo "Successfully ran table query.{$nl}";
        } else {
            echo "Error running query: " . $conn->error . $nl;
        }
    }

    // Ensure Geolocation columns on `users` and `attendance_shift`
    $columnsToAdd = [
        'users' => [
            'track_location' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'geo_lat'        => 'DECIMAL(10, 7) NULL DEFAULT NULL',
            'geo_lng'        => 'DECIMAL(10, 7) NULL DEFAULT NULL',
            'geo_radius'     => 'INT NOT NULL DEFAULT 100',
            'geo_address'    => 'VARCHAR(500) NULL DEFAULT NULL',
            'theme'          => "VARCHAR(50) NOT NULL DEFAULT 'light'",
        ],
        'attendance_shift' => [
            'time_in_lat'      => 'DECIMAL(10, 7) NULL DEFAULT NULL',
            'time_in_lng'      => 'DECIMAL(10, 7) NULL DEFAULT NULL',
            'time_in_accuracy' => 'DECIMAL(10, 2) NULL DEFAULT NULL',
            'time_in_address'  => 'VARCHAR(500) NULL DEFAULT NULL',
        ],
        'leave_requests' => [
            'manager_remarks'  => 'TEXT NULL DEFAULT NULL',
        ],
    ];

    foreach ($columnsToAdd as $table => $cols) {
        foreach ($cols as $col => $def) {
            $check = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$col}'");
            if ($check && $check->num_rows === 0) {
                if ($conn->query("ALTER TABLE `{$table}` ADD COLUMN `{$col}` {$def}") === TRUE) {
                    echo "Added column `{$table}`.`{$col}`.{$nl}";
                } else {
                    echo "Error adding `{$table}`.`{$col}`: " . $conn->error . $nl;
                }
            } else {
                echo "Column `{$table}`.`{$col}` already exists (skipped).{$nl}";
            }
        }
    }

    echo ($isCli ? "=== Migration completed! ===" : "<h2>Migration completed!</h2>") . $nl;

} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage() . $nl;
}
?>
