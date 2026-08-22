<?php

declare(strict_types=1);

$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: $origin");
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

session_start();

require_once __DIR__ . '/../modules/db_connect.php';

$response = ['success' => false, 'data' => null, 'error' => null];

/** ===== Timezone helpers ===== */

/** Optional: fetch timezone from DB (branches.timezone). Falls back to map/default. */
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
        // ignore, fall back below
    }
    return null;
}

/** If no DB timezone, use hard map or default */
function fallbackTimezoneForBranch(int $branchId): string
{
    $map = [
        // Add your real Illinois branch IDs here
        1   => 'America/Chicago', // User's branch ID
        999 => 'America/Chicago', // sample Illinois branch
    ];
    if (isset($map[$branchId])) return $map[$branchId];
    return 'America/Chicago'; // Changed default to America/Chicago as requested
}

/** Pick timezone with priority: ?tz override (safe list) > DB > fallback map > default */
function pickTimezone(mysqli $conn, int $branchId): string
{
    $safeList = ['America/Chicago', 'Asia/Manila'];
    $override = isset($_GET['tz']) ? trim((string)$_GET['tz']) : '';
    if ($override && in_array($override, $safeList, true)) return $override;

    $dbTz = fetchBranchTimezone($conn, $branchId);
    if ($dbTz) return $dbTz;

    return fallbackTimezoneForBranch($branchId);
}

/** Apply PHP & MySQL TZ. Uses current offset for MySQL session (DST safe even w/o tz tables). */
function applyTimezone(mysqli $conn, string $tzName): array
{
    date_default_timezone_set($tzName);
    $tz   = new DateTimeZone($tzName);
    $now  = new DateTime('now', $tz);
    $offs = $tz->getOffset($now); // seconds from UTC
    $sign = $offs >= 0 ? '+' : '-';
    $hh   = str_pad((string) intdiv(abs($offs), 3600), 2, '0', STR_PAD_LEFT);
    $mm   = str_pad((string) intdiv(abs($offs) % 3600, 60), 2, '0', STR_PAD_LEFT);
    $mysqlTz = "{$sign}{$hh}:{$mm}";
    @$conn->query("SET time_zone = '{$mysqlTz}'");

    // Return tz name and offset (minutes) for the client
    return ['name' => $tzName, 'offset_min' => intdiv($offs, 60)];
}

/** ===== Common helpers ===== */
function todayLocal(): string { return date('Y-m-d'); }
function nowLocal(): string { return date('Y-m-d H:i:s'); }

function tsOrNull(?string $s): ?int
{
    if (!$s) return null;
    $t = strtotime($s); // uses PHP tz already set by applyTimezone()
    return $t === false ? null : $t;
}

/** Serialize row to include both strings and epoch timestamps */
function rowToDto(?array $row): ?array
{
    if (!$row) return null;
    return [
        'id'           => (int)$row['id'],
        'branch_id'    => (int)$row['branch_id'],
        'user_id'      => (string)$row['user_id'],
        'work_date'    => $row['work_date'],
        'time_in'      => $row['time_in'],
        'break_in'     => $row['break_in'],
        'break_out'    => $row['break_out'],
        'time_out'     => $row['time_out'],

        // epoch (seconds) in the server tz context
        'time_in_ts'   => tsOrNull($row['time_in']),
        'break_in_ts'  => tsOrNull($row['break_in']),
        'break_out_ts' => tsOrNull($row['break_out']),
        'time_out_ts'  => tsOrNull($row['time_out']),
    ];
}

/** Server-side compute worked seconds (same tz) */
function computeWorkedSeconds(?array $row, ?int $nowTs = null): int
{
    if (!$row || empty($row['time_in'])) return 0;
    $nowTs  = $nowTs ?? time();
    $ti = strtotime($row['time_in']);
    $to = $row['time_out'] ? strtotime($row['time_out']) : $nowTs;
    if ($to < $ti) return 0;

    $base = $to - $ti;
    $breakDur = 0;
    if ($row['break_in']) {
        $bi = strtotime($row['break_in']);
        $bo = $row['break_out'] ? strtotime($row['break_out']) : ($row['time_out'] ? $to : $nowTs);
        if ($bo > $bi) $breakDur = $bo - $bi;
    }
    return max(0, $base - $breakDur);
}

/** Get/create today's row */
function getTodayRow(mysqli $conn, int $branchId, string $userId, bool $createIfMissing = false, ?string $workDate = null): ?array
{
    $today = $workDate ?? todayLocal();

    $stmt = $conn->prepare("SELECT * FROM attendance_shift WHERE branch_id=? AND user_id=? AND work_date=?");
    if (!$stmt) throw new Exception('Prepare failed (get today): ' . $conn->error);
    $stmt->bind_param('iss', $branchId, $userId, $today);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row && $createIfMissing) {
        $stmt = $conn->prepare("INSERT INTO attendance_shift (branch_id, user_id, work_date, created_at, created_by)
                                VALUES (?, ?, ?, NOW(), ?)");
        if (!$stmt) throw new Exception('Prepare failed (create today): ' . $conn->error);
        $stmt->bind_param('isss', $branchId, $userId, $today, $userId);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("SELECT * FROM attendance_shift WHERE branch_id=? AND user_id=? AND work_date=?");
        $stmt->bind_param('iss', $branchId, $userId, $today);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }

    return $row ?: null;
}

/** ===== Main ===== */
try {
    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');

    // Auto-fix local database schemas if they haven't been updated yet
    @$conn->query("ALTER TABLE attendance_shift MODIFY user_id VARCHAR(20) NOT NULL");
    @$conn->query("ALTER TABLE attendance_shift MODIFY created_by VARCHAR(20) NULL");
    @$conn->query("ALTER TABLE attendance_shift MODIFY updated_by VARCHAR(20) NULL");
    @$conn->query("ALTER TABLE user_weekly_schedule MODIFY user_id VARCHAR(20) NOT NULL");

    // get branch from session FIRST
    $branchIdSess = (int)($_SESSION['acc_no'] ?? 0);

    // apply tz per branch (supports ?tz=America/Chicago)
    $tzName = pickTimezone($conn, $branchIdSess);
    $tzMeta = applyTimezone($conn, $tzName); // ['name' => ..., 'offset_min' => ...]

    // auth
    $branchId = (int)($_SESSION['acc_no'] ?? 0);
    $userId   = (string)($_SESSION['user_id_crm'] ?? ($_SESSION['id'] ?? '0'));
    if ($branchId <= 0 || $userId === '0' || $userId === '') {
        throw new Exception('Not authenticated (branch/user missing).');
    }

    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    if (!$action) throw new Exception('Action required.');

    switch ($action) {
        case 'status': {
            $row = getTodayRow($conn, $branchId, $userId, true);
            $nowEpoch = time();
            $worked = computeWorkedSeconds($row, $nowEpoch);

            $response['success'] = true;
            $response['data'] = [
                'tz_name'     => $tzMeta['name'],
                'tz_offset'   => $tzMeta['offset_min'], // minutes
                'server_time' => $nowEpoch,
                'today'       => todayLocal(),
                'record'      => rowToDto($row),
                'worked_sec'  => $worked,
            ];
            break;
        }

        case 'server_time': {
            $response['success'] = true;
            $response['data'] = [
                'tz_name'     => $tzMeta['name'],
                'tz_offset'   => $tzMeta['offset_min'],
                'server_time' => time(),
                'today'       => todayLocal(),
            ];
            break;
        }

        case 'punch': {
            $type = $_POST['type'] ?? $_GET['type'] ?? '';
            if (!in_array($type, ['time_in', 'break_in', 'break_out', 'time_out'], true)) {
                throw new Exception('Invalid punch type.');
            }

            $clientTs = isset($_POST['timestamp']) ? (int)$_POST['timestamp'] : null;
            if ($clientTs && $clientTs > 0) {
                $now = date('Y-m-d H:i:s', $clientTs);
                $workDate = date('Y-m-d', $clientTs);
            } else {
                $now = nowLocal();
                $workDate = todayLocal();
            }

            $row = getTodayRow($conn, $branchId, $userId, true, $workDate);
            if (!$row) throw new Exception('Cannot create today record.');

            $ti = $row['time_in'];
            $bi = $row['break_in'];
            $bo = $row['break_out'];
            $to = $row['time_out'];

            if ($type === 'time_in') {
                if ($ti) throw new Exception('Already tagged Time In.');
                if ($to) throw new Exception('Already finished the shift.');
                $stmt = $conn->prepare("UPDATE attendance_shift
                    SET time_in=?, updated_at=NOW(), updated_by=?
                    WHERE id=? LIMIT 1");
                if (!$stmt) throw new Exception('Prepare failed (time_in): ' . $conn->error);
                $stmt->bind_param('ssi', $now, $userId, $row['id']);
                $stmt->execute();
                $stmt->close();
            }

            if ($type === 'break_in') {
                if (!$ti) throw new Exception('You must Time In first.');
                if ($to) throw new Exception('Already finished the shift.');
                if ($bi && !$bo) throw new Exception('Already on break.');
                if ($bi && $bo) throw new Exception('Break already completed.');
                $stmt = $conn->prepare("UPDATE attendance_shift
                    SET break_in=?, break_out=NULL, updated_at=NOW(), updated_by=?
                    WHERE id=? LIMIT 1");
                if (!$stmt) throw new Exception('Prepare failed (break_in): ' . $conn->error);
                $stmt->bind_param('ssi', $now, $userId, $row['id']);
                $stmt->execute();
                $stmt->close();
            }

            if ($type === 'break_out') {
                if (!$ti) throw new Exception('You must Time In first.');
                if ($to) throw new Exception('Already finished the shift.');
                if (!$bi) throw new Exception('You are not on break.');
                if ($bo) throw new Exception('Break already ended.');
                $stmt = $conn->prepare("UPDATE attendance_shift
                    SET break_out=?, updated_at=NOW(), updated_by=?
                    WHERE id=? LIMIT 1");
                if (!$stmt) throw new Exception('Prepare failed (break_out): ' . $conn->error);
                $stmt->bind_param('ssi', $now, $userId, $row['id']);
                $stmt->execute();
                $stmt->close();
            }

            if ($type === 'time_out') {
                if (!$ti) throw new Exception('You must Time In first.');
                if ($to) throw new Exception('Already tagged Time Out.');

                if ($row['break_in'] && !$row['break_out']) {
                    $stmt = $conn->prepare("UPDATE attendance_shift
                        SET break_out=?, time_out=?, updated_at=NOW(), updated_by=?
                        WHERE id=? LIMIT 1");
                    if (!$stmt) throw new Exception('Prepare failed (time_out auto break_out): ' . $conn->error);
                    $stmt->bind_param('sssi', $now, $now, $userId, $row['id']);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    $stmt = $conn->prepare("UPDATE attendance_shift
                        SET time_out=?, updated_at=NOW(), updated_by=?
                        WHERE id=? LIMIT 1");
                    if (!$stmt) throw new Exception('Prepare failed (time_out): ' . $conn->error);
                    $stmt->bind_param('ssi', $now, $userId, $row['id']);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $row = getTodayRow($conn, $branchId, $userId, false);
            $worked = computeWorkedSeconds($row, time());

            $response['success'] = true;
            $response['data'] = [
                'tz_name'     => $tzMeta['name'],
                'tz_offset'   => $tzMeta['offset_min'],
                'server_time' => time(),
                'today'       => todayLocal(),
                'record'      => rowToDto($row),
                'worked_sec'  => $worked,
            ];
            break;
        }

        case 'history': {
            $page   = max(1, (int)($_GET['page'] ?? 1));
            $limit  = min(100, max(1, (int)($_GET['limit'] ?? 14)));
            $offset = ($page - 1) * $limit;

            $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM attendance_shift WHERE branch_id=? AND user_id=?");
            if (!$stmt) throw new Exception('Prepare failed (count hist): ' . $conn->error);
            $stmt->bind_param('is', $branchId, $userId);
            $stmt->execute();
            $total = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
            $stmt->close();

            $pages = (int)ceil($total / $limit);

            $stmt = $conn->prepare("SELECT * FROM attendance_shift
                WHERE branch_id=? AND user_id=?
                ORDER BY work_date DESC
                LIMIT ? OFFSET ?");
            if (!$stmt) throw new Exception('Prepare failed (hist): ' . $conn->error);
            $stmt->bind_param('isii', $branchId, $userId, $limit, $offset);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $items = [];
            foreach ($rows as $r) $items[] = rowToDto($r);

            $response['success'] = true;
            $response['data'] = [
                'tz_name'   => $tzMeta['name'],
                'tz_offset' => $tzMeta['offset_min'],
                'items'     => $items,
                'page'      => $page,
                'pages'     => $pages,
                'total'     => $total
            ];
            break;
        }

        default:
            throw new Exception('Unknown action.');
    }
} catch (Throwable $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
