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

$response = ['success' => false, 'data' => null, 'error' => null];

try {
    $branchId = (int)($_SESSION['acc_no'] ?? 0);
    if ($branchId <= 0) {
        throw new Exception('Branch missing or unauthorized.');
    }
    $userId = (string)($_SESSION['user_id_crm'] ?? ($_SESSION['id'] ?? '0'));
    $role = (string)($_SESSION['role'] ?? 'employee');

    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    if (!$action) {
        throw new Exception('Action required.');
    }

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');

    switch ($action) {
        /* ---------------- LIST ---------------- */
        case 'list': {
            $q        = trim((string)($_GET['q'] ?? ''));
            $page     = max(1, (int)($_GET['page'] ?? 1));
            $limit    = min(100, max(1, (int)($_GET['limit'] ?? 10)));
            $sortBy   = $_GET['sort_by'] ?? 'id';
            $sortDir  = strtolower($_GET['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

            $allowedSort = ['id', 'dept_name', 'employee_count'];
            if (!in_array($sortBy, $allowedSort, true)) {
                $sortBy = 'id';
            }

            $offset = ($page - 1) * $limit;

            $where = "WHERE d.branch_id = ? AND d.deleted_at IS NULL";
            $params = [$branchId];
            $types  = 'i';

            if ($q !== '') {
                $where .= " AND (d.dept_name LIKE CONCAT('%', ?, '%') OR d.dept_code LIKE CONCAT('%', ?, '%'))";
                $params[] = $q;
                $params[] = $q;
                $types   .= 'ss';
            }

            // Count
            $sqlCount = "SELECT COUNT(*) AS c FROM departments d $where";
            $stmt = $conn->prepare($sqlCount);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $res  = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $total = (int)($res['c'] ?? 0);
            $pages = (int)ceil($total / $limit);

            // Data query with employee_count and department_rules
            $sortColumn = $sortBy === 'employee_count' ? 'employee_count' : "d.{$sortBy}";
            $sql = "SELECT 
                        d.id, 
                        d.dept_code, 
                        d.dept_name, 
                        d.created_at, 
                        d.updated_at,
                        (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.acc_no = d.branch_id AND u.status = 1) AS employee_count,
                        COALESCE(r.is_open_schedule, 0) AS is_open_schedule,
                        COALESCE(r.overtime_allowed, 0) AS overtime_allowed,
                        r.overtime_start_time,
                        r.overtime_end_time,
                        COALESCE(r.max_overtime_hours, 0.00) AS max_overtime_hours
                    FROM departments d
                    LEFT JOIN department_rules r ON r.department_id = d.id
                    $where
                    ORDER BY $sortColumn $sortDir
                    LIMIT ? OFFSET ?";

            $stmt = $conn->prepare($sql);
            $types2 = $types . 'ii';
            $params2 = array_merge($params, [$limit, $offset]);
            $stmt->bind_param($types2, ...$params2);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $response['success'] = true;
            $response['data'] = [
                'items' => $rows,
                'page'  => $page,
                'pages' => $pages,
                'total' => $total
            ];
            break;
        }

        /* ---------------- STATS ---------------- */
        case 'stats': {
            $stmt = $conn->prepare("SELECT 
                        COUNT(DISTINCT d.id) AS total_departments,
                        COALESCE(SUM(CASE WHEN r.is_open_schedule = 1 THEN 1 ELSE 0 END), 0) AS open_schedule_count,
                        COALESCE(SUM(CASE WHEN r.overtime_allowed = 1 THEN 1 ELSE 0 END), 0) AS overtime_allowed_count,
                        (SELECT COUNT(*) FROM users u WHERE u.acc_no = ? AND u.status = 1 AND u.department_id IS NOT NULL AND u.department_id > 0) AS total_assigned_employees
                    FROM departments d
                    LEFT JOIN department_rules r ON r.department_id = d.id
                    WHERE d.branch_id = ? AND d.deleted_at IS NULL");
            $stmt->bind_param('ii', $branchId, $branchId);
            $stmt->execute();
            $stats = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $response['success'] = true;
            $response['data'] = [
                'total_departments'        => (int)($stats['total_departments'] ?? 0),
                'open_schedule_count'      => (int)($stats['open_schedule_count'] ?? 0),
                'overtime_allowed_count'   => (int)($stats['overtime_allowed_count'] ?? 0),
                'total_assigned_employees' => (int)($stats['total_assigned_employees'] ?? 0),
            ];
            break;
        }

        /* ---------------- GET ---------------- */
        case 'get': {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Invalid department ID.');
            }

            $stmt = $conn->prepare("SELECT 
                        d.id, 
                        d.dept_code, 
                        d.dept_name, 
                        d.created_at, 
                        d.updated_at,
                        (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.acc_no = d.branch_id AND u.status = 1) AS employee_count,
                        COALESCE(r.is_open_schedule, 0) AS is_open_schedule,
                        COALESCE(r.overtime_allowed, 0) AS overtime_allowed,
                        r.overtime_start_time,
                        r.overtime_end_time,
                        COALESCE(r.max_overtime_hours, 0.00) AS max_overtime_hours
                    FROM departments d
                    LEFT JOIN department_rules r ON r.department_id = d.id
                    WHERE d.id = ? AND d.branch_id = ? AND d.deleted_at IS NULL");
            $stmt->bind_param('ii', $id, $branchId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row) {
                throw new Exception('Department not found or unauthorized.');
            }

            $response['success'] = true;
            $response['data'] = $row;
            break;
        }

        /* ---------------- SAVE (INSERT/UPDATE + RULES) ---------------- */
        case 'save': {
            if (!in_array($role, ['admin', 'superadmin'], true)) {
                throw new Exception('Unauthorized to modify departments.');
            }

            $input = $_POST;
            if (empty($input) && ($raw = file_get_contents('php://input'))) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) $input = $decoded;
            }

            $id        = isset($input['id']) ? (int)$input['id'] : 0;
            $dept_name = trim((string)($input['dept_name'] ?? ''));
            $dept_code = trim((string)($input['dept_code'] ?? ''));

            if ($dept_name === '') {
                throw new Exception('Department name is required.');
            }

            // Rules input
            $isOpenSchedule    = isset($input['is_open_schedule']) && ($input['is_open_schedule'] === '1' || $input['is_open_schedule'] === true || $input['is_open_schedule'] === 1) ? 1 : 0;
            $overtimeAllowed   = isset($input['overtime_allowed']) && ($input['overtime_allowed'] === '1' || $input['overtime_allowed'] === true || $input['overtime_allowed'] === 1) ? 1 : 0;
            $overtimeStartTime = !empty($input['overtime_start_time']) ? trim((string)$input['overtime_start_time']) : null;
            $overtimeEndTime   = !empty($input['overtime_end_time']) ? trim((string)$input['overtime_end_time']) : null;
            $maxOvertimeHours  = (float)($input['max_overtime_hours'] ?? 0.00);

            // Duplicate check per branch
            if ($id > 0) {
                $sqlDup = "SELECT id FROM departments WHERE branch_id = ? AND deleted_at IS NULL AND dept_name = ? AND id <> ?";
                $stmt = $conn->prepare($sqlDup);
                $stmt->bind_param('isi', $branchId, $dept_name, $id);
            } else {
                $sqlDup = "SELECT id FROM departments WHERE branch_id = ? AND deleted_at IS NULL AND dept_name = ?";
                $stmt = $conn->prepare($sqlDup);
                $stmt->bind_param('is', $branchId, $dept_name);
            }
            $stmt->execute();
            $dup = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($dup) {
                throw new Exception("A department named '{$dept_name}' already exists in this company.");
            }

            $targetDeptId = $id;

            if ($id > 0) {
                // Update
                $sql = "UPDATE departments
                        SET dept_name = ?, dept_code = ?, updated_at = NOW(), updated_by = ?
                        WHERE id = ? AND branch_id = ? AND deleted_at IS NULL";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param('sssii', $dept_name, $dept_code, $userId, $id, $branchId);
                $stmt->execute();
                $stmt->close();
            } else {
                // Insert
                $sql = "INSERT INTO departments (branch_id, dept_code, dept_name, created_at, created_by)
                        VALUES (?, ?, ?, NOW(), ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param('isss', $branchId, $dept_code, $dept_name, $userId);
                $stmt->execute();
                $targetDeptId = (int)$stmt->insert_id;
                $stmt->close();
            }

            // Save rules in department_rules
            if ($targetDeptId > 0) {
                $ruleStmt = $conn->prepare("
                    INSERT INTO department_rules 
                    (department_id, is_open_schedule, overtime_allowed, overtime_start_time, overtime_end_time, max_overtime_hours) 
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                    is_open_schedule = VALUES(is_open_schedule),
                    overtime_allowed = VALUES(overtime_allowed),
                    overtime_start_time = VALUES(overtime_start_time),
                    overtime_end_time = VALUES(overtime_end_time),
                    max_overtime_hours = VALUES(max_overtime_hours)
                ");
                $ruleStmt->bind_param("iiissd", $targetDeptId, $isOpenSchedule, $overtimeAllowed, $overtimeStartTime, $overtimeEndTime, $maxOvertimeHours);
                $ruleStmt->execute();
                $ruleStmt->close();
            }

            $response['success'] = true;
            $response['data'] = [
                'id' => $targetDeptId, 
                'mode' => ($id > 0 ? 'update' : 'insert'),
                'message' => 'Department and schedule rules saved successfully.'
            ];
            break;
        }

        /* ---------------- DELETE (SOFT) ---------------- */
        case 'delete': {
            if (!in_array($role, ['admin', 'superadmin'], true)) {
                throw new Exception('Unauthorized to delete departments.');
            }

            $id = (int)($_POST['id'] ?? ($_GET['id'] ?? 0));
            if ($id <= 0) {
                throw new Exception('Invalid department ID.');
            }

            // Check if employees are currently assigned
            $checkStmt = $conn->prepare("SELECT COUNT(*) AS c FROM users WHERE department_id = ? AND acc_no = ? AND status = 1");
            $checkStmt->bind_param('ii', $id, $branchId);
            $checkStmt->execute();
            $empCount = (int)($checkStmt->get_result()->fetch_assoc()['c'] ?? 0);
            $checkStmt->close();

            if ($empCount > 0) {
                throw new Exception("Cannot delete this department because {$empCount} active employee(s) are currently assigned to it. Please reassign the employees first.");
            }

            $stmt = $conn->prepare("UPDATE departments
                                    SET deleted_at = NOW(), deleted_by = ?
                                    WHERE id = ? AND branch_id = ? AND deleted_at IS NULL");
            $stmt->bind_param('sii', $userId, $id, $branchId);
            $stmt->execute();
            $stmt->close();

            $response['success'] = true;
            $response['data'] = 'Department removed successfully.';
            break;
        }

        default:
            throw new Exception('Unknown action: ' . htmlspecialchars($action));
    }
} catch (Throwable $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
