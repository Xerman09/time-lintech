<?php
require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/auth.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$userId = (int)($_POST['userId'] ?? 0);
$date = $_POST['date'] ?? '';
$startTime = $_POST['startTime'] ?? '';
$endTime = $_POST['endTime'] ?? '';
$isRestDay = isset($_POST['isRestDay']) && $_POST['isRestDay'] == '1' ? 1 : 0;

if (empty($userId) || empty($date)) {
    echo json_encode(['status' => 'error', 'message' => 'User ID and Date are required']);
    exit;
}

try {
    $conn = getDatabaseConnection();
    
    $stmt = $conn->prepare("INSERT INTO calendar_schedules (user_id, schedule_date, start_time, end_time, is_rest_day) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isssi", $userId, $date, $startTime, $endTime, $isRestDay);
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Schedule saved successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save schedule: ' . $stmt->error]);
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
