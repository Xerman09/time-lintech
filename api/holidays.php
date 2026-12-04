<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
session_start();

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/function.php';

function hol_json_out(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function hol_read_input(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $dec = json_decode($raw, true);
        if (is_array($dec)) {
            return array_merge($_POST, $dec);
        }
    }
    return $_POST;
}

function hol_ensure_schema(mysqli $conn): void
{
    try {
        @$conn->query("
            CREATE TABLE IF NOT EXISTS `holidays` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `branch_id` INT NULL DEFAULT NULL,
                `holiday_date` DATE NOT NULL,
                `holiday_name` VARCHAR(255) NOT NULL,
                `type` VARCHAR(50) NOT NULL DEFAULT 'Regular',
                `is_paid` TINYINT(1) NOT NULL DEFAULT 1,
                `department_id` INT NULL,
                `description` VARCHAR(500) NULL DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL
            )
        ");
        @$conn->query("ALTER TABLE `holidays` MODIFY `type` VARCHAR(50) NOT NULL DEFAULT 'Regular'");
    } catch (\Throwable $ignored) {
    }

    $cols = [
        'branch_id'   => 'INT NULL DEFAULT NULL',
        'is_paid'     => 'TINYINT(1) NOT NULL DEFAULT 1',
        'description' => 'VARCHAR(500) NULL DEFAULT NULL',
        'updated_at'  => 'DATETIME NULL DEFAULT NULL',
    ];
    foreach ($cols as $col => $def) {
        try {
            $chk = $conn->query("SHOW COLUMNS FROM `holidays` LIKE '{$col}'");
            if ($chk && $chk->num_rows === 0) {
                $conn->query("ALTER TABLE `holidays` ADD COLUMN `{$col}` {$def}");
            }
        } catch (\Throwable $ignored) {
        }
    }
}

try {
    $branchId = (int)($_SESSION['acc_no'] ?? $_SESSION['account'] ?? 0);
    $actorId  = (string)($_SESSION['user_id_crm'] ?? ($_SESSION['id'] ?? ''));
    $role     = strtolower(trim((string)($_SESSION['role'] ?? 'employee')));

    if ($branchId <= 0 || $actorId === '') {
        hol_json_out(['success' => false, 'data' => null, 'error' => 'Not authenticated. Please sign in again.'], 401);
    }
    if (!in_array($role, ['admin', 'superadmin'], true)) {
        hol_json_out(['success' => false, 'data' => null, 'error' => 'Forbidden. Admin or Superadmin access required.'], 403);
    }

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');
    hol_ensure_schema($conn);

    $input  = hol_read_input();
    $action = trim((string)($_GET['action'] ?? $input['action'] ?? 'list'));

    $allowedTypes = ['Regular', 'Special Non-Working', 'Special Working', 'Company', 'Working'];

    switch ($action) {
        // ---------- Active branch departments ----------
        case 'departments': {
            $stmt = $conn->prepare("
                SELECT id, dept_name
                FROM departments
                WHERE branch_id = ? AND is_active = 1 AND deleted_at IS NULL
                ORDER BY dept_name ASC
            ");
            $stmt->bind_param('i', $branchId);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            hol_json_out([
                'success' => true,
                'data'    => $rows,
                'error'   => null,
            ]);
        }

        // ---------- List holidays with filters & KPIs ----------
        case 'list': {
            $year    = trim((string)($_GET['year'] ?? ''));
            $isPaidF = trim((string)($_GET['is_paid'] ?? 'all'));
            $typeF   = trim((string)($_GET['type'] ?? 'all'));
            $q       = trim((string)($_GET['q'] ?? ''));

            $where  = "(h.branch_id IS NULL OR h.branch_id = ?)";
            $params = [$branchId];
            $types  = 'i';

            if ($year !== '' && $year !== 'all' && preg_match('/^\d{4}$/', $year)) {
                $where .= " AND YEAR(h.holiday_date) = ?";
                $params[] = (int)$year;
                $types .= 'i';
            }

            if ($isPaidF === '1' || $isPaidF === '0') {
                $where .= " AND COALESCE(h.is_paid, 1) = ?";
                $params[] = (int)$isPaidF;
                $types .= 'i';
            }

            if ($typeF !== '' && $typeF !== 'all') {
                $where .= " AND h.type = ?";
                $params[] = $typeF;
                $types .= 's';
            }

            if ($q !== '') {
                $where .= " AND (
                    h.holiday_name LIKE CONCAT('%', ?, '%')
                    OR COALESCE(h.description, '') LIKE CONCAT('%', ?, '%')
                    OR h.holiday_date LIKE CONCAT('%', ?, '%')
                    OR COALESCE(d.dept_name, '') LIKE CONCAT('%', ?, '%')
                )";
                $params = array_merge($params, [$q, $q, $q, $q]);
                $types .= 'ssss';
            }

            $sql = "
                SELECT
                    h.id,
                    h.branch_id,
                    h.holiday_date,
                    h.holiday_name,
                    h.type,
                    COALESCE(h.is_paid, 1) AS is_paid,
                    h.department_id,
                    COALESCE(h.description, '') AS description,
                    COALESCE(d.dept_name, '') AS dept_name,
                    h.created_at,
                    h.updated_at
                FROM holidays h
                LEFT JOIN departments d ON d.id = h.department_id
                WHERE {$where}
                ORDER BY h.holiday_date ASC, h.id ASC
            ";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $today = date('Y-m-d');
            $items = [];
            $paidCount = 0;
            $unpaidCount = 0;
            $upcomingCount = 0;

            foreach ($rows as $r) {
                $paid = (int)($r['is_paid'] ?? 1) === 1 ? 1 : 0;
                if ($paid === 1) $paidCount++;
                else $unpaidCount++;
                if ((string)$r['holiday_date'] >= $today) $upcomingCount++;

                $items[] = [
                    'id'            => (int)$r['id'],
                    'branch_id'     => $r['branch_id'] !== null ? (int)$r['branch_id'] : null,
                    'holiday_date'  => (string)$r['holiday_date'],
                    'holiday_name'  => (string)$r['holiday_name'],
                    'type'          => (string)$r['type'],
                    'is_paid'       => $paid,
                    'department_id' => $r['department_id'] !== null ? (int)$r['department_id'] : null,
                    'dept_name'     => (string)($r['dept_name'] ?? ''),
                    'description'   => (string)($r['description'] ?? ''),
                    'created_at'    => $r['created_at'],
                    'updated_at'    => $r['updated_at'],
                ];
            }

            // Collect available years for the dropdown
            $years = [];
            $yStmt = $conn->prepare("
                SELECT DISTINCT YEAR(holiday_date) AS yr
                FROM holidays
                WHERE branch_id IS NULL OR branch_id = ?
                ORDER BY yr DESC
            ");
            $yStmt->bind_param('i', $branchId);
            $yStmt->execute();
            foreach ($yStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $yrRow) {
                if (!empty($yrRow['yr'])) $years[] = (int)$yrRow['yr'];
            }
            $yStmt->close();

            $curYear = (int)date('Y');
            foreach ([$curYear + 1, $curYear, $curYear - 1] as $yOpt) {
                if (!in_array($yOpt, $years, true)) $years[] = $yOpt;
            }
            rsort($years);

            hol_json_out([
                'success' => true,
                'data'    => [
                    'items'   => $items,
                    'years'   => $years,
                    'summary' => [
                        'total'    => count($items),
                        'paid'     => $paidCount,
                        'unpaid'   => $unpaidCount,
                        'upcoming' => $upcomingCount,
                    ],
                ],
                'error'   => null,
            ]);
        }

        // ---------- Get single holiday ----------
        case 'get': {
            $id = (int)($_GET['id'] ?? $input['id'] ?? 0);
            if ($id <= 0) throw new Exception('Holiday ID is required.');

            $stmt = $conn->prepare("
                SELECT id, branch_id, holiday_date, holiday_name, type, COALESCE(is_paid, 1) AS is_paid, department_id, COALESCE(description, '') AS description
                FROM holidays
                WHERE id = ? AND (branch_id IS NULL OR branch_id = ?)
                LIMIT 1
            ");
            $stmt->bind_param('ii', $id, $branchId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row) throw new Exception('Holiday not found.');

            hol_json_out([
                'success' => true,
                'data'    => [
                    'id'            => (int)$row['id'],
                    'holiday_date'  => (string)$row['holiday_date'],
                    'holiday_name'  => (string)$row['holiday_name'],
                    'type'          => (string)$row['type'],
                    'is_paid'       => (int)$row['is_paid'] === 1 ? 1 : 0,
                    'department_id' => $row['department_id'] !== null ? (int)$row['department_id'] : null,
                    'description'   => (string)$row['description'],
                ],
                'error'   => null,
            ]);
        }

        // ---------- Create or update holiday ----------
        case 'save': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }

            $id          = (int)($input['id'] ?? 0);
            $holidayDate = trim((string)($input['holiday_date'] ?? ''));
            $holidayName = trim((string)($input['holiday_name'] ?? ''));
            $type        = trim((string)($input['type'] ?? 'Regular'));
            $isPaid      = (!isset($input['is_paid']) || ((string)$input['is_paid'] !== '0' && $input['is_paid'] !== false)) ? 1 : 0;
            $deptRaw     = $input['department_id'] ?? null;
            $descRaw     = trim((string)($input['description'] ?? ''));
            $description = $descRaw !== '' ? mb_substr($descRaw, 0, 500) : null;

            if ($holidayName === '') {
                throw new Exception('Holiday name is required.');
            }
            if (mb_strlen($holidayName) > 255) {
                $holidayName = mb_substr($holidayName, 0, 255);
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $holidayDate)) {
                throw new Exception('Valid holiday date (YYYY-MM-DD) is required.');
            }
            if (!in_array($type, $allowedTypes, true)) {
                $type = 'Regular';
            }

            $departmentId = null;
            if ($deptRaw !== null && trim((string)$deptRaw) !== '' && (string)$deptRaw !== 'null' && (int)$deptRaw > 0) {
                $deptCandidate = (int)$deptRaw;
                $dChk = $conn->prepare("SELECT id FROM departments WHERE id = ? AND branch_id = ? AND deleted_at IS NULL LIMIT 1");
                $dChk->bind_param('ii', $deptCandidate, $branchId);
                $dChk->execute();
                $dOk = $dChk->get_result()->fetch_assoc();
                $dChk->close();
                if (!$dOk) {
                    throw new Exception('Selected department was not found in this branch.');
                }
                $departmentId = $deptCandidate;
            }

            if ($id > 0) {
                $chk = $conn->prepare("SELECT id FROM holidays WHERE id = ? AND (branch_id IS NULL OR branch_id = ?) LIMIT 1");
                $chk->bind_param('ii', $id, $branchId);
                $chk->execute();
                $exists = $chk->get_result()->fetch_assoc();
                $chk->close();
                if (!$exists) {
                    throw new Exception('Holiday not found or belongs to another branch.');
                }

                $upd = $conn->prepare("
                    UPDATE holidays
                    SET branch_id = ?,
                        holiday_date = ?,
                        holiday_name = ?,
                        type = ?,
                        is_paid = ?,
                        department_id = ?,
                        description = ?,
                        updated_at = NOW()
                    WHERE id = ?
                    LIMIT 1
                ");
                $upd->bind_param(
                    'isssiisi',
                    $branchId,
                    $holidayDate,
                    $holidayName,
                    $type,
                    $isPaid,
                    $departmentId,
                    $description,
                    $id
                );
                $upd->execute();
                $upd->close();

                hol_json_out([
                    'success' => true,
                    'data'    => ['id' => $id, 'mode' => 'update'],
                    'error'   => null,
                ]);
            } else {
                // Prevent exact duplicate on same date & name for same branch/department
                if ($departmentId !== null) {
                    $dup = $conn->prepare("
                        SELECT id FROM holidays
                        WHERE (branch_id IS NULL OR branch_id = ?)
                          AND holiday_date = ?
                          AND LOWER(holiday_name) = LOWER(?)
                          AND department_id = ?
                        LIMIT 1
                    ");
                    $dup->bind_param('issi', $branchId, $holidayDate, $holidayName, $departmentId);
                } else {
                    $dup = $conn->prepare("
                        SELECT id FROM holidays
                        WHERE (branch_id IS NULL OR branch_id = ?)
                          AND holiday_date = ?
                          AND LOWER(holiday_name) = LOWER(?)
                          AND department_id IS NULL
                        LIMIT 1
                    ");
                    $dup->bind_param('iss', $branchId, $holidayDate, $holidayName);
                }
                $dup->execute();
                $dupRow = $dup->get_result()->fetch_assoc();
                $dup->close();
                if ($dupRow) {
                    throw new Exception("Holiday '{$holidayName}' is already registered on {$holidayDate}.");
                }

                $ins = $conn->prepare("
                    INSERT INTO holidays
                        (branch_id, holiday_date, holiday_name, type, is_paid, department_id, description, created_at, updated_at)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ");
                $ins->bind_param(
                    'isssiis',
                    $branchId,
                    $holidayDate,
                    $holidayName,
                    $type,
                    $isPaid,
                    $departmentId,
                    $description
                );
                $ins->execute();
                $newId = (int)$ins->insert_id;
                $ins->close();

                hol_json_out([
                    'success' => true,
                    'data'    => ['id' => $newId, 'mode' => 'insert'],
                    'error'   => null,
                ]);
            }
        }

        // ---------- Quick toggle paid / unpaid ----------
        case 'toggle_paid': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }
            $id = (int)($input['id'] ?? 0);
            if ($id <= 0) throw new Exception('Holiday ID is required.');

            $chk = $conn->prepare("SELECT id, COALESCE(is_paid, 1) AS is_paid FROM holidays WHERE id = ? AND (branch_id IS NULL OR branch_id = ?) LIMIT 1");
            $chk->bind_param('ii', $id, $branchId);
            $chk->execute();
            $cur = $chk->get_result()->fetch_assoc();
            $chk->close();
            if (!$cur) throw new Exception('Holiday not found.');

            $newPaid = isset($input['is_paid'])
                ? (((string)$input['is_paid'] !== '0' && $input['is_paid'] !== false) ? 1 : 0)
                : ((int)$cur['is_paid'] === 1 ? 0 : 1);

            $upd = $conn->prepare("UPDATE holidays SET is_paid = ?, updated_at = NOW() WHERE id = ? LIMIT 1");
            $upd->bind_param('ii', $newPaid, $id);
            $upd->execute();
            $upd->close();

            hol_json_out([
                'success' => true,
                'data'    => ['id' => $id, 'is_paid' => $newPaid],
                'error'   => null,
            ]);
        }

        // ---------- Delete holiday ----------
        case 'delete': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) throw new Exception('Holiday ID is required.');

            $del = $conn->prepare("DELETE FROM holidays WHERE id = ? AND (branch_id IS NULL OR branch_id = ?) LIMIT 1");
            $del->bind_param('ii', $id, $branchId);
            $del->execute();
            $affected = $del->affected_rows;
            $del->close();

            if ($affected <= 0) {
                throw new Exception('Holiday not found or could not be deleted.');
            }

            hol_json_out([
                'success' => true,
                'data'    => ['deleted_id' => $id],
                'error'   => null,
            ]);
        }

        default:
            throw new Exception('Unknown action.');
    }
} catch (\Throwable $e) {
    hol_json_out([
        'success' => false,
        'data'    => null,
        'error'   => $e->getMessage(),
    ], 200);
}
