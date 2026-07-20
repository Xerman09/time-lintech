<?php
require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/auth.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$departmentId = (int)($_POST['departmentId'] ?? 0);
$isOpenSchedule = isset($_POST['isOpenSchedule']) && $_POST['isOpenSchedule'] == '1' ? 1 : 0;
$overtimeAllowed = isset($_POST['overtimeAllowed']) && $_POST['overtimeAllowed'] == '1' ? 1 : 0;
$overtimeStartTime = !empty($_POST['overtimeStartTime']) ? $_POST['overtimeStartTime'] : null;
$overtimeEndTime = !empty($_POST['overtimeEndTime']) ? $_POST['overtimeEndTime'] : null;
$maxOvertimeHours = (float)($_POST['maxOvertime'] ?? 0);

if (empty($departmentId)) {
    echo json_encode(['status' => 'error', 'message' => 'Department ID is required']);
    exit;
}

try {
    $conn = getDatabaseConnection();
    
    // We use INSERT ... ON DUPLICATE KEY UPDATE to handle both create and update
    $stmt = $conn->prepare("
        INSERT INTO department_rules 
        (department_id, is_open_schedule, overtime_allowed, overtime_start_time, overtime_end_time, max_overtime_hours) 
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
        is_open_schedule = VALUES(is_open_schedule),
        overtime_allowed = VALUES(overtime_allowed),
        overtime_start_time = VALUES(overtime_start_time),
        overtime_end_time = VALUES(overtime_end_time),
        max_overtime_hours = VALUES(max_overtime_hours)
    ");
    
    $stmt->bind_param("iiissd", $departmentId, $isOpenSchedule, $overtimeAllowed, $overtimeStartTime, $overtimeEndTime, $maxOvertimeHours);
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Department settings saved successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save settings: ' . $stmt->error]);
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
