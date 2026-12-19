<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/function.php';
require_once __DIR__ . '/../modules/dtr_xlsx_builder.php';

function dtr_json_out(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($payload);
    exit;
}

function dtr_pick_timezone(mysqli $conn, int $branchId): string
{
    $safeList = ['America/Chicago', 'Asia/Manila'];
    $override = isset($_GET['tz']) ? trim((string)$_GET['tz']) : '';
    if ($override && in_array($override, $safeList, true)) {
        return $override;
    }

    try {
        $stmt = $conn->prepare("SELECT timezone FROM branches WHERE id=? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $branchId);
            $stmt->execute();
            $tz = ($stmt->get_result()->fetch_assoc()['timezone'] ?? null);
            $stmt->close();
            if ($tz && trim((string)$tz) !== '') {
                return trim((string)$tz);
            }
        }
    } catch (\Throwable $ignored) {}

    $map = [
        1   => 'America/Chicago',
        999 => 'America/Chicago',
    ];
    return $map[$branchId] ?? 'Asia/Manila';
}

function dtr_apply_timezone(mysqli $conn, string $tzName): array
{
    date_default_timezone_set($tzName);
    $tz   = new DateTimeZone($tzName);
    $now  = new DateTime('now', $tz);
    $offs = $tz->getOffset($now);
    $sign = $offs >= 0 ? '+' : '-';
    $hh   = str_pad((string)intdiv(abs($offs), 3600), 2, '0', STR_PAD_LEFT);
    $mm   = str_pad((string)intdiv(abs($offs) % 3600, 60), 2, '0', STR_PAD_LEFT);
    @$conn->query("SET time_zone = '{$sign}{$hh}:{$mm}'");
    return ['name' => $tzName, 'offset_min' => intdiv($offs, 60)];
}

function dtr_format_hms(int $sec): string
{
    $sec = max(0, $sec);
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return sprintf('%d:%02d:%02d', $h, $m, $s);
}

function dtr_extract_time(?string $sqlDt): string
{
    if (!$sqlDt) return '';
    $ts = strtotime($sqlDt);
    if ($ts === false) return '';
    return date('G:i:s', $ts);
}

/**
 * Count working days in the month of $refDate (YYYY-MM-DD).
 * Uses user's weekly schedule rest days if configured, otherwise defaults to Mon–Fri (1..5).
 */
function dtr_count_working_days_in_month(mysqli $conn, string $userId, string $refDate): int
{
    $restDays = [6, 7]; // Default: Sat & Sun are rest days
    try {
        $stmt = $conn->prepare("SELECT day_of_week, is_rest_day FROM user_weekly_schedule WHERE user_id=?");
        if ($stmt) {
            $stmt->bind_param('s', $userId);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            if (count($rows) > 0) {
                $schedRest = [];
                foreach ($rows as $r) {
                    if ((int)$r['is_rest_day'] === 1) {
                        $schedRest[] = (int)$r['day_of_week'];
                    }
                }
                if (count($schedRest) > 0 && count($schedRest) < 7) {
                    $restDays = $schedRest;
                }
            }
        }
    } catch (\Throwable $ignored) {}

    $year  = (int)substr($refDate, 0, 4);
    $month = (int)substr($refDate, 5, 2);
    $daysInMonth = (int)date('t', mktime(0, 0, 0, $month, 1, $year));

    $working = 0;
    for ($d = 1; $d <= $daysInMonth; $d++) {
        $dow = (int)date('N', mktime(0, 0, 0, $month, $d, $year)); // 1=Mon..7=Sun
        if (!in_array($dow, $restDays, true)) {
            $working++;
        }
    }
    return max(1, $working);
}

function dtr_read_json_input(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $dec = json_decode($raw, true);
        if (is_array($dec)) return $dec;
    }
    if (!empty($_POST['payload'])) {
        $dec = json_decode((string)$_POST['payload'], true);
        if (is_array($dec)) return $dec;
    }
    return $_POST;
}

try {
    $branchId = (int)($_SESSION['acc_no'] ?? $_SESSION['account'] ?? 0);
    $actorId  = (string)($_SESSION['user_id_crm'] ?? ($_SESSION['id'] ?? ''));

    if ($branchId <= 0 || $actorId === '') {
        dtr_json_out(['success' => false, 'data' => null, 'error' => 'Not authenticated. Please sign in again.'], 401);
    }
    if (!can_access_dtr_generator()) {
        dtr_json_out(['success' => false, 'data' => null, 'error' => 'Forbidden. Your role is not allowed to access DTR Generator.'], 403);
    }

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');

    $tzName = dtr_pick_timezone($conn, $branchId);
    $tzMeta = dtr_apply_timezone($conn, $tzName);

    $action = trim((string)($_GET['action'] ?? $_POST['action'] ?? 'employees'));

    // Check optional columns safely
    $hasUserNameCols = false;
    $hasSalaryCol = false;
    $hasPartTimeCol = false;
    $hasFlexTimeCol = false;
    try {
        $c1 = $conn->query("SHOW COLUMNS FROM `users` LIKE 'first_name'");
        $hasUserNameCols = ($c1 && $c1->num_rows > 0);
        $c2 = $conn->query("SHOW COLUMNS FROM `users` LIKE 'monthly_salary'");
        $hasSalaryCol = ($c2 && $c2->num_rows > 0);
        $c3 = $conn->query("SHOW COLUMNS FROM `users` LIKE 'is_part_time'");
        $hasPartTimeCol = ($c3 && $c3->num_rows > 0);
        $c4 = $conn->query("SHOW COLUMNS FROM `users` LIKE 'is_flexible_time'");
        $hasFlexTimeCol = ($c4 && $c4->num_rows > 0);
    } catch (\Throwable $ignored) {}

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
    $salarySelect   = $hasSalaryCol   ? "u.monthly_salary"   : "NULL AS monthly_salary";
    $partTimeSelect = $hasPartTimeCol ? "u.is_part_time"     : "0 AS is_part_time";
    $flexTimeSelect = $hasFlexTimeCol ? "u.is_flexible_time" : "0 AS is_flexible_time";

    switch ($action) {
        // ---------- List branch employees ----------
        case 'employees': {
            $sql = "
                SELECT
                    u.user_id,
                    u.username,
                    u.department_id,
                    {$salarySelect},
                    {$partTimeSelect},
                    {$flexTimeSelect},
                    COALESCE(d.dept_name, '') AS dept_name,
                    {$fullNameSql} AS full_name
                FROM users u
                LEFT JOIN user_information ui ON ui.user_id = u.user_id
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE u.acc_no = ?
                ORDER BY full_name ASC, u.username ASC
            ";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $branchId);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $employees = [];
            foreach ($rows as $r) {
                $name = trim((string)($r['full_name'] ?? ''));
                if ($name === '') $name = (string)($r['username'] ?: ('User #' . $r['user_id']));
                $employees[] = [
                    'user_id'          => (string)$r['user_id'],
                    'username'         => (string)($r['username'] ?? ''),
                    'full_name'        => $name,
                    'dept_name'        => (string)($r['dept_name'] ?? ''),
                    'department_id'    => $r['department_id'] !== null ? (int)$r['department_id'] : null,
                    'monthly_salary'   => ($r['monthly_salary'] !== null && $r['monthly_salary'] !== '') ? (float)$r['monthly_salary'] : null,
                    'is_part_time'     => (int)($r['is_part_time'] ?? 0) === 1 ? 1 : 0,
                    'is_flexible_time' => (int)($r['is_flexible_time'] ?? 0) === 1 ? 1 : 0,
                ];
            }

            dtr_json_out([
                'success' => true,
                'data'    => [
                    'tz_name'      => $tzMeta['name'],
                    'company_name' => strtoupper(get_system_company_name()),
                    'employees'    => $employees,
                ],
                'error'   => null,
            ]);
        }

        // ---------- Generate DTR dataset for selected employee & range ----------
        case 'generate': {
            $userId        = trim((string)($_GET['user_id'] ?? ''));
            $dateFrom      = trim((string)($_GET['date_from'] ?? ''));
            $dateTo        = trim((string)($_GET['date_to'] ?? ''));
            $allowedBreak  = max(0, (int)($_GET['allowed_break'] ?? 60));
            $breakGrace    = max(0, (int)($_GET['break_grace'] ?? 5));
            $shiftHours    = max(1, min(24, (float)($_GET['shift_hours'] ?? 8)));
            $defaultTimeIn = trim((string)($_GET['default_time_in'] ?? ''));
            $lateGrace     = max(0, (int)($_GET['late_grace'] ?? 0));

            if ($defaultTimeIn !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $defaultTimeIn)) {
                $defaultTimeIn = '';
            }

            if ($userId === '') {
                throw new Exception('Please select an employee.');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                throw new Exception('Valid Date From and Date To (YYYY-MM-DD) are required.');
            }
            if ($dateFrom > $dateTo) {
                [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
            }

            // Fetch employee info
            $uSql = "
                SELECT
                    u.user_id,
                    u.username,
                    u.department_id,
                    {$salarySelect},
                    {$partTimeSelect},
                    {$flexTimeSelect},
                    COALESCE(d.dept_name, '') AS dept_name,
                    {$fullNameSql} AS full_name
                FROM users u
                LEFT JOIN user_information ui ON ui.user_id = u.user_id
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE u.user_id = ? AND u.acc_no = ?
                LIMIT 1
            ";
            $uStmt = $conn->prepare($uSql);
            $uStmt->bind_param('si', $userId, $branchId);
            $uStmt->execute();
            $emp = $uStmt->get_result()->fetch_assoc();
            $uStmt->close();

            if (!$emp) {
                throw new Exception('Selected employee not found in this branch.');
            }

            $empName = trim((string)($emp['full_name'] ?? ''));
            if ($empName === '') $empName = (string)($emp['username'] ?: ('User #' . $emp['user_id']));
            $empUsername   = (string)($emp['username'] ?? '');
            $empDeptId     = $emp['department_id'] !== null ? (int)$emp['department_id'] : null;
            $rate          = ($emp['monthly_salary'] !== null && $emp['monthly_salary'] !== '') ? (float)$emp['monthly_salary'] : 0.0;
            $empIsPartTime = (int)($emp['is_part_time'] ?? 0) === 1;
            $empIsFlexTime = (int)($emp['is_flexible_time'] ?? 0) === 1;
            $empIsExempt   = ($empIsPartTime || $empIsFlexTime);

            // Fetch user's weekly schedule for per-day scheduled time_in (used for Late Minutes)
            $weeklySched = [];
            try {
                $scStmt = $conn->prepare("
                    SELECT day_of_week, is_rest_day, TIME_FORMAT(time_in, '%H:%i') AS sched_in
                    FROM user_weekly_schedule
                    WHERE user_id = ?
                ");
                if ($scStmt) {
                    $scStmt->bind_param('s', $userId);
                    $scStmt->execute();
                    foreach ($scStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $sr) {
                        $weeklySched[(int)$sr['day_of_week']] = [
                            'is_rest_day' => (int)$sr['is_rest_day'] === 1,
                            'sched_in'    => !empty($sr['sched_in']) ? (string)$sr['sched_in'] : '',
                        ];
                    }
                    $scStmt->close();
                }
            } catch (\Throwable $ignored) {}

            // Fetch attendance_shift rows in range
            $aStmt = $conn->prepare("
                SELECT id, work_date, time_in, break_in, break_out, time_out
                FROM attendance_shift
                WHERE branch_id = ? AND user_id = ? AND work_date BETWEEN ? AND ?
                ORDER BY work_date ASC, id ASC
            ");
            $aStmt->bind_param('isss', $branchId, $userId, $dateFrom, $dateTo);
            $aStmt->execute();
            $attRows = $aStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $aStmt->close();

            $dtrRows = [];
            $workedDates = [];
            $totalOverbreak = 0;
            $totalLateMin = 0;

            foreach ($attRows as $r) {
                // Skip rows with no time_in at all
                if (empty($r['time_in'])) continue;

                $wd = (string)$r['work_date'];
                $workedDates[$wd] = true;

                $tiTs = strtotime((string)$r['time_in']);
                $toTs = !empty($r['time_out']) ? strtotime((string)$r['time_out']) : false;
                $biTs = !empty($r['break_in']) ? strtotime((string)$r['break_in']) : false;
                $boTs = !empty($r['break_out']) ? strtotime((string)$r['break_out']) : false;

                $breakSec = 0;
                if ($biTs !== false) {
                    $bEnd = ($boTs !== false) ? $boTs : ($toTs !== false ? $toTs : false);
                    if ($bEnd !== false && $bEnd > $biTs) {
                        $breakSec = $bEnd - $biTs;
                    }
                }

                $workedSec = 0;
                if ($tiTs !== false && $toTs !== false && $toTs >= $tiTs) {
                    $workedSec = max(0, ($toTs - $tiTs) - $breakSec);
                }

                // Compute Late Minutes based on user's weekly schedule time_in (or fallback default_time_in).
                // Part-Time and Flexible-Time employees are exempt from late & break deductions;
                // every day with a Time In counts as 1 full day.
                $dow = (int)date('N', strtotime($wd));
                $daySched = $weeklySched[$dow] ?? null;
                $isSchedRest = $daySched && !empty($daySched['is_rest_day']);
                $userSchedIn = (!$isSchedRest && $daySched && !empty($daySched['sched_in'])) ? $daySched['sched_in'] : '';
                $effectiveSchedIn = (!$empIsExempt && !$isSchedRest) ? ($userSchedIn !== '' ? $userSchedIn : $defaultTimeIn) : '';

                $lateSec = 0;
                if (!$empIsExempt && $effectiveSchedIn !== '' && $tiTs !== false) {
                    $schedInFull = strlen($effectiveSchedIn) === 5 ? ($effectiveSchedIn . ':00') : $effectiveSchedIn;
                    $schedTs = strtotime($wd . ' ' . $schedInFull);
                    if ($schedTs !== false) {
                        $diff = $tiTs - $schedTs - ($lateGrace * 60);
                        if ($diff > 0) {
                            $lateSec = $diff;
                        }
                    }
                }
                $lateMin = $empIsExempt ? 0 : intdiv($lateSec, 60);
                $totalLateMin += $lateMin;

                $workedMin = intdiv($workedSec, 60);
                $breakMin  = intdiv($breakSec, 60);
                $obMin     = $empIsExempt ? 0 : (($breakMin > ($allowedBreak + $breakGrace)) ? ($breakMin - $allowedBreak) : 0);
                $totalOverbreak += $obMin;

                $dtrRows[] = [
                    'type'          => 'work',
                    'attendance_id' => (int)$r['id'],
                    'username'      => $empUsername,
                    'work_date'     => $wd,
                    'time_in'       => dtr_extract_time($r['time_in']),
                    'time_in_sql'   => (string)$r['time_in'],
                    'sched_time_in' => $userSchedIn,
                    'is_sched_rest' => $isSchedRest ? 1 : 0,
                    'break_in'      => dtr_extract_time($r['break_in']),
                    'break_out'     => dtr_extract_time($r['break_out']),
                    'time_out'      => dtr_extract_time($r['time_out']),
                    'worked_sec'    => $workedSec,
                    'worked_hms'    => dtr_format_hms($workedSec),
                    'worked_min'    => $workedMin,
                    'break_sec'     => $breakSec,
                    'break_hms'     => dtr_format_hms($breakSec),
                    'break_min'     => $breakMin,
                    'late_sec'      => $lateSec,
                    'late_min'      => $lateMin,
                    'overbreak_min' => $obMin,
                    'holiday_label' => '',
                ];
            }

            // Auto-include Paid holidays from `holidays` table that fall in range and aren't already worked
            try {
                $holHasIsPaid = false;
                $holHasBranch = false;
                $hc1 = $conn->query("SHOW COLUMNS FROM `holidays` LIKE 'is_paid'");
                if ($hc1 && $hc1->num_rows > 0) $holHasIsPaid = true;
                $hc2 = $conn->query("SHOW COLUMNS FROM `holidays` LIKE 'branch_id'");
                if ($hc2 && $hc2->num_rows > 0) $holHasBranch = true;

                $paidClause   = $holHasIsPaid ? "COALESCE(is_paid, 1) = 1" : "type = 'Regular'";
                $branchClause = $holHasBranch ? " AND (branch_id IS NULL OR branch_id = ?)" : "";
                $deptClause   = ($empDeptId !== null) ? " AND (department_id IS NULL OR department_id = ?)" : " AND department_id IS NULL";

                $hSql = "
                    SELECT holiday_date, holiday_name
                    FROM holidays
                    WHERE holiday_date BETWEEN ? AND ?
                      AND {$paidClause}
                      {$branchClause}
                      {$deptClause}
                    ORDER BY holiday_date ASC
                ";
                $hStmt = $conn->prepare($hSql);
                if ($hStmt) {
                    $hTypes  = 'ss';
                    $hParams = [$dateFrom, $dateTo];
                    if ($holHasBranch) {
                        $hTypes   .= 'i';
                        $hParams[] = $branchId;
                    }
                    if ($empDeptId !== null) {
                        $hTypes   .= 'i';
                        $hParams[] = $empDeptId;
                    }
                    $hStmt->bind_param($hTypes, ...$hParams);
                    $hStmt->execute();
                    $hols = $hStmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    $hStmt->close();
                    foreach ($hols as $h) {
                        $hDate = (string)$h['holiday_date'];
                        if (!isset($workedDates[$hDate])) {
                            $workedDates[$hDate] = true;
                            $dtrRows[] = [
                                'type'          => 'holiday',
                                'attendance_id' => 0,
                                'username'      => $empUsername,
                                'work_date'     => $hDate,
                                'time_in'       => '',
                                'time_in_sql'   => '',
                                'sched_time_in' => '',
                                'is_sched_rest' => 0,
                                'break_in'      => '',
                                'break_out'     => '',
                                'time_out'      => '',
                                'worked_sec'    => 0,
                                'worked_hms'    => '',
                                'worked_min'    => 0,
                                'break_sec'     => 0,
                                'break_hms'     => '',
                                'break_min'     => 0,
                                'late_sec'      => 0,
                                'late_min'      => 0,
                                'overbreak_min' => 0,
                                'holiday_label' => strtoupper(trim((string)$h['holiday_name'])),
                            ];
                        }
                    }
                }
            } catch (\Throwable $ignored) {}

            $noOfDays   = dtr_count_working_days_in_month($conn, $userId, $dateFrom);
            $daysWork   = count($dtrRows);
            $perDay     = $noOfDays > 0 ? ($rate / $noOfDays) : 0.0;
            $amount     = $perDay * $daysWork;
            $perMinRate = $shiftHours > 0 ? round($perDay / ($shiftHours * 60), 2) : 0.0;
            $deduction  = $empIsExempt ? 0.0 : round($totalOverbreak * $perMinRate, 2);

            dtr_json_out([
                'success' => true,
                'data'    => [
                    'tz_name'   => $tzMeta['name'],
                    'date_from' => $dateFrom,
                    'date_to'   => $dateTo,
                    'employee'  => [
                        'user_id'             => (string)$emp['user_id'],
                        'username'            => $empUsername,
                        'full_name'           => $empName,
                        'dept_name'           => (string)($emp['dept_name'] ?? ''),
                        'monthly_salary'      => $rate,
                        'is_part_time'        => $empIsPartTime ? 1 : 0,
                        'is_flexible_time'    => $empIsFlexTime ? 1 : 0,
                        'is_exempt_deduction' => $empIsExempt ? 1 : 0,
                    ],
                    'rows'      => $dtrRows,
                    'defaults'  => [
                        'no_of_days'      => $noOfDays,
                        'days_work'       => $daysWork,
                        'rate'            => round($rate, 2),
                        'per_day'         => round($perDay, 2),
                        'amount'          => round($amount, 2),
                        'per_min_rate'    => $perMinRate,
                        'total_late_min'  => $totalLateMin,
                        'total_overbreak' => $totalOverbreak,
                        'deduction'       => $deduction,
                        'company_label'   => strtoupper(get_system_company_name()),
                        'allowed_break'   => $allowedBreak,
                        'break_grace'     => $breakGrace,
                        'late_grace'      => $lateGrace,
                        'default_time_in' => $defaultTimeIn,
                        'shift_hours'     => $shiftHours,
                    ],
                ],
                'error'   => null,
            ]);
        }

        // ---------- Export XLSX with live Excel formulas ----------
        case 'export_xlsx': {
            $payload = dtr_read_json_input();
            if (empty($payload['summary'])) {
                throw new Exception('Missing DTR payload for Excel export.');
            }

            $usernameSafe = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)($payload['username'] ?? 'employee'));
            $fromSafe     = preg_replace('/[^0-9-]/', '', (string)($payload['date_from'] ?? date('Y-m-d')));
            $toSafe       = preg_replace('/[^0-9-]/', '', (string)($payload['date_to'] ?? date('Y-m-d')));
            $filename     = "DTR_{$usernameSafe}_{$fromSafe}_to_{$toSafe}.xlsx";

            $binary = dtr_build_xlsx_binary($payload);

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($binary));
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            echo $binary;
            exit;
        }

        // ---------- Export CSV matching exact sample layout ----------
        case 'export_csv': {
            $payload = dtr_read_json_input();
            if (empty($payload['summary'])) {
                throw new Exception('Missing DTR payload for CSV export.');
            }

            $rows     = $payload['rows'] ?? [];
            $summary  = $payload['summary'] ?? [];
            $currency = (string)($summary['currency'] ?? '₱');

            $noOfDays        = max(1, (float)($summary['no_of_days'] ?? 21));
            $daysWork        = (float)($summary['days_work'] ?? count($rows));
            $rate            = (float)($summary['rate'] ?? 0);
            $perMinRate      = (float)($summary['per_min_rate'] ?? 0);
            $totalLateMin    = (int)($summary['total_late_min'] ?? 0);
            $totalOverbreak  = (int)($summary['total_overbreak'] ?? 0);
            $gross           = (float)($summary['gross'] ?? 0);
            $grossDeductions = (float)($summary['gross_deductions'] ?? 0);
            $mentLabel       = (string)($summary['ment_label'] ?? 'Ment 2 PD');
            $companyLabel    = (string)($summary['company_label'] ?? 'NET PAY');
            $deduction       = (float)($summary['deduction'] ?? 0);
            $shareLabel      = (string)($summary['share_label'] ?? 'Share');
            $share           = (float)($summary['share'] ?? 0);
            $payoutLabel     = (string)($summary['payout_label'] ?? 'GCASH');

            $perDayVal = $noOfDays > 0 ? ($rate / $noOfDays) : 0.0;
            $amountVal = $perDayVal * $daysWork;
            $mentVal   = $gross - $grossDeductions;
            $compVal   = $amountVal - $mentVal;
            $payoutVal = $compVal - $deduction - $share;

            $fmtCurr = static fn(float $v): string => $currency . number_format($v, 2);

            $usernameSafe = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)($payload['username'] ?? 'employee'));
            $fromSafe     = preg_replace('/[^0-9-]/', '', (string)($payload['date_from'] ?? date('Y-m-d')));
            $toSafe       = preg_replace('/[^0-9-]/', '', (string)($payload['date_to'] ?? date('Y-m-d')));
            $filename     = "DTR_{$usernameSafe}_{$fromSafe}_to_{$toSafe}.csv";

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

            // UTF-8 BOM so Excel displays ₱ cleanly
            echo "\xEF\xBB\xBF";
            $out = fopen('php://output', 'w');

            // Build grid matching rows 1..max(14, 3+count($rows)) across columns A..R (18 cols)
            $totalCsvRows = max(12, 3 + count($rows));
            $grid = [];
            for ($r = 1; $r <= $totalCsvRows; $r++) {
                $grid[$r] = array_fill(0, 18, '');
            }

            // Row 1 headers
            $grid[1] = ['', 'Username', 'Work Date', 'Time In', 'Break In', 'Break Out', 'Time Out', 'Worked (H:M:S)', 'Worked (Minutes)', 'Break (H:M:S)', 'Break (Minutes)', 'Late (Minutes)', 'Overbreak', '', '', '', '', ''];
            // Row 2 rate/min
            $grid[2][12] = number_format($perMinRate, 2) . '/min';

            // Rows 3..N data
            $idx = 0;
            foreach ($rows as $row) {
                $idx++;
                $r = 3 + $idx - 1;
                $grid[$r][0] = (string)$idx;
                $grid[$r][1] = (string)($row['username'] ?? '');
                $grid[$r][2] = (string)($row['work_date'] ?? '');

                if (($row['type'] ?? 'work') === 'holiday') {
                    $grid[$r][3] = strtoupper(trim((string)($row['holiday_label'] ?? 'HOLIDAY')));
                } else {
                    $grid[$r][3]  = (string)($row['time_in'] ?? '');
                    $grid[$r][4]  = (string)($row['break_in'] ?? '');
                    $grid[$r][5]  = (string)($row['break_out'] ?? '');
                    $grid[$r][6]  = (string)($row['time_out'] ?? '');
                    $grid[$r][7]  = (string)($row['worked_hms'] ?? '');
                    $grid[$r][8]  = (string)($row['worked_min'] ?? 0);
                    $grid[$r][9]  = (string)($row['break_hms'] ?? '');
                    $grid[$r][10] = (string)($row['break_min'] ?? 0);
                    $late = (int)($row['late_min'] ?? 0);
                    if ($late > 0) $grid[$r][11] = $late . 'mins';
                    $ob = (int)($row['overbreak_min'] ?? 0);
                    if ($ob > 0) $grid[$r][12] = $ob . 'mins';
                }
            }

            // Total late & overbreak row
            $totR = max(3 + count($rows), 4);
            if (!isset($grid[$totR])) $grid[$totR] = array_fill(0, 18, '');
            $grid[$totR][10] = 'total';
            $grid[$totR][11] = $totalLateMin . 'mins';
            $grid[$totR][12] = $totalOverbreak . 'mins';

            // Right summary columns (N=13, O=14, P=15, Q=16, R=17)
            $grid[3][13] = 'NO of DAYs';
            $grid[3][14] = 'DAYS WORK';
            $grid[3][15] = 'RATE';
            $grid[3][16] = 'PER DAY';
            $grid[3][17] = 'AMOUNT';

            $grid[4][13] = (string)$noOfDays;
            $grid[4][14] = (string)$daysWork;
            $grid[4][15] = $fmtCurr($rate);
            $grid[4][16] = $fmtCurr($perDayVal);
            $grid[4][17] = $fmtCurr($amountVal);

            $grid[5][16] = 'Gross';
            $grid[5][17] = $gross != 0.0 ? $fmtCurr($gross) : '';

            $grid[6][16] = 'deductions';
            $grid[6][17] = $grossDeductions != 0.0 ? $fmtCurr($grossDeductions) : '';

            $grid[7][16] = $mentLabel;
            $grid[7][17] = $fmtCurr($mentVal);

            $grid[9][16] = $companyLabel;
            $grid[9][17] = $fmtCurr($compVal);

            $grid[10][16] = 'Deduction';
            $grid[10][17] = number_format($deduction, 2, '.', '');

            $grid[11][16] = $shareLabel;
            $grid[11][17] = number_format($share, 2, '.', '');

            $grid[12][16] = $payoutLabel;
            $grid[12][17] = $fmtCurr($payoutVal);

            ksort($grid);
            foreach ($grid as $csvRow) {
                fputcsv($out, $csvRow);
            }
            fclose($out);
            exit;
        }

        // ---------- Save generated DTR snapshot to history ----------
        case 'save_history': {
            @$conn->query("CREATE TABLE IF NOT EXISTS `dtr_history` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `branch_id` INT NOT NULL,
                `user_id` VARCHAR(20) NOT NULL,
                `employee_name` VARCHAR(255) NOT NULL,
                `username` VARCHAR(120) NOT NULL,
                `dept_name` VARCHAR(150) NULL DEFAULT NULL,
                `date_from` DATE NOT NULL,
                `date_to` DATE NOT NULL,
                `tz_name` VARCHAR(80) NOT NULL DEFAULT 'Asia/Manila',
                `rows_count` INT NOT NULL DEFAULT 0,
                `days_work` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
                `rate` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `total_late_min` INT NOT NULL DEFAULT 0,
                `total_overbreak_min` INT NOT NULL DEFAULT 0,
                `deduction` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `net_payout` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `currency` VARCHAR(10) NOT NULL DEFAULT '₱',
                `payload_json` LONGTEXT NOT NULL,
                `generated_by` VARCHAR(60) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                KEY `idx_dtrh_branch_created` (`branch_id`, `created_at`),
                KEY `idx_dtrh_branch_user` (`branch_id`, `user_id`, `date_from`, `date_to`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

            $payload = dtr_read_json_input();
            $emp     = is_array($payload['employee'] ?? null) ? $payload['employee'] : [];
            $summary = is_array($payload['summary'] ?? null) ? $payload['summary'] : [];
            $rows    = is_array($payload['rows'] ?? null) ? $payload['rows'] : [];

            $historyId    = (int)($payload['history_id'] ?? 0);
            $empUserId    = trim((string)($emp['user_id'] ?? $payload['user_id'] ?? ''));
            $empName      = trim((string)($emp['full_name'] ?? $emp['username'] ?? ''));
            $empUsername  = trim((string)($emp['username'] ?? ''));
            $empDept      = trim((string)($emp['dept_name'] ?? ''));
            $dateFrom     = trim((string)($payload['date_from'] ?? ''));
            $dateTo       = trim((string)($payload['date_to'] ?? ''));
            $tzNameSave   = trim((string)($payload['tz_name'] ?? 'Asia/Manila'));
            $rowsCount    = count($rows);

            if ($empUserId === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                throw new Exception('Missing employee or date range to save DTR history.');
            }
            if ($empName === '') {
                $empName = $empUsername !== '' ? $empUsername : ('User #' . $empUserId);
            }

            $noOfDays        = max(1.0, (float)($summary['no_of_days'] ?? 21));
            $daysWork        = round((float)($summary['days_work'] ?? 0), 2);
            $rate            = round((float)($summary['rate'] ?? 0), 2);
            $totalLateMin    = (int)($summary['total_late_min'] ?? 0);
            $totalOverbreak  = (int)($summary['total_overbreak'] ?? 0);
            $deduction       = round((float)($summary['deduction'] ?? 0), 2);
            $gross           = (float)($summary['gross'] ?? 0);
            $grossDeductions = (float)($summary['gross_deductions'] ?? 0);
            $share           = (float)($summary['share'] ?? 0);
            $currency        = mb_substr((string)($summary['currency'] ?? '₱'), 0, 10);

            $perDayVal  = $noOfDays > 0 ? ($rate / $noOfDays) : 0.0;
            $amountVal  = $perDayVal * $daysWork;
            $mentVal    = $gross - $grossDeductions;
            $compVal    = $amountVal - $mentVal;
            $netPayout  = round($compVal - $deduction - $share, 2);

            $snapshot = [
                'employee'  => $emp,
                'date_from' => $dateFrom,
                'date_to'   => $dateTo,
                'tz_name'   => $tzNameSave,
                'settings'  => is_array($payload['settings'] ?? null) ? $payload['settings'] : [],
                'rows'      => $rows,
                'summary'   => $summary,
            ];
            $payloadJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($payloadJson === false) {
                throw new Exception('Failed to encode DTR snapshot.');
            }
            $actor = (string)($_SESSION['username'] ?? $_SESSION['user_id_crm'] ?? 'admin');

            if ($historyId > 0) {
                $upd = $conn->prepare("
                    UPDATE dtr_history
                    SET employee_name = ?, username = ?, dept_name = ?, date_from = ?, date_to = ?, tz_name = ?,
                        rows_count = ?, days_work = ?, rate = ?, total_late_min = ?, total_overbreak_min = ?,
                        deduction = ?, net_payout = ?, currency = ?, payload_json = ?, updated_at = NOW()
                    WHERE id = ? AND branch_id = ?
                ");
                $upd->bind_param(
                    'ssssssiddiiddssii',
                    $empName, $empUsername, $empDept, $dateFrom, $dateTo, $tzNameSave,
                    $rowsCount, $daysWork, $rate, $totalLateMin, $totalOverbreak,
                    $deduction, $netPayout, $currency, $payloadJson, $historyId, $branchId
                );
                $upd->execute();
                $upd->close();

                dtr_json_out([
                    'success' => true,
                    'data'    => ['id' => $historyId, 'updated' => true],
                    'error'   => null,
                ]);
            }

            $ins = $conn->prepare("
                INSERT INTO dtr_history
                    (branch_id, user_id, employee_name, username, dept_name, date_from, date_to, tz_name,
                     rows_count, days_work, rate, total_late_min, total_overbreak_min, deduction, net_payout,
                     currency, payload_json, generated_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $ins->bind_param(
                'isssssssiddiiddsss',
                $branchId, $empUserId, $empName, $empUsername, $empDept, $dateFrom, $dateTo, $tzNameSave,
                $rowsCount, $daysWork, $rate, $totalLateMin, $totalOverbreak, $deduction, $netPayout,
                $currency, $payloadJson, $actor
            );
            $ins->execute();
            $newId = (int)$ins->insert_id;
            $ins->close();

            dtr_json_out([
                'success' => true,
                'data'    => ['id' => $newId, 'updated' => false],
                'error'   => null,
            ]);
        }

        // ---------- List saved DTR history ----------
        case 'history_list': {
            $chk = $conn->query("SHOW TABLES LIKE 'dtr_history'");
            if (!$chk || $chk->num_rows === 0) {
                dtr_json_out(['success' => true, 'data' => ['rows' => []], 'error' => null]);
            }

            $q      = trim((string)($_GET['q'] ?? ''));
            $userId = trim((string)($_GET['user_id'] ?? ''));
            $limit  = max(1, min(200, (int)($_GET['limit'] ?? 50)));

            $where  = ['branch_id = ?'];
            $types  = 'i';
            $params = [$branchId];

            if ($userId !== '') {
                $where[]  = 'user_id COLLATE utf8mb4_general_ci = ?';
                $types   .= 's';
                $params[] = $userId;
            }
            if ($q !== '') {
                $like = '%' . $q . '%';
                $where[] = '(employee_name LIKE ? OR username LIKE ? OR COALESCE(dept_name, "") LIKE ? OR CAST(date_from AS CHAR) LIKE ? OR CAST(date_to AS CHAR) LIKE ?)';
                $types  .= 'sssss';
                array_push($params, $like, $like, $like, $like, $like);
            }

            $sql = "SELECT id, user_id, employee_name, username, dept_name, date_from, date_to, tz_name,
                           rows_count, days_work, rate, total_late_min, total_overbreak_min,
                           deduction, net_payout, currency, generated_by, created_at, updated_at
                    FROM dtr_history
                    WHERE " . implode(' AND ', $where) . "
                    ORDER BY COALESCE(updated_at, created_at) DESC, id DESC
                    LIMIT ?";
            $types   .= 'i';
            $params[] = $limit;

            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            dtr_json_out(['success' => true, 'data' => ['rows' => $rows], 'error' => null]);
        }

        // ---------- Get a single saved DTR history record ----------
        case 'history_get': {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Invalid DTR history ID.');
            }

            $stmt = $conn->prepare("SELECT id, payload_json, created_at, updated_at, generated_by FROM dtr_history WHERE id = ? AND branch_id = ? LIMIT 1");
            $stmt->bind_param('ii', $id, $branchId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row) {
                throw new Exception('Saved DTR record not found.');
            }

            $decoded = json_decode((string)$row['payload_json'], true);
            if (!is_array($decoded)) {
                throw new Exception('Saved DTR snapshot data is corrupted.');
            }

            dtr_json_out([
                'success' => true,
                'data'    => [
                    'id'           => (int)$row['id'],
                    'created_at'   => (string)$row['created_at'],
                    'updated_at'   => $row['updated_at'] ? (string)$row['updated_at'] : null,
                    'generated_by' => (string)($row['generated_by'] ?? ''),
                    'snapshot'     => $decoded,
                ],
                'error'   => null,
            ]);
        }

        // ---------- Delete a saved DTR history record ----------
        case 'history_delete': {
            $payload = dtr_read_json_input();
            $id      = (int)($payload['id'] ?? $_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Invalid DTR history ID.');
            }

            $del = $conn->prepare("DELETE FROM dtr_history WHERE id = ? AND branch_id = ?");
            $del->bind_param('ii', $id, $branchId);
            $del->execute();
            $affected = $del->affected_rows;
            $del->close();

            if ($affected <= 0) {
                throw new Exception('Saved DTR record not found.');
            }

            dtr_json_out(['success' => true, 'data' => ['id' => $id], 'error' => null]);
        }

        // ---------- Direct Excel (.xlsx) download of a saved DTR history record ----------
        case 'history_export_xlsx': {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Invalid DTR history ID.');
            }

            $stmt = $conn->prepare("SELECT username, date_from, date_to, payload_json FROM dtr_history WHERE id = ? AND branch_id = ? LIMIT 1");
            $stmt->bind_param('ii', $id, $branchId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$row) {
                throw new Exception('Saved DTR record not found.');
            }

            $snap = json_decode((string)$row['payload_json'], true);
            if (!is_array($snap) || empty($snap['summary'])) {
                throw new Exception('Saved DTR snapshot is invalid.');
            }

            $usernameSafe = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)($row['username'] ?: 'employee'));
            $fromSafe     = preg_replace('/[^0-9-]/', '', (string)($row['date_from'] ?: date('Y-m-d')));
            $toSafe       = preg_replace('/[^0-9-]/', '', (string)($row['date_to'] ?: date('Y-m-d')));
            $filename     = "DTR_{$usernameSafe}_{$fromSafe}_to_{$toSafe}.xlsx";

            $binary = dtr_build_xlsx_binary([
                'username'    => (string)$row['username'],
                'date_from'   => (string)$row['date_from'],
                'date_to'     => (string)$row['date_to'],
                'sheet_title' => 'DTR_' . $usernameSafe,
                'rows'        => $snap['rows'] ?? [],
                'summary'     => $snap['summary'] ?? [],
            ]);

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($binary));
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            echo $binary;
            exit;
        }

        // ---------- Direct Excel (.xlsx) download of the DTR History summary list ----------
        case 'history_list_export_xlsx': {
            $rows = [];
            $chk = $conn->query("SHOW TABLES LIKE 'dtr_history'");
            if ($chk && $chk->num_rows > 0) {
                $q      = trim((string)($_GET['q'] ?? ''));
                $where  = ['branch_id = ?'];
                $types  = 'i';
                $params = [$branchId];

                if ($q !== '') {
                    $like = '%' . $q . '%';
                    $where[] = '(employee_name LIKE ? OR username LIKE ? OR COALESCE(dept_name, "") LIKE ? OR CAST(date_from AS CHAR) LIKE ? OR CAST(date_to AS CHAR) LIKE ?)';
                    $types  .= 'sssss';
                    array_push($params, $like, $like, $like, $like, $like);
                }

                $sql = "SELECT id, user_id, employee_name, username, dept_name, date_from, date_to, tz_name,
                               rows_count, days_work, rate, total_late_min, total_overbreak_min,
                               deduction, net_payout, currency, generated_by, created_at, updated_at
                        FROM dtr_history
                        WHERE " . implode(' AND ', $where) . "
                        ORDER BY COALESCE(updated_at, created_at) DESC, id DESC
                        LIMIT 500";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
            }

            $filename = 'DTR_History_' . date('Ymd_His') . '.xlsx';
            $binary   = dtr_build_history_list_xlsx_binary($rows);

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($binary));
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            echo $binary;
            exit;
        }

        default:
            throw new Exception('Unknown action.');
    }
} catch (\Throwable $e) {
    dtr_json_out([
        'success' => false,
        'data'    => null,
        'error'   => $e->getMessage(),
    ], 200);
}
