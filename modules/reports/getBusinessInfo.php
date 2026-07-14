<?php
declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../db_connect.php';

function respond(int $status, array $data): void {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

try {
  if (!isset($_SESSION['business_info']['acc_no'])) {
    respond(401, ['success' => false, 'message' => 'Unauthorized: Business account not found']);
  }
  $acc_no = (int)$_SESSION['business_info']['acc_no'];

  $conn = getDatabaseConnection();
  if ($conn->connect_error) respond(500, ['success'=>false, 'message'=>'Database connection failed']);
  $conn->set_charset('utf8mb4');

  $sql = "
    SELECT acc_no, image, name, street_add, city, state, zip, phone, email, fax, markup, created_by, created_at, status, theme
    FROM business_information
    WHERE acc_no = ?
    LIMIT 1
  ";
  $stmt = $conn->prepare($sql);
  if (!$stmt) respond(500, ['success'=>false, 'message'=>'Failed to prepare query']);
  $stmt->bind_param('i', $acc_no);
  $stmt->execute();
  $res = $stmt->get_result();
  $row = $res->fetch_assoc();
  $stmt->close();

  if (!$row) {
    respond(404, ['success'=>false, 'message'=>'Business not found for this account']);
  }

  // Normalize fields for the frontend header
  $business = [
    'acc_no'      => (int)$row['acc_no'],
    'name'        => (string)($row['name'] ?? ''),
    'street_add'  => (string)($row['street_add'] ?? ''),
    'city'        => (string)($row['city'] ?? ''),
    'state'       => (string)($row['state'] ?? ''),
    'zip'         => (string)($row['zip'] ?? ''),
    'phone'       => (string)($row['phone'] ?? ''),
    'email'       => (string)($row['email'] ?? ''),
    'fax'         => (string)($row['fax'] ?? ''),
    'image'       => (string)($row['image'] ?? ''),   // logo path if you want to show it
    'theme'       => (string)($row['theme'] ?? ''),
    // Optional: default office hours if you don’t store one in DB
    'hours'       => '9am to 5pm (Monday to Friday)',
  ];

  respond(200, ['success'=>true, 'business'=>$business]);

} catch (Throwable $e) {
  respond(500, ['success'=>false, 'message'=>$e->getMessage()]);
}
