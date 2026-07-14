<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
ini_set('display_errors', '0');

session_start();

include '../db_connect.php';                 // mysqli connection
include_once '../function.php';              // getUsername(), acc_no()
require_once '../../classes/Logger.php';     // Logger

function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    respond(405, ['success' => false, 'error' => 'Method Not Allowed']);
}

try {
    $conn = getDatabaseConnection(); // mysqli object

    $username = getUsername('../../signin.php');
    $accNoRaw = acc_no('../../signin.php');
    if (!$username) respond(401, ['success' => false, 'error' => 'Unauthorized user']);
    if (!$accNoRaw) respond(400, ['success' => false, 'error' => 'Missing account number']);
    $accNo = (int)$accNoRaw;

    // Parse JSON or form
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isJson = stripos($contentType, 'application/json') !== false;
    $data = $isJson
        ? (json_decode(file_get_contents('php://input') ?: '{}', true) ?? [])
        : ($_POST ?? []);

    $category = trim((string)($data['category'] ?? ''));
    $value    = trim((string)($data['value'] ?? ''));

    if ($category === '' || $value === '') {
        respond(422, [
            'success' => false,
            'error'   => 'Validation failed',
            'fields'  => [
                'category' => $category === '' ? 'Category is required' : null,
                'value'    => $value === '' ? 'Value is required' : null,
            ],
        ]);
    }

    // Duplicate check
    $checkSql = "SELECT 1 FROM `product_info_select` WHERE `acc_no`=? AND `category`=? AND `value`=? LIMIT 1";
    if (!$stmt = $conn->prepare($checkSql)) {
        respond(500, ['success' => false, 'error' => 'DB prepare failed', 'details' => $conn->error]);
    }
    $stmt->bind_param('iss', $accNo, $category, $value);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->close();
        respond(409, ['success' => false, 'error' => 'Duplicate value already exists']);
    }
    $stmt->close();

    // Insert
    $sql = "INSERT INTO `product_info_select` (`acc_no`, `category`, `value`) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        respond(500, ['success' => false, 'error' => 'DB prepare failed', 'details' => $conn->error]);
    }
    $stmt->bind_param('iss', $accNo, $category, $value);
    if (!$stmt->execute()) {
        respond(500, ['success' => false, 'error' => 'DB execute failed', 'details' => $stmt->error]);
    }
    $insertId = (int)$conn->insert_id;
    $stmt->close();

    // Log
    $logger   = new Logger($conn, $username);
    $logger->log(sprintf('Added product_info_select (id:%d) — acc_no:%s, category:%s, value:%s', $insertId, $accNo, $category, $value));

    respond(201, [
        'success'  => true,
        'message'  => 'Saved successfully',
        'id'       => $insertId,
        'acc_no'   => $accNo,
        'category' => $category,
        'value'    => $value,
    ]);

} catch (Throwable $e) {
    respond(500, ['success' => false, 'error' => 'Server error', 'details' => $e->getMessage()]);
}
