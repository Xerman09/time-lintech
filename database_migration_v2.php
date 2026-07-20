<?php
require_once __DIR__ . '/modules/db_connect.php';

try {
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
        )"
    ];

    foreach ($queries as $query) {
        if ($conn->query($query) === TRUE) {
            echo "Successfully ran query.<br>";
        } else {
            echo "Error running query: " . $conn->error . "<br>";
        }
    }
    
    echo "<h2>Migration completed!</h2>";

} catch (Exception $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
