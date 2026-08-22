<?php

declare(strict_types=1);

/**
 * mobile_auth.php — JSON authentication endpoint for the React Native mobile app.
 *
 * POST /api/mobile_auth.php
 * Body (JSON or form):  { "account": "...", "username": "...", "password": "..." }
 *
 * Returns:
 *   200 { success: true,  user: { id, username, role, acc_no, status } }
 *   200 { success: false, error: "..." }
 */

// Allow cross-origin for local dev (emulator → XAMPP)
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Content-Type: application/json; charset=utf-8');

// Preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'POST required.']);
    exit;
}

// Start / resume session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../modules/db_connect.php';

function json_out(array $data): void
{
    echo json_encode($data);
    exit;
}

try {
    // Accept both JSON body and form-encoded
    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true);

    $account  = trim((string)($body['account']  ?? $_POST['account']  ?? ''));
    $username = trim((string)($body['username'] ?? $_POST['username'] ?? ''));
    $password =      (string)($body['password'] ?? $_POST['password'] ?? '');

    if ($account === '' || $username === '' || $password === '') {
        json_out(['success' => false, 'error' => 'Account, username and password are required.']);
    }

    $conn = getDatabaseConnection();
    $conn->set_charset('utf8mb4');

    // Fetch user by account + username
    $stmt = $conn->prepare(
        "SELECT u.user_id AS id, u.username, u.password, u.role, u.status, u.acc_no
         FROM users u
         WHERE u.acc_no = ? AND u.username = ?
         LIMIT 1"
    );
    if (!$stmt) throw new Exception('DB prepare failed: ' . $conn->error);
    $stmt->bind_param('is', $account, $username); // acc_no is int
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user) {
        json_out(['success' => false, 'error' => 'Account or username not found.']);
    }

    if (!password_verify($password, $user['password'])) {
        json_out(['success' => false, 'error' => 'Invalid password.']);
    }

    if ((string)($user['status'] ?? '') === 'inactive') {
        json_out(['success' => false, 'error' => 'Your account is inactive. Contact your administrator.']);
    }

    // Set the same session variables the web app uses
    $_SESSION['user_id_crm']  = $user['id'];
    $_SESSION['username']     = $user['username'];
    $_SESSION['role']         = $user['role'];
    $_SESSION['status']       = $user['status'];
    $_SESSION['acc_no']       = $user['acc_no']; // branch id / account code
    $_SESSION['account']      = $user['acc_no']; // fallback since old code used it
    $_SESSION['last_activity'] = time();

    $conn->close();

    json_out([
        'success' => true,
        'user' => [
            'id'       => $user['id'],
            'username' => $user['username'],
            'role'     => $user['role'],
            'status'   => $user['status'],
            'acc_no'   => $user['acc_no'],
            'account'  => $user['acc_no'],
        ],
        'session_id' => session_id(),
    ]);

} catch (Throwable $e) {
    json_out(['success' => false, 'error' => $e->getMessage()]);
}
