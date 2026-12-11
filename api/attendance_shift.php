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
require_once __DIR__ . '/../modules/attendance_source_helper.php';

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
        'id'               => (int)$row['id'],
        'branch_id'        => (int)$row['branch_id'],
        'user_id'          => (string)$row['user_id'],
        'work_date'        => $row['work_date'],
        'time_in'          => $row['time_in'],
        'break_in'         => $row['break_in'],
        'break_out'        => $row['break_out'],
        'time_out'         => $row['time_out'],

        'time_in_lat'      => isset($row['time_in_lat']) && $row['time_in_lat'] !== null ? (float)$row['time_in_lat'] : null,
        'time_in_lng'      => isset($row['time_in_lng']) && $row['time_in_lng'] !== null ? (float)$row['time_in_lng'] : null,
        'time_in_accuracy' => isset($row['time_in_accuracy']) && $row['time_in_accuracy'] !== null ? (float)$row['time_in_accuracy'] : null,
        'time_in_address'  => $row['time_in_address'] ?? null,

        // epoch (seconds) in the server tz context
        'time_in_ts'       => tsOrNull($row['time_in']),
        'break_in_ts'      => tsOrNull($row['break_in']),
        'break_out_ts'     => tsOrNull($row['break_out']),
        'time_out_ts'      => tsOrNull($row['time_out']),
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

/** Haversine distance in meters between two lat/lng points */
function computeDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earthRadius = 6371000.0; // meters
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) * sin($dLat / 2)
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
       * sin($dLng / 2) * sin($dLng / 2);
    $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
    return $earthRadius * $c;
}

/** Fetch user's geolocation area configuration, taking day-of-week schedule into account */
function getUserGeoConfig(mysqli $conn, int $branchId, string $userId, ?string $workDate = null): array
{
    $default = [
        'track_location'    => 0,
        'geo_lat'           => null,
        'geo_lng'           => null,
        'geo_radius'        => 100,
        'geo_address'       => null,
        'allow_web_timein'  => 1,
        'allow_face_timein' => 1,
    ];
    try {
        // Fetch user default geolocation and time-in restriction settings
        $stmt = $conn->prepare("SELECT track_location, geo_lat, geo_lng, geo_radius, geo_address, allow_web_timein, allow_face_timein FROM users WHERE user_id=? AND acc_no=? LIMIT 1");
        if (!$stmt) {
            $stmt = $conn->prepare("SELECT track_location, geo_lat, geo_lng, geo_radius, geo_address FROM users WHERE user_id=? AND acc_no=? LIMIT 1");
        }
        if (!$stmt) return $default;
        $stmt->bind_param('si', $userId, $branchId);
        $stmt->execute();
        $userRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$userRow) return $default;

        $effective = [
            'track_location'    => (int)($userRow['track_location'] ?? 0) === 1 ? 1 : 0,
            'geo_lat'           => isset($userRow['geo_lat']) && $userRow['geo_lat'] !== null ? (float)$userRow['geo_lat'] : null,
            'geo_lng'           => isset($userRow['geo_lng']) && $userRow['geo_lng'] !== null ? (float)$userRow['geo_lng'] : null,
            'geo_radius'        => max(10, (int)($userRow['geo_radius'] ?? 100)),
            'geo_address'       => $userRow['geo_address'] ?? null,
            'allow_web_timein'  => isset($userRow['allow_web_timein']) ? ((int)$userRow['allow_web_timein'] === 1 ? 1 : 0) : 1,
            'allow_face_timein' => isset($userRow['allow_face_timein']) ? ((int)$userRow['allow_face_timein'] === 1 ? 1 : 0) : 1,
        ];

        // Check day-of-week schedule (1 = Monday, 7 = Sunday)
        $targetDate = $workDate ?? todayLocal();
        $dow = (int)date('N', strtotime($targetDate));

        $stmt2 = $conn->prepare("SELECT is_rest_day, track_location, location_mode, geo_lat, geo_lng, geo_radius, geo_address FROM user_weekly_schedule WHERE user_id=? AND day_of_week=? LIMIT 1");
        if ($stmt2) {
            $stmt2->bind_param('si', $userId, $dow);
            $stmt2->execute();
            $sched = $stmt2->get_result()->fetch_assoc();
            $stmt2->close();

            if ($sched) {
                // If it's a rest day, do not enforce location tracking
                if (!empty($sched['is_rest_day'])) {
                    $effective['track_location'] = 0;
                    return $effective;
                }

                $schedTrack = (int)($sched['track_location'] ?? 0);
                $locMode = (string)($sched['location_mode'] ?? 'default');

                if ($schedTrack === 0) {
                    // Location verification disabled for this specific day (e.g. Work From Home)
                    $effective['track_location'] = 0;
                    return $effective;
                }

                // Location verification enabled for today
                $effective['track_location'] = 1;

                if ($locMode === 'custom' && $sched['geo_lat'] !== null && $sched['geo_lng'] !== null) {
                    // Day has a custom location configured
                    $effective['geo_lat']     = (float)$sched['geo_lat'];
                    $effective['geo_lng']     = (float)$sched['geo_lng'];
                    $effective['geo_radius']  = max(10, (int)($sched['geo_radius'] ?? 100));
                    $effective['geo_address'] = $sched['geo_address'] ?? $effective['geo_address'];
                }
                // If locMode === 'default', keep user's default geo_lat / geo_lng / geo_radius
            }
        }

        return $effective;
    } catch (\Throwable $e) {
        return $default;
    }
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
    try {
        @$conn->query("ALTER TABLE attendance_shift MODIFY user_id VARCHAR(20) NOT NULL");
        @$conn->query("ALTER TABLE attendance_shift MODIFY created_by VARCHAR(20) NULL");
        @$conn->query("ALTER TABLE attendance_shift MODIFY updated_by VARCHAR(20) NULL");
        @$conn->query("ALTER TABLE user_weekly_schedule MODIFY user_id VARCHAR(20) NOT NULL");
    } catch (\Throwable $ignored) {
    }

    // Ensure geolocation columns exist on users and attendance_shift
    $userGeoCols = [
        'track_location' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'geo_lat'        => 'DECIMAL(10, 7) NULL',
        'geo_lng'        => 'DECIMAL(10, 7) NULL',
        'geo_radius'     => 'INT NOT NULL DEFAULT 100',
        'geo_address'    => 'VARCHAR(500) NULL',
    ];
    foreach ($userGeoCols as $colName => $colDef) {
        try {
            $c = $conn->query("SHOW COLUMNS FROM `users` LIKE '{$colName}'");
            if ($c && $c->num_rows === 0) {
                $conn->query("ALTER TABLE `users` ADD COLUMN `{$colName}` {$colDef}");
            }
        } catch (\Throwable $ignored) {
        }
    }

    $geoCols = [
        'time_in_lat'       => 'DECIMAL(10, 7) NULL',
        'time_in_lng'       => 'DECIMAL(10, 7) NULL',
        'time_in_accuracy'  => 'DECIMAL(10, 2) NULL',
        'time_in_address'   => 'VARCHAR(500) NULL',
        'attendance_source' => 'VARCHAR(32) NULL DEFAULT NULL',
    ];
    foreach ($geoCols as $colName => $colDef) {
        try {
            $c = $conn->query("SHOW COLUMNS FROM `attendance_shift` LIKE '{$colName}'");
            if ($c && $c->num_rows === 0) {
                $conn->query("ALTER TABLE `attendance_shift` ADD COLUMN `{$colName}` {$colDef}");
            }
        } catch (\Throwable $ignored) {
        }
    }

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

    $geoConfig       = getUserGeoConfig($conn, $branchId, $userId);
    $trackLocation   = $geoConfig['track_location'];
    $allowWebTimeIn  = (int)($geoConfig['allow_web_timein'] ?? 1);
    $allowFaceTimeIn = (int)($geoConfig['allow_face_timein'] ?? 1);

    switch ($action) {
        case 'status': {
            $row = getTodayRow($conn, $branchId, $userId, true);
            $nowEpoch = time();
            $worked = computeWorkedSeconds($row, $nowEpoch);

            $response['success'] = true;
            $response['data'] = [
                'tz_name'           => $tzMeta['name'],
                'tz_offset'         => $tzMeta['offset_min'], // minutes
                'server_time'       => $nowEpoch,
                'today'             => todayLocal(),
                'track_location'    => $trackLocation,
                'allow_web_timein'  => $allowWebTimeIn,
                'allow_face_timein' => $allowFaceTimeIn,
                'geo_config'        => $geoConfig,
                'record'            => rowToDto($row),
                'worked_sec'        => $worked,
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
            if ($allowWebTimeIn !== 1) {
                if ($allowFaceTimeIn === 1) {
                    throw new Exception('Web portal time-in is restricted for your account. Please use the Face Recognition Kiosk to record your attendance.');
                }
                throw new Exception('Attendance time-in is currently restricted for your account. Please contact your administrator.');
            }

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

            if (!empty($ti) && !empty($to)) {
                throw new Exception("You are already done for the day ({$workDate}). Attendance time keeping is complete for this shift.");
            }

            if ($type === 'time_in') {
                if ($ti) throw new Exception('Already tagged Time In.');
                if ($to) throw new Exception('Already finished the shift.');

                $rawLat  = $_POST['latitude']  ?? $_GET['latitude']  ?? null;
                $rawLng  = $_POST['longitude'] ?? $_GET['longitude'] ?? null;
                $rawAcc  = $_POST['accuracy']  ?? $_GET['accuracy']  ?? null;
                $rawAddr = $_POST['address']   ?? $_GET['address']   ?? null;

                $lat  = ($rawLat !== null && $rawLat !== '' && is_numeric($rawLat)) ? (float)$rawLat : null;
                $lng  = ($rawLng !== null && $rawLng !== '' && is_numeric($rawLng)) ? (float)$rawLng : null;
                $acc  = ($rawAcc !== null && $rawAcc !== '' && is_numeric($rawAcc)) ? (float)$rawAcc : null;
                $addr = ($rawAddr !== null && trim((string)$rawAddr) !== '') ? mb_substr(trim((string)$rawAddr), 0, 500) : null;

                if ($trackLocation === 1) {
                    if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                        throw new Exception('Geolocation tracking is required before you can Time In. Please track your location first.');
                    }

                    if ($geoConfig['geo_lat'] !== null && $geoConfig['geo_lng'] !== null) {
                        $dist = computeDistanceMeters($lat, $lng, (float)$geoConfig['geo_lat'], (float)$geoConfig['geo_lng']);
                        $allowedRadius = max(10, (int)$geoConfig['geo_radius']);
                        if ($dist > $allowedRadius) {
                            $targetLabel = $geoConfig['geo_address'] ?: ($geoConfig['geo_lat'] . ', ' . $geoConfig['geo_lng']);
                            throw new Exception(sprintf(
                                'Outside allowed Time-In area. You are %dm away from "%s" (allowed radius: %dm).',
                                (int)round($dist),
                                $targetLabel,
                                $allowedRadius
                            ));
                        }
                    }
                }

                $punchSource = ($lat !== null && $lng !== null) ? 'web_geotag' : 'web';
                $stmt = $conn->prepare("UPDATE attendance_shift
                    SET time_in=?, time_in_lat=?, time_in_lng=?, time_in_accuracy=?, time_in_address=?, attendance_source=?, updated_at=NOW(), updated_by=?
                    WHERE id=? LIMIT 1");
                if (!$stmt) throw new Exception('Prepare failed (time_in): ' . $conn->error);
                $stmt->bind_param('sdddsssi', $now, $lat, $lng, $acc, $addr, $punchSource, $userId, $row['id']);
                $stmt->execute();
                $stmt->close();
            }

            if ($type === 'break_in') {
                if (!$ti) throw new Exception('You must Time In first.');
                if ($to) throw new Exception('Already finished the shift.');
                if ($bi && !$bo) throw new Exception('Already on break.');
                if ($bi && $bo) throw new Exception('Break already completed.');
                $stmt = $conn->prepare("UPDATE attendance_shift
                    SET break_in=?, break_out=NULL, attendance_source=COALESCE(NULLIF(attendance_source,''),'web'), updated_at=NOW(), updated_by=?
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
                    SET break_out=?, attendance_source=COALESCE(NULLIF(attendance_source,''),'web'), updated_at=NOW(), updated_by=?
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
                        SET break_out=?, time_out=?, attendance_source=COALESCE(NULLIF(attendance_source,''),'web'), updated_at=NOW(), updated_by=?
                        WHERE id=? LIMIT 1");
                    if (!$stmt) throw new Exception('Prepare failed (time_out auto break_out): ' . $conn->error);
                    $stmt->bind_param('sssi', $now, $now, $userId, $row['id']);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    $stmt = $conn->prepare("UPDATE attendance_shift
                        SET time_out=?, attendance_source=COALESCE(NULLIF(attendance_source,''),'web'), updated_at=NOW(), updated_by=?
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
                'tz_name'        => $tzMeta['name'],
                'tz_offset'      => $tzMeta['offset_min'],
                'server_time'    => time(),
                'today'          => todayLocal(),
                'track_location' => $trackLocation,
                'geo_config'     => $geoConfig,
                'record'         => rowToDto($row),
                'worked_sec'     => $worked,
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
