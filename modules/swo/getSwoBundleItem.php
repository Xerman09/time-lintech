<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');

include '../db_connect.php';

$response = ['success' => false, 'message' => 'Something went wrong', 'data' => []];
$conn = getDatabaseConnection();
$conn->set_charset('utf8mb4');

// ✅ Ensure acc_no exists in session
if (!isset($_SESSION['business_info']['acc_no'])) {
    $response['message'] = 'Unauthorized: acc_no missing from session';
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

$acc_no = (string) $_SESSION['business_info']['acc_no'];

try {
    // ✅ Build query based on acc_no
    if ($acc_no === '1') {
        // Admin: fetch all (including defaults 0)
        $sql = "SELECT `id`, `bundle_id`, `acc_no`, `code`, `desc`, `option`, `criteria_1`, `criteria_2`
                FROM `swo_bundle_item`
                ORDER BY `id`";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            $response['message'] = 'Prepare failed: ' . $conn->error;
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }
    } else {
        // Non-admin: fetch their items + default ones (acc_no = 0)
        $sql = "SELECT `id`, `bundle_id`, `acc_no`, `code`, `desc`, `option`, `criteria_1`, `criteria_2`
                FROM `swo_bundle_item`
                WHERE `acc_no` = 0 OR `acc_no` = ?
                ORDER BY `id`";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            $response['message'] = 'Prepare failed: ' . $conn->error;
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }
        $accNoInt = (int) $acc_no;
        $stmt->bind_param('i', $accNoInt);
    }

    // ✅ Execute query
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        $items  = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }

        $response['success'] = true;
        $response['data']    = $items;
        $response['message'] = count($items) > 0 ? 'Items fetched successfully' : 'No items found';
    } else {
        $response['message'] = 'Query execution failed: ' . $stmt->error;
    }

    $stmt->close();
} catch (Throwable $e) {
    error_log('Error fetching SWO bundle items: ' . $e->getMessage());
    $response['message'] = 'Internal server error';
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
