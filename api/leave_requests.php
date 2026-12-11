<?php
declare(strict_types=1);

$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../modules/db_connect.php';

$res = ['success' => false, 'data' => null, 'error' => null];

try {
    if (empty($_SESSION['user_id_crm'])) {
        throw new Exception('Unauthorized access. Please log in.');
    }

    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    if (!$action) {
        throw new Exception('Action required.');
    }

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');
    @$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");

    $userId = (string)$_SESSION['user_id_crm'];
    $accNo  = (int)$_SESSION['acc_no'];
    $role   = (string)($_SESSION['role'] ?? 'employee');
    $isAdmin = in_array($role, ['admin', 'superadmin'], true);

    switch ($action) {
        case 'create': {
            $leaveType = trim((string)($_POST['leave_type'] ?? ''));
            $startDate = trim((string)($_POST['start_date'] ?? ''));
            $endDate   = trim((string)($_POST['end_date'] ?? ''));
            $reason    = trim((string)($_POST['reason'] ?? ''));

            if (!$leaveType || !$startDate || !$endDate || !$reason) {
                throw new Exception('All fields (Leave Type, Start Date, End Date, Reason) are required.');
            }
            if (strtotime($startDate) === false || strtotime($endDate) === false) {
                throw new Exception('Invalid date format.');
            }
            if (strtotime($startDate) > strtotime($endDate)) {
                throw new Exception('End date cannot be earlier than start date.');
            }

            $stmt = $conn->prepare("INSERT INTO leave_requests (acc_no, user_id, leave_type, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param('isssss', $accNo, $userId, $leaveType, $startDate, $endDate, $reason);
            $stmt->execute();
            $stmt->close();

            $res['success'] = true;
            $res['data'] = 'Leave request submitted successfully.';
            break;
        }

        case 'list': {
            $viewAll = (($_GET['view_all'] ?? '0') === '1');
            $statusFilter = trim((string)($_GET['status'] ?? ''));
            $deptFilter   = trim((string)($_GET['department_id'] ?? ''));
            $typeFilter   = trim((string)($_GET['leave_type'] ?? ''));
            $dateFrom     = trim((string)($_GET['date_from'] ?? ''));
            $dateTo       = trim((string)($_GET['date_to'] ?? ''));
            $search       = trim((string)($_GET['search'] ?? ''));

            $conditions = [];
            $params = [];
            $types = '';

            // Base scoping
            if ($viewAll && $isAdmin) {
                $conditions[] = 'l.acc_no = ?';
                $params[] = $accNo;
                $types .= 'i';
            } else {
                $conditions[] = 'l.acc_no = ?';
                $params[] = $accNo;
                $types .= 'i';

                $conditions[] = 'l.user_id = ?';
                $params[] = $userId;
                $types .= 's';
            }

            // Filters
            if ($statusFilter !== '' && $statusFilter !== 'all') {
                $conditions[] = 'l.status = ?';
                $params[] = $statusFilter;
                $types .= 's';
            }

            if ($deptFilter !== '' && $deptFilter !== 'all') {
                $conditions[] = 'u.department_id = ?';
                $params[] = (int)$deptFilter;
                $types .= 'i';
            }

            if ($typeFilter !== '' && $typeFilter !== 'all') {
                $conditions[] = 'l.leave_type = ?';
                $params[] = $typeFilter;
                $types .= 's';
            }

            if ($dateFrom !== '') {
                $conditions[] = 'l.end_date >= ?';
                $params[] = $dateFrom;
                $types .= 's';
            }

            if ($dateTo !== '') {
                $conditions[] = 'l.start_date <= ?';
                $params[] = $dateTo;
                $types .= 's';
            }

            if ($search !== '') {
                $conditions[] = '(CONCAT(u.first_name, " ", u.last_name) LIKE ? OR u.username LIKE ? OR l.reason LIKE ?)';
                $term = '%' . $search . '%';
                $params[] = $term;
                $params[] = $term;
                $params[] = $term;
                $types .= 'sss';
            }

            $whereSql = implode(' AND ', $conditions);

            $sql = "SELECT 
                        l.id,
                        l.acc_no,
                        l.user_id,
                        l.leave_type,
                        l.start_date,
                        l.end_date,
                        (DATEDIFF(l.end_date, l.start_date) + 1) AS duration_days,
                        l.reason,
                        l.status,
                        l.manager_id,
                        l.manager_remarks,
                        l.created_at,
                        l.updated_at,
                        u.first_name,
                        u.last_name,
                        u.username,
                        u.email,
                        u.department_id,
                        COALESCE(d.dept_name, 'No Department') AS dept_name,
                        m.first_name AS manager_first_name,
                        m.last_name AS manager_last_name
                    FROM leave_requests l
                    JOIN users u ON l.user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci AND u.acc_no = l.acc_no
                    LEFT JOIN departments d ON u.department_id = d.id AND d.branch_id = l.acc_no
                    LEFT JOIN users m ON l.manager_id COLLATE utf8mb4_general_ci = m.user_id COLLATE utf8mb4_general_ci AND m.acc_no = l.acc_no
                    WHERE {$whereSql}
                    ORDER BY l.created_at DESC";

            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $res['success'] = true;
            $res['data'] = $rows;
            break;
        }

        case 'stats': {
            $viewAll = (($_GET['view_all'] ?? '0') === '1');

            if ($viewAll && $isAdmin) {
                $stmt = $conn->prepare("SELECT 
                            COUNT(*) AS total_count,
                            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
                            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_count,
                            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count,
                            COALESCE(SUM(CASE WHEN status = 'approved' THEN (DATEDIFF(end_date, start_date) + 1) ELSE 0 END), 0) AS total_approved_days
                        FROM leave_requests
                        WHERE acc_no = ?");
                $stmt->bind_param('i', $accNo);
            } else {
                $stmt = $conn->prepare("SELECT 
                            COUNT(*) AS total_count,
                            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
                            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_count,
                            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count,
                            COALESCE(SUM(CASE WHEN status = 'approved' THEN (DATEDIFF(end_date, start_date) + 1) ELSE 0 END), 0) AS total_approved_days
                        FROM leave_requests
                        WHERE acc_no = ? AND user_id = ?");
                $stmt->bind_param('is', $accNo, $userId);
            }

            $stmt->execute();
            $stats = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $res['success'] = true;
            $res['data'] = [
                'total'               => (int)($stats['total_count'] ?? 0),
                'pending'             => (int)($stats['pending_count'] ?? 0),
                'approved'            => (int)($stats['approved_count'] ?? 0),
                'rejected'            => (int)($stats['rejected_count'] ?? 0),
                'total_approved_days' => (int)($stats['total_approved_days'] ?? 0),
            ];
            break;
        }

        case 'update_status': {
            if (!$isAdmin) {
                throw new Exception('Unauthorized to review or update leave status.');
            }

            $requestId = (int)($_POST['request_id'] ?? 0);
            $newStatus = strtolower(trim((string)($_POST['new_status'] ?? '')));
            $remarks   = trim((string)($_POST['manager_remarks'] ?? ''));

            if (!in_array($newStatus, ['approved', 'rejected'], true)) {
                throw new Exception('Invalid status. Must be approved or rejected.');
            }
            if ($requestId <= 0) {
                throw new Exception('Invalid leave request ID.');
            }

            // Verify company multi-tenant isolation
            $stmt = $conn->prepare("SELECT id FROM leave_requests WHERE id = ? AND acc_no = ?");
            $stmt->bind_param('ii', $requestId, $accNo);
            $stmt->execute();
            if ($stmt->get_result()->num_rows === 0) {
                $stmt->close();
                throw new Exception('Leave request not found or unauthorized.');
            }
            $stmt->close();

            $stmt = $conn->prepare("UPDATE leave_requests SET status = ?, manager_id = ?, manager_remarks = ? WHERE id = ? AND acc_no = ?");
            $stmt->bind_param('sssii', $newStatus, $userId, $remarks, $requestId, $accNo);
            $stmt->execute();
            $stmt->close();

            $res['success'] = true;
            $res['data'] = 'Leave request has been ' . $newStatus . ' successfully.';
            break;
        }

        case 'export_csv': {
            if (!$isAdmin) {
                throw new Exception('Unauthorized to export leave reports.');
            }

            $statusFilter = trim((string)($_GET['status'] ?? ''));
            $deptFilter   = trim((string)($_GET['department_id'] ?? ''));
            $typeFilter   = trim((string)($_GET['leave_type'] ?? ''));
            $dateFrom     = trim((string)($_GET['date_from'] ?? ''));
            $dateTo       = trim((string)($_GET['date_to'] ?? ''));
            $search       = trim((string)($_GET['search'] ?? ''));

            $conditions = ['l.acc_no = ?'];
            $params = [$accNo];
            $types = 'i';

            if ($statusFilter !== '' && $statusFilter !== 'all') {
                $conditions[] = 'l.status = ?';
                $params[] = $statusFilter;
                $types .= 's';
            }
            if ($deptFilter !== '' && $deptFilter !== 'all') {
                $conditions[] = 'u.department_id = ?';
                $params[] = (int)$deptFilter;
                $types .= 'i';
            }
            if ($typeFilter !== '' && $typeFilter !== 'all') {
                $conditions[] = 'l.leave_type = ?';
                $params[] = $typeFilter;
                $types .= 's';
            }
            if ($dateFrom !== '') {
                $conditions[] = 'l.end_date >= ?';
                $params[] = $dateFrom;
                $types .= 's';
            }
            if ($dateTo !== '') {
                $conditions[] = 'l.start_date <= ?';
                $params[] = $dateTo;
                $types .= 's';
            }
            if ($search !== '') {
                $conditions[] = '(CONCAT(u.first_name, " ", u.last_name) LIKE ? OR u.username LIKE ? OR l.reason LIKE ?)';
                $term = '%' . $search . '%';
                $params[] = $term;
                $params[] = $term;
                $params[] = $term;
                $types .= 'sss';
            }

            $whereSql = implode(' AND ', $conditions);
            $sql = "SELECT 
                        l.id,
                        CONCAT(u.first_name, ' ', u.last_name) AS employee_name,
                        u.username,
                        u.email,
                        COALESCE(d.dept_name, 'No Department') AS dept_name,
                        l.leave_type,
                        l.start_date,
                        l.end_date,
                        (DATEDIFF(l.end_date, l.start_date) + 1) AS duration_days,
                        l.reason,
                        l.status,
                        CONCAT(COALESCE(m.first_name, ''), ' ', COALESCE(m.last_name, '')) AS manager_name,
                        COALESCE(l.manager_remarks, '') AS manager_remarks,
                        l.created_at
                    FROM leave_requests l
                    JOIN users u ON l.user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci AND u.acc_no = l.acc_no
                    LEFT JOIN departments d ON u.department_id = d.id AND d.branch_id = l.acc_no
                    LEFT JOIN users m ON l.manager_id COLLATE utf8mb4_general_ci = m.user_id COLLATE utf8mb4_general_ci AND m.acc_no = l.acc_no
                    WHERE {$whereSql}
                    ORDER BY l.created_at DESC";

            $stmt = $conn->prepare($sql);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="Leave_Report_' . date('Ymd_His') . '.csv"');
            
            // UTF-8 BOM for Excel
            echo "\xEF\xBB\xBF";
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'ID',
                'Employee Name',
                'Username',
                'Email',
                'Department',
                'Leave Type',
                'Start Date',
                'End Date',
                'Days',
                'Status',
                'Reason',
                'Reviewed By',
                'Manager Remarks',
                'Requested At'
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['id'],
                    $r['employee_name'],
                    $r['username'],
                    $r['email'],
                    $r['dept_name'],
                    $r['leave_type'],
                    $r['start_date'],
                    $r['end_date'],
                    $r['duration_days'],
                    ucfirst((string)$r['status']),
                    $r['reason'],
                    trim((string)$r['manager_name']),
                    $r['manager_remarks'],
                    $r['created_at'],
                ]);
            }
            fclose($out);
            exit;
        }

        default:
            throw new Exception('Unknown action: ' . htmlspecialchars($action));
    }
} catch (Throwable $e) {
    try {
        if (isset($conn) && $conn instanceof mysqli) {
            @$conn->rollback();
        }
    } catch (\Throwable $ignored) {}
    $res['error'] = $e->getMessage();
}

echo json_encode($res);
