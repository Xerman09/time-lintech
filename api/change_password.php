<?php

declare(strict_types=1);

/**
 * change_password.php — JSON endpoint for changing user password via mobile app.
 *
 * POST /api/change_password.php
 * Headers: Cookie: PHPSESSID=... or Content-Type: application/json
 * Body: { "current_password": "...", "new_password": "...", "confirm_password": "...", "account": "...", "username": "..." }
 */

$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'POST method required.']);
    exit;
}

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
    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true) ?? [];

    $currentPassword = (string)($body['current_password'] ?? $_POST['current_password'] ?? '');
    $newPassword     = (string)($body['new_password']     ?? $_POST['new_password']     ?? '');
    $confirmPassword = (string)($body['confirm_password'] ?? $_POST['confirm_password'] ?? '');

    $account  = trim((string)($body['account']  ?? $_SESSION['acc_no'] ?? $_SESSION['account'] ?? ''));
    $username = trim((string)($body['username'] ?? $_SESSION['username'] ?? ''));
    $userId   = trim((string)($_SESSION['user_id_crm'] ?? $_SESSION['id'] ?? ''));

    if ($currentPassword === '' || $newPassword === '') {
        json_out(['success' => false, 'error' => 'Current and new passwords are required.']);
    }

    if ($newPassword !== $confirmPassword) {
        json_out(['success' => false, 'error' => 'New passwords do not match.']);
    }

    if (strlen($newPassword) < 6) {
        json_out(['success' => false, 'error' => 'New password must be at least 6 characters long.']);
    }

    $conn = getDatabaseConnection();
    $conn->set_charset('utf8mb4');

    // Find the user either by session user_id or by account + username
    $user = null;
    if ($userId !== '' && $userId !== '0') {
        $stmt = $conn->prepare("SELECT user_id, acc_no, username, password FROM users WHERE user_id=? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('s', $userId);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
    }

    if (!$user && $account !== '' && $username !== '') {
        $stmt = $conn->prepare("SELECT user_id, acc_no, username, password FROM users WHERE acc_no=? AND username=? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('is', $account, $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
    }

    if (!$user) {
        json_out(['success' => false, 'error' => 'User session expired. Please sign in again.']);
    }

    if (!password_verify($currentPassword, $user['password'])) {
        json_out(['success' => false, 'error' => 'Current password is incorrect.']);
    }

    $newHashed = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmtUpdate = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
    if (!$stmtUpdate) {
        throw new Exception('Prepare update failed: ' . $conn->error);
    }
    $stmtUpdate->bind_param('ss', $newHashed, $user['user_id']);
    $success = $stmtUpdate->execute();
    $stmtUpdate->close();
    $conn->close();

    if ($success) {
        json_out(['success' => true, 'message' => 'Password changed successfully.']);
    } else {
        json_out(['success' => false, 'error' => 'Failed to update password.']);
    }
} catch (Throwable $e) {
    json_out(['success' => false, 'error' => $e->getMessage()]);
}
