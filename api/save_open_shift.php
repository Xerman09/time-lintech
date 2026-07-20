<?php
require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/auth.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$shiftName = $_POST['shiftName'] ?? '';
$date = $_POST['shiftDate'] ?? '';
$startTime = $_POST['shiftStartTime'] ?? '';
$endTime = $_POST['shiftEndTime'] ?? '';
$maxUsers = !empty($_POST['maxUsers']) ? (int)$_POST['maxUsers'] : null;
$departmentId = !empty($_POST['departmentId']) ? (int)$_POST['departmentId'] : null;

if (empty($shiftName) || empty($date) || empty($startTime) || empty($endTime)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

try {
    $conn = getDatabaseConnection();
    
    $stmt = $conn->prepare("INSERT INTO available_shifts (shift_name, schedule_date, start_time, end_time, max_users, department_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssii", $shiftName, $date, $startTime, $endTime, $maxUsers, $departmentId);
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Open shift saved successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save open shift: ' . $stmt->error]);
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
