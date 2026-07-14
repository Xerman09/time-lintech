<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

include '../db_connect.php';

function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    respond(405, ['success' => false, 'message' => 'Method Not Allowed']);
}

$barcode = trim($_GET['barcode'] ?? '');
if ($barcode === '') {
    respond(422, ['success' => false, 'message' => 'Missing barcode']);
}

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        respond(500, ['success' => false, 'message' => 'Database connection failed']);
    }
    $conn->set_charset('utf8mb4');

    // Optional: pagination parameters
    $limit  = max(1, (int)($_GET['limit']  ?? 200));
    $offset = max(0, (int)($_GET['offset'] ?? 0));

    $sql = "SELECT `id`, `barcode`, `note`, `created_by`, `created_date`
            FROM `inv_notes`
            WHERE `barcode` = ?
            ORDER BY `created_date` DESC, `id` DESC
            LIMIT ? OFFSET ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        respond(500, ['success' => false, 'message' => 'Prepare failed', 'debug' => $conn->error]);
    }
    $stmt->bind_param('sii', $barcode, $limit, $offset);
    $stmt->execute();
    $res = $stmt->get_result();

    $rows = [];
    while ($r = $res->fetch_assoc()) {
        $rows[] = [
            'id'           => (int)$r['id'],
            'barcode'      => $r['barcode'],
            'note'         => $r['note'],
            'created_by'   => (int)$r['created_by'], // numeric acc_no; render name on client if needed
            'created_date' => $r['created_date'],
        ];
    }
    $stmt->close();

    respond(200, [
        'success' => true,
        'data'    => $rows,
        'meta'    => ['count' => count($rows), 'limit' => $limit, 'offset' => $offset]
    ]);
} catch (Throwable $e) {
    respond(500, ['success' => false, 'message' => 'Server error', 'debug' => $e->getMessage()]);
}
