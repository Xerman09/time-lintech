<?php

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/attendance_source_helper.php';

$action = $_GET['action'] ?? $_POST['action'] ?? 'employees'; // employees | details | csv

/** ---------- Timezone helpers (same pattern as your attendance APIs) ---------- */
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
    }
    return null;
}
function fallbackTimezoneForBranch(int $branchId): string
{
    $map = [
        999 => 'America/Chicago', // sample Illinois
    ];
    return $map[$branchId] ?? 'Asia/Manila';
}
function pickTimezone(mysqli $conn, int $branchId): string
{
    $safe = ['America/Chicago', 'Asia/Manila'];
    $ov = isset($_GET['tz']) ? trim((string)$_GET['tz']) : '';
    if ($ov && in_array($ov, $safe, true)) return $ov;
    return fetchBranchTimezone($conn, $branchId) ?: fallbackTimezoneForBranch($branchId);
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
    @$conn->query("SET time_zone = '{$sign}{$hh}:{$mm}'");
    return ['name' => $tzName, 'offset_min' => intdiv($offs, 60)];
}

/** ---------- Common helpers ---------- */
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
function hms(int $sec): string
{
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}
function workedSeconds(array $r): int
{
    if (empty($r['time_in'])) return 0;
    $ti = strtotime($r['time_in']);
    $to = $r['time_out'] ? strtotime($r['time_out']) : $ti; // 0 if missing time_out
    if ($to < $ti) return 0;
    $base = $to - $ti;
    $brk  = 0;
    if (!empty($r['break_in'])) {
        $bi = strtotime($r['break_in']);
        $bo = !empty($r['break_out']) ? strtotime($r['break_out']) : $to;
        if ($bo > $bi) $brk = $bo - $bi;
    }
    return max(0, $base - $brk);
}
/** Build date range from month/year + cutoff ("first" -> 1-15, "second" -> 15-31) */
function cutoffRange(int $year, int $month, string $cutoff): array
{
    $last = (int)date('t', strtotime(sprintf('%04d-%02d-01', $year, $month)));
    if ($cutoff === 'first') {
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to   = sprintf('%04d-%02d-15', $year, $month);
    } else {
        // As requested: 15–31 (includes the 15th in both ranges)
        $from = sprintf('%04d-%02d-15', $year, $month);
        $to   = sprintf('%04d-%02d-%02d', $year, $month, $last);
    }
    return [$from, $to];
}

header('Content-Type: application/json; charset=utf-8');

$conn = getDatabaseConnection();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');
ensureAttendanceSourceColumn($conn);

try {
    $branchId = (int)($_SESSION['acc_no'] ?? 0);
    if ($branchId <= 0) throw new Exception('Not authenticated (branch missing).');

    $tzName = pickTimezone($conn, $branchId);
    $tzMeta = applyTimezone($conn, $tzName);

    if ($action === 'employees') {
        // Search + pagination
        $q     = trim((string)($_GET['q'] ?? ''));
        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        // Only current branch by default (users.acc_no == session acc_no)
        $cntSql = "SELECT COUNT(*) AS c
             FROM users u
             LEFT JOIN user_information ui ON ui.user_id = u.user_id
            WHERE u.acc_no = ?
              AND (   ? = ''
                   OR u.username     LIKE CONCAT('%', ?, '%')
                   OR ui.first_name  LIKE CONCAT('%', ?, '%')
                   OR ui.middle_name LIKE CONCAT('%', ?, '%')
                   OR ui.last_name   LIKE CONCAT('%', ?, '%') )";

        $stmt = $conn->prepare($cntSql);
        if (!$stmt) throw new Exception('Prepare failed (count): ' . $conn->error);
        $stmt->bind_param('isssss', $branchId, $q, $q, $q, $q, $q);  // <-- 6 params
        $stmt->execute();
        $total = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
        $stmt->close();

        $sql = "SELECT u.user_id, u.username, u.email, u.position, u.role, u.department_id,
               ui.first_name, ui.middle_name, ui.last_name, ui.suffix, ui.contact_number, ui.image
          FROM users u
          LEFT JOIN user_information ui ON ui.user_id = u.user_id
         WHERE u.acc_no = ?
           AND (   ? = ''
                OR u.username     LIKE CONCAT('%', ?, '%')
                OR ui.first_name  LIKE CONCAT('%', ?, '%')
                OR ui.middle_name LIKE CONCAT('%', ?, '%')
                OR ui.last_name   LIKE CONCAT('%', ?, '%') )
         ORDER BY ui.last_name ASC, ui.first_name ASC
         LIMIT ? OFFSET ?";

        $stmt = $conn->prepare($sql);
        if (!$stmt) throw new Exception('Prepare failed (list): ' . $conn->error);
        $stmt->bind_param('isssssii', $branchId, $q, $q, $q, $q, $q, $limit, $offset); // <-- 8 params
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();


        $items = [];
        foreach ($rows as $r) {
            $full = trim(
                ($r['first_name'] ?? '') .
                    ((($r['middle_name'] ?? '') !== '') ? ' ' . $r['middle_name'] : '') .
                    ((($r['last_name'] ?? '') !== '') ? ' ' . $r['last_name'] : '') .
                    ((($r['suffix'] ?? '') !== '') ? ' ' . $r['suffix'] : '')
            );
            if ($full === '') $full = 'User #' . $r['user_id'];
            $items[] = [
                'user_id'   => (int)$r['user_id'],
                'username'  => (string)($r['username'] ?? ''),
                'name'      => $full,
                'email'     => (string)($r['email'] ?? ''),
                'position'  => (string)($r['position'] ?? ''),
                'role'      => (string)($r['role'] ?? ''),
                'department_id' => isset($r['department_id']) ? (int)$r['department_id'] : null,
                'contact'   => (string)($r['contact_number'] ?? ''),
                'image'     => (string)($r['image'] ?? ''),
            ];
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'tz_name' => $tzMeta['name'],
                'tz_offset' => $tzMeta['offset_min'],
                'page' => $page,
                'pages' => (int)ceil($total / $limit),
                'total' => $total,
                'items' => $items
            ]
        ]);
        exit;
    }

    if ($action === 'details' || $action === 'csv') {
        $userId   = (int)($_GET['user_id'] ?? 0);
        if ($userId <= 0) throw new Exception('user_id required');

        // Month/Year + cutoff OR custom date range
        $mode    = $_GET['mode'] ?? 'cutoff'; // cutoff | custom
        $cutoff  = $_GET['cutoff'] ?? 'first'; // first | second
        $year    = (int)($_GET['year'] ?? (int)date('Y'));
        $month   = (int)($_GET['month'] ?? (int)date('m'));
        $dateFrom = $_GET['date_from'] ?? null;
        $dateTo   = $_GET['date_to'] ?? null;

        if ($mode === 'custom') {
            if (!$dateFrom || !$dateTo) throw new Exception('date_from and date_to required for custom mode');
        } else {
            [$dateFrom, $dateTo] = cutoffRange($year, $month, $cutoff === 'second' ? 'second' : 'first');
        }

        // Fetch user info
        $uSql = "SELECT u.user_id, u.username, u.email, u.position, u.role, u.department_id,
                        ui.first_name, ui.middle_name, ui.last_name, ui.suffix, ui.contact_number, ui.image
                   FROM users u
              LEFT JOIN user_information ui ON ui.user_id = u.user_id
                  WHERE u.user_id = ? AND u.acc_no = ?
                  LIMIT 1";
        $stmt = $conn->prepare($uSql);
        $stmt->bind_param('ii', $userId, $branchId);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$u) throw new Exception('User not found for current branch.');

        $full = trim(
            ($u['first_name'] ?? '') .
                ((($u['middle_name'] ?? '') !== '') ? ' ' . $u['middle_name'] : '') .
                ((($u['last_name'] ?? '') !== '') ? ' ' . $u['last_name'] : '') .
                ((($u['suffix'] ?? '') !== '') ? ' ' . $u['suffix'] : '')
        );
        if ($full === '') $full = 'User #' . $u['user_id'];

        // Attendance rows
        $sql = "SELECT *
                  FROM attendance_shift
                 WHERE branch_id = ?
                   AND user_id = ?
                   AND work_date BETWEEN ? AND ?
                 ORDER BY work_date ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iiss', $branchId, $userId, $dateFrom, $dateTo);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $items = [];
        $totalWorked = 0;
        foreach ($rows as $r) {
            $w = workedSeconds($r);
            $totalWorked += $w;
            $srcMeta = resolveAttendanceSource($r);
            $items[] = [
                'work_date'     => $r['work_date'],
                'time_in'       => $r['time_in'],
                'break_in'      => $r['break_in'],
                'break_out'     => $r['break_out'],
                'time_out'      => $r['time_out'],
                'time_in_ts'    => tsOrNull($r['time_in']),
                'break_in_ts'   => tsOrNull($r['break_in']),
                'break_out_ts'  => tsOrNull($r['break_out']),
                'time_out_ts'   => tsOrNull($r['time_out']),
                'worked_sec'    => $w,
                'worked_hms'    => hms($w),
                'attendance_source'       => $srcMeta['source'],
                'attendance_source_label' => $srcMeta['label'],
                'time_in_lat'      => isset($r['time_in_lat']) && $r['time_in_lat'] !== null ? (float)$r['time_in_lat'] : null,
                'time_in_lng'      => isset($r['time_in_lng']) && $r['time_in_lng'] !== null ? (float)$r['time_in_lng'] : null,
                'time_in_accuracy' => isset($r['time_in_accuracy']) && $r['time_in_accuracy'] !== null ? (float)$r['time_in_accuracy'] : null,
                'time_in_address'  => $r['time_in_address'] ?? null,
            ];
        }

        if ($action === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            $fname = sprintf(
                "employee_record_%s_%s_to_%s_%s.csv",
                preg_replace('/\s+/', '_', strtolower($full)),
                $dateFrom,
                $dateTo,
                str_replace('/', '-', $tzName)
            );
            header('Content-Disposition: attachment; filename="' . $fname . '"');

            $out = fopen('php://output', 'w');
            fputcsv($out, ['User ID', 'Username', 'Full Name', 'Email', 'Position', 'Role', 'Department ID', 'Contact', 'Timezone', 'From', 'To']);
            fputcsv($out, [
                $u['user_id'],
                $u['username'],
                $full,
                $u['email'],
                $u['position'],
                $u['role'],
                $u['department_id'],
                $u['contact_number'],
                $tzName,
                $dateFrom,
                $dateTo
            ]);
            fputcsv($out, []);
            fputcsv($out, ['Date', 'Attendance Source', 'Time In', 'Time In Location', 'Time In Lat', 'Time In Lng', 'Break In', 'Break Out', 'Time Out', 'Worked (HMS)', 'Worked (sec)']);
            foreach ($items as $it) {
                fputcsv($out, [
                    $it['work_date'],
                    $it['attendance_source_label'],
                    $it['time_in'] ?: '',
                    $it['time_in_address'] ?: '',
                    $it['time_in_lat'] !== null ? $it['time_in_lat'] : '',
                    $it['time_in_lng'] !== null ? $it['time_in_lng'] : '',
                    $it['break_in'] ?: '',
                    $it['break_out'] ?: '',
                    $it['time_out'] ?: '',
                    $it['worked_hms'],
                    $it['worked_sec'],
                ]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Summary', '', '', '', '', 'Total', hms($totalWorked), $totalWorked]);
            fclose($out);
            exit;
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'tz_name' => $tzMeta['name'],
                'tz_offset' => $tzMeta['offset_min'],
                'user' => [
                    'user_id' => (int)$u['user_id'],
                    'username' => (string)$u['username'],
                    'name' => $full,
                    'email' => (string)$u['email'],
                    'position' => (string)$u['position'],
                    'role' => (string)$u['role'],
                    'department_id' => isset($u['department_id']) ? (int)$u['department_id'] : null,
                    'contact' => (string)($u['contact_number'] ?? ''),
                ],
                'range' => [
                    'mode' => $mode,
                    'cutoff' => $cutoff,
                    'year' => $year,
                    'month' => $month,
                    'date_from' => $dateFrom,
                    'date_to' => $dateTo
                ],
                'total_worked' => $totalWorked,
                'total_worked_hms' => hms($totalWorked),
                'items' => $items
            ]
        ]);
        exit;
    }

    throw new Exception('Unknown action.');
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
