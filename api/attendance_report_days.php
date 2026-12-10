<?php

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/attendance_source_helper.php';

$format = strtolower((string)($_GET['format'] ?? 'json')); // json | csv

/** ===== Timezone helpers (same approach as your attendance API) ===== */
function fetchBranchTimezone(mysqli $conn, int $branchId): ?string
{
    if ($branchId <= 0) return null;
    try {
        $stmt = $conn->prepare("SELECT timezone FROM branches WHERE id=? LIMIT 1");
        if (!$stmt) return null;
        $stmt->bind_param('i', $branchId);
        $stmt->execute();
        $tz = ($stmt->get_result()->fetch_assoc()['timezone'] ?? null);
        $stmt->close();
        if ($tz && trim($tz) !== '') return $tz;
    } catch (\Throwable $e) {
        /* ignore */
    }
    return null;
}

function fallbackTimezoneForBranch(int $branchId): string
{
    $map = [
        999 => 'America/Chicago', // sample Illinois branch
    ];
    if (isset($map[$branchId])) return $map[$branchId];
    return 'Asia/Manila';
}

/** Priority: ?tz override (safe) > DB > fallback map > default */
function pickTimezone(mysqli $conn, int $branchId): string
{
    $safeList = ['America/Chicago', 'Asia/Manila'];
    $override = isset($_GET['tz']) ? trim((string)$_GET['tz']) : '';
    if ($override && in_array($override, $safeList, true)) return $override;

    $dbTz = fetchBranchTimezone($conn, $branchId);
    if ($dbTz) return $dbTz;

    return fallbackTimezoneForBranch($branchId);
}

function applyTimezone(mysqli $conn, string $tzName): array
{
    date_default_timezone_set($tzName);
    $tz   = new DateTimeZone($tzName);
    $now  = new DateTime('now', $tz);
    $offs = $tz->getOffset($now);
    $sign = $offs >= 0 ? '+' : '-';
    $hh   = str_pad((string) intdiv(abs($offs), 3600), 2, '0', STR_PAD_LEFT);
    $mm   = str_pad((string) intdiv(abs($offs) % 3600, 60), 2, '0', 0);
    $mysqlTz = "{$sign}{$hh}:{$mm}";
    @$conn->query("SET time_zone = '{$mysqlTz}'");
    return ['name' => $tzName, 'offset_min' => intdiv($offs, 60)];
}

function todayLocal(): string
{
    return date('Y-m-d');
}

function tsOrNull(?string $s): ?int
{
    if (!$s) return null;
    $t = strtotime($s);
    return $t === false ? null : $t;
}

/**
 * Compute total break duration (in seconds) for a row
 */
function computeBreakSecondsRow(array $row): int
{
    if (empty($row['break_in'])) return 0;

    $bi = strtotime($row['break_in']);
    if ($bi === false) return 0;

    $bo = !empty($row['break_out']) ? strtotime($row['break_out']) : $bi;
    if ($bo === false || $bo <= $bi) return 0;

    return $bo - $bi;
}

function computeWorkedSecondsRow(array $row): int
{
    if (empty($row['time_in'])) return 0;

    $ti = strtotime($row['time_in']);
    $to = $row['time_out'] ? strtotime($row['time_out']) : $ti; // if not timed out, treat as 0 duration

    if ($ti === false || $to === false || $to <= $ti) return 0;

    $base = $to - $ti;
    $breakDur = computeBreakSecondsRow($row);

    return max(0, $base - $breakDur);
}

function hms(int $sec): string
{
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}

/**
 * Normalize "HH:MM" / "HH:MM:SS" to "HH:MM:SS" or null
 */
function normTime(?string $t): ?string
{
    $t = trim((string)$t);
    if ($t === '') return null;
    if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $t)) return $t;
    if (preg_match('/^\d{2}:\d{2}$/', $t)) return $t . ':00';
    return null;
}

/**
 * Compute late + undertime seconds based on:
 *  - user schedule (weekly)
 *  - attendance_settings (grace, late_absent_threshold)
 */
function computeLateUndertime(
    array $row,
    ?array $sched,
    int $graceBeforeLateMin,
    int $lateAbsentThresholdMin
): array {
    $lateSec = 0;
    $undertimeSec = 0;
    $lateAbsent = 0;

    if (!$sched || !empty($sched['is_rest_day'])) {
        return [
            'late_sec'      => 0,
            'undertime_sec' => 0,
            'late_absent'   => 0,
        ];
    }

    $workDate = $row['work_date'] ?? null;
    if (!$workDate || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
        return [
            'late_sec'      => 0,
            'undertime_sec' => 0,
            'late_absent'   => 0,
        ];
    }

    $tiStr = $row['time_in'] ?? null;
    $toStr = $row['time_out'] ?? null;

    $schedIn  = normTime($sched['time_in']  ?? null);
    $schedOut = normTime($sched['time_out'] ?? null);

    // Late
    if ($tiStr && $schedIn) {
        $schedInTs = strtotime($workDate . ' ' . $schedIn);
        $tiTs      = strtotime($tiStr);

        if ($schedInTs !== false && $tiTs !== false) {
            $diff = $tiTs - $schedInTs - ($graceBeforeLateMin * 60);
            if ($diff > 0) {
                $lateSec = $diff;
            }
        }
    }

    // Undertime (Time Out earlier than scheduled end)
    if ($toStr && $schedOut) {
        $schedOutTs = strtotime($workDate . ' ' . $schedOut);
        $toTs       = strtotime($toStr);

        if ($schedOutTs !== false && $toTs !== false && $toTs < $schedOutTs) {
            $undertimeSec = $schedOutTs - $toTs;
        }
    }

    $lateAbsent = ($lateSec >= $lateAbsentThresholdMin * 60) ? 1 : 0;

    return [
        'late_sec'      => $lateSec,
        'undertime_sec' => $undertimeSec,
        'late_absent'   => $lateAbsent,
            'time_in_lat'      => isset($r['time_in_lat']) && $r['time_in_lat'] !== null ? (float)$r['time_in_lat'] : null,
            'time_in_lng'      => isset($r['time_in_lng']) && $r['time_in_lng'] !== null ? (float)$r['time_in_lng'] : null,
            'time_in_accuracy' => isset($r['time_in_accuracy']) && $r['time_in_accuracy'] !== null ? (float)$r['time_in_accuracy'] : null,
            'time_in_address'  => $r['time_in_address'] ?? null,
    ];
}

/** Return only HH:MM:SS from a datetime string */
function timePart(?string $s): string
{
    if (!$s) return '';
    $ts = strtotime($s);
    if ($ts === false) return '';
    return date('H:i:s', $ts); // time only
}


$conn = getDatabaseConnection();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');
ensureAttendanceSourceColumn($conn);

$res = ['success' => false, 'data' => null, 'error' => null];

try {
    $branchId = (int)($_SESSION['acc_no'] ?? 0);
    if ($branchId <= 0) {
        throw new Exception('Not authenticated (branch missing).');
    }

    // Apply timezone for report
    $tzName = pickTimezone($conn, $branchId);
    $tzMeta = applyTimezone($conn, $tzName);

    // ----- Load attendance settings (for late/undertime rules) -----
    $graceBeforeLateMin = 5;
    $lateAbsentThresholdMin = 240; // default 4 hours

    try {
        $stmtSet = $conn->prepare("
            SELECT grace_before_late_min, late_absent_threshold_min
            FROM attendance_settings
            WHERE branch_id = ?
            LIMIT 1
        ");
        if ($stmtSet) {
            $stmtSet->bind_param('i', $branchId);
            $stmtSet->execute();
            $rowSet = $stmtSet->get_result()->fetch_assoc();
            $stmtSet->close();

            if ($rowSet) {
                $graceBeforeLateMin = (int)$rowSet['grace_before_late_min'];
                $lateAbsentThresholdMin = (int)$rowSet['late_absent_threshold_min'];
            }
        }
    } catch (\Throwable $e) {
        // ignore, defaults already set
    }

    // Filters
    $dateSingle = $_GET['date'] ?? null;
    $from = $_GET['from'] ?? null;
    $to   = $_GET['to'] ?? null;
    $userFilter = trim((string)($_GET['user'] ?? ''));
    $sourceFilter = normalizeAttendanceSource($_GET['source'] ?? null);

    // Validate dates
    if ($from && $to) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            throw new Exception('Invalid from/to date.');
        }
        if ($from > $to) {
            $tmp  = $from;
            $from = $to;
            $to   = $tmp;
        }
    } else {
        $date = $dateSingle ?? todayLocal();
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new Exception('Invalid date.');
        }
        $from = $date;
        $to   = $date;
    }

    // Optional: show all branches? (default: current branch only)
    $allBranches = (int)($_GET['all'] ?? 0) === 1;

    // Safely check optional work-arrangement columns on users table
    $hasPartTimeCol = false;
    $hasFlexTimeCol = false;
    try {
        $cPt = $conn->query("SHOW COLUMNS FROM `users` LIKE 'is_part_time'");
        $hasPartTimeCol = ($cPt && $cPt->num_rows > 0);
        $cFl = $conn->query("SHOW COLUMNS FROM `users` LIKE 'is_flexible_time'");
        $hasFlexTimeCol = ($cFl && $cFl->num_rows > 0);
    } catch (\Throwable $ignored) {
    }
    $ptSelect = $hasPartTimeCol ? "COALESCE(u.is_part_time, 0) AS is_part_time" : "0 AS is_part_time";
    $flSelect = $hasFlexTimeCol ? "COALESCE(u.is_flexible_time, 0) AS is_flexible_time" : "0 AS is_flexible_time";

    $sql = "
        SELECT
            a.*,
            u.acc_no                 AS user_branch_acc_no,
            u.username               AS username,
            COALESCE(u.email, ui.email) AS user_email,
            u.role                   AS user_role,
            u.position               AS user_position,
            u.department_id          AS user_department_id,
            {$ptSelect},
            {$flSelect},

            ui.first_name,
            ui.middle_name,
            ui.last_name,
            ui.suffix,
            ui.contact_number,
            ui.image,

            TRIM(
                CONCAT(
                    COALESCE(ui.first_name, ''),
                    CASE WHEN COALESCE(ui.middle_name, '') <> '' THEN CONCAT(' ', ui.middle_name) ELSE '' END,
                    CASE WHEN COALESCE(ui.last_name, '') <> '' THEN CONCAT(' ', ui.last_name) ELSE '' END,
                    CASE WHEN COALESCE(ui.suffix, '') <> '' THEN CONCAT(' ', ui.suffix) ELSE '' END
                )
            ) AS full_name
        FROM attendance_shift a
        LEFT JOIN users u             ON u.user_id = a.user_id
        LEFT JOIN user_information ui ON ui.user_id = a.user_id
    ";

    // Dynamic WHERE using prepared statement
    $where = [];
    $params = [];
    $types  = '';

    // date range
    $where[] = "a.work_date BETWEEN ? AND ?";
    $params[] = $from;
    $params[] = $to;
    $types   .= 'ss';

    // branch scope
    if (!$allBranches) {
        $where[]  = "a.branch_id = ?";
        $params[] = $branchId;
        $types   .= 'i';
    }

    // user name/username filter
    if ($userFilter !== '') {
        $where[] = "(
            TRIM(
                CONCAT(
                    COALESCE(ui.first_name, ''),
                    CASE WHEN COALESCE(ui.middle_name, '') <> '' THEN CONCAT(' ', ui.middle_name) ELSE '' END,
                    CASE WHEN COALESCE(ui.last_name, '') <> '' THEN CONCAT(' ', ui.last_name) ELSE '' END,
                    CASE WHEN COALESCE(ui.suffix, '') <> '' THEN CONCAT(' ', ui.suffix) ELSE '' END
                )
            ) LIKE ?
            OR u.username LIKE ?
        )";
        $like = '%' . $userFilter . '%';
        $params[] = $like;
        $params[] = $like;
        $types   .= 'ss';
    }

    if ($sourceFilter !== null) {
        $srcExpr = attendanceSourceSqlExpr('a');
        $where[]  = "({$srcExpr}) = ?";
        $params[] = $sourceFilter;
        $types   .= 's';
    }

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY full_name ASC, a.user_id ASC, a.work_date ASC';

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }

    if ($types !== '') {
        $bindParams = [];
        $bindParams[] = $types;
        foreach ($params as $k => $v) {
            $bindParams[] = &$params[$k];
        }
        call_user_func_array([$stmt, 'bind_param'], $bindParams);
    }

    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // ---- Build schedule map (user_id + day_of_week) ----
    $userIds = [];
    foreach ($rows as $r) {
        $uid = (int)$r['user_id'];
        if ($uid > 0) $userIds[$uid] = true;
    }
    $scheduleMap = []; // [user_id][day_of_week] => schedule row

    if (!empty($userIds)) {
        $userIdsArr = array_keys($userIds);
        $placeholders = implode(',', array_fill(0, count($userIdsArr), '?'));
        $typesSched = str_repeat('i', count($userIdsArr));

        $sqlSched = "
            SELECT user_id, day_of_week, is_rest_day,
                   time_in, break_in, break_out, time_out
            FROM user_weekly_schedule
            WHERE user_id IN ($placeholders)
        ";
        $stmtSched = $conn->prepare($sqlSched);
        if ($stmtSched) {
            $bind = [];
            $bind[] = $typesSched;
            foreach ($userIdsArr as $k => $v) {
                $bind[] = &$userIdsArr[$k];
            }
            call_user_func_array([$stmtSched, 'bind_param'], $bind);
            $stmtSched->execute();
            $resSched = $stmtSched->get_result();
            while ($s = $resSched->fetch_assoc()) {
                $uid = (int)$s['user_id'];
                $dow = (int)$s['day_of_week']; // 1..7
                if (!isset($scheduleMap[$uid])) $scheduleMap[$uid] = [];
                $scheduleMap[$uid][$dow] = $s;
            }
            $stmtSched->close();
        }
    }

    $items = [];
    $presentCount = 0;
    $totalWorked = 0;
    $totalLate = 0;
    $totalUndertime = 0;
    $totalBreak = 0;
    $lateAbsentCount = 0;
    $dateSet = [];

    foreach ($rows as $r) {
        $worked = computeWorkedSecondsRow($r);
        $breakSec = computeBreakSecondsRow($r);

        if (!empty($r['time_in'])) $presentCount++;
        $totalWorked += $worked;
        $totalBreak += $breakSec;

        $fullName = trim((string)($r['full_name'] ?? ''));
        if ($fullName === '') $fullName = 'User #' . (int)$r['user_id'];

        $workDate = (string)$r['work_date'];
        if ($workDate !== '') {
            $dateSet[$workDate] = true;
        }

        $dow = 0;
        if ($workDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
            $dow = (int)date('N', strtotime($workDate)); // 1..7
        }

        $uid = (int)$r['user_id'];
        $sched = $scheduleMap[$uid][$dow] ?? null;

        $isPartTime = (int)($r['is_part_time'] ?? 0) === 1;
        $isFlexTime = (int)($r['is_flexible_time'] ?? 0) === 1;

        if ($isPartTime || $isFlexTime) {
            // Part-Time and Flexible-Time employees have no late/undertime penalties;
            // any day with a Time In counts as 1 full day.
            $lateSec = 0;
            $undertimeSec = 0;
            $lateAbsent = 0;
        } else {
            $lateInfo = computeLateUndertime(
                $r,
                $sched,
                $graceBeforeLateMin,
                $lateAbsentThresholdMin
            );

            $lateSec = $lateInfo['late_sec'];
            $undertimeSec = $lateInfo['undertime_sec'];
            $lateAbsent = $lateInfo['late_absent'];
        }

        $totalLate += $lateSec;
        $totalUndertime += $undertimeSec;
        if ($lateAbsent) $lateAbsentCount++;

        $srcMeta = resolveAttendanceSource($r);

        $items[] = [
            'id'            => (int)$r['id'],
            'branch_id'     => (int)$r['branch_id'],
            'user_id'       => $uid,
            'username'      => (string)($r['username'] ?? ''),
            'user_name'     => $fullName,
            'user_email'    => (string)($r['user_email'] ?? ''),
            'user_role'     => (string)($r['user_role'] ?? ''),
            'user_position' => (string)($r['user_position'] ?? ''),
            'user_department_id' => isset($r['user_department_id']) ? (int)$r['user_department_id'] : null,
            'user_contact'  => (string)($r['contact_number'] ?? ''),
            'user_image'    => (string)($r['image'] ?? ''),

            'work_date'     => $workDate,
            'time_in'       => $r['time_in'],
            'break_in'      => $r['break_in'],
            'break_out'     => $r['break_out'],
            'time_out'      => $r['time_out'],

            'time_in_ts'    => tsOrNull($r['time_in']),
            'break_in_ts'   => tsOrNull($r['break_in']),
            'break_out_ts'  => tsOrNull($r['break_out']),
            'time_out_ts'   => tsOrNull($r['time_out']),

            'worked_sec'    => $worked,
            'worked_hms'    => hms($worked),

            'break_sec'     => $breakSec,
            'break_hms'     => hms($breakSec),

            'sched_time_in'  => $sched ? normTime($sched['time_in'] ?? null) : null,
            'sched_time_out' => $sched ? normTime($sched['time_out'] ?? null) : null,
            'is_rest_day'    => $sched ? (int)$sched['is_rest_day'] : 0,

            'late_sec'       => $lateSec,
            'late_hms'       => hms($lateSec),
            'undertime_sec'  => $undertimeSec,
            'undertime_hms'  => hms($undertimeSec),
            'late_absent'    => $lateAbsent,
            'is_part_time'   => $isPartTime ? 1 : 0,
            'is_flexible_time' => $isFlexTime ? 1 : 0,
            'attendance_source'       => $srcMeta['source'],
            'attendance_source_label' => $srcMeta['label'],
            'time_in_lat'      => isset($r['time_in_lat']) && $r['time_in_lat'] !== null ? (float)$r['time_in_lat'] : null,
            'time_in_lng'      => isset($r['time_in_lng']) && $r['time_in_lng'] !== null ? (float)$r['time_in_lng'] : null,
            'time_in_accuracy' => isset($r['time_in_accuracy']) && $r['time_in_accuracy'] !== null ? (float)$r['time_in_accuracy'] : null,
            'time_in_address'  => $r['time_in_address'] ?? null,
        ];
    }

    // sort date list asc
    $dateList = array_keys($dateSet);
    sort($dateList);

    $avgWorked = $presentCount > 0 ? (int)floor($totalWorked / $presentCount) : 0;

    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');

        $rangeLabel = ($from === $to) ? $from : ($from . ' to ' . $to);
        $fname = sprintf(
            "Attendance_Range_Report_%s_%s.csv",
            str_replace([' ', ':'], '-', $rangeLabel),
            str_replace('/', '-', $tzName)
        );
        header('Content-Disposition: attachment; filename="' . $fname . '"');

        $out = fopen('php://output', 'w');

        // --------- META SECTION (HEADER) ----------
        fputcsv($out, ['ATTENDANCE RANGE REPORT']); // Title
        fputcsv($out, ['Date Range', $rangeLabel]);
        fputcsv($out, ['Timezone', $tzName]);
        fputcsv($out, ['Branch Scope', $allBranches ? 'All Branches' : 'Current Branch Only']);
        fputcsv($out, ['Generated At', date('Y-m-d H:i:s')]);
        fputcsv($out, []); // empty line

        // --------- SUMMARY SECTION ----------
        $totalWorkedMin    = (int)floor($totalWorked / 60);
        $totalLateMin      = (int)floor($totalLate / 60);
        $totalUndertimeMin = (int)floor($totalUndertime / 60);
        $avgWorkedMin      = (int)floor($avgWorked / 60);
        $totalBreakMin     = (int)floor($totalBreak / 60);

        fputcsv($out, ['SUMMARY']);
        fputcsv($out, ['Metric', 'Value (H:M:S)', 'Value (Minutes)']);
        fputcsv($out, ['Present Count', (string)$presentCount, '']);
        fputcsv($out, ['Total Worked', hms($totalWorked), $totalWorkedMin]);
        fputcsv($out, ['Average Worked (per Present Day)', hms($avgWorked), $avgWorkedMin]);
        fputcsv($out, ['Total Late', hms($totalLate), $totalLateMin]);
        fputcsv($out, ['Total Undertime', hms($totalUndertime), $totalUndertimeMin]);
        fputcsv($out, ['Total Break', hms($totalBreak), $totalBreakMin]);
        fputcsv($out, []); // empty line

        // --------- DETAILED RECORDS HEADER ----------
        fputcsv($out, ['DETAILED RECORDS']);
        fputcsv($out, [
            'Username',
            'Department ID',
            'Contact No.',
            'Work Date',

            'Time In',
            'Break In',
            'Break Out',
            'Time Out',

            'Worked (H:M:S)',
            'Worked (Minutes)',

            'Late (H:M:S)',
            'Late (Minutes)',

            'Undertime (H:M:S)',
            'Undertime (Minutes)',

            'Break (H:M:S)',
            'Break (Minutes)',

            'Attendance Source',
            'Time In Location',
            'Time In Lat',
            'Time In Lng',
            'Status',
            'Timezone'
        ]);

        // --------- DETAILED ROWS ----------
        foreach ($items as $it) {
            $workedSec    = (int)($it['worked_sec'] ?? 0);
            $lateSec      = (int)($it['late_sec'] ?? 0);
            $undertimeSec = (int)($it['undertime_sec'] ?? 0);
            $breakSec     = (int)($it['break_sec'] ?? 0);

            $workedMin    = (int)floor($workedSec / 60);
            $lateMin      = (int)floor($lateSec / 60);
            $undertimeMin = (int)floor($undertimeSec / 60);
            $breakMin     = (int)floor($breakSec / 60);

            // Simple readable status
            $statusLabel = !empty($it['time_in']) ? 'Present' : 'No Time In';

            fputcsv($out, [
                $it['username'],
                $it['user_department_id'],
                $it['user_contact'],

                $it['work_date'],

                timePart($it['time_in']),
                timePart($it['break_in']),
                timePart($it['break_out']),
                timePart($it['time_out']),

                $it['worked_hms'],
                $workedMin,

                $it['late_hms'],
                $lateMin,

                $it['undertime_hms'],
                $undertimeMin,

                $it['break_hms'],
                $breakMin,
                $it['attendance_source_label'],
                $it['time_in_address'] ?: '',
                $it['time_in_lat'] !== null ? $it['time_in_lat'] : '',
                $it['time_in_lng'] !== null ? $it['time_in_lng'] : '',
                $statusLabel,
                $tzName
            ]);
        }

        fclose($out);
        exit;
    }



    $res['success'] = true;
    $res['data'] = [
        'tz_name'       => $tzMeta['name'],
        'tz_offset'     => $tzMeta['offset_min'],
        'from_date'     => $from,
        'to_date'       => $to,
        'date'          => $from, // legacy
        'branch_scope'  => $allBranches ? 'all' : 'current',
        'present_count' => $presentCount,
        'total_worked'  => $totalWorked,
        'avg_worked'    => $avgWorked,
        'total_late'    => $totalLate,
        'total_undertime' => $totalUndertime,
        'total_break'   => $totalBreak,
        'late_absent_count' => $lateAbsentCount,
        'grace_before_late_min' => $graceBeforeLateMin,
        'late_absent_threshold_min' => $lateAbsentThresholdMin,
        'user_filter'   => $userFilter,
        'date_list'     => $dateList,
        'items'         => $items,
    ];
} catch (Throwable $e) {
    $res['error'] = $e->getMessage();
    http_response_code(400);
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($res);
