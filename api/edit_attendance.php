<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
session_start();

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/function.php';

function ea_json_out(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

/** ===== Timezone helpers (aligned with attendance_shift.php) ===== */
function ea_fetch_branch_timezone(mysqli $conn, int $branchId): ?string
{
    if ($branchId <= 0) return null;
    try {
        $stmt = $conn->prepare("SELECT timezone FROM branches WHERE id=? LIMIT 1");
        if (!$stmt) return null;
        $stmt->bind_param('i', $branchId);
        $stmt->execute();
        $tz = ($stmt->get_result()->fetch_assoc()['timezone'] ?? null);
        $stmt->close();
        if ($tz && trim($tz) !== '') return trim((string)$tz);
    } catch (\Throwable $e) {
        // ignore and fall back
    }
    return null;
}

function ea_pick_timezone(mysqli $conn, int $branchId): string
{
    $safeList = ['America/Chicago', 'Asia/Manila'];
    $override = isset($_GET['tz']) ? trim((string)$_GET['tz']) : '';
    if ($override && in_array($override, $safeList, true)) {
        return $override;
    }

    $dbTz = ea_fetch_branch_timezone($conn, $branchId);
    if ($dbTz) return $dbTz;

    $map = [
        1   => 'America/Chicago',
        999 => 'America/Chicago',
    ];
    return $map[$branchId] ?? 'Asia/Manila';
}

function ea_apply_timezone(mysqli $conn, string $tzName): array
{
    date_default_timezone_set($tzName);
    $tz   = new DateTimeZone($tzName);
    $now  = new DateTime('now', $tz);
    $offs = $tz->getOffset($now);
    $sign = $offs >= 0 ? '+' : '-';
    $hh   = str_pad((string)intdiv(abs($offs), 3600), 2, '0', STR_PAD_LEFT);
    $mm   = str_pad((string)intdiv(abs($offs) % 3600, 60), 2, '0', STR_PAD_LEFT);
    $mysqlTz = "{$sign}{$hh}:{$mm}";
    @$conn->query("SET time_zone = '{$mysqlTz}'");

    return ['name' => $tzName, 'offset_min' => intdiv($offs, 60)];
}

/** Normalize datetime input ("YYYY-MM-DDTHH:MM", "YYYY-MM-DD HH:MM:SS", etc.) to "Y-m-d H:i:s" or NULL */
function ea_normalize_datetime($raw): ?string
{
    if ($raw === null) return null;
    $s = trim((string)$raw);
    if ($s === '') return null;

    $s = str_replace('T', ' ', $s);

    // Match YYYY-MM-DD HH:MM or YYYY-MM-DD HH:MM:SS
    if (preg_match('/^(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})(?::(\d{2}))?$/', $s, $m)) {
        $sec = isset($m[3]) && $m[3] !== '' ? $m[3] : '00';
        $normalized = $m[1] . ' ' . $m[2] . ':' . $sec;
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $normalized);
        if ($dt && $dt->format('Y-m-d H:i:s') === $normalized) {
            return $normalized;
        }
    }

    throw new Exception("Invalid date/time format: '{$raw}'. Expected YYYY-MM-DD HH:MM.");
}

function ea_compute_break_sec(array $row): int
{
    if (empty($row['break_in'])) return 0;
    $bi = strtotime((string)$row['break_in']);
    if ($bi === false) return 0;

    $boStr = !empty($row['break_out']) ? (string)$row['break_out'] : (!empty($row['time_out']) ? (string)$row['time_out'] : null);
    if (!$boStr) return 0;

    $bo = strtotime($boStr);
    if ($bo === false || $bo <= $bi) return 0;

    return $bo - $bi;
}

function ea_compute_worked_sec(array $row): int
{
    if (empty($row['time_in']) || empty($row['time_out'])) return 0;
    $ti = strtotime((string)$row['time_in']);
    $to = strtotime((string)$row['time_out']);
    if ($ti === false || $to === false || $to < $ti) return 0;

    $base = $to - $ti;
    $breakSec = ea_compute_break_sec($row);
    return max(0, $base - $breakSec);
}

function ea_hms(int $sec): string
{
    $sec = max(0, $sec);
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}

function ea_derive_status(array $row): string
{
    if (empty($row['time_in'])) return 'no_time_in';
    if (!empty($row['time_out'])) return 'completed';
    if (!empty($row['break_in']) && empty($row['break_out'])) return 'on_break';
    return 'working';
}

function ea_read_input(): array
{
    $raw = file_get_contents('php://input');
    $json = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : null;
    if (is_array($json)) {
        return array_merge($_POST, $json);
    }
    return $_POST;
}

try {
    // 1. Auth Check (any authenticated user in the branch with the link)
    $branchId = (int)($_SESSION['acc_no'] ?? $_SESSION['account'] ?? 0);
    $actorId  = (string)($_SESSION['user_id_crm'] ?? ($_SESSION['id'] ?? ''));

    if ($branchId <= 0 || $actorId === '') {
        ea_json_out(['success' => false, 'data' => null, 'error' => 'Not authenticated. Please sign in again.'], 401);
    }

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');

    $tzName = ea_pick_timezone($conn, $branchId);
    $tzMeta = ea_apply_timezone($conn, $tzName);

    $input  = ea_read_input();
    $action = trim((string)($_GET['action'] ?? $input['action'] ?? 'list'));
    $scope  = strtolower(trim((string)($_GET['scope'] ?? $input['scope'] ?? 'all')));
    $isSelfScope = ($scope === 'self');

    if (!can_access_edit_attendance($isSelfScope ? 'self' : 'all')) {
        ea_json_out(['success' => false, 'data' => null, 'error' => 'Forbidden. Your role is not allowed to access this attendance editor.'], 403);
    }

    // Safely determine if `users` table has first_name/middle_name/last_name columns in addition to `user_information`
    $hasUserNameCols = false;
    try {
        $colChk = $conn->query("SHOW COLUMNS FROM `users` LIKE 'first_name'");
        if ($colChk && $colChk->num_rows > 0) {
            $hasUserNameCols = true;
        }
    } catch (\Throwable $ignored) {
    }

    $firstExpr  = $hasUserNameCols ? "COALESCE(NULLIF(ui.first_name, ''), NULLIF(u.first_name, ''), '')" : "COALESCE(ui.first_name, '')";
    $middleExpr = $hasUserNameCols ? "COALESCE(NULLIF(ui.middle_name, ''), NULLIF(u.middle_name, ''), '')" : "COALESCE(ui.middle_name, '')";
    $lastExpr   = $hasUserNameCols ? "COALESCE(NULLIF(ui.last_name, ''), NULLIF(u.last_name, ''), '')" : "COALESCE(ui.last_name, '')";
    $fullNameSql = "
        TRIM(CONCAT(
            {$firstExpr},
            CASE WHEN {$middleExpr} <> '' THEN CONCAT(' ', {$middleExpr}) ELSE '' END,
            CASE WHEN {$lastExpr} <> '' THEN CONCAT(' ', {$lastExpr}) ELSE '' END
        ))
    ";

    switch ($action) {
        // ---------- List branch employees for dropdown ----------
        case 'employees': {
            $sql = "
                SELECT
                    u.user_id,
                    u.username,
                    u.role,
                    u.status,
                    COALESCE(d.dept_name, '') AS dept_name,
                    {$fullNameSql} AS full_name
                FROM users u
                LEFT JOIN user_information ui ON ui.user_id = u.user_id
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE u.acc_no = ?
                " . ($isSelfScope ? " AND u.user_id = ? " : "") . "
                ORDER BY full_name ASC, u.username ASC
            ";
            $stmt = $conn->prepare($sql);
            if ($isSelfScope) {
                $stmt->bind_param('is', $branchId, $actorId);
            } else {
                $stmt->bind_param('i', $branchId);
            }
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $employees = [];
            foreach ($rows as $r) {
                $name = trim((string)($r['full_name'] ?? ''));
                if ($name === '') {
                    $name = (string)($r['username'] ?: ('User #' . $r['user_id']));
                }
                $employees[] = [
                    'user_id'   => (string)$r['user_id'],
                    'username'  => (string)($r['username'] ?? ''),
                    'full_name' => $name,
                    'dept_name' => (string)($r['dept_name'] ?? ''),
                    'status'    => (string)($r['status'] ?? ''),
                ];
            }

            ea_json_out([
                'success' => true,
                'data'    => $employees,
                'error'   => null,
            ]);
        }

        // ---------- List attendance records ----------
        case 'list': {
            $dateFrom = trim((string)($_GET['date_from'] ?? ''));
            $dateTo   = trim((string)($_GET['date_to']   ?? ''));
            $userId   = $isSelfScope ? $actorId : trim((string)($_GET['user_id'] ?? ''));
            $q        = trim((string)($_GET['q']         ?? ''));
            $page     = max(1, (int)($_GET['page']  ?? 1));
            $limit    = min(200, max(1, (int)($_GET['limit'] ?? 25)));
            $offset   = ($page - 1) * $limit;

            if ($dateFrom === '' || $dateTo === '') {
                $dateTo   = date('Y-m-d');
                $dateFrom = date('Y-m-d', strtotime('-6 days'));
            }

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                throw new Exception('Invalid date range format. Use YYYY-MM-DD.');
            }
            if ($dateFrom > $dateTo) {
                [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
            }

            $where  = "a.branch_id = ? AND a.work_date BETWEEN ? AND ?";
            $params = [$branchId, $dateFrom, $dateTo];
            $types  = 'iss';

            if ($userId !== '') {
                $where .= " AND a.user_id = ?";
                $params[] = $userId;
                $types .= 's';
            }

            if ($q !== '') {
                $where .= " AND (
                    {$firstExpr} LIKE CONCAT('%', ?, '%')
                    OR {$lastExpr} LIKE CONCAT('%', ?, '%')
                    OR COALESCE(u.username, '') LIKE CONCAT('%', ?, '%')
                    OR COALESCE(u.email, '') LIKE CONCAT('%', ?, '%')
                    OR COALESCE(d.dept_name, '') LIKE CONCAT('%', ?, '%')
                    OR a.work_date LIKE CONCAT('%', ?, '%')
                )";
                $params = array_merge($params, [$q, $q, $q, $q, $q, $q]);
                $types .= 'ssssss';
            }

            // Total count
            $sqlCount = "
                SELECT COUNT(*) AS total
                FROM attendance_shift a
                LEFT JOIN users u ON u.user_id = a.user_id AND u.acc_no = a.branch_id
                LEFT JOIN user_information ui ON ui.user_id = a.user_id
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE {$where}
            ";
            $stmtC = $conn->prepare($sqlCount);
            $stmtC->bind_param($types, ...$params);
            $stmtC->execute();
            $total = (int)($stmtC->get_result()->fetch_assoc()['total'] ?? 0);
            $stmtC->close();

            $pages = max(1, (int)ceil($total / $limit));
            if ($page > $pages) {
                $page = $pages;
                $offset = ($page - 1) * $limit;
            }

            // Fetch rows
            $sql = "
                SELECT
                    a.id,
                    a.branch_id,
                    a.user_id,
                    a.work_date,
                    a.time_in,
                    a.break_in,
                    a.break_out,
                    a.time_out,
                    a.time_in_address,
                    a.created_at,
                    a.updated_at,
                    a.updated_by,
                    COALESCE(u.username, '') AS username,
                    COALESCE(d.dept_name, '') AS dept_name,
                    {$fullNameSql} AS full_name,
                    COALESCE(ub.username, '') AS updated_by_username
                FROM attendance_shift a
                LEFT JOIN users u ON u.user_id = a.user_id AND u.acc_no = a.branch_id
                LEFT JOIN user_information ui ON ui.user_id = a.user_id
                LEFT JOIN departments d ON d.id = u.department_id
                LEFT JOIN users ub ON ub.user_id = a.updated_by
                WHERE {$where}
                ORDER BY a.work_date DESC, a.time_in DESC, a.id DESC
                LIMIT ? OFFSET ?
            ";
            $paramsData = array_merge($params, [$limit, $offset]);
            $typesData  = $types . 'ii';

            $stmt = $conn->prepare($sql);
            $stmt->bind_param($typesData, ...$paramsData);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $items = [];
            $completedCount  = 0;
            $incompleteCount = 0;
            $pageWorkedSec   = 0;

            foreach ($rows as $r) {
                $workedSec = ea_compute_worked_sec($r);
                $breakSec  = ea_compute_break_sec($r);
                $status    = ea_derive_status($r);

                if ($status === 'completed') {
                    $completedCount++;
                } else {
                    $incompleteCount++;
                }
                $pageWorkedSec += $workedSec;

                $fullName = trim((string)($r['full_name'] ?? ''));
                if ($fullName === '') {
                    $fullName = (string)($r['username'] ?: ('User #' . $r['user_id']));
                }

                $items[] = [
                    'id'                  => (int)$r['id'],
                    'branch_id'           => (int)$r['branch_id'],
                    'user_id'             => (string)$r['user_id'],
                    'username'            => (string)($r['username'] ?? ''),
                    'full_name'           => $fullName,
                    'dept_name'           => (string)($r['dept_name'] ?? ''),
                    'work_date'           => (string)$r['work_date'],
                    'time_in'             => $r['time_in'],
                    'break_in'            => $r['break_in'],
                    'break_out'           => $r['break_out'],
                    'time_out'            => $r['time_out'],
                    'time_in_address'     => $r['time_in_address'] ?? null,
                    'worked_sec'          => $workedSec,
                    'worked_hms'          => ea_hms($workedSec),
                    'break_sec'           => $breakSec,
                    'break_hms'           => ea_hms($breakSec),
                    'status'              => $status,
                    'updated_at'          => $r['updated_at'],
                    'updated_by_username' => (string)($r['updated_by_username'] ?? ''),
                ];
            }

            ea_json_out([
                'success' => true,
                'data'    => [
                    'tz_name'    => $tzMeta['name'],
                    'date_from'  => $dateFrom,
                    'date_to'    => $dateTo,
                    'items'      => $items,
                    'summary'    => [
                        'total_records'   => $total,
                        'page_completed'  => $completedCount,
                        'page_incomplete' => $incompleteCount,
                        'page_worked_sec' => $pageWorkedSec,
                        'page_worked_hms' => ea_hms($pageWorkedSec),
                    ],
                    'pagination' => [
                        'page'  => $page,
                        'limit' => $limit,
                        'total' => $total,
                        'pages' => $pages,
                    ],
                ],
                'error'   => null,
            ]);
        }

        // ---------- Get single record ----------
        case 'get': {
            $id = (int)($_GET['id'] ?? $input['id'] ?? 0);
            if ($id <= 0) throw new Exception('Attendance record ID is required.');

            $stmt = $conn->prepare("
                SELECT
                    a.*,
                    COALESCE(u.username, '') AS username,
                    COALESCE(d.dept_name, '') AS dept_name,
                    {$fullNameSql} AS full_name
                FROM attendance_shift a
                LEFT JOIN users u ON u.user_id = a.user_id AND u.acc_no = a.branch_id
                LEFT JOIN user_information ui ON ui.user_id = a.user_id
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE a.id = ? AND a.branch_id = ?
                " . ($isSelfScope ? " AND a.user_id = ? " : "") . "
                LIMIT 1
            ");
            if ($isSelfScope) {
                $stmt->bind_param('iis', $id, $branchId, $actorId);
            } else {
                $stmt->bind_param('ii', $id, $branchId);
            }
            $stmt->execute();
            $r = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$r) {
                throw new Exception('Attendance record not found.');
            }

            $fullName = trim((string)($r['full_name'] ?? ''));
            if ($fullName === '') {
                $fullName = (string)($r['username'] ?: ('User #' . $r['user_id']));
            }

            ea_json_out([
                'success' => true,
                'data'    => [
                    'id'              => (int)$r['id'],
                    'user_id'         => (string)$r['user_id'],
                    'username'        => (string)($r['username'] ?? ''),
                    'full_name'       => $fullName,
                    'dept_name'       => (string)($r['dept_name'] ?? ''),
                    'work_date'       => (string)$r['work_date'],
                    'time_in'         => $r['time_in'],
                    'break_in'        => $r['break_in'],
                    'break_out'       => $r['break_out'],
                    'time_out'        => $r['time_out'],
                    'time_in_address' => $r['time_in_address'] ?? null,
                ],
                'error'   => null,
            ]);
        }

        // ---------- Create or update attendance record ----------
        case 'save': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }

            $id        = (int)($input['id'] ?? 0);
            $userId    = $isSelfScope ? $actorId : trim((string)($input['user_id'] ?? ''));
            $workDate  = trim((string)($input['work_date'] ?? ''));
            $timeIn    = ea_normalize_datetime($input['time_in']   ?? null);
            $breakIn   = ea_normalize_datetime($input['break_in']  ?? null);
            $breakOut  = ea_normalize_datetime($input['break_out'] ?? null);
            $timeOut   = ea_normalize_datetime($input['time_out']  ?? null);
            $addrRaw   = $input['time_in_address'] ?? null;
            $address   = ($addrRaw !== null && trim((string)$addrRaw) !== '')
                ? mb_substr(trim((string)$addrRaw), 0, 500)
                : null;

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
                throw new Exception('Valid Work Date (YYYY-MM-DD) is required.');
            }

            // Chronological validation
            $tsIn  = $timeIn   ? strtotime($timeIn)   : null;
            $tsBi  = $breakIn  ? strtotime($breakIn)  : null;
            $tsBo  = $breakOut ? strtotime($breakOut) : null;
            $tsOut = $timeOut  ? strtotime($timeOut)  : null;

            if ($tsBo !== null && $tsBi === null) {
                throw new Exception('Break Out cannot be set without a Break In time.');
            }
            if ($tsIn !== null && $tsOut !== null && $tsOut < $tsIn) {
                throw new Exception('Time Out must be equal to or after Time In.');
            }
            if ($tsBi !== null && $tsBo !== null && $tsBo < $tsBi) {
                throw new Exception('Break Out must be equal to or after Break In.');
            }
            if ($tsIn !== null && $tsBi !== null && $tsBi < $tsIn) {
                throw new Exception('Break In must be equal to or after Time In.');
            }
            if ($tsBo !== null && $tsOut !== null && $tsBo > $tsOut) {
                throw new Exception('Break Out cannot be after Time Out.');
            }
            if ($tsBi !== null && $tsOut !== null && $tsBi > $tsOut) {
                throw new Exception('Break In cannot be after Time Out.');
            }

            if ($id > 0) {
                // Verify existing row belongs to this branch
                $chk = $conn->prepare("SELECT id, user_id, work_date FROM attendance_shift WHERE id=? AND branch_id=? LIMIT 1");
                $chk->bind_param('ii', $id, $branchId);
                $chk->execute();
                $existing = $chk->get_result()->fetch_assoc();
                $chk->close();

                if (!$existing) {
                    throw new Exception('Attendance record not found or belongs to another branch.');
                }

                if ($isSelfScope && (string)$existing['user_id'] !== $actorId) {
                    throw new Exception('You can only edit your own attendance records on this page.');
                }

                $targetUserId = $isSelfScope
                    ? $actorId
                    : ($userId !== '' ? $userId : (string)$existing['user_id']);

                // Verify target user belongs to branch
                $uChk = $conn->prepare("SELECT user_id FROM users WHERE user_id=? AND acc_no=? LIMIT 1");
                $uChk->bind_param('si', $targetUserId, $branchId);
                $uChk->execute();
                $uRow = $uChk->get_result()->fetch_assoc();
                $uChk->close();
                if (!$uRow) {
                    throw new Exception('Selected employee does not belong to this branch.');
                }

                // Prevent duplicate (branch_id, user_id, work_date) collision with another row
                $dup = $conn->prepare("SELECT id FROM attendance_shift WHERE branch_id=? AND user_id=? AND work_date=? AND id<>? LIMIT 1");
                $dup->bind_param('issi', $branchId, $targetUserId, $workDate, $id);
                $dup->execute();
                $dupRow = $dup->get_result()->fetch_assoc();
                $dup->close();
                if ($dupRow) {
                    throw new Exception('Another attendance record already exists for this employee on ' . $workDate . '.');
                }

                $upd = $conn->prepare("
                    UPDATE attendance_shift
                    SET user_id = ?,
                        work_date = ?,
                        time_in = ?,
                        break_in = ?,
                        break_out = ?,
                        time_out = ?,
                        time_in_address = ?,
                        attendance_source = COALESCE(NULLIF(attendance_source, ''), 'web'),
                        updated_at = NOW(),
                        updated_by = ?
                    WHERE id = ? AND branch_id = ?
                    LIMIT 1
                ");
                $upd->bind_param(
                    'ssssssssii',
                    $targetUserId,
                    $workDate,
                    $timeIn,
                    $breakIn,
                    $breakOut,
                    $timeOut,
                    $address,
                    $actorId,
                    $id,
                    $branchId
                );
                $upd->execute();
                $upd->close();

                ea_json_out([
                    'success' => true,
                    'data'    => ['id' => $id, 'mode' => 'update'],
                    'error'   => null,
                ]);
            } else {
                if ($userId === '') {
                    throw new Exception('Employee is required when adding a new attendance record.');
                }

                // Verify target user belongs to branch
                $uChk = $conn->prepare("SELECT user_id FROM users WHERE user_id=? AND acc_no=? LIMIT 1");
                $uChk->bind_param('si', $userId, $branchId);
                $uChk->execute();
                $uRow = $uChk->get_result()->fetch_assoc();
                $uChk->close();
                if (!$uRow) {
                    throw new Exception('Selected employee does not belong to this branch.');
                }

                // Check for existing row on same work_date
                $dup = $conn->prepare("SELECT id FROM attendance_shift WHERE branch_id=? AND user_id=? AND work_date=? LIMIT 1");
                $dup->bind_param('iss', $branchId, $userId, $workDate);
                $dup->execute();
                $dupRow = $dup->get_result()->fetch_assoc();
                $dup->close();
                if ($dupRow) {
                    throw new Exception('An attendance record already exists for this employee on ' . $workDate . '. Please edit the existing record instead.');
                }

                $ins = $conn->prepare("
                    INSERT INTO attendance_shift
                        (branch_id, user_id, work_date, time_in, break_in, break_out, time_out, time_in_address, attendance_source, created_at, created_by, updated_at, updated_by)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, ?, 'web', NOW(), ?, NOW(), ?)
                ");
                $ins->bind_param(
                    'isssssssss',
                    $branchId,
                    $userId,
                    $workDate,
                    $timeIn,
                    $breakIn,
                    $breakOut,
                    $timeOut,
                    $address,
                    $actorId,
                    $actorId
                );
                $ins->execute();
                $newId = (int)$ins->insert_id;
                $ins->close();

                ea_json_out([
                    'success' => true,
                    'data'    => ['id' => $newId, 'mode' => 'insert'],
                    'error'   => null,
                ]);
            }
        }

        // ---------- Delete attendance record ----------
        case 'delete': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }

            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Attendance record ID is required.');
            }

            if ($isSelfScope) {
                $del = $conn->prepare("DELETE FROM attendance_shift WHERE id=? AND branch_id=? AND user_id=? LIMIT 1");
                $del->bind_param('iis', $id, $branchId, $actorId);
            } else {
                $del = $conn->prepare("DELETE FROM attendance_shift WHERE id=? AND branch_id=? LIMIT 1");
                $del->bind_param('ii', $id, $branchId);
            }
            $del->execute();
            $affected = $del->affected_rows;
            $del->close();

            if ($affected <= 0) {
                throw new Exception('Attendance record not found or could not be deleted.');
            }

            ea_json_out([
                'success' => true,
                'data'    => ['deleted_id' => $id],
                'error'   => null,
            ]);
        }

        default:
            throw new Exception('Unknown action.');
    }
} catch (\Throwable $e) {
    ea_json_out([
        'success' => false,
        'data'    => null,
        'error'   => $e->getMessage(),
    ], 200);
}
