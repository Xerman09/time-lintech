<?php
// api/face_captures.php
// Authenticated viewer API for captured face attendance photos (Admin / Superadmin)

declare(strict_types=1);

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function fc_json(bool $success, $data = null, ?string $error = null, int $status = 200): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    http_response_code($status);
    echo json_encode([
        'success' => $success,
        'data'    => $data,
        'error'   => $error,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['acc_no'])) {
    fc_json(false, null, 'Unauthorized', 401);
}

$role = strtolower(trim((string)($_SESSION['role'] ?? 'employee')));
if (!in_array($role, ['admin', 'superadmin'], true)) {
    fc_json(false, null, 'Forbidden: only Admin or Superadmin can view captured face photos.', 403);
}

$branchId = (int)($_SESSION['acc_no'] ?? $_SESSION['branch_id'] ?? 0);
if ($branchId <= 0) {
    fc_json(false, null, 'Branch session missing.', 401);
}

$conn = getDatabaseConnection();
if (!$conn || $conn->connect_error) {
    fc_json(false, null, 'Database connection failed.', 500);
}
$conn->set_charset('utf8mb4');
@$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");

function fc_resolve_capture_path(?string $relPath): ?string
{
    $rel = ltrim(str_replace('\\', '/', trim((string)$relPath)), '/');
    if ($rel === '' || strpos($rel, '..') !== false) {
        return null;
    }

    $roots = [
        realpath(__DIR__ . '/../uploads/face_captures'),
        realpath(__DIR__ . '/../../face_attendance/uploads/captures'),
    ];

    $candidates = [
        __DIR__ . '/../' . $rel,
        __DIR__ . '/../../face_attendance/' . $rel,
    ];

    foreach ($candidates as $cand) {
        $real = realpath($cand);
        if ($real === false || !is_file($real)) {
            continue;
        }
        foreach ($roots as $root) {
            if ($root !== false && stripos($real, $root . DIRECTORY_SEPARATOR) === 0) {
                return $real;
            }
        }
    }

    return null;
}

$action = strtolower(trim((string)($_GET['action'] ?? 'list')));

try {
    // ------------------------------------------------------------------
    // 1. IMAGE: stream a single captured image by log ID (branch-scoped)
    // ------------------------------------------------------------------
    if ($action === 'image') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            exit('Invalid capture ID.');
        }

        $stmt = $conn->prepare("SELECT capture_image FROM face_attendance_logs WHERE id = ? AND branch_id = ? LIMIT 1");
        $stmt->bind_param('ii', $id, $branchId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || empty($row['capture_image'])) {
            http_response_code(404);
            exit('Capture not found.');
        }

        $absPath = fc_resolve_capture_path((string)$row['capture_image']);
        if ($absPath === null) {
            http_response_code(404);
            exit('Capture file not found on server.');
        }

        $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
        $mime = $ext === 'png' ? 'image/png' : ($ext === 'webp' ? 'image/webp' : 'image/jpeg');

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string)filesize($absPath));
        header('Cache-Control: private, max-age=300');
        header('X-Content-Type-Options: nosniff');
        readfile($absPath);
        exit;
    }

    // ------------------------------------------------------------------
    // 2. LIST: all captured face scans for an employee on a given date
    // ------------------------------------------------------------------
    if ($action === 'list') {
        $userId = trim((string)($_GET['user_id'] ?? ''));
        $date   = trim((string)($_GET['date'] ?? ''));

        if ($userId === '') {
            fc_json(false, null, 'Employee user_id is required.', 422);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            fc_json(false, null, 'Valid date (YYYY-MM-DD) is required.', 422);
        }

        // Fetch employee details
        $empName = '';
        $username = '';
        $uStmt = $conn->prepare("SELECT username, first_name, middle_name, last_name FROM users WHERE user_id COLLATE utf8mb4_general_ci = ? AND acc_no = ? LIMIT 1");
        $uStmt->bind_param('si', $userId, $branchId);
        $uStmt->execute();
        if ($uRow = $uStmt->get_result()->fetch_assoc()) {
            $username = (string)($uRow['username'] ?? '');
            $empName  = trim(implode(' ', array_filter([
                trim((string)($uRow['first_name'] ?? '')),
                trim((string)($uRow['middle_name'] ?? '')),
                trim((string)($uRow['last_name'] ?? '')),
            ])));
            if ($empName === '') {
                $empName = $username;
            }
        }
        $uStmt->close();

        // Check if face_attendance_logs exists
        $tblChk = $conn->query("SHOW TABLES LIKE 'face_attendance_logs'");
        if (!$tblChk || $tblChk->num_rows === 0) {
            fc_json(true, [
                'employee_name' => $empName,
                'username'      => $username,
                'date'          => $date,
                'captures'      => [],
            ]);
        }

        $datePattern = '%/' . $date . '/%';
        $sql = "SELECT
                    id,
                    user_id,
                    punch_type,
                    similarity_score,
                    liveness_score,
                    quality_score,
                    status,
                    reason,
                    ip_address,
                    capture_image,
                    created_at
                FROM face_attendance_logs
                WHERE branch_id = ?
                  AND user_id COLLATE utf8mb4_general_ci = ?
                  AND (DATE(created_at) = ? OR COALESCE(capture_image, '') LIKE ?)
                ORDER BY created_at ASC, id ASC
                LIMIT 50";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('isss', $branchId, $userId, $date, $datePattern);
        $stmt->execute();
        $res = $stmt->get_result();

        $captures = [];
        while ($r = $res->fetch_assoc()) {
            $rel = trim((string)($r['capture_image'] ?? ''));
            $resolved = $rel !== '' ? fc_resolve_capture_path($rel) : null;
            $hasImage = ($resolved !== null);

            $captures[] = [
                'id'               => (int)$r['id'],
                'punch_type'       => (string)$r['punch_type'],
                'status'           => strtolower((string)$r['status']),
                'reason'           => (string)($r['reason'] ?? ''),
                'similarity_score' => round((float)$r['similarity_score'], 4),
                'liveness_score'   => round((float)$r['liveness_score'], 4),
                'quality_score'    => round((float)$r['quality_score'], 4),
                'created_at'       => (string)$r['created_at'],
                'has_image'        => $hasImage,
                'image_url'        => $hasImage ? ('../api/face_captures.php?action=image&id=' . (int)$r['id']) : null,
            ];
        }
        $stmt->close();

        fc_json(true, [
            'employee_name' => $empName,
            'username'      => $username,
            'date'          => $date,
            'captures'      => $captures,
        ]);
    }

    fc_json(false, null, 'Unknown action.', 400);
} catch (Throwable $e) {
    fc_json(false, null, 'Server error: ' . $e->getMessage(), 500);
}
