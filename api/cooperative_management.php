<?php
// api/cooperative_management.php
// CRUD API for Cooperative Management (employee cooperative deductions)

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/auth.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function coop_json(bool $success, $data = null, ?string $error = null, int $status = 200): void
{
    http_response_code($status);
    echo json_encode([
        'success' => $success,
        'data'    => $data,
        'error'   => $error,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['acc_no'])) {
    coop_json(false, null, 'Unauthorized', 401);
}

$role = strtolower(trim((string)($_SESSION['role'] ?? 'employee')));
if (!in_array($role, ['admin', 'superadmin'], true)) {
    coop_json(false, null, 'Forbidden: only Admin or Superadmin can manage cooperative deductions.', 403);
}

$conn = getDatabaseConnection();
if (!$conn || $conn->connect_error) {
    coop_json(false, null, 'Database connection failed.', 500);
}
$conn->set_charset('utf8mb4');
@$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");

function coop_ensure_schema(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS `cooperative_deductions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `branch_id` INT NOT NULL,
        `user_id` VARCHAR(20) NOT NULL,
        `deduction_type` VARCHAR(80) NOT NULL,
        `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        `frequency` VARCHAR(30) NOT NULL DEFAULT 'per_cutoff',
        `effective_from` DATE NULL DEFAULT NULL,
        `effective_to` DATE NULL DEFAULT NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'active',
        `remarks` VARCHAR(500) NULL DEFAULT NULL,
        `created_by` VARCHAR(50) NULL DEFAULT NULL,
        `updated_by` VARCHAR(50) NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NULL DEFAULT NULL,
        KEY `idx_coop_branch_status` (`branch_id`, `status`),
        KEY `idx_coop_branch_user` (`branch_id`, `user_id`)
    ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function coop_read_payload(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return $_POST;
}

function coop_valid_date(?string $val): ?string
{
    $v = trim((string)$val);
    if ($v === '') {
        return null;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
        return null;
    }
    [$y, $m, $d] = array_map('intval', explode('-', $v));
    if (!checkdate($m, $d, $y)) {
        return null;
    }
    return $v;
}

$branchId = (int)($_SESSION['acc_no'] ?? $_SESSION['branch_id'] ?? 0);
if ($branchId <= 0) {
    coop_json(false, null, 'Branch session missing.', 401);
}
$actorAcc = (string)($_SESSION['user_id_crm'] ?? $_SESSION['id'] ?? $_SESSION['acc_no'] ?? '');

try {
    coop_ensure_schema($conn);
} catch (Throwable $e) {
    coop_json(false, null, 'Failed to initialize cooperative schema: ' . $e->getMessage(), 500);
}

$action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? 'list')));

const COOP_VALID_FREQUENCIES = ['per_cutoff', 'monthly', 'first_cutoff', 'second_cutoff', 'one_time'];
const COOP_VALID_STATUSES    = ['active', 'paused', 'completed'];

try {
    // ------------------------------------------------------------------
    // 1. EMPLOYEES: active employees for the current branch
    // ------------------------------------------------------------------
    if ($action === 'employees') {
        $sql = "SELECT
                    u.user_id,
                    u.username,
                    u.role,
                    u.status,
                    COALESCE(u.first_name, '') AS first_name,
                    COALESCE(u.middle_name, '') AS middle_name,
                    COALESCE(u.last_name, '') AS last_name,
                    COALESCE(d.dept_name, '') AS department_name
                FROM users u
                LEFT JOIN departments d
                    ON d.id = u.department_id
                WHERE u.acc_no = ?
                  AND LOWER(COALESCE(u.status, 'active')) <> 'inactive'
                ORDER BY
                    COALESCE(NULLIF(u.last_name, ''), u.username) ASC,
                    COALESCE(u.first_name, '') ASC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $branchId);
        $stmt->execute();
        $res = $stmt->get_result();

        $employees = [];
        while ($row = $res->fetch_assoc()) {
            $last  = trim((string)$row['last_name']);
            $first = trim((string)$row['first_name']);
            $mid   = trim((string)$row['middle_name']);
            if ($last !== '' || $first !== '') {
                $fullName = trim($last . ($last !== '' && $first !== '' ? ', ' : '') . $first . ($mid !== '' ? ' ' . mb_substr($mid, 0, 1) . '.' : ''));
            } else {
                $fullName = (string)$row['username'];
            }
            $employees[] = [
                'user_id'         => (string)$row['user_id'],
                'username'        => (string)$row['username'],
                'full_name'       => $fullName,
                'role'            => (string)$row['role'],
                'department_name' => (string)$row['department_name'],
            ];
        }
        $stmt->close();

        coop_json(true, ['employees' => $employees]);
    }

    // ------------------------------------------------------------------
    // 2. LIST: cooperative deductions with filters + KPIs
    // ------------------------------------------------------------------
    if ($action === 'list') {
        $q         = trim((string)($_GET['q'] ?? ''));
        $statusFlt = strtolower(trim((string)($_GET['status'] ?? 'all')));
        $typeFlt   = trim((string)($_GET['type'] ?? 'all'));
        $freqFlt   = strtolower(trim((string)($_GET['frequency'] ?? 'all')));
        $userFlt   = trim((string)($_GET['user_id'] ?? ''));

        $where  = ['cd.branch_id = ?'];
        $types  = 'i';
        $params = [$branchId];

        if ($statusFlt !== '' && $statusFlt !== 'all' && in_array($statusFlt, COOP_VALID_STATUSES, true)) {
            $where[]  = 'cd.status = ?';
            $types   .= 's';
            $params[] = $statusFlt;
        }
        if ($typeFlt !== '' && strtolower($typeFlt) !== 'all') {
            $where[]  = 'cd.deduction_type = ?';
            $types   .= 's';
            $params[] = $typeFlt;
        }
        if ($freqFlt !== '' && $freqFlt !== 'all' && in_array($freqFlt, COOP_VALID_FREQUENCIES, true)) {
            $where[]  = 'cd.frequency = ?';
            $types   .= 's';
            $params[] = $freqFlt;
        }
        if ($userFlt !== '') {
            $where[]  = 'cd.user_id = ?';
            $types   .= 's';
            $params[] = $userFlt;
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = "(
                COALESCE(u.first_name, '') LIKE ?
                OR COALESCE(u.last_name, '') LIKE ?
                OR CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) LIKE ?
                OR COALESCE(u.username, '') LIKE ?
                OR COALESCE(d.dept_name, '') LIKE ?
                OR cd.deduction_type LIKE ?
                OR COALESCE(cd.remarks, '') LIKE ?
            )";
            $types .= 'sssssss';
            array_push($params, $like, $like, $like, $like, $like, $like, $like);
        }

        $sql = "SELECT
                    cd.id,
                    cd.branch_id,
                    cd.user_id,
                    cd.deduction_type,
                    cd.amount,
                    cd.frequency,
                    cd.effective_from,
                    cd.effective_to,
                    cd.status,
                    cd.remarks,
                    cd.created_at,
                    cd.updated_at,
                    COALESCE(u.username, '') AS username,
                    COALESCE(u.first_name, '') AS first_name,
                    COALESCE(u.middle_name, '') AS middle_name,
                    COALESCE(u.last_name, '') AS last_name,
                    COALESCE(d.dept_name, '') AS department_name
                FROM cooperative_deductions cd
                LEFT JOIN users u
                    ON u.user_id COLLATE utf8mb4_general_ci = cd.user_id COLLATE utf8mb4_general_ci
                LEFT JOIN departments d
                    ON d.id = u.department_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY
                    FIELD(cd.status, 'active', 'paused', 'completed'),
                    COALESCE(NULLIF(u.last_name, ''), u.username, cd.user_id) ASC,
                    cd.id DESC";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();

        $rows = [];
        $activeCount    = 0;
        $pausedCount    = 0;
        $completedCount = 0;
        $uniqueMembers  = [];
        $totalPerCutoff = 0.0;
        $totalMonthly   = 0.0;
        $totalOneTime   = 0.0;

        while ($r = $res->fetch_assoc()) {
            $last  = trim((string)$r['last_name']);
            $first = trim((string)$r['first_name']);
            $mid   = trim((string)$r['middle_name']);
            if ($last !== '' || $first !== '') {
                $empName = trim($last . ($last !== '' && $first !== '' ? ', ' : '') . $first . ($mid !== '' ? ' ' . mb_substr($mid, 0, 1) . '.' : ''));
            } else {
                $empName = (string)($r['username'] !== '' ? $r['username'] : ('User #' . $r['user_id']));
            }

            $amount = round((float)$r['amount'], 2);
            $freq   = (string)$r['frequency'];
            $st     = strtolower((string)$r['status']);

            if ($st === 'active') {
                $activeCount++;
                $uniqueMembers[(string)$r['user_id']] = true;
                if ($freq === 'per_cutoff') {
                    $totalPerCutoff += $amount;
                    $totalMonthly   += $amount * 2;
                } elseif ($freq === 'monthly' || $freq === 'first_cutoff' || $freq === 'second_cutoff') {
                    $totalPerCutoff += ($amount / 2);
                    $totalMonthly   += $amount;
                } elseif ($freq === 'one_time') {
                    $totalOneTime += $amount;
                }
            } elseif ($st === 'paused') {
                $pausedCount++;
            } elseif ($st === 'completed') {
                $completedCount++;
            }

            $rows[] = [
                'id'              => (int)$r['id'],
                'user_id'         => (string)$r['user_id'],
                'employee_name'   => $empName,
                'username'        => (string)$r['username'],
                'department_name' => (string)$r['department_name'],
                'deduction_type'  => (string)$r['deduction_type'],
                'amount'          => $amount,
                'frequency'       => $freq,
                'effective_from'  => $r['effective_from'] ? (string)$r['effective_from'] : null,
                'effective_to'    => $r['effective_to'] ? (string)$r['effective_to'] : null,
                'status'          => $st,
                'remarks'         => (string)($r['remarks'] ?? ''),
                'created_at'      => (string)$r['created_at'],
                'updated_at'      => $r['updated_at'] ? (string)$r['updated_at'] : null,
            ];
        }
        $stmt->close();

        coop_json(true, [
            'rows'    => $rows,
            'summary' => [
                'total_records'   => count($rows),
                'active_count'    => $activeCount,
                'paused_count'    => $pausedCount,
                'completed_count' => $completedCount,
                'unique_members'  => count($uniqueMembers),
                'total_per_cutoff' => round($totalPerCutoff, 2),
                'total_monthly'   => round($totalMonthly, 2),
                'total_one_time'  => round($totalOneTime, 2),
            ],
        ]);
    }

    // ------------------------------------------------------------------
    // 3. SAVE: create or update an employee cooperative deduction
    // ------------------------------------------------------------------
    if ($action === 'save') {
        $payload       = coop_read_payload();
        $id            = (int)($payload['id'] ?? 0);
        $userId        = trim((string)($payload['user_id'] ?? ''));
        $deductionType = trim((string)($payload['deduction_type'] ?? ''));
        $amountRaw     = $payload['amount'] ?? null;
        $frequency     = strtolower(trim((string)($payload['frequency'] ?? 'per_cutoff')));
        $effectiveFrom = coop_valid_date($payload['effective_from'] ?? null);
        $effectiveTo   = coop_valid_date($payload['effective_to'] ?? null);
        $status        = strtolower(trim((string)($payload['status'] ?? 'active')));
        $remarks       = trim((string)($payload['remarks'] ?? ''));

        if ($userId === '') {
            coop_json(false, null, 'Please select an employee.', 422);
        }
        if ($deductionType === '') {
            coop_json(false, null, 'Please enter or choose a deduction type.', 422);
        }
        if (mb_strlen($deductionType) > 80) {
            $deductionType = mb_substr($deductionType, 0, 80);
        }
        if (!is_numeric($amountRaw) || (float)$amountRaw <= 0) {
            coop_json(false, null, 'Deduction amount must be greater than zero.', 422);
        }
        $amount = round((float)$amountRaw, 2);

        if (!in_array($frequency, COOP_VALID_FREQUENCIES, true)) {
            $frequency = 'per_cutoff';
        }
        if (!in_array($status, COOP_VALID_STATUSES, true)) {
            $status = 'active';
        }
        if ($effectiveFrom !== null && $effectiveTo !== null && $effectiveTo < $effectiveFrom) {
            coop_json(false, null, 'Effective To date cannot be earlier than Effective From date.', 422);
        }
        if (mb_strlen($remarks) > 500) {
            $remarks = mb_substr($remarks, 0, 500);
        }

        // Verify employee belongs to current branch
        $uStmt = $conn->prepare("SELECT user_id FROM users WHERE user_id = ? AND acc_no = ? LIMIT 1");
        $uStmt->bind_param('si', $userId, $branchId);
        $uStmt->execute();
        $uRes = $uStmt->get_result();
        if (!$uRes || $uRes->num_rows === 0) {
            $uStmt->close();
            coop_json(false, null, 'Selected employee was not found in this branch.', 404);
        }
        $uStmt->close();

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE cooperative_deductions
                SET user_id = ?,
                    deduction_type = ?,
                    amount = ?,
                    frequency = ?,
                    effective_from = ?,
                    effective_to = ?,
                    status = ?,
                    remarks = ?,
                    updated_by = ?,
                    updated_at = NOW()
                WHERE id = ? AND branch_id = ?");
            $stmt->bind_param(
                'ssdssssssii',
                $userId,
                $deductionType,
                $amount,
                $frequency,
                $effectiveFrom,
                $effectiveTo,
                $status,
                $remarks,
                $actorAcc,
                $id,
                $branchId
            );
            $stmt->execute();
            $stmt->close();

            coop_json(true, ['id' => $id, 'message' => 'Cooperative deduction updated.']);
        } else {
            $stmt = $conn->prepare("INSERT INTO cooperative_deductions
                (branch_id, user_id, deduction_type, amount, frequency, effective_from, effective_to, status, remarks, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param(
                'issdssssss',
                $branchId,
                $userId,
                $deductionType,
                $amount,
                $frequency,
                $effectiveFrom,
                $effectiveTo,
                $status,
                $remarks,
                $actorAcc
            );
            $stmt->execute();
            $newId = (int)$stmt->insert_id;
            $stmt->close();

            coop_json(true, ['id' => $newId, 'message' => 'Cooperative deduction added.']);
        }
    }

    // ------------------------------------------------------------------
    // 4. TOGGLE_STATUS: quickly flip active <-> paused (or set explicit)
    // ------------------------------------------------------------------
    if ($action === 'toggle_status') {
        $payload = coop_read_payload();
        $id      = (int)($payload['id'] ?? 0);
        if ($id <= 0) {
            coop_json(false, null, 'Invalid deduction ID.', 422);
        }

        $sel = $conn->prepare("SELECT status FROM cooperative_deductions WHERE id = ? AND branch_id = ? LIMIT 1");
        $sel->bind_param('ii', $id, $branchId);
        $sel->execute();
        $row = $sel->get_result()->fetch_assoc();
        $sel->close();

        if (!$row) {
            coop_json(false, null, 'Deduction record not found.', 404);
        }

        $requested = strtolower(trim((string)($payload['status'] ?? '')));
        if ($requested !== '' && in_array($requested, COOP_VALID_STATUSES, true)) {
            $nextStatus = $requested;
        } else {
            $cur = strtolower((string)$row['status']);
            $nextStatus = ($cur === 'active') ? 'paused' : 'active';
        }

        $upd = $conn->prepare("UPDATE cooperative_deductions SET status = ?, updated_by = ?, updated_at = NOW() WHERE id = ? AND branch_id = ?");
        $upd->bind_param('ssii', $nextStatus, $actorAcc, $id, $branchId);
        $upd->execute();
        $upd->close();

        coop_json(true, ['id' => $id, 'status' => $nextStatus]);
    }

    // ------------------------------------------------------------------
    // 5. DELETE: remove a deduction record
    // ------------------------------------------------------------------
    if ($action === 'delete') {
        $payload = coop_read_payload();
        $id      = (int)($payload['id'] ?? 0);
        if ($id <= 0) {
            coop_json(false, null, 'Invalid deduction ID.', 422);
        }

        $del = $conn->prepare("DELETE FROM cooperative_deductions WHERE id = ? AND branch_id = ?");
        $del->bind_param('ii', $id, $branchId);
        $del->execute();
        $affected = $del->affected_rows;
        $del->close();

        if ($affected <= 0) {
            coop_json(false, null, 'Deduction record not found.', 404);
        }

        coop_json(true, ['id' => $id, 'message' => 'Cooperative deduction deleted.']);
    }

    coop_json(false, null, 'Unknown action.', 400);
} catch (Throwable $e) {
    coop_json(false, null, 'Server error: ' . $e->getMessage(), 500);
}
