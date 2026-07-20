<?php
require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/auth.php';
session_start();
// Ideally, check for admin privileges here

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$name = $_POST['holidayName'] ?? '';
$date = $_POST['holidayDate'] ?? '';
$type = $_POST['holidayType'] ?? 'Regular';

if (empty($name) || empty($date)) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

try {
    $conn = getDatabaseConnection();
    
    $stmt = $conn->prepare("INSERT INTO holidays (holiday_date, holiday_name, type) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $date, $name, $type);
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Holiday saved successfully']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save holiday: ' . $stmt->error]);
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
