<?php

declare(strict_types=1);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
session_start();

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/function.php';
require_once __DIR__ . '/../modules/attendance_import_xlsx.php';

function ai_json_out(array $payload, int $statusCode = 200): void
{
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function ai_fetch_branch_timezone(mysqli $conn, int $branchId): ?string
{
    if ($branchId <= 0) return null;
    try {
        $stmt = $conn->prepare("SELECT timezone FROM branches WHERE id=? LIMIT 1");
        if (!$stmt) return null;
        $stmt->bind_param('i', $branchId);
        $stmt->execute();
        $tz = ($stmt->get_result()->fetch_assoc()['timezone'] ?? null);
        $stmt->close();
        if ($tz && trim((string)$tz) !== '') return trim((string)$tz);
    } catch (\Throwable $e) {
    }
    return null;
}

function ai_apply_timezone(mysqli $conn, int $branchId): string
{
    $tzName = ai_fetch_branch_timezone($conn, $branchId);
    if (!$tzName) {
        $tzName = in_array($branchId, [1, 999], true) ? 'America/Chicago' : 'Asia/Manila';
    }
    date_default_timezone_set($tzName);
    $tz   = new DateTimeZone($tzName);
    $now  = new DateTime('now', $tz);
    $offs = $tz->getOffset($now);
    $sign = $offs >= 0 ? '+' : '-';
    $hh   = str_pad((string)intdiv(abs($offs), 3600), 2, '0', STR_PAD_LEFT);
    $mm   = str_pad((string)intdiv(abs($offs) % 3600, 60), 2, '0', STR_PAD_LEFT);
    @$conn->query("SET time_zone = '{$sign}{$hh}:{$mm}'");
    return $tzName;
}

function ai_hms(int $sec): string
{
    $sec = max(0, $sec);
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}

/**
 * Parse Work Date from YYYY-MM-DD, YYYY/MM/DD, MM/DD/YYYY, text dates, or Excel serial numbers.
 */
function ai_parse_work_date(string $raw): string
{
    $s = trim($raw);
    if ($s === '') {
        throw new Exception('Work Date is required.');
    }

    // Numeric Excel serial date
    if (is_numeric($s)) {
        $converted = att_imp_serial_to_date_or_datetime((float)$s, false);
        if ($converted !== null) {
            return $converted;
        }
    }

    // ISO YYYY-MM-DD or YYYY/MM/DD (with optional time tail)
    if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})(?:\b|$)/', $s, $m)) {
        $y = (int)$m[1];
        $mo = (int)$m[2];
        $d = (int)$m[3];
        if (checkdate($mo, $d, $y)) {
            return sprintf('%04d-%02d-%02d', $y, $mo, $d);
        }
        throw new Exception("Invalid calendar date '{$raw}'.");
    }

    // US MM/DD/YYYY or M/D/YYYY
    if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $s, $m)) {
        $mo = (int)$m[1];
        $d  = (int)$m[2];
        $y  = (int)$m[3];
        if (checkdate($mo, $d, $y)) {
            return sprintf('%04d-%02d-%02d', $y, $mo, $d);
        }
        throw new Exception("Invalid calendar date '{$raw}'.");
    }

    // Fallback readable formats like "Dec 01, 2026" or "01-Dec-2026"
    $ts = strtotime($s);
    if ($ts !== false) {
        return date('Y-m-d', $ts);
    }

    throw new Exception("Unrecognized Work Date '{$raw}'. Use YYYY-MM-DD.");
}

/**
 * Parse a time or datetime cell into "Y-m-d H:i:s" or NULL.
 * Supports HH:MM, HH:MM:SS, h:mm AM/PM, YYYY-MM-DD HH:MM:SS, and Excel numeric times/datetimes.
 * When time-only is provided and $minTsForOvernight is given, automatically rolls to next day if earlier.
 */
function ai_parse_shift_timestamp(string $raw, string $workDate, ?int $minTsForOvernight, bool &$rolledNextDay): ?string
{
    $rolledNextDay = false;
    $s = trim($raw);
    if ($s === '' || $s === '-' || $s === '—' || strtolower($s) === 'null' || strtolower($s) === 'n/a') {
        return null;
    }

    // Unformatted Excel numeric serial time or datetime
    if (is_numeric($s)) {
        $fVal = (float)$s;
        if ($fVal >= 0.0 && $fVal < 1.0) {
            $s = att_imp_serial_to_time($fVal) ?? $s;
        } elseif ($fVal >= 1.0) {
            $dtStr = att_imp_serial_to_date_or_datetime($fVal, true);
            if ($dtStr !== null) {
                $s = $dtStr;
            }
        }
    }

    $sNorm = str_replace('T', ' ', $s);

    // 1. Explicit full datetime: YYYY-MM-DD HH:MM(:SS) [AM/PM]
    if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})\s+(\d{1,2}):(\d{2})(?::(\d{2}))?(?:\s*([AaPp][Mm]))?$/', $sNorm, $m)) {
        $y = (int)$m[1];
        $mo = (int)$m[2];
        $d = (int)$m[3];
        $h = (int)$m[4];
        $mi = (int)$m[5];
        $se = isset($m[6]) && $m[6] !== '' ? (int)$m[6] : 0;
        $ampm = isset($m[7]) ? strtoupper($m[7]) : '';

        if (!checkdate($mo, $d, $y)) {
            throw new Exception("Invalid date in timestamp '{$raw}'.");
        }
        if ($ampm !== '') {
            if ($h < 1 || $h > 12) throw new Exception("Invalid 12-hour time '{$raw}'.");
            if ($ampm === 'PM' && $h !== 12) $h += 12;
            if ($ampm === 'AM' && $h === 12) $h = 0;
        }
        if ($h < 0 || $h > 23 || $mi < 0 || $mi > 59 || $se < 0 || $se > 59) {
            throw new Exception("Invalid time in timestamp '{$raw}'.");
        }
        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $y, $mo, $d, $h, $mi, $se);
    }

    // 2. Time-only: H:MM, HH:MM, H:MM:SS, HH:MM:SS, with optional AM/PM
    if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?(?:\s*([AaPp][Mm]))?$/', $sNorm, $m)) {
        $h    = (int)$m[1];
        $mi   = (int)$m[2];
        $se   = isset($m[3]) && $m[3] !== '' ? (int)$m[3] : 0;
        $ampm = isset($m[4]) ? strtoupper($m[4]) : '';

        if ($ampm !== '') {
            if ($h < 1 || $h > 12) throw new Exception("Invalid 12-hour time '{$raw}'.");
            if ($ampm === 'PM' && $h !== 12) $h += 12;
            if ($ampm === 'AM' && $h === 12) $h = 0;
        }
        if ($h < 0 || $h > 23 || $mi < 0 || $mi > 59 || $se < 0 || $se > 59) {
            throw new Exception("Invalid time '{$raw}'.");
        }

        $candidate = sprintf('%s %02d:%02d:%02d', $workDate, $h, $mi, $se);
        $candTs = strtotime($candidate);
        if ($candTs !== false && $minTsForOvernight !== null && $candTs < $minTsForOvernight) {
            // Auto-roll overnight shift time to the next calendar day
            $nextDate = date('Y-m-d', strtotime($workDate . ' +1 day'));
            $candidate = sprintf('%s %02d:%02d:%02d', $nextDate, $h, $mi, $se);
            $rolledNextDay = true;
        }
        return $candidate;
    }

    throw new Exception("Unrecognized time format '{$raw}'. Use HH:MM, HH:MM:SS, or YYYY-MM-DD HH:MM:SS.");
}

/**
 * Load all employees in a branch + fast lookup maps (by username, user_id, email).
 */
function ai_load_branch_employees(mysqli $conn, int $branchId): array
{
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

    $sql = "
        SELECT
            u.user_id,
            u.username,
            COALESCE(u.email, '') AS email,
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

    $list = [];
    $byUsername = [];
    $byUserId   = [];
    $byEmail    = [];

    foreach ($rows as $r) {
        $name = trim((string)($r['full_name'] ?? ''));
        if ($name === '') {
            $name = (string)($r['username'] ?: ('User #' . $r['user_id']));
        }
        $emp = [
            'user_id'   => (string)$r['user_id'],
            'username'  => (string)($r['username'] ?? ''),
            'email'     => (string)($r['email'] ?? ''),
            'full_name' => $name,
            'dept_name' => (string)($r['dept_name'] ?? ''),
        ];
        $list[] = $emp;

        if ($emp['username'] !== '') {
            $byUsername[strtolower($emp['username'])] = $emp;
        }
        if ($emp['user_id'] !== '') {
            $byUserId[strtolower($emp['user_id'])] = $emp;
        }
        if ($emp['email'] !== '') {
            $byEmail[strtolower($emp['email'])] = $emp;
        }
    }

    return [
        'list'       => $list,
        'byUsername' => $byUsername,
        'byUserId'   => $byUserId,
        'byEmail'    => $byEmail,
    ];
}

function ai_resolve_employee(string $rawKey, array $empIndex): ?array
{
    $k = strtolower(trim($rawKey));
    if ($k === '') return null;
    // Strip leading @ if user pasted "@username"
    if ($k[0] === '@') {
        $k = substr($k, 1);
    }
    if (isset($empIndex['byUsername'][$k])) return $empIndex['byUsername'][$k];
    if (isset($empIndex['byUserId'][$k]))   return $empIndex['byUserId'][$k];
    if (isset($empIndex['byEmail'][$k]))    return $empIndex['byEmail'][$k];
    return null;
}

/**
 * Validate and normalize a single parsed row.
 */
function ai_validate_row(array $raw, array $empIndex): array
{
    $rowNum      = (int)($raw['row_num'] ?? 0);
    $empKeyRaw   = trim((string)($raw['employee_key'] ?? ''));
    $workDateRaw = trim((string)($raw['work_date'] ?? ''));
    $tiRaw       = trim((string)($raw['time_in'] ?? ''));
    $biRaw       = trim((string)($raw['break_in'] ?? ''));
    $boRaw       = trim((string)($raw['break_out'] ?? ''));
    $toRaw       = trim((string)($raw['time_out'] ?? ''));
    $locRaw      = trim((string)($raw['location'] ?? ''));
    $location    = $locRaw !== '' ? mb_substr($locRaw, 0, 500) : null;

    $out = [
        'row_num'         => $rowNum,
        'employee_key'    => $empKeyRaw,
        'user_id'         => '',
        'username'        => $empKeyRaw,
        'full_name'       => '',
        'work_date'       => $workDateRaw,
        'time_in'         => null,
        'break_in'        => null,
        'break_out'       => null,
        'time_out'        => null,
        'time_in_address' => $location,
        'worked_hms'      => '00:00:00',
        'break_hms'       => '00:00:00',
        'overnight'       => false,
        'status'          => 'error',
        'message'         => '',
    ];

    try {
        if ($empKeyRaw === '') {
            throw new Exception('Username / Employee ID is required.');
        }
        $emp = ai_resolve_employee($empKeyRaw, $empIndex);
        if (!$emp) {
            throw new Exception("Employee '{$empKeyRaw}' was not found in this branch.");
        }
        $out['user_id']   = $emp['user_id'];
        $out['username']  = $emp['username'];
        $out['full_name'] = $emp['full_name'];

        $workDate = ai_parse_work_date($workDateRaw);
        $out['work_date'] = $workDate;

        $dummyRoll = false;
        $timeIn = ai_parse_shift_timestamp($tiRaw, $workDate, null, $dummyRoll);
        if ($timeIn === null) {
            throw new Exception('Time In is required.');
        }
        $tsIn = strtotime($timeIn);

        $rollBi = false;
        $breakIn = ai_parse_shift_timestamp($biRaw, $workDate, $tsIn, $rollBi);
        $tsBi = $breakIn ? strtotime($breakIn) : null;

        $rollBo = false;
        $breakOut = ai_parse_shift_timestamp($boRaw, $workDate, $tsBi ?? $tsIn, $rollBo);
        $tsBo = $breakOut ? strtotime($breakOut) : null;

        $rollTo = false;
        $timeOut = ai_parse_shift_timestamp($toRaw, $workDate, $tsBo ?? $tsBi ?? $tsIn, $rollTo);
        $tsOut = $timeOut ? strtotime($timeOut) : null;

        // Chronological validation (matches edit_attendance.php)
        if ($tsBo !== null && $tsBi === null) {
            throw new Exception('Break Out cannot be set without Break In.');
        }
        if ($tsOut !== null && $tsOut < $tsIn) {
            throw new Exception('Time Out must be equal to or after Time In.');
        }
        if ($tsBi !== null && $tsBo !== null && $tsBo < $tsBi) {
            throw new Exception('Break Out must be equal to or after Break In.');
        }
        if ($tsBi !== null && $tsBi < $tsIn) {
            throw new Exception('Break In must be equal to or after Time In.');
        }
        if ($tsBo !== null && $tsOut !== null && $tsBo > $tsOut) {
            throw new Exception('Break Out cannot be after Time Out.');
        }
        if ($tsBi !== null && $tsOut !== null && $tsBi > $tsOut) {
            throw new Exception('Break In cannot be after Time Out.');
        }

        // Compute preview durations
        $breakSec = 0;
        if ($tsBi !== null) {
            $bEnd = $tsBo ?? $tsOut;
            if ($bEnd !== null && $bEnd > $tsBi) {
                $breakSec = $bEnd - $tsBi;
            }
        }
        $workedSec = 0;
        if ($tsIn !== null && $tsOut !== null && $tsOut >= $tsIn) {
            $workedSec = max(0, ($tsOut - $tsIn) - $breakSec);
        }

        $out['time_in']    = $timeIn;
        $out['break_in']   = $breakIn;
        $out['break_out']  = $breakOut;
        $out['time_out']   = $timeOut;
        $out['worked_hms'] = ai_hms($workedSec);
        $out['break_hms']  = ai_hms($breakSec);
        $out['overnight']  = ($rollBi || $rollBo || $rollTo);
        $out['status']     = 'insert';
        $out['message']    = $out['overnight'] ? 'Ready to import (overnight next-day rolled)' : 'Ready to import';
    } catch (\Throwable $e) {
        $out['status']  = 'error';
        $out['message'] = $e->getMessage();
    }

    return $out;
}

try {
    $branchId = (int)($_SESSION['acc_no'] ?? $_SESSION['account'] ?? 0);
    $actorId  = (string)($_SESSION['user_id_crm'] ?? ($_SESSION['id'] ?? ''));
    $role     = strtolower(trim((string)($_SESSION['role'] ?? 'employee')));

    if ($branchId <= 0 || $actorId === '') {
        ai_json_out(['success' => false, 'data' => null, 'error' => 'Not authenticated. Please sign in again.'], 401);
    }
    if (!in_array($role, ['admin', 'superadmin'], true)) {
        ai_json_out(['success' => false, 'data' => null, 'error' => 'Forbidden. Admin or Superadmin access required.'], 403);
    }

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');
    $tzName = ai_apply_timezone($conn, $branchId);

    $action = trim((string)($_GET['action'] ?? $_POST['action'] ?? 'meta'));

    switch ($action) {
        // ---------- Branch metadata & employee directory ----------
        case 'meta': {
            $empIndex = ai_load_branch_employees($conn, $branchId);
            ai_json_out([
                'success' => true,
                'data'    => [
                    'tz_name'        => $tzName,
                    'company_name'   => get_system_company_name(),
                    'employee_count' => count($empIndex['list']),
                    'employees'      => $empIndex['list'],
                ],
                'error'   => null,
            ]);
        }

        // ---------- Download Excel (.xlsx) Template ----------
        case 'template_xlsx': {
            $empIndex = ai_load_branch_employees($conn, $branchId);
            $binary = att_imp_build_template_xlsx($empIndex['list'], get_system_company_name());
            $filename = 'Attendance_Import_Template_' . date('Y-m-d') . '.xlsx';

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($binary));
            echo $binary;
            exit;
        }

        // ---------- Download CSV (.csv) Template ----------
        case 'template_csv': {
            $empIndex = ai_load_branch_employees($conn, $branchId);
            $sampleUser1 = !empty($empIndex['list'][0]['username']) ? $empIndex['list'][0]['username'] : 'jdoe';
            $sampleUser2 = !empty($empIndex['list'][1]['username']) ? $empIndex['list'][1]['username'] : $sampleUser1;
            $today     = date('Y-m-d');
            $yesterday = date('Y-m-d', strtotime('-1 day'));

            $filename = 'Attendance_Import_Template_' . date('Y-m-d') . '.csv';
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');

            $out = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel opening
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Username', 'Work Date', 'Time In', 'Break In', 'Break Out', 'Time Out', 'Location / Notes']);
            fputcsv($out, [$sampleUser1, $yesterday, '09:00:00', '12:00:00', '13:00:00', '18:00:00', 'Office HQ (Sample — replace or delete)']);
            fputcsv($out, [$sampleUser2, $today, '08:55:00', '12:15:00', '13:10:00', '17:58:00', 'Remote / WFH (Sample — replace or delete)']);
            fclose($out);
            exit;
        }

        // ---------- Upload, Parse & Validate Preview ----------
        case 'preview': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }
            if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
                throw new Exception('Please choose an .xlsx or .csv file to upload.');
            }
            if (($_FILES['file']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                throw new Exception('File upload failed (error code ' . (int)$_FILES['file']['error'] . ').');
            }
            $maxBytes = 5 * 1024 * 1024;
            if ((int)$_FILES['file']['size'] > $maxBytes) {
                throw new Exception('File is too large. Maximum allowed size is 5 MB.');
            }

            $origName = (string)($_FILES['file']['name'] ?? 'upload');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, ['xlsx', 'csv'], true)) {
                throw new Exception('Unsupported file format. Please upload an Excel (.xlsx) or CSV (.csv) file.');
            }

            $dupMode = strtolower(trim((string)($_POST['duplicate_mode'] ?? 'skip')));
            if (!in_array($dupMode, ['skip', 'overwrite'], true)) {
                $dupMode = 'skip';
            }

            $tmpPath = (string)$_FILES['file']['tmp_name'];
            $parsedRows = ($ext === 'xlsx') ? att_imp_parse_xlsx($tmpPath) : att_imp_parse_csv($tmpPath);

            if (empty($parsedRows)) {
                throw new Exception('No attendance rows were found beneath the header row.');
            }
            if (count($parsedRows) > 2000) {
                throw new Exception('Too many rows in a single file (max 2,000 rows per import). Please split the file.');
            }

            $empIndex = ai_load_branch_employees($conn, $branchId);

            // First pass: normalize & validate every row
            $validated = [];
            $workDates = [];
            foreach ($parsedRows as $raw) {
                $vr = ai_validate_row($raw, $empIndex);
                if ($vr['status'] !== 'error' && $vr['work_date'] !== '') {
                    $workDates[$vr['work_date']] = true;
                }
                $validated[] = $vr;
            }

            // Query existing DB records for the referenced dates in this branch
            $existingMap = []; // ["user_id|work_date" => id]
            if (!empty($workDates)) {
                $dateList = array_keys($workDates);
                $placeholders = implode(',', array_fill(0, count($dateList), '?'));
                $sqlEx = "SELECT id, user_id, work_date FROM attendance_shift WHERE branch_id = ? AND work_date IN ({$placeholders})";
                $stmtEx = $conn->prepare($sqlEx);
                $typesEx = 'i' . str_repeat('s', count($dateList));
                $paramsEx = array_merge([$branchId], $dateList);
                $stmtEx->bind_param($typesEx, ...$paramsEx);
                $stmtEx->execute();
                foreach ($stmtEx->get_result()->fetch_all(MYSQLI_ASSOC) as $er) {
                    $existingMap[(string)$er['user_id'] . '|' . (string)$er['work_date']] = (int)$er['id'];
                }
                $stmtEx->close();
            }

            // Second pass: detect in-file duplicates & existing DB collisions
            $seenInFile = [];
            $readyInsert = 0;
            $readyUpdate = 0;
            $skipped     = 0;
            $errors      = 0;

            foreach ($validated as &$vr) {
                if ($vr['status'] === 'error') {
                    $errors++;
                    continue;
                }

                $pairKey = $vr['user_id'] . '|' . $vr['work_date'];
                if (isset($seenInFile[$pairKey])) {
                    $vr['status']  = 'error';
                    $vr['message'] = 'Duplicate entry in this file (same employee & date as row #' . $seenInFile[$pairKey] . ').';
                    $errors++;
                    continue;
                }
                $seenInFile[$pairKey] = $vr['row_num'];

                if (isset($existingMap[$pairKey])) {
                    if ($dupMode === 'overwrite') {
                        $vr['status']  = 'update';
                        $vr['message'] = 'Existing record will be overwritten' . ($vr['overnight'] ? ' (overnight rolled)' : '');
                        $readyUpdate++;
                    } else {
                        $vr['status']  = 'skip';
                        $vr['message'] = 'Already exists in database (will be skipped)';
                        $skipped++;
                    }
                } else {
                    $vr['status'] = 'insert';
                    $readyInsert++;
                }
            }
            unset($vr);

            ai_json_out([
                'success' => true,
                'data'    => [
                    'filename'       => $origName,
                    'duplicate_mode' => $dupMode,
                    'tz_name'        => $tzName,
                    'summary'        => [
                        'total_rows'   => count($validated),
                        'ready_insert' => $readyInsert,
                        'ready_update' => $readyUpdate,
                        'skipped'      => $skipped,
                        'errors'       => $errors,
                    ],
                    'rows'           => $validated,
                ],
                'error'   => null,
            ]);
        }

        // ---------- Commit Validated Import Rows ----------
        case 'commit': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }

            $rawBody = file_get_contents('php://input');
            $payload = is_string($rawBody) && trim($rawBody) !== '' ? json_decode($rawBody, true) : null;
            if (!is_array($payload)) {
                throw new Exception('Invalid JSON payload.');
            }

            $dupMode = strtolower(trim((string)($payload['duplicate_mode'] ?? 'skip')));
            if (!in_array($dupMode, ['skip', 'overwrite'], true)) {
                $dupMode = 'skip';
            }

            $rows = $payload['rows'] ?? [];
            if (!is_array($rows) || empty($rows)) {
                throw new Exception('No rows provided to import.');
            }
            if (count($rows) > 2000) {
                throw new Exception('Maximum 2,000 rows per import.');
            }

            $empIndex = ai_load_branch_employees($conn, $branchId);

            $inserted = 0;
            $updated  = 0;
            $skipped  = 0;
            $errors   = 0;
            $errorDetails = [];
            $seenCommit = [];

            $chkStmt = $conn->prepare("SELECT id FROM attendance_shift WHERE branch_id = ? AND user_id = ? AND work_date = ? LIMIT 1");
            $insStmt = $conn->prepare("
                INSERT INTO attendance_shift
                    (branch_id, user_id, work_date, time_in, break_in, break_out, time_out, time_in_address, attendance_source, created_at, created_by, updated_at, updated_by)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, 'web', NOW(), ?, NOW(), ?)
            ");
            $updStmt = $conn->prepare("
                UPDATE attendance_shift
                SET time_in = ?,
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

            $conn->begin_transaction();
            try {
                foreach ($rows as $row) {
                    if (!is_array($row)) continue;

                    // Re-validate server-side
                    $recheck = ai_validate_row([
                        'row_num'      => (int)($row['row_num'] ?? 0),
                        'employee_key' => (string)($row['user_id'] ?? $row['username'] ?? $row['employee_key'] ?? ''),
                        'work_date'    => (string)($row['work_date'] ?? ''),
                        'time_in'      => (string)($row['time_in'] ?? ''),
                        'break_in'     => (string)($row['break_in'] ?? ''),
                        'break_out'    => (string)($row['break_out'] ?? ''),
                        'time_out'     => (string)($row['time_out'] ?? ''),
                        'location'     => (string)($row['time_in_address'] ?? $row['location'] ?? ''),
                    ], $empIndex);

                    if ($recheck['status'] === 'error') {
                        $errors++;
                        $errorDetails[] = "Row #{$recheck['row_num']}: {$recheck['message']}";
                        continue;
                    }

                    $pairKey = $recheck['user_id'] . '|' . $recheck['work_date'];
                    if (isset($seenCommit[$pairKey])) {
                        $skipped++;
                        continue;
                    }
                    $seenCommit[$pairKey] = true;

                    $chkStmt->bind_param('iss', $branchId, $recheck['user_id'], $recheck['work_date']);
                    $chkStmt->execute();
                    $existing = $chkStmt->get_result()->fetch_assoc();

                    if ($existing) {
                        if ($dupMode === 'overwrite') {
                            $exId = (int)$existing['id'];
                            $updStmt->bind_param(
                                'ssssssii',
                                $recheck['time_in'],
                                $recheck['break_in'],
                                $recheck['break_out'],
                                $recheck['time_out'],
                                $recheck['time_in_address'],
                                $actorId,
                                $exId,
                                $branchId
                            );
                            $updStmt->execute();
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        $insStmt->bind_param(
                            'isssssssss',
                            $branchId,
                            $recheck['user_id'],
                            $recheck['work_date'],
                            $recheck['time_in'],
                            $recheck['break_in'],
                            $recheck['break_out'],
                            $recheck['time_out'],
                            $recheck['time_in_address'],
                            $actorId,
                            $actorId
                        );
                        $insStmt->execute();
                        $inserted++;
                    }
                }

                $conn->commit();
            } catch (\Throwable $txErr) {
                $conn->rollback();
                throw $txErr;
            } finally {
                $chkStmt->close();
                $insStmt->close();
                $updStmt->close();
            }

            ai_json_out([
                'success' => true,
                'data'    => [
                    'inserted'      => $inserted,
                    'updated'       => $updated,
                    'skipped'       => $skipped,
                    'errors'        => $errors,
                    'error_details' => array_slice($errorDetails, 0, 20),
                ],
                'error'   => null,
            ]);
        }

        default:
            throw new Exception('Unknown action.');
    }
} catch (\Throwable $e) {
    ai_json_out([
        'success' => false,
        'data'    => null,
        'error'   => $e->getMessage(),
    ], 200);
}
