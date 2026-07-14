<?php
session_start();
header('Content-Type: application/json');
include '../db_connect.php';

$conn = getDatabaseConnection();

try {
    // Check session
    if (!isset($_SESSION['business_info']['acc_no'])) {
        echo json_encode(['status' => 'error', 'message' => 'Account number not found in session.']);
        exit;
    }

    $acc_no = $_SESSION['business_info']['acc_no'];

    // --- Query barcodes for this account
    $stmt = $conn->prepare("
        SELECT *
        FROM `barcodes`
        WHERE `acc_no` = ?
        ORDER BY `barcode` DESC
    ");
    $stmt->bind_param('s', $acc_no);
    $stmt->execute();
    $result = $stmt->get_result();

    // --- Prepare helper statements
    $patientStmt = $conn->prepare("
        SELECT `last_name`, `first_name`, `middle_name`, `route`, `ref_by`
        FROM `patient_information`
        WHERE `id` = ?
    ");

    $routeStmt = $conn->prepare("
        SELECT `r1`, `r2`
        FROM `route`
        WHERE `id` = ?
    ");

    $refByStmt = $conn->prepare("
        SELECT `name`
        FROM `ref_by`
        WHERE `id` = ?
    ");

    // delivered_by → users.username
    $userStmt = $conn->prepare("
        SELECT `username`
        FROM `users`
        WHERE `id` = ?
        LIMIT 1
    ");

    $deliveries = [];

    while ($row = $result->fetch_assoc()) {
        $patientName = '';

        // --- Patient info
        if (!empty($row['patient_acc'])) {
            $patientId = (int)$row['patient_acc'];
            $patientStmt->bind_param('i', $patientId);
            $patientStmt->execute();
            $presult = $patientStmt->get_result();

            if ($pinfo = $presult->fetch_assoc()) {
                $patientName = trim(
                    ($pinfo['last_name'] ?? '') . ', ' .
                    ($pinfo['first_name'] ?? '') . ' ' .
                    ($pinfo['middle_name'] ?? '')
                );

                if (!empty($pinfo['route'])) {
                    $routeId = (int)$pinfo['route'];
                    $routeStmt->bind_param('i', $routeId);
                    $routeStmt->execute();
                    $rresult = $routeStmt->get_result();
                    if ($rinfo = $rresult->fetch_assoc()) {
                        $row['r1'] = $rinfo['r1'] ?? null;
                        $row['r2'] = $rinfo['r2'] ?? null;
                    }
                }

                if (!empty($pinfo['ref_by'])) {
                    $refById = (int)$pinfo['ref_by'];
                    $refByStmt->bind_param('i', $refById);
                    $refByStmt->execute();
                    $rbresult = $refByStmt->get_result();
                    if ($rbinfo = $rbresult->fetch_assoc()) {
                        $row['ref_by_name'] = $rbinfo['name'] ?? null;
                    }
                }
            }
        }

        // --- delivered_by → replace with username if exists
        if (!empty($row['delivered_by'])) {
            $deliveredById = (int)$row['delivered_by'];
            if ($deliveredById > 0) {
                $userStmt->bind_param('i', $deliveredById);
                $userStmt->execute();
                $uresult = $userStmt->get_result();
                if ($uinfo = $uresult->fetch_assoc()) {
                    $row['delivered_by'] = $uinfo['username']; // 🔄 replace value
                }
            }
        }

        $row['patient_name'] = $patientName;
        $deliveries[] = $row;
    }

    // --- Cleanup
    $userStmt->close();
    $refByStmt->close();
    $routeStmt->close();
    $patientStmt->close();
    $stmt->close();
    $conn->close();

    echo json_encode(['status' => 'success', 'data' => $deliveries]);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
