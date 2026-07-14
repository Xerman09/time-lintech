<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../db_connect.php';
include_once '../function.php';     // acc_no()

$acc_no = acc_no('../../signin.php');

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    respond(405, ['success' => false, 'message' => 'Method Not Allowed']);
}

try {
    $conn = getDatabaseConnection();
    if ($conn->connect_error) {
        respond(500, ['success' => false, 'message' => 'Database connection failed']);
    }
    $conn->set_charset('utf8mb4');

    // Collect
    $barcode       = trim($_POST['barcode'] ?? '');
    $code          = trim($_POST['code'] ?? '');
    $description   = trim($_POST['description'] ?? '');
    $brand         = trim($_POST['brand'] ?? '');
    $type          = trim($_POST['type'] ?? '');
    $supplier_id   = trim($_POST['supplier_id'] ?? '');
    $supplier_name = trim($_POST['supplier_name'] ?? '');

    if ($barcode === '') {
        respond(422, ['success' => false, 'message' => 'BARCODE is required']);
    }

    // Check if barcode exists
    $check = $conn->prepare("SELECT barcode FROM product_list WHERE barcode=? AND acc_no=? LIMIT 1");
    if (!$check) {
        respond(500, ['success' => false, 'message' => $conn->error]);
    }
    $check->bind_param("ss", $barcode, $acc_no);
    $check->execute();
    $check->bind_result($existingBarcode);
    $found = $check->fetch();
    $check->close();

    if ($found) {
        // UPDATE (both barcode and acc_no must match)
        $sql = "UPDATE product_list 
                   SET code=?, description=?, brand=?, type=?, supplier_id=?, supplier_name=? 
                 WHERE barcode=? AND acc_no=? LIMIT 1";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            respond(500, ['success' => false, 'message' => $conn->error]);
        }
        $stmt->bind_param(
            "ssssssss",
            $code,
            $description,
            $brand,
            $type,
            $supplier_id,
            $supplier_name,
            $barcode,
            $acc_no
        );
        if (!$stmt->execute()) {
            respond(500, ['success' => false, 'message' => $stmt->error]);
        }
        $stmt->close();
        respond(200, [
            'success' => true,
            'mode'    => 'update',
            'barcode' => $barcode,
            'message' => 'Product updated'
        ]);
    } else {
        // INSERT
        $sql = "INSERT INTO product_list 
                    (barcode, acc_no, code, description, brand, type, supplier_id, supplier_name)
                VALUES (?,?,?,?,?,?,?,?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            respond(500, ['success' => false, 'message' => $conn->error]);
        }
        $stmt->bind_param(
            "ssssssss",
            $barcode,
            $acc_no,
            $code,
            $description,
            $brand,
            $type,
            $supplier_id,
            $supplier_name
        );
        if (!$stmt->execute()) {
            respond(500, ['success' => false, 'message' => $stmt->error]);
        }
        $stmt->close();
        respond(201, [
            'success' => true,
            'mode'    => 'insert',
            'barcode' => $barcode,
            'message' => 'Product inserted'
        ]);
    }

} catch (Throwable $e) {
    respond(500, ['success' => false, 'message' => $e->getMessage()]);
}
