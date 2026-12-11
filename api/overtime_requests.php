<?php
// api/overtime_requests.php
// Employee Overtime Request API (create, list, stats, cancel)

declare(strict_types=1);

$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../modules/db_connect.php';

$res = ['success' => false, 'data' => null, 'error' => null];

function ot_ensure_schema(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS `overtime_requests` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `acc_no` INT NOT NULL DEFAULT 1,
        `user_id` VARCHAR(20) NOT NULL,
        `overtime_date` DATE NOT NULL,
        `start_time` TIME NOT NULL,
        `end_time` TIME NOT NULL,
        `total_hours` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        `reason` TEXT NOT NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
        `manager_id` VARCHAR(20) NULL DEFAULT NULL,
        `manager_remarks` VARCHAR(500) NULL DEFAULT NULL,
        `reviewed_at` DATETIME NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NULL DEFAULT NULL,
        KEY `idx_ot_acc_status` (`acc_no`, `status`),
        KEY `idx_ot_acc_user_date` (`acc_no`, `user_id`, `overtime_date`)
    ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    // Upgrade legacy overtime_requests tables safely
    $cols = [];
    $res = $conn->query("SHOW COLUMNS FROM `overtime_requests`");
    while ($res && ($r = $res->fetch_assoc())) {
        $cols[strtolower((string)$r['Field'])] = $r;
    }

    if (isset($cols['user_id']) && stripos((string)$cols['user_id']['Type'], 'varchar') === false) {
        @$conn->query("ALTER TABLE `overtime_requests` MODIFY COLUMN `user_id` VARCHAR(20) NOT NULL");
    }
    if (isset($cols['status']) && stripos((string)$cols['status']['Type'], 'varchar') === false) {
        @$conn->query("ALTER TABLE `overtime_requests` MODIFY COLUMN `status` VARCHAR(20) NOT NULL DEFAULT 'pending'");
    }
    if (isset($cols['date']) && strtoupper((string)$cols['date']['Null']) === 'NO') {
        @$conn->query("ALTER TABLE `overtime_requests` MODIFY COLUMN `date` DATE NULL DEFAULT NULL");
    }

    $needed = [
        'acc_no'          => 'INT NOT NULL DEFAULT 1',
        'overtime_date'   => 'DATE NULL DEFAULT NULL',
        'start_time'      => 'TIME NULL DEFAULT NULL',
        'end_time'        => 'TIME NULL DEFAULT NULL',
        'total_hours'     => 'DECIMAL(5,2) NOT NULL DEFAULT 0.00',
        'reason'          => 'TEXT NULL',
        'manager_id'      => 'VARCHAR(20) NULL DEFAULT NULL',
        'manager_remarks' => 'VARCHAR(500) NULL DEFAULT NULL',
        'reviewed_at'     => 'DATETIME NULL DEFAULT NULL',
        'updated_at'      => 'DATETIME NULL DEFAULT NULL',
    ];
    foreach ($needed as $col => $def) {
        if (!isset($cols[$col])) {
            @$conn->query("ALTER TABLE `overtime_requests` ADD COLUMN `{$col}` {$def}");
        }
    }
}

function ot_compute_hours(string $startTime, string $endTime): float
{
    $sParts = explode(':', $startTime);
    $eParts = explode(':', $endTime);
    $sMin = ((int)($sParts[0] ?? 0)) * 60 + ((int)($sParts[1] ?? 0));
    $eMin = ((int)($eParts[0] ?? 0)) * 60 + ((int)($eParts[1] ?? 0));
    if ($eMin <= $sMin) {
        // Support overnight overtime crossing midnight
        $eMin += 24 * 60;
    }
    $diffMin = $eMin - $sMin;
    return round($diffMin / 60, 2);
}

try {
    if (empty($_SESSION['user_id_crm']) || empty($_SESSION['acc_no'])) {
        throw new Exception('Unauthorized access. Please log in.');
    }

    $action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? '')));
    if ($action === '') {
        throw new Exception('Action required.');
    }

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');
    @$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");

    ot_ensure_schema($conn);

    $userId  = (string)$_SESSION['user_id_crm'];
    $accNo   = (int)$_SESSION['acc_no'];
    $role    = strtolower(trim((string)($_SESSION['role'] ?? 'employee')));
    $isAdmin = in_array($role, ['admin', 'superadmin'], true);

    switch ($action) {
        case 'create': {
            $otDate    = trim((string)($_POST['overtime_date'] ?? ''));
            $startTime = trim((string)($_POST['start_time'] ?? ''));
            $endTime   = trim((string)($_POST['end_time'] ?? ''));
            $reason    = trim((string)($_POST['reason'] ?? ''));

            if ($otDate === '' || $startTime === '' || $endTime === '' || $reason === '') {
                throw new Exception('All fields (Overtime Date, Start Time, End Time, and Reason) are required.');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $otDate) || strtotime($otDate) === false) {
                throw new Exception('Invalid overtime date format.');
            }
            if (!preg_match('/^\d{2}:\d{2}(?::\d{2})?$/', $startTime) || !preg_match('/^\d{2}:\d{2}(?::\d{2})?$/', $endTime)) {
                throw new Exception('Invalid start or end time format.');
            }

            if (strlen($startTime) === 5) $startTime .= ':00';
            if (strlen($endTime) === 5)   $endTime   .= ':00';

            $totalHours = ot_compute_hours($startTime, $endTime);
            if ($totalHours <= 0 || $totalHours > 16) {
                throw new Exception('Overtime duration must be greater than 0 and at most 16 hours.');
            }
            if (mb_strlen($reason) > 1000) {
                $reason = mb_substr($reason, 0, 1000);
            }

            $stmt = $conn->prepare("INSERT INTO overtime_requests
                (acc_no, user_id, overtime_date, start_time, end_time, total_hours, reason, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param('issssds', $accNo, $userId, $otDate, $startTime, $endTime, $totalHours, $reason);
            $stmt->execute();
            $newId = (int)$stmt->insert_id;
            $stmt->close();

            $res['success'] = true;
            $res['data'] = [
                'id'          => $newId,
                'total_hours' => $totalHours,
                'message'     => 'Overtime request submitted successfully.',
            ];
            break;
        }

        case 'departments': {
            if (!$isAdmin) {
                throw new Exception('Unauthorized.');
            }
            $stmt = $conn->prepare("SELECT id, dept_name FROM departments WHERE branch_id = ? AND is_active = 1 AND deleted_at IS NULL ORDER BY dept_name ASC");
            $stmt->bind_param('i', $accNo);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $res['success'] = true;
            $res['data'] = $rows;
            break;
        }

        case 'list': {
            $viewAll      = (($_GET['view_all'] ?? '0') === '1');
            $statusFilter = strtolower(trim((string)($_GET['status'] ?? '')));
            $deptFilter   = trim((string)($_GET['department_id'] ?? ''));
            $dateFrom     = trim((string)($_GET['date_from'] ?? ''));
            $dateTo       = trim((string)($_GET['date_to'] ?? ''));
            $search       = trim((string)($_GET['search'] ?? ''));

            $conditions = ['o.acc_no = ?'];
            $params     = [$accNo];
            $types      = 'i';

            if (!($viewAll && $isAdmin)) {
                $conditions[] = 'o.user_id COLLATE utf8mb4_general_ci = ?';
                $params[]     = $userId;
                $types       .= 's';
            }

            if ($statusFilter !== '' && $statusFilter !== 'all') {
                $conditions[] = 'o.status = ?';
                $params[]     = $statusFilter;
                $types       .= 's';
            }
            if ($deptFilter !== '' && $deptFilter !== 'all' && $viewAll && $isAdmin) {
                $conditions[] = 'u.department_id = ?';
                $params[]     = (int)$deptFilter;
                $types       .= 'i';
            }
            if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                $conditions[] = 'o.overtime_date >= ?';
                $params[]     = $dateFrom;
                $types       .= 's';
            }
            if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $conditions[] = 'o.overtime_date <= ?';
                $params[]     = $dateTo;
                $types       .= 's';
            }
            if ($search !== '') {
                $conditions[] = '(CONCAT(COALESCE(u.first_name, ""), " ", COALESCE(u.last_name, "")) LIKE ? OR COALESCE(u.username, "") LIKE ? OR COALESCE(d.dept_name, "") LIKE ? OR o.reason LIKE ? OR COALESCE(o.manager_remarks, "") LIKE ?)';
                $term = '%' . $search . '%';
                array_push($params, $term, $term, $term, $term, $term);
                $types .= 'sssss';
            }

            $whereSql = implode(' AND ', $conditions);
            $sql = "SELECT
                        o.id,
                        o.acc_no,
                        o.user_id,
                        o.overtime_date,
                        o.start_time,
                        o.end_time,
                        o.total_hours,
                        o.reason,
                        o.status,
                        o.manager_id,
                        o.manager_remarks,
                        o.reviewed_at,
                        o.created_at,
                        o.updated_at,
                        u.first_name,
                        u.last_name,
                        u.username,
                        u.email,
                        u.department_id,
                        COALESCE(d.dept_name, 'No Department') AS dept_name,
                        m.first_name AS manager_first_name,
                        m.last_name AS manager_last_name
                    FROM overtime_requests o
                    JOIN users u
                        ON o.user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci
                       AND u.acc_no = o.acc_no
                    LEFT JOIN departments d
                        ON u.department_id = d.id AND d.branch_id = o.acc_no
                    LEFT JOIN users m
                        ON o.manager_id COLLATE utf8mb4_general_ci = m.user_id COLLATE utf8mb4_general_ci
                       AND m.acc_no = o.acc_no
                    WHERE {$whereSql}
                    ORDER BY
                        FIELD(o.status, 'pending', 'approved', 'rejected', 'cancelled'),
                        o.overtime_date DESC,
                        o.created_at DESC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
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
                            COALESCE(SUM(CASE WHEN status = 'approved' THEN total_hours ELSE 0 END), 0) AS total_approved_hours
                        FROM overtime_requests
                        WHERE acc_no = ?");
                $stmt->bind_param('i', $accNo);
            } else {
                $stmt = $conn->prepare("SELECT
                            COUNT(*) AS total_count,
                            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
                            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_count,
                            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count,
                            COALESCE(SUM(CASE WHEN status = 'approved' THEN total_hours ELSE 0 END), 0) AS total_approved_hours
                        FROM overtime_requests
                        WHERE acc_no = ? AND user_id COLLATE utf8mb4_general_ci = ?");
                $stmt->bind_param('is', $accNo, $userId);
            }
            $stmt->execute();
            $stats = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $res['success'] = true;
            $res['data'] = [
                'total'                => (int)($stats['total_count'] ?? 0),
                'pending'              => (int)($stats['pending_count'] ?? 0),
                'approved'             => (int)($stats['approved_count'] ?? 0),
                'rejected'             => (int)($stats['rejected_count'] ?? 0),
                'total_approved_hours' => round((float)($stats['total_approved_hours'] ?? 0), 2),
            ];
            break;
        }

        case 'update_status': {
            if (!$isAdmin) {
                throw new Exception('Unauthorized to review or update overtime requests.');
            }

            $requestId = (int)($_POST['request_id'] ?? 0);
            $newStatus = strtolower(trim((string)($_POST['new_status'] ?? '')));
            $remarks   = trim((string)($_POST['manager_remarks'] ?? ''));

            if (!in_array($newStatus, ['approved', 'rejected'], true)) {
                throw new Exception('Invalid status. Must be approved or rejected.');
            }
            if ($requestId <= 0) {
                throw new Exception('Invalid overtime request ID.');
            }
            if (mb_strlen($remarks) > 500) {
                $remarks = mb_substr($remarks, 0, 500);
            }

            $chk = $conn->prepare("SELECT id, status FROM overtime_requests WHERE id = ? AND acc_no = ? LIMIT 1");
            $chk->bind_param('ii', $requestId, $accNo);
            $chk->execute();
            $existing = $chk->get_result()->fetch_assoc();
            $chk->close();

            if (!$existing) {
                throw new Exception('Overtime request not found or unauthorized.');
            }

            $upd = $conn->prepare("UPDATE overtime_requests
                SET status = ?, manager_id = ?, manager_remarks = ?, reviewed_at = NOW(), updated_at = NOW()
                WHERE id = ? AND acc_no = ?");
            $upd->bind_param('sssii', $newStatus, $userId, $remarks, $requestId, $accNo);
            $upd->execute();
            $upd->close();

            $res['success'] = true;
            $res['data'] = 'Overtime request has been ' . $newStatus . ' successfully.';
            break;
        }

        case 'export_csv': {
            if (!$isAdmin) {
                throw new Exception('Unauthorized to export overtime reports.');
            }

            $statusFilter = strtolower(trim((string)($_GET['status'] ?? '')));
            $deptFilter   = trim((string)($_GET['department_id'] ?? ''));
            $dateFrom     = trim((string)($_GET['date_from'] ?? ''));
            $dateTo       = trim((string)($_GET['date_to'] ?? ''));
            $search       = trim((string)($_GET['search'] ?? ''));

            $conditions = ['o.acc_no = ?'];
            $params     = [$accNo];
            $types      = 'i';

            if ($statusFilter !== '' && $statusFilter !== 'all') {
                $conditions[] = 'o.status = ?';
                $params[]     = $statusFilter;
                $types       .= 's';
            }
            if ($deptFilter !== '' && $deptFilter !== 'all') {
                $conditions[] = 'u.department_id = ?';
                $params[]     = (int)$deptFilter;
                $types       .= 'i';
            }
            if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                $conditions[] = 'o.overtime_date >= ?';
                $params[]     = $dateFrom;
                $types       .= 's';
            }
            if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $conditions[] = 'o.overtime_date <= ?';
                $params[]     = $dateTo;
                $types       .= 's';
            }
            if ($search !== '') {
                $conditions[] = '(CONCAT(COALESCE(u.first_name, ""), " ", COALESCE(u.last_name, "")) LIKE ? OR COALESCE(u.username, "") LIKE ? OR o.reason LIKE ?)';
                $term = '%' . $search . '%';
                array_push($params, $term, $term, $term);
                $types .= 'sss';
            }

            $whereSql = implode(' AND ', $conditions);
            $sql = "SELECT
                        o.id,
                        CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) AS employee_name,
                        u.username,
                        COALESCE(d.dept_name, 'No Department') AS dept_name,
                        o.overtime_date,
                        o.start_time,
                        o.end_time,
                        o.total_hours,
                        o.status,
                        o.reason,
                        CONCAT(COALESCE(m.first_name, ''), ' ', COALESCE(m.last_name, '')) AS manager_name,
                        COALESCE(o.manager_remarks, '') AS manager_remarks,
                        o.created_at
                    FROM overtime_requests o
                    JOIN users u
                        ON o.user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci
                       AND u.acc_no = o.acc_no
                    LEFT JOIN departments d
                        ON u.department_id = d.id AND d.branch_id = o.acc_no
                    LEFT JOIN users m
                        ON o.manager_id COLLATE utf8mb4_general_ci = m.user_id COLLATE utf8mb4_general_ci
                       AND m.acc_no = o.acc_no
                    WHERE {$whereSql}
                    ORDER BY o.overtime_date DESC, o.created_at DESC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="Overtime_Requests_' . date('Ymd_His') . '.csv"');
            echo "\xEF\xBB\xBF";
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'ID', 'Employee Name', 'Username', 'Department',
                'Overtime Date', 'Start Time', 'End Time', 'Hours',
                'Status', 'Reason', 'Reviewed By', 'Manager Remarks', 'Requested At'
            ]);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['id'],
                    trim((string)$r['employee_name']),
                    $r['username'],
                    $r['dept_name'],
                    $r['overtime_date'],
                    $r['start_time'],
                    $r['end_time'],
                    $r['total_hours'],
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

        case 'cancel': {
            $requestId = (int)($_POST['request_id'] ?? 0);
            if ($requestId <= 0) {
                throw new Exception('Invalid overtime request ID.');
            }

            $stmt = $conn->prepare("UPDATE overtime_requests
                SET status = 'cancelled', updated_at = NOW()
                WHERE id = ? AND acc_no = ? AND user_id COLLATE utf8mb4_general_ci = ? AND status = 'pending'");
            $stmt->bind_param('iis', $requestId, $accNo, $userId);
            $stmt->execute();
            $affected = $stmt->affected_rows;
            $stmt->close();

            if ($affected <= 0) {
                throw new Exception('Only your own pending overtime requests can be cancelled.');
            }

            $res['success'] = true;
            $res['data'] = 'Overtime request cancelled.';
            break;
        }

        default:
            throw new Exception('Unknown action: ' . htmlspecialchars($action));
    }
} catch (Throwable $e) {
    $res['error'] = $e->getMessage();
}

echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
