<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
ini_set('display_errors', '0');

session_start();

include '../db_connect.php';        // mysqli connection
include_once '../function.php';     // acc_no(), getUsername() if you need it

function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Accept GET (querystring) or POST (JSON)
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    respond(405, ['success' => false, 'error' => 'Method Not Allowed']);
}

try {
    $conn = getDatabaseConnection(); // mysqli object

    $accNoRaw = acc_no('../../signin.php');
    if (!$accNoRaw) {
        respond(401, ['success' => false, 'error' => 'Unauthorized or missing account']);
    }
    $accNo = (int)$accNoRaw;

    // Parse input
    $categories = [];
    if ($method === 'GET') {
        // Single category as ?category=brand
        if (isset($_GET['category'])) {
            $cat = trim((string)$_GET['category']);
            if ($cat !== '') $categories = [$cat];
        }
        // Or CSV list as ?categories=brand,type,supplier_id
        if (isset($_GET['categories']) && $categories === []) {
            $csv = trim((string)$_GET['categories']);
            if ($csv !== '') {
                $categories = array_values(array_filter(array_map('trim', explode(',', $csv))));
            }
        }
    } else {
        // POST JSON
        $raw  = file_get_contents('php://input') ?: '{}';
        $data = json_decode($raw, true) ?? [];
        if (!empty($data['category'])) {
            $categories = [trim((string)$data['category'])];
        } elseif (!empty($data['categories']) && is_array($data['categories'])) {
            $categories = array_values(array_filter(array_map('trim', $data['categories'])));
        }
    }

    if (empty($categories)) {
        respond(400, ['success' => false, 'error' => 'Missing category or categories']);
    }

    // Prepare once
    $sql = "SELECT DISTINCT `value` 
            FROM `product_info_select`
            WHERE `acc_no` = ? AND `category` = ?
            ORDER BY `value` ASC";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        respond(500, ['success' => false, 'error' => 'DB prepare failed', 'details' => $conn->error]);
    }

    $result = [];
    foreach ($categories as $cat) {
        $v = [];
        if (!$stmt->bind_param('is', $accNo, $cat)) {
            respond(500, ['success' => false, 'error' => 'DB bind_param failed', 'details' => $stmt->error]);
        }
        if (!$stmt->execute()) {
            respond(500, ['success' => false, 'error' => 'DB execute failed', 'details' => $stmt->error]);
        }
        $res = $stmt->get_result();
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $v[] = $row['value'];
            }
            $res->free();
        }
        $result[$cat] = $v; // even if empty, include it
    }
    $stmt->close();

    respond(200, ['success' => true, 'data' => $result]);

} catch (Throwable $e) {
    respond(500, ['success' => false, 'error' => 'Server error', 'details' => $e->getMessage()]);
}
