<?php
declare(strict_types=1);

$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

session_start();

require_once __DIR__ . '/../modules/db_connect.php';

$res = ['success' => false, 'data' => null, 'error' => null];

try {
    if (empty($_SESSION['user_id_crm'])) {
        throw new Exception('Unauthorized access. Please log in.');
    }

    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    if (!$action) throw new Exception('Action required.');

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');

    $userId = $_SESSION['user_id_crm'];
    $accNo = $_SESSION['acc_no'];
    $role = $_SESSION['role'];

    switch ($action) {
        case 'create': {
            $leaveType = trim($_POST['leave_type'] ?? '');
            $startDate = trim($_POST['start_date'] ?? '');
            $endDate = trim($_POST['end_date'] ?? '');
            $reason = trim($_POST['reason'] ?? '');

            if (!$leaveType || !$startDate || !$endDate || !$reason) {
                throw new Exception('All fields are required.');
            }
            if (strtotime($startDate) > strtotime($endDate)) {
                throw new Exception('End date cannot be before start date.');
            }

            $stmt = $conn->prepare("INSERT INTO leave_requests (acc_no, user_id, leave_type, start_date, end_date, reason) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('isssss', $accNo, $userId, $leaveType, $startDate, $endDate, $reason);
            $stmt->execute();
            $stmt->close();

            $res['success'] = true;
            $res['data'] = 'Leave request submitted successfully.';
            break;
        }
        case 'list': {
            $viewAll = ($_GET['view_all'] ?? '0') === '1';
            
            // Allow admin and superadmin to view all requests for their company
            $isAdmin = in_array($role, ['admin', 'superadmin']);

            if ($viewAll && $isAdmin) {
                $sql = "SELECT l.*, u.first_name, u.last_name 
                        FROM leave_requests l 
                        JOIN users u ON l.user_id = u.user_id 
                        WHERE l.acc_no = ? 
                        ORDER BY l.created_at DESC";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param('i', $accNo);
            } else {
                $sql = "SELECT l.*, u.first_name, u.last_name 
                        FROM leave_requests l 
                        JOIN users u ON l.user_id = u.user_id 
                        WHERE l.user_id = ? 
                        ORDER BY l.created_at DESC";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param('s', $userId);
            }
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $res['success'] = true;
            $res['data'] = $rows;
            break;
        }
        case 'update_status': {
            if (!in_array($role, ['admin', 'superadmin'])) {
                throw new Exception('Unauthorized to perform this action.');
            }

            $requestId = (int)($_POST['request_id'] ?? 0);
            $newStatus = trim($_POST['new_status'] ?? '');

            if (!in_array($newStatus, ['approved', 'rejected'])) {
                throw new Exception('Invalid status.');
            }
            if ($requestId <= 0) {
                throw new Exception('Invalid request ID.');
            }

            // Check if request belongs to same company
            $stmt = $conn->prepare("SELECT id FROM leave_requests WHERE id = ? AND acc_no = ?");
            $stmt->bind_param('ii', $requestId, $accNo);
            $stmt->execute();
            if ($stmt->get_result()->num_rows === 0) {
                throw new Exception('Leave request not found or unauthorized.');
            }
            $stmt->close();

            $stmt = $conn->prepare("UPDATE leave_requests SET status = ?, manager_id = ? WHERE id = ?");
            $stmt->bind_param('ssi', $newStatus, $userId, $requestId);
            $stmt->execute();
            $stmt->close();

            $res['success'] = true;
            $res['data'] = 'Status updated successfully.';
            break;
        }
        default:
            throw new Exception('Unknown action.');
    }
} catch (Throwable $e) {
    try {
        if (isset($conn)) $conn->rollback();
    } catch (\Throwable $ignored) {}
    $res['error'] = $e->getMessage();
}

echo json_encode($res);
