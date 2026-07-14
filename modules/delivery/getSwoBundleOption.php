<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');

include '../db_connect.php';        // DB connection
include '../../classes/Logger.php'; // Logger class (optional)

$response = ['success' => false, 'data' => [], 'message' => 'Something went wrong'];

$conn = getDatabaseConnection();
$conn->set_charset('utf8mb4');

// ✅ Check authentication
if (
    !isset($_SESSION['business_info']['acc_no']) ||
    !isset($_SESSION['username'])
) {
    $response['message'] = 'Unauthorized access';
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

$username = (string) $_SESSION['username'];
$acc_no   = (string) $_SESSION['business_info']['acc_no']; // may be string, cast when binding
$logger   = new Logger($conn, $username);

try {
    // ✅ Build SQL
    if ($acc_no === '1') {
        // Admin: see everything (no filter)
        $sql  = "SELECT `id`, `description` FROM `swo_bundle_option` ORDER BY `id`";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Prepare failed: ' . $conn->error);
        }
    } else {
        // Non-admin: see their own options + global defaults (acc_no = 0)
        $sql  = "SELECT `id`, `description`, `acc_no`
                 FROM `swo_bundle_option`
                 WHERE `acc_no` = 0 OR `acc_no` = ?
                 ORDER BY `id`";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Prepare failed: ' . $conn->error);
        }
        // Bind as integer if DB column is numeric
        $accNoInt = (int) $acc_no;
        $stmt->bind_param('i', $accNoInt);
    }

    // ✅ Execute query
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $response['data'][] = $row;
        }
        $response['success'] = true;
        $response['message'] = 'Options fetched successfully';
    } else {
        $response['message'] = 'Query execution failed';
    }
    $stmt->close();
} catch (Throwable $e) {
    error_log("Error fetching SWO bundle options: " . $e->getMessage());
    $response['message'] = 'Internal server error';
}

// ✅ Always return a valid JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
