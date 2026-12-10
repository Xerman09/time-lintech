<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/attendance_source_helper.php';

/** ===== Timezone helpers ===== */
function fetchBranchTimezone(mysqli $conn, int $branchId): ?string {
    if ($branchId <= 0) return null;
    try {
        $stmt = $conn->prepare("SELECT timezone FROM branches WHERE id=? LIMIT 1");
        if (!$stmt) return null;
        $stmt->bind_param('i', $branchId);
        $stmt->execute();
        $tz = ($stmt->get_result()->fetch_assoc()['timezone'] ?? null);
        $stmt->close();
        if ($tz && trim($tz) !== '') return $tz;
    } catch (\Throwable $e) {}
    return null;
}
function fallbackTimezoneForBranch(int $branchId): string {
    $map = [
        999 => 'America/Chicago', // sample IL branch mapping
    ];
    return $map[$branchId] ?? 'Asia/Manila';
}
function pickTimezone(mysqli $conn, int $branchId): string {
    $safe = ['America/Chicago','Asia/Manila'];
    $ov = isset($_GET['tz']) ? trim((string)$_GET['tz']) : '';
    if ($ov && in_array($ov, $safe, true)) return $ov;
    return fetchBranchTimezone($conn, $branchId) ?: fallbackTimezoneForBranch($branchId);
}
function applyTimezone(mysqli $conn, string $tzName): array {
    date_default_timezone_set($tzName);
    $tz   = new DateTimeZone($tzName);
    $now  = new DateTime('now', $tz);
    $offs = $tz->getOffset($now);
    $sign = $offs >= 0 ? '+' : '-';
    $hh   = str_pad((string) intdiv(abs($offs), 3600), 2, '0', STR_PAD_LEFT);
    $mm   = str_pad((string) intdiv(abs($offs) % 3600, 60), 2, '0', STR_PAD_LEFT);
    @$conn->query("SET time_zone = '{$sign}{$hh}:{$mm}'");
    return ['name'=>$tzName,'offset_min'=>intdiv($offs,60)];
}

/** ===== Common helpers ===== */
function todayLocal(): string { return date('Y-m-d'); }
function tsOrNull(?string $s): ?int { if(!$s) return null; $t=strtotime($s); return $t===false?null:$t; }
function hms(int $sec): string {
    $h=intdiv($sec,3600); $m=intdiv($sec%3600,60); $s=$sec%60;
    return sprintf('%02d:%02d:%02d',$h,$m,$s);
}
function workedSecondsRow(array $r, string $selectedDate): int {
    if (empty($r['time_in'])) return 0;

    $ti = strtotime($r['time_in']);
    $isToday = ($selectedDate === todayLocal());

    // For today: use "now" if time_out missing. For past dates: don't count if no time_out (0).
    if (!empty($r['time_out'])) {
        $to = strtotime($r['time_out']);
    } else {
        $to = $isToday ? time() : $ti;
    }
    if ($to <= $ti) return 0;

    $base = $to - $ti;
    $brk  = 0;
    if (!empty($r['break_in'])) {
        $bi = strtotime($r['break_in']);
        $bo = !empty($r['break_out']) ? strtotime($r['break_out']) : ($isToday ? $to : $bi);
        if ($bo > $bi) $brk = $bo - $bi;
    }
    return max(0, $base - $brk);
}
function computeStatus(?array $a): string {
    if (!$a || empty($a['id'])) return 'Absent';
    $ti = !empty($a['time_in']);
    $to = !empty($a['time_out']);
    $bi = !empty($a['break_in']);
    $bo = !empty($a['break_out']);
    if ($to) return 'Completed';
    if ($bi && !$bo) return 'On Break';
    if ($ti && !$to && (!$bi || $bo)) return 'Working';
    if ($ti && !$to) return 'Present';
    return 'Present';
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = getDatabaseConnection();
    $conn->set_charset('utf8mb4');
    ensureAttendanceSourceColumn($conn);

    $branchId = (int)($_SESSION['acc_no'] ?? 0);
    if ($branchId <= 0) throw new Exception('Not authenticated (branch missing).');

    $tzName = pickTimezone($conn, $branchId);
    $tzMeta = applyTimezone($conn, $tzName);

    $action = $_GET['action'] ?? $_POST['action'] ?? 'list';
    $date   = $_GET['date'] ?? todayLocal(); // 'YYYY-MM-DD'
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = todayLocal();

    // Common search filters
    $q     = trim((string)($_GET['q'] ?? ''));
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 20)));
    $offset= ($page-1)*$limit;

    if ($action === 'list' || $action === 'csv') {
        // Count users in branch filtered by search (attendance is left-joined later)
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
        if (!$stmt) throw new Exception('Prepare failed (count): '.$conn->error);
        $stmt->bind_param('isssss', $branchId, $q, $q, $q, $q, $q);
        $stmt->execute();
        $total = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
        $stmt->close();

        // List users + attendance for given date
        $sql = "SELECT u.user_id, u.username, u.email, u.position, u.role, u.department_id,
                       ui.first_name, ui.middle_name, ui.last_name, ui.suffix, ui.contact_number,
                       a.id AS att_id, a.work_date, a.time_in, a.break_in, a.break_out, a.time_out,
                       a.time_in_lat, a.time_in_lng, a.time_in_address, a.attendance_source
                  FROM users u
             LEFT JOIN user_information ui ON ui.user_id = u.user_id
             LEFT JOIN attendance_shift a
                    ON a.user_id = u.user_id
                   AND a.branch_id = ?
                   AND a.work_date = ?
                 WHERE u.acc_no = ?
                   AND (   ? = ''
                        OR u.username     LIKE CONCAT('%', ?, '%')
                        OR ui.first_name  LIKE CONCAT('%', ?, '%')
                        OR ui.middle_name LIKE CONCAT('%', ?, '%')
                        OR ui.last_name   LIKE CONCAT('%', ?, '%') )
                 ORDER BY ui.last_name ASC, ui.first_name ASC
                 LIMIT ? OFFSET ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) throw new Exception('Prepare failed (list): '.$conn->error);
        $stmt->bind_param('isisssssii', $branchId, $date, $branchId, $q, $q, $q, $q, $q, $limit, $offset);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Build items + summary
        $items = [];
        $sum = ['Absent'=>0,'Working'=>0,'On Break'=>0,'Completed'=>0,'Present'=>0];
        foreach ($rows as $r) {
            $full = trim(
                ($r['first_name'] ?? '') .
                ((($r['middle_name'] ?? '') !== '') ? ' '.$r['middle_name'] : '') .
                ((($r['last_name'] ?? '') !== '') ? ' '.$r['last_name'] : '') .
                ((($r['suffix'] ?? '') !== '') ? ' '.$r['suffix'] : '')
            );
            if ($full === '') $full = 'User #'.$r['user_id'];

            $att = [
                'id'                => $r['att_id'],
                'work_date'         => $r['work_date'],
                'time_in'           => $r['time_in'],
                'break_in'          => $r['break_in'],
                'break_out'         => $r['break_out'],
                'time_out'          => $r['time_out'],
                'time_in_lat'       => $r['time_in_lat'],
                'time_in_lng'       => $r['time_in_lng'],
                'time_in_address'   => $r['time_in_address'],
                'attendance_source' => $r['attendance_source'],
            ];
            $srcMeta = resolveAttendanceSource($att);
            $status = computeStatus([
                'id'=>$att['id'],
                'time_in'=>$att['time_in'],
                'break_in'=>$att['break_in'],
                'break_out'=>$att['break_out'],
                'time_out'=>$att['time_out'],
            ]);
            if (isset($sum[$status])) $sum[$status]++;

            $worked = $att['id'] ? workedSecondsRow($att, $date) : 0;

            $items[] = [
                'user_id'   => (int)$r['user_id'],
                'name'      => $full,
                'username'  => (string)($r['username'] ?? ''),
                'email'     => (string)($r['email'] ?? ''),
                'position'  => (string)($r['position'] ?? ''),
                'status'    => $status,
                'work_date' => $att['work_date'],
                'time_in'   => $att['time_in'],
                'break_in'  => $att['break_in'],
                'break_out' => $att['break_out'],
                'time_out'  => $att['time_out'],
                'worked_sec'=> $worked,
                'worked_hms'=> hms($worked),
                'attendance_source'       => $srcMeta['source'],
                'attendance_source_label' => $srcMeta['label'],
                'time_in_address'         => $r['time_in_address'] ?? null,
                'time_in_lat'             => $r['time_in_lat'] !== null ? (float)$r['time_in_lat'] : null,
                'time_in_lng'             => $r['time_in_lng'] !== null ? (float)$r['time_in_lng'] : null,
            ];
        }

        if ($action === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            $fname = sprintf("daily_attendance_%s_%s.csv", $date, str_replace('/','-',$tzName));
            header('Content-Disposition: attachment; filename="'.$fname.'"');

            $out = fopen('php://output','w');
            fputcsv($out, ['Date',$date,'Timezone',$tzName]);
            fputcsv($out, []);
            fputcsv($out, ['Name','Username','Email','Position','Status','Attendance Source','Time In','Break In','Break Out','Time Out','Worked (HMS)','Worked (sec)']);
            foreach ($items as $it) {
                fputcsv($out, [
                    $it['name'], $it['username'], $it['email'], $it['position'], $it['status'],
                    $it['attendance_source_label'],
                    $it['time_in'] ?: '', $it['break_in'] ?: '', $it['break_out'] ?: '', $it['time_out'] ?: '',
                    $it['worked_hms'], $it['worked_sec']
                ]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Summary']);
            foreach ($sum as $k=>$v) fputcsv($out, [$k, $v]);
            fclose($out);
            exit;
        }

        echo json_encode([
            'success'=>true,
            'data'=>[
                'tz_name'=>$tzMeta['name'],
                'tz_offset'=>$tzMeta['offset_min'],
                'date'=>$date,
                'summary'=>$sum,
                'page'=>$page,
                'pages'=>(int)ceil($total/$limit),
                'total'=>$total,
                'items'=>$items
            ]
        ]);
        exit;
    }

    throw new Exception('Unknown action.');
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
