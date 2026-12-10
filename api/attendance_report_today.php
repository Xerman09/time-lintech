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
    } catch (\Throwable $e) { /* ignore */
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
    $mm   = str_pad((string) intdiv(abs($offs) % 3600, 60), 2, '0', STR_PAD_LEFT);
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

function computeWorkedSecondsRow(array $row): int
{
    if (empty($row['time_in'])) return 0;
    $ti = strtotime($row['time_in']);
    $to = $row['time_out'] ? strtotime($row['time_out']) : $ti; // if not timed out, 0 for report
    if ($to < $ti) return 0;

    $base = $to - $ti;
    $breakDur = 0;
    if (!empty($row['break_in'])) {
        $bi = strtotime($row['break_in']);
        $bo = !empty($row['break_out']) ? strtotime($row['break_out']) : $to;
        if ($bo > $bi) $breakDur = $bo - $bi;
    }
    return max(0, $base - $breakDur);
}
function hms(int $sec): string
{
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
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

    // Report date (default = today in chosen TZ)
    $date = $_GET['date'] ?? todayLocal();
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) throw new Exception('Invalid date.');

    // Optional: show all branches? (default: current branch only)
    $allBranches = (int)($_GET['all'] ?? 0) === 1;
    $sourceFilter = normalizeAttendanceSource($_GET['source'] ?? null);
    $srcExpr = attendanceSourceSqlExpr('a');

    /**
     * JOIN model (based on your schema):
     * - attendance_shift a      (has: user_id, branch_id, work_date, time_* fields)
     * - users u                 (PK: user_id, has: acc_no(branch), username, email, etc.)
     * - user_information ui     (PK: user_id, has: first_name, middle_name, last_name, suffix, contact_number, etc.)
     *
     * We build a nice full_name with blank-safe concatenation.
     */
    $sql = "
        SELECT
            a.*,
            u.acc_no                 AS user_branch_acc_no,
            u.username               AS username,
            COALESCE(u.email, ui.email) AS user_email,
            u.role                   AS user_role,
            u.position               AS user_position,
            u.department_id          AS user_department_id,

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
        LEFT JOIN users u            ON u.user_id = a.user_id
        LEFT JOIN user_information ui ON ui.user_id = a.user_id
        WHERE a.work_date = ?
          " . ($allBranches ? "" : " AND a.branch_id = ? ") . "
          " . ($sourceFilter !== null ? " AND ({$srcExpr}) = ? " : "") . "
        ORDER BY full_name ASC, a.user_id ASC
    ";

    $bindTypes = 's';
    $bindParams = [$date];
    if (!$allBranches) {
        $bindTypes .= 'i';
        $bindParams[] = $branchId;
    }
    if ($sourceFilter !== null) {
        $bindTypes .= 's';
        $bindParams[] = $sourceFilter;
    }
    $stmt = $conn->prepare($sql);
    if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);
    $stmt->bind_param($bindTypes, ...$bindParams);

    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $items = [];
    $presentCount = 0;
    $totalWorked = 0;

    foreach ($rows as $r) {
        $worked = computeWorkedSecondsRow($r);
        if (!empty($r['time_in'])) $presentCount++;
        $totalWorked += $worked;

        // Fall back name if empty
        $fullName = trim((string)($r['full_name'] ?? ''));
        if ($fullName === '') $fullName = 'User #' . (int)$r['user_id'];

        $srcMeta = resolveAttendanceSource($r);

        $items[] = [
            'id'            => (int)$r['id'],
            'branch_id'     => (int)$r['branch_id'],
            'user_id'       => (int)$r['user_id'],
            'username'      => (string)($r['username'] ?? ''),
            'user_name'     => $fullName,
            'user_email'    => (string)($r['user_email'] ?? ''),
            'user_role'     => (string)($r['user_role'] ?? ''),
            'user_position' => (string)($r['user_position'] ?? ''),
            'user_department_id' => isset($r['user_department_id']) ? (int)$r['user_department_id'] : null,
            'user_contact'  => (string)($r['contact_number'] ?? ''),
            'user_image'    => (string)($r['image'] ?? ''),

            'work_date'     => $r['work_date'],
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
            'attendance_source'       => $srcMeta['source'],
            'attendance_source_label' => $srcMeta['label'],
            'time_in_lat'      => isset($r['time_in_lat']) && $r['time_in_lat'] !== null ? (float)$r['time_in_lat'] : null,
            'time_in_lng'      => isset($r['time_in_lng']) && $r['time_in_lng'] !== null ? (float)$r['time_in_lng'] : null,
            'time_in_accuracy' => isset($r['time_in_accuracy']) && $r['time_in_accuracy'] !== null ? (float)$r['time_in_accuracy'] : null,
            'time_in_address'  => $r['time_in_address'] ?? null,
        ];
    }

    $avgWorked = $presentCount > 0 ? (int)floor($totalWorked / $presentCount) : 0;

    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        $fname = sprintf("attendance_%s_%s.csv", $date, str_replace('/', '-', $tzName));
        header('Content-Disposition: attachment; filename="' . $fname . '"');

        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'Branch ID',
            'User ID',
            'Username',
            'Full Name',
            'Email',
            'Role',
            'Position',
            'Department ID',
            'Contact',
            'Work Date',
            'Time In',
            'Break In',
            'Break Out',
            'Time Out',
            'Worked (HMS)',
            'Worked (sec)',
            'Attendance Source',
            'Time In Address',
            'Time In Lat',
            'Time In Lng',
            'Timezone'
        ]);
        foreach ($items as $it) {
            fputcsv($out, [
                $it['branch_id'],
                $it['user_id'],
                $it['username'],
                $it['user_name'],
                $it['user_email'],
                $it['user_role'],
                $it['user_position'],
                $it['user_department_id'],
                $it['user_contact'],

                $it['work_date'],
                $it['time_in'] ?: '',
                $it['break_in'] ?: '',
                $it['break_out'] ?: '',
                $it['time_out'] ?: '',

                $it['worked_hms'],
                $it['worked_sec'],
                $it['attendance_source_label'],
                $it['time_in_address'] ?: '',
                $it['time_in_lat'] !== null ? $it['time_in_lat'] : '',
                $it['time_in_lng'] !== null ? $it['time_in_lng'] : '',
                $tzName
            ]);
        }
        fputcsv($out, []);
        fputcsv($out, ['Summary', '', '', '', '', '', '', 'Present', $presentCount]);
        fputcsv($out, ['', '', '', '', '', '', '', 'Total Worked (HMS)', hms($totalWorked)]);
        fputcsv($out, ['', '', '', '', '', '', '', 'Avg Worked (HMS)', hms($avgWorked)]);
        fclose($out);
        exit;
    }

    $res['success'] = true;
    $res['data'] = [
        'tz_name'       => $tzMeta['name'],
        'tz_offset'     => $tzMeta['offset_min'],
        'date'          => $date,
        'branch_scope'  => $allBranches ? 'all' : 'current',
        'present_count' => $presentCount,
        'total_worked'  => $totalWorked,
        'avg_worked'    => $avgWorked,
        'items'         => $items,
    ];
} catch (Throwable $e) {
    $res['error'] = $e->getMessage();
    http_response_code(400);
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($res);
