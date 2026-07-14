<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../db_connect.php';

// Validate required fields
if (!isset($_POST['payment_status'], $_POST['billing_status'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$id = intval($_POST['id']);
$payment_status = trim($_POST['payment_status']);
$billing_status = trim($_POST['billing_status']);

try {
    $conn = getDatabaseConnection();
    if (!$conn) {
        throw new Exception("Database connection failed");
    }

    $sql = "UPDATE `items` SET `payment_status`=?, `billing_status`=? WHERE `id`=?";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception("SQL prepare failed: " . $conn->error);
    }

    // Use "sssi" for types: lot (s), exp_date (s or NULL), serial_number (s), id (i)
    $stmt->bind_param("ssi", $payment_status, $billing_status, $id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Item updated successfully']);
    } else {
        throw new Exception("Update failed: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
