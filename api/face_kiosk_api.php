<?php

declare(strict_types=1);

/**
 * WorkSync Face Attendance Backend API (hosted on the main WorkSync `time/` server).
 *
 * Allows a standalone / remote Face Attendance Kiosk (`face_attendance/`) running on
 * another computer or server (without direct MySQL port 3306 access) to load branch info,
 * issue anti-replay challenges, verify 128-D face embeddings, record attendance punches,
 * and store scan snapshots over HTTPS/HTTP.
 *
 * Authentication:
 *   Header `X-Kiosk-Key` (or JSON `api_key`) validated via hash_equals() against:
 *     1) $_ENV['FACE_KIOSK_API_KEY'] (if configured in time/.env)
 *     2) Derived key: hash_hmac('sha256', 'worksync-face-kiosk-api-v1', $_ENV['JWT_SECRET'])
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/face_crypto.php';
require_once __DIR__ . '/../modules/attendance_source_helper.php';

function fk_json_out(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function fk_read_input(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $dec = json_decode($raw, true);
        if (is_array($dec)) {
            return array_merge($_POST, $dec);
        }
    }
    return $_POST;
}

function fk_expected_api_key(): string
{
    $explicit = trim((string)($_ENV['FACE_KIOSK_API_KEY'] ?? getenv('FACE_KIOSK_API_KEY') ?: ''));
    if ($explicit !== '') {
        return $explicit;
    }
    $jwt = trim((string)($_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET') ?: ''));
    if ($jwt !== '') {
        return hash_hmac('sha256', 'worksync-face-kiosk-api-v1', $jwt);
    }
    return '';
}

function fk_require_api_auth(array $input): void
{
    $expected = fk_expected_api_key();
    if ($expected === '') {
        fk_json_out([
            'success' => false,
            'data'    => null,
            'error'   => 'Server kiosk API key is not configured (set FACE_KIOSK_API_KEY or JWT_SECRET in time/.env).',
        ], 500);
    }

    $provided = trim((string)($_SERVER['HTTP_X_KIOSK_KEY'] ?? ($input['api_key'] ?? '')));
    if ($provided === '' || !hash_equals($expected, $provided)) {
        fk_json_out([
            'success' => false,
            'data'    => null,
            'error'   => 'Unauthorized kiosk API key. Ensure FACE_KIOSK_API_KEY or JWT_SECRET matches time/.env.',
        ], 401);
    }
}

function fk_get_company_name(): string
{
    $v = trim((string)($_ENV['COMPANY_NAME'] ?? getenv('COMPANY_NAME') ?: ''));
    return $v !== '' ? $v : 'WorkSync';
}

function fk_get_verify_threshold(): float
{
    $raw = trim((string)($_ENV['FACE_VERIFY_THRESHOLD'] ?? getenv('FACE_VERIFY_THRESHOLD') ?: ''));
    if ($raw !== '' && is_numeric($raw)) {
        $v = (float)$raw;
        if ($v >= 0.55 && $v <= 0.99) {
            return $v;
        }
    }
    return 0.82;
}

function fk_resolve_branch_id(array $input): int
{
    $req = (int)($_GET['branch_id'] ?? $input['branch_id'] ?? 0);
    if ($req > 0) {
        return $req;
    }
    $envDef = trim((string)($_ENV['FACE_KIOSK_DEFAULT_BRANCH'] ?? getenv('FACE_KIOSK_DEFAULT_BRANCH') ?: ''));
    if ($envDef !== '' && is_numeric($envDef) && (int)$envDef > 0) {
        return (int)$envDef;
    }
    return 1;
}

function fk_ensure_tables(mysqli $conn): void
{
    ensureAttendanceSourceColumn($conn);
    try {
        @$conn->query("
            CREATE TABLE IF NOT EXISTS `user_face_biometrics` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `branch_id` INT NOT NULL,
                `user_id` VARCHAR(20) NOT NULL,
                `model_name` VARCHAR(64) NOT NULL DEFAULT 'face-api-resnet34-128d',
                `embedding_dim` SMALLINT NOT NULL DEFAULT 128,
                `embedding_cipher` MEDIUMTEXT NOT NULL,
                `embedding_iv` VARCHAR(32) NOT NULL,
                `embedding_tag` VARCHAR(32) NOT NULL,
                `embedding_sha256` CHAR(64) NULL DEFAULT NULL,
                `key_version` VARCHAR(20) NOT NULL DEFAULT 'v1',
                `liveness_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `quality_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `challenges_passed` VARCHAR(255) NOT NULL DEFAULT '',
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `registered_by` VARCHAR(50) NULL,
                `registered_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uq_face_branch_user` (`branch_id`, `user_id`),
                KEY `idx_face_branch_active` (`branch_id`, `is_active`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        @$conn->query("
            CREATE TABLE IF NOT EXISTS `face_attendance_nonces` (
                `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                `nonce` VARCHAR(64) NOT NULL,
                `branch_id` INT NOT NULL,
                `challenges_json` VARCHAR(255) NOT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'issued',
                `ip_address` VARCHAR(45) NULL,
                `expires_at` DATETIME NOT NULL,
                `used_at` DATETIME NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uq_fan_nonce` (`nonce`),
                KEY `idx_fan_branch_time` (`branch_id`, `created_at`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        @$conn->query("
            CREATE TABLE IF NOT EXISTS `face_attendance_logs` (
                `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                `branch_id` INT NOT NULL,
                `user_id` VARCHAR(20) NULL,
                `punch_type` VARCHAR(20) NOT NULL,
                `similarity_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `liveness_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `quality_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `status` VARCHAR(20) NOT NULL DEFAULT 'accepted',
                `reason` VARCHAR(255) NULL,
                `ip_address` VARCHAR(45) NULL,
                `capture_image` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY `idx_fal_branch_date` (`branch_id`, `created_at`),
                KEY `idx_fal_user` (`user_id`, `created_at`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        $chkCap = @$conn->query("SHOW COLUMNS FROM `face_attendance_logs` LIKE 'capture_image'");
        if ($chkCap && $chkCap->num_rows === 0) {
            @$conn->query("ALTER TABLE `face_attendance_logs` ADD COLUMN `capture_image` VARCHAR(255) NULL DEFAULT NULL AFTER `ip_address`");
        }
    } catch (\Throwable $ignored) {
    }
}

function fk_fetch_branch_info(mysqli $conn, int $branchId): array
{
    $info = [
        'acc_no'   => $branchId,
        'name'     => fk_get_company_name(),
        'timezone' => null,
    ];
    try {
        $stmt = $conn->prepare("SELECT acc_no, name FROM business_information WHERE acc_no = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('i', $branchId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($row && trim((string)($row['name'] ?? '')) !== '') {
                $info['name'] = trim((string)$row['name']);
            }
        }
    } catch (\Throwable $ignored) {
    }
    return $info;
}

function fk_apply_timezone(mysqli $conn, ?string $dbTz, array $input): array
{
    $safeList = ['America/Chicago', 'Asia/Manila', 'America/New_York', 'America/Los_Angeles', 'UTC'];
    $override = trim((string)($_GET['tz'] ?? $input['tz'] ?? ''));
    $envTz    = trim((string)($_ENV['FACE_KIOSK_TIMEZONE'] ?? getenv('FACE_KIOSK_TIMEZONE') ?: ($_ENV['APP_TIMEZONE'] ?? getenv('APP_TIMEZONE') ?: '')));

    if ($override !== '' && in_array($override, $safeList, true)) {
        $tzName = $override;
    } elseif ($envTz !== '' && @timezone_open($envTz)) {
        $tzName = $envTz;
    } elseif ($dbTz && @timezone_open($dbTz)) {
        $tzName = $dbTz;
    } else {
        $tzName = 'America/Chicago';
    }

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

function fk_public_base_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') {
        return '';
    }
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '');
    // SCRIPT_NAME ends in /api/face_kiosk_api.php -> strip that suffix
    $basePath = preg_replace('#/api/[^/]+$#', '', $script);
    return $scheme . '://' . $host . rtrim((string)$basePath, '/');
}

function fk_resolve_avatar_url(?string $img): ?string
{
    $raw = trim((string)$img);
    if ($raw === '') {
        return null;
    }
    if (preg_match('#^(https?://|data:|/)#i', $raw)) {
        return $raw;
    }
    $base = fk_public_base_url();
    return $base !== '' ? ($base . '/' . ltrim($raw, '/')) : ltrim($raw, '/');
}

function fk_is_virtual_camera_label(string $label): bool
{
    $l = strtolower(trim($label));
    if ($l === '') return false;
    $blocked = [
        'obs virtual', 'obs-camera', 'obs studio', 'manycam', 'snap camera',
        'splitcam', 'youcam', 'camtwist', 'droidcam', 'iriun', 'epoccam',
        'virtual camera', 'virtual webcam', 'fake video', 'screen capture',
        'xsplit vcam', 'ndi video',
    ];
    foreach ($blocked as $needle) {
        if (str_contains($l, $needle)) return true;
    }
    return false;
}

function fk_hms(int $sec): string
{
    $sec = max(0, $sec);
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}

function fk_compute_worked_sec(array $row, ?int $nowTs = null): int
{
    if (empty($row['time_in'])) return 0;
    $nowTs = $nowTs ?? time();
    $ti = strtotime((string)$row['time_in']);
    if ($ti === false) return 0;
    $to = !empty($row['time_out']) ? strtotime((string)$row['time_out']) : $nowTs;
    if ($to === false || $to < $ti) return 0;

    $base = $to - $ti;
    $breakDur = 0;
    if (!empty($row['break_in'])) {
        $bi = strtotime((string)$row['break_in']);
        $bo = !empty($row['break_out']) ? strtotime((string)$row['break_out']) : $to;
        if ($bi !== false && $bo !== false && $bo > $bi) {
            $breakDur = $bo - $bi;
        }
    }
    return max(0, $base - $breakDur);
}

function fk_resolve_next_punch(array $row): ?string
{
    $ti = $row['time_in'] ?? null;
    $bi = $row['break_in'] ?? null;
    $bo = $row['break_out'] ?? null;
    $to = $row['time_out'] ?? null;

    if (empty($ti)) return 'time_in';
    if (!empty($to)) return null;
    if (empty($bi)) return 'break_in';
    if (empty($bo)) return 'break_out';
    return 'time_out';
}

function fk_save_capture(?string $dataUrl, int $branchId, string $workDate): ?string
{
    $raw = trim((string)$dataUrl);
    if ($raw === '' || !preg_match('#^data:image/(jpeg|jpg|png|webp);base64,([A-Za-z0-9+/=]+)$#i', $raw, $m)) {
        return null;
    }

    $bin = base64_decode($m[2], true);
    if (!is_string($bin) || $bin === '' || strlen($bin) > 650 * 1024) {
        return null;
    }

    $ext = strtolower($m[1]) === 'png' ? 'png' : (strtolower($m[1]) === 'webp' ? 'webp' : 'jpg');
    if (function_exists('getimagesizefromstring')) {
        $info = @getimagesizefromstring($bin);
        if (!is_array($info) || empty($info[0]) || empty($info[1])) {
            return null;
        }
    }

    $safeDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate) ? $workDate : date('Y-m-d');
    $baseDir  = __DIR__ . '/../uploads/face_captures';
    if (!is_dir($baseDir)) {
        @mkdir($baseDir, 0755, true);
    }
    $htaccessPath = $baseDir . '/.htaccess';
    if (is_dir($baseDir) && !is_file($htaccessPath)) {
        @file_put_contents($htaccessPath, "<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|phar|cgi|pl)$\">\n    Require all denied\n</FilesMatch>\nOptions -Indexes\n");
    }

    $relDir = 'uploads/face_captures/' . $safeDate;
    $absDir = __DIR__ . '/../' . $relDir;
    if (!is_dir($absDir) && !@mkdir($absDir, 0755, true) && !is_dir($absDir)) {
        return null;
    }

    try {
        $rand = bin2hex(random_bytes(5));
    } catch (\Throwable $e) {
        $rand = substr(md5((string)mt_rand() . microtime()), 0, 10);
    }
    $filename = sprintf('b%d_%s_%s.%s', $branchId, date('His'), $rand, $ext);
    $absPath  = $absDir . '/' . $filename;

    if ($ext === 'jpg' && function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $im = @imagecreatefromstring($bin);
        if ($im) {
            $ok = @imagejpeg($im, $absPath, 82);
            imagedestroy($im);
            if ($ok) {
                return $relDir . '/' . $filename;
            }
        }
    }

    if (@file_put_contents($absPath, $bin) !== false) {
        return $relDir . '/' . $filename;
    }

    return null;
}

function fk_log_event(
    mysqli $conn,
    int $branchId,
    ?string $userId,
    string $punchType,
    float $sim,
    float $liveness,
    float $quality,
    string $status,
    string $reason,
    string $ip,
    ?string $captureRel = null
): void {
    try {
        $stmt = $conn->prepare("
            INSERT INTO face_attendance_logs
                (branch_id, user_id, punch_type, similarity_score, liveness_score, quality_score, status, reason, ip_address, capture_image, created_at)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        if ($stmt) {
            $s = max(0.0, min(1.0, round($sim, 4)));
            $l = max(0.0, min(1.0, round($liveness, 4)));
            $q = max(0.0, min(1.0, round($quality, 4)));
            $rShort = mb_substr($reason, 0, 255);
            $capShort = $captureRel !== null ? mb_substr($captureRel, 0, 255) : null;
            $stmt->bind_param('issdddssss', $branchId, $userId, $punchType, $s, $l, $q, $status, $rShort, $ip, $capShort);
            $stmt->execute();
            $stmt->close();
        }
    } catch (\Throwable $ignored) {
    }
}

function fk_build_feed_and_stats(mysqli $conn, int $branchId, string $today): array
{
    $hasUserNameCols = false;
    try {
        $c1 = $conn->query("SHOW COLUMNS FROM `users` LIKE 'first_name'");
        $hasUserNameCols = ($c1 && $c1->num_rows > 0);
    } catch (\Throwable $ignored) {
    }

    $firstExpr = $hasUserNameCols ? "COALESCE(ui.first_name COLLATE utf8mb4_general_ci, u.first_name COLLATE utf8mb4_general_ci, '')" : "COALESCE(ui.first_name COLLATE utf8mb4_general_ci, '')";
    $lastExpr  = $hasUserNameCols ? "COALESCE(ui.last_name COLLATE utf8mb4_general_ci, u.last_name COLLATE utf8mb4_general_ci, '')" : "COALESCE(ui.last_name COLLATE utf8mb4_general_ci, '')";

    $cntStmt = $conn->prepare("
        SELECT COUNT(*) AS c
        FROM user_face_biometrics b
        INNER JOIN users u ON u.user_id COLLATE utf8mb4_general_ci = b.user_id COLLATE utf8mb4_general_ci AND u.acc_no = b.branch_id
        WHERE b.branch_id = ? AND b.is_active = 1 AND u.status <> '0'
    ");
    $cntStmt->bind_param('i', $branchId);
    $cntStmt->execute();
    $enrolledCount = (int)($cntStmt->get_result()->fetch_assoc()['c'] ?? 0);
    $cntStmt->close();

    $sql = "
        SELECT
            a.id, a.user_id, a.work_date, a.time_in, a.break_in, a.break_out, a.time_out,
            u.username,
            TRIM(CONCAT({$firstExpr}, CASE WHEN {$lastExpr} <> '' THEN CONCAT(' ', {$lastExpr}) ELSE '' END)) AS full_name,
            COALESCE(ui.image, '') AS image,
            COALESCE(d.dept_name, '') AS dept_name,
            (
                SELECT f.similarity_score
                FROM face_attendance_logs f
                WHERE f.branch_id = a.branch_id
                  AND f.user_id COLLATE utf8mb4_general_ci = a.user_id COLLATE utf8mb4_general_ci
                  AND f.status COLLATE utf8mb4_general_ci = 'accepted'
                  AND DATE(f.created_at) = a.work_date
                ORDER BY f.id DESC LIMIT 1
            ) AS last_similarity
        FROM attendance_shift a
        LEFT JOIN users u ON u.user_id COLLATE utf8mb4_general_ci = a.user_id COLLATE utf8mb4_general_ci AND u.acc_no = a.branch_id
        LEFT JOIN user_information ui ON ui.user_id COLLATE utf8mb4_general_ci = a.user_id COLLATE utf8mb4_general_ci
        LEFT JOIN departments d ON d.id = u.department_id
        WHERE a.branch_id = ? AND a.work_date = ?
        ORDER BY COALESCE(a.updated_at, a.created_at) DESC, a.id DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('is', $branchId, $today);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $feed = [];
    $presentCount = 0;
    $workingCount = 0;
    $onBreakCount = 0;
    $completedCount = 0;
    $nowTs = time();

    foreach ($rows as $r) {
        if (empty($r['time_in'])) continue;
        $presentCount++;
        $status = 'working';
        if (!empty($r['time_out'])) {
            $status = 'completed';
            $completedCount++;
        } elseif (!empty($r['break_in']) && empty($r['break_out'])) {
            $status = 'on_break';
            $onBreakCount++;
        } else {
            $workingCount++;
        }

        $name = trim((string)($r['full_name'] ?? ''));
        if ($name === '') $name = (string)($r['username'] ?: ('User #' . $r['user_id']));
        $workedSec = fk_compute_worked_sec($r, $nowTs);

        $feed[] = [
            'id'              => (int)$r['id'],
            'user_id'         => (string)$r['user_id'],
            'username'        => (string)($r['username'] ?? ''),
            'full_name'       => $name,
            'dept_name'       => (string)($r['dept_name'] ?? ''),
            'avatar_url'      => fk_resolve_avatar_url((string)($r['image'] ?? '')),
            'time_in'         => $r['time_in'],
            'break_in'        => $r['break_in'],
            'break_out'       => $r['break_out'],
            'time_out'        => $r['time_out'],
            'worked_hms'      => fk_hms($workedSec),
            'status'          => $status,
            'last_similarity' => $r['last_similarity'] !== null ? round((float)$r['last_similarity'], 4) : null,
        ];
    }

    return [
        'stats' => [
            'enrolled_faces' => $enrolledCount,
            'present_today'  => $presentCount,
            'working'        => $workingCount,
            'on_break'       => $onBreakCount,
            'completed'      => $completedCount,
        ],
        'feed' => $feed,
    ];
}

$lastCaptureUrl = null;

try {
    if (!empty($_FILES)) {
        fk_json_out(['success' => false, 'data' => null, 'error' => 'Raw file uploads are prohibited.'], 400);
    }

    $input = fk_read_input();
    fk_require_api_auth($input);

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');
    @$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");
    fk_ensure_tables($conn);

    $action   = trim((string)($_GET['action'] ?? $input['action'] ?? 'bootstrap'));
    $clientIp = substr(trim((string)($_SERVER['HTTP_X_KIOSK_CLIENT_IP'] ?? ($input['client_ip'] ?? ($_SERVER['REMOTE_ADDR'] ?? '')))), 0, 45);
    $branchId = fk_resolve_branch_id($input);
    $branchInfo = fk_fetch_branch_info($conn, $branchId);
    $tzMeta     = fk_apply_timezone($conn, $branchInfo['timezone'], $input);
    $today      = date('Y-m-d');
    $basePublic = fk_public_base_url();

    switch ($action) {
        case 'bootstrap':
        case 'feed': {
            $feedData = fk_build_feed_and_stats($conn, $branchId, $today);
            fk_json_out([
                'success' => true,
                'data'    => [
                    'branch'      => $branchInfo,
                    'branches'    => [],
                    'tz_name'     => $tzMeta['name'],
                    'tz_offset'   => $tzMeta['offset_min'],
                    'server_time' => time(),
                    'today'       => $today,
                    'is_admin'    => false,
                    'admin_user'  => '',
                    'threshold'   => fk_get_verify_threshold(),
                    'stats'       => $feedData['stats'],
                    'feed'        => $feedData['feed'],
                ],
                'error'   => null,
            ]);
        }

        case 'challenge': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }

            $rl = $conn->prepare("
                SELECT COUNT(*) AS cnt
                FROM face_attendance_nonces
                WHERE branch_id = ? AND ip_address = ? AND created_at >= (NOW() - INTERVAL 1 MINUTE)
            ");
            $rl->bind_param('is', $branchId, $clientIp);
            $rl->execute();
            $cnt = (int)($rl->get_result()->fetch_assoc()['cnt'] ?? 0);
            $rl->close();
            if ($cnt >= 40) {
                throw new Exception('Too many scan attempts. Please wait a moment.');
            }

            @$conn->query("DELETE FROM face_attendance_nonces WHERE created_at < (NOW() - INTERVAL 1 DAY)");

            $pool = [
                ['code' => 'blink_once', 'label' => 'Blink naturally once'],
                ['code' => 'smile',      'label' => 'Hold a gentle smile'],
            ];
            $chosen = [$pool[random_int(0, count($pool) - 1)]];
            $codes  = array_column($chosen, 'code');
            $nonce  = bin2hex(random_bytes(32));
            $ttlSec = 60;
            $cJson  = json_encode($codes);

            $ins = $conn->prepare("
                INSERT INTO face_attendance_nonces (nonce, branch_id, challenges_json, status, ip_address, expires_at, created_at)
                VALUES (?, ?, ?, 'issued', ?, DATE_ADD(NOW(), INTERVAL ? SECOND), NOW())
            ");
            $ins->bind_param('sissi', $nonce, $branchId, $cJson, $clientIp, $ttlSec);
            $ins->execute();
            $ins->close();

            fk_json_out([
                'success' => true,
                'data'    => [
                    'nonce'      => $nonce,
                    'challenges' => $chosen,
                    'ttl_sec'    => $ttlSec,
                ],
                'error'   => null,
            ]);
        }

        case 'verify_and_punch': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }

            $nonce        = trim((string)($input['nonce'] ?? ''));
            $reqPunchType = strtolower(trim((string)($input['punch_type'] ?? 'auto')));
            $embeddingRaw = $input['embedding'] ?? null;
            $liveness     = is_array($input['liveness'] ?? null) ? $input['liveness'] : [];
            $streamMeta   = is_array($input['stream_meta'] ?? null) ? $input['stream_meta'] : [];

            if (!in_array($reqPunchType, ['auto', 'time_in', 'break_in', 'break_out', 'time_out'], true)) {
                $reqPunchType = 'auto';
            }
            if (!preg_match('/^[a-f0-9]{64}$/', $nonce)) {
                throw new Exception('Invalid or missing scan session token.');
            }

            $cStmt = $conn->prepare("
                SELECT id, challenges_json, status, (expires_at < NOW()) AS is_expired
                FROM face_attendance_nonces
                WHERE nonce = ? AND branch_id = ?
                LIMIT 1
            ");
            $cStmt->bind_param('si', $nonce, $branchId);
            $cStmt->execute();
            $cRow = $cStmt->get_result()->fetch_assoc();
            $cStmt->close();

            if (!$cRow) {
                throw new Exception('Scan session not found. Please start scan again.');
            }

            $captureRelPath = fk_save_capture(is_string($input['snapshot'] ?? null) ? $input['snapshot'] : null, $branchId, $today);
            $captureFullUrl = ($captureRelPath !== null && $basePublic !== '') ? ($basePublic . '/' . $captureRelPath) : $captureRelPath;
            $lastCaptureUrl = $captureFullUrl;

            if ((string)$cRow['status'] !== 'issued') {
                fk_log_event($conn, $branchId, null, $reqPunchType, 0.0, 0.0, 0.0, 'rejected', 'Replay token rejected', $clientIp, $captureRelPath);
                throw new Exception('Scan token already used or expired (replay blocked).');
            }
            if ((int)$cRow['is_expired'] === 1) {
                $exp = $conn->prepare("UPDATE face_attendance_nonces SET status = 'expired' WHERE id = ?");
                $exp->bind_param('i', $cRow['id']);
                $exp->execute();
                $exp->close();
                fk_log_event($conn, $branchId, null, $reqPunchType, 0.0, 0.0, 0.0, 'rejected', 'Scan session timed out', $clientIp, $captureRelPath);
                throw new Exception('Scan session timed out (60s). Please tap Start Scan again.');
            }

            $consume = $conn->prepare("UPDATE face_attendance_nonces SET status = 'used', used_at = NOW() WHERE id = ? AND status = 'issued' LIMIT 1");
            $consume->bind_param('i', $cRow['id']);
            $consume->execute();
            $affected = $consume->affected_rows;
            $consume->close();
            if ($affected !== 1) {
                throw new Exception('Concurrent replay blocked. Please scan again.');
            }

            $expectedCodes  = json_decode((string)$cRow['challenges_json'], true);
            $completedRaw   = is_array($liveness['completed_challenges'] ?? null) ? $liveness['completed_challenges'] : [];
            $completedCodes = [];
            foreach ($completedRaw as $item) {
                if (is_array($item) && !empty($item['code'])) {
                    $completedCodes[] = (string)$item['code'];
                }
            }
            if (!is_array($expectedCodes) || $completedCodes !== $expectedCodes) {
                fk_log_event($conn, $branchId, null, $reqPunchType, 0.0, 0.0, 0.0, 'rejected', 'Active liveness incomplete', $clientIp, $captureRelPath);
                throw new Exception('Liveness check not completed. Please perform the on-screen prompt.');
            }

            $durationMs       = (float)($liveness['duration_ms'] ?? 0);
            $frameCount       = (int)($liveness['frame_count'] ?? 0);
            $passiveScore     = (float)($liveness['passive_score'] ?? 0);
            $qualityScore     = (float)($liveness['quality_score'] ?? 0);
            $selfConsistency  = (float)($liveness['embedding_consistency'] ?? 0);
            $uniqueFrameRatio = (float)($liveness['unique_frame_ratio'] ?? 0);

            $camLabel  = (string)($streamMeta['label'] ?? '');
            $camWidth  = (int)($streamMeta['width'] ?? 0);
            $camHeight = (int)($streamMeta['height'] ?? 0);
            $camFps    = (float)($streamMeta['frame_rate'] ?? 0);

            if (fk_is_virtual_camera_label($camLabel)) {
                fk_log_event($conn, $branchId, null, $reqPunchType, 0.0, $passiveScore, $qualityScore, 'rejected', 'Virtual camera blocked: ' . $camLabel, $clientIp, $captureRelPath);
                throw new Exception('Virtual camera blocked ("' . $camLabel . '"). Use a real physical webcam.');
            }
            if ($camWidth < 320 || $camHeight < 240 || ($camFps > 0 && $camFps < 8)) {
                fk_log_event($conn, $branchId, null, $reqPunchType, 0.0, $passiveScore, $qualityScore, 'rejected', 'Camera resolution/FPS too low', $clientIp, $captureRelPath);
                throw new Exception('Camera resolution or frame rate is too low for biometric verification.');
            }
            if ($durationMs < 500 || $frameCount < 8 || $uniqueFrameRatio < 0.70) {
                fk_log_event($conn, $branchId, null, $reqPunchType, 0.0, $passiveScore, $qualityScore, 'rejected', 'Static/insufficient frames', $clientIp, $captureRelPath);
                throw new Exception('Live stream check failed (insufficient or static video frames).');
            }
            if ($passiveScore < 0.50 || $qualityScore < 0.50 || $selfConsistency < 0.85) {
                fk_log_event($conn, $branchId, null, $reqPunchType, 0.0, $passiveScore, $qualityScore, 'rejected', 'Passive spoof or poor quality', $clientIp, $captureRelPath);
                throw new Exception('Anti-spoofing or lighting quality check failed. Ensure good lighting and hold steady.');
            }

            if (!is_array($embeddingRaw)) {
                throw new Exception('Missing face embedding.');
            }
            $probeVec = face_validate_and_normalize_embedding($embeddingRaw, FACE_EMBEDDING_DIM_DEFAULT);

            $hasUserNameCols = false;
            try {
                $uc = $conn->query("SHOW COLUMNS FROM `users` LIKE 'first_name'");
                $hasUserNameCols = ($uc && $uc->num_rows > 0);
            } catch (\Throwable $ignored) {
            }
            $uFirstSel = $hasUserNameCols ? "u.first_name, u.last_name," : "'' AS first_name, '' AS last_name,";
            $dFirstExpr = $hasUserNameCols ? "COALESCE(ui.first_name COLLATE utf8mb4_general_ci, u.first_name COLLATE utf8mb4_general_ci, '')" : "COALESCE(ui.first_name COLLATE utf8mb4_general_ci, '')";
            $dLastExpr  = $hasUserNameCols ? "COALESCE(ui.last_name COLLATE utf8mb4_general_ci, u.last_name COLLATE utf8mb4_general_ci, '')" : "COALESCE(ui.last_name COLLATE utf8mb4_general_ci, '')";

            $stmtFaces = $conn->prepare("
                SELECT b.user_id, b.embedding_cipher, b.embedding_iv, b.embedding_tag, b.key_version, b.embedding_dim,
                       u.username, u.status AS user_status, {$uFirstSel}
                       {$dFirstExpr} AS disp_first,
                       {$dLastExpr} AS disp_last,
                       COALESCE(ui.image, '') AS image,
                       COALESCE(d.dept_name, '') AS dept_name
                FROM user_face_biometrics b
                INNER JOIN users u ON u.user_id COLLATE utf8mb4_general_ci = b.user_id COLLATE utf8mb4_general_ci AND u.acc_no = b.branch_id
                LEFT JOIN user_information ui ON ui.user_id COLLATE utf8mb4_general_ci = b.user_id COLLATE utf8mb4_general_ci
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE b.branch_id = ? AND b.is_active = 1 AND u.status <> '0'
            ");
            $stmtFaces->bind_param('i', $branchId);
            $stmtFaces->execute();
            $candidates = $stmtFaces->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmtFaces->close();

            if (empty($candidates)) {
                throw new Exception('No employees in this branch have registered Face ID yet. Register faces in User Management first.');
            }

            $bestMatch = null;
            $bestSim   = -1.0;
            $secondSim = -1.0;

            foreach ($candidates as $cand) {
                try {
                    $storedVec = face_decrypt_embedding(
                        (string)$cand['embedding_cipher'],
                        (string)$cand['embedding_iv'],
                        (string)$cand['embedding_tag'],
                        $branchId,
                        (string)$cand['user_id'],
                        (string)($cand['key_version'] ?: FACE_KEY_VERSION_CURRENT),
                        (int)($cand['embedding_dim'] ?: FACE_EMBEDDING_DIM_DEFAULT)
                    );
                    $sim = face_cosine_similarity($probeVec, $storedVec);
                    if ($sim > $bestSim) {
                        $secondSim = $bestSim;
                        $bestSim   = $sim;
                        $bestMatch = $cand;
                    } elseif ($sim > $secondSim) {
                        $secondSim = $sim;
                    }
                } catch (\Throwable $ignored) {
                }
            }

            $verifyThreshold = fk_get_verify_threshold();
            if (!$bestMatch || $bestSim < $verifyThreshold) {
                $bestPct = $bestSim > 0 ? number_format($bestSim * 100, 1) . '%' : '0%';
                fk_log_event($conn, $branchId, null, $reqPunchType, max(0.0, $bestSim), $passiveScore, $qualityScore, 'rejected', 'Unrecognized face (best=' . $bestPct . ')', $clientIp, $captureRelPath);
                throw new Exception("Face not recognized (best match {$bestPct}, required " . number_format($verifyThreshold * 100, 0) . "%). Make sure your Face ID is registered in User Management.");
            }

            if ($secondSim >= $verifyThreshold && ($bestSim - $secondSim) < 0.025) {
                fk_log_event($conn, $branchId, null, $reqPunchType, $bestSim, $passiveScore, $qualityScore, 'rejected', 'Ambiguous 1:N match margin too tight', $clientIp, $captureRelPath);
                throw new Exception('Ambiguous match between multiple profiles. Please step into even lighting and try again.');
            }

            $matchedUserId   = (string)$bestMatch['user_id'];
            $matchedUsername = (string)($bestMatch['username'] ?? '');
            $matchedFullName = trim((string)($bestMatch['disp_first'] ?? '') . ' ' . (string)($bestMatch['disp_last'] ?? ''));
            if ($matchedFullName === '') $matchedFullName = $matchedUsername ?: ('User #' . $matchedUserId);

            // Enforce per-user Face Recognition Kiosk time-in restriction
            try {
                $rStmt = $conn->prepare("SELECT allow_face_timein, allow_web_timein FROM users WHERE user_id COLLATE utf8mb4_general_ci = ? AND acc_no = ? LIMIT 1");
                if ($rStmt) {
                    $rStmt->bind_param('si', $matchedUserId, $branchId);
                    $rStmt->execute();
                    $rRow = $rStmt->get_result()->fetch_assoc();
                    $rStmt->close();
                    if ($rRow && isset($rRow['allow_face_timein']) && (int)$rRow['allow_face_timein'] === 0) {
                        $webAllowed = !isset($rRow['allow_web_timein']) || (int)$rRow['allow_web_timein'] === 1;
                        $msg = $webAllowed
                            ? 'Face Recognition Kiosk time-in is restricted for your account. Please use the Web Portal to record your attendance.'
                            : 'Attendance time-in is currently restricted for your account. Please contact your administrator.';
                        fk_log_event($conn, $branchId, $matchedUserId, $reqPunchType, $bestSim, $passiveScore, $qualityScore, 'rejected', 'Face kiosk time-in restricted for user', $clientIp, $captureRelPath);
                        throw new Exception($msg);
                    }
                }
            } catch (Exception $restrictEx) {
                if (stripos($restrictEx->getMessage(), 'restricted') !== false) {
                    throw $restrictEx;
                }
            }

            $rowStmt = $conn->prepare("SELECT * FROM attendance_shift WHERE branch_id = ? AND user_id = ? AND work_date = ? LIMIT 1");
            $rowStmt->bind_param('iss', $branchId, $matchedUserId, $today);
            $rowStmt->execute();
            $shiftRow = $rowStmt->get_result()->fetch_assoc();
            $rowStmt->close();

            if (!$shiftRow) {
                $insShift = $conn->prepare("INSERT INTO attendance_shift (branch_id, user_id, work_date, attendance_source, created_at, created_by) VALUES (?, ?, ?, 'face_recognition', NOW(), ?)");
                $insShift->bind_param('isss', $branchId, $matchedUserId, $today, $matchedUserId);
                $insShift->execute();
                $insShift->close();

                $rowStmt = $conn->prepare("SELECT * FROM attendance_shift WHERE branch_id = ? AND user_id = ? AND work_date = ? LIMIT 1");
                $rowStmt->bind_param('iss', $branchId, $matchedUserId, $today);
                $rowStmt->execute();
                $shiftRow = $rowStmt->get_result()->fetch_assoc();
                $rowStmt->close();
            }

            $ti = $shiftRow['time_in'];
            $bi = $shiftRow['break_in'];
            $bo = $shiftRow['break_out'];
            $to = $shiftRow['time_out'];
            $nowStr    = date('Y-m-d H:i:s');
            $kioskAddr = 'Face Kiosk (' . $branchInfo['name'] . ')';

            $alreadyRecorded      = false;
            $multipleScanned      = false;
            $cooldownRemainingSec = 0;
            $limitReached         = false;
            $limitMessage         = '';
            $isDayCompleted       = (!empty($ti) && !empty($to));

            $stepNames = [
                'time_in'   => 'Time In',
                'break_in'  => 'Break Start',
                'break_out' => 'Break End',
                'time_out'  => 'Time Out',
            ];

            if ($isDayCompleted) {
                $alreadyRecorded = true;
                $multipleScanned = true;
                $limitReached    = true;
                $punchType       = 'completed';
                $limitMessage    = "You are already done for the day ({$today}). Daily attendance time keeping is already completed.";
            } else {
                $punchType = $reqPunchType === 'auto' ? fk_resolve_next_punch($shiftRow) : $reqPunchType;

                if ($reqPunchType === 'auto') {
                    $lastPunchTs  = null;
                    $lastPunchKey = null;
                    foreach (['time_in' => $ti, 'break_in' => $bi, 'break_out' => $bo, 'time_out' => $to] as $k => $tsRaw) {
                        if (!empty($tsRaw)) {
                            $t = strtotime((string)$tsRaw);
                            if ($t !== false && ($lastPunchTs === null || $t >= $lastPunchTs)) {
                                $lastPunchTs  = $t;
                                $lastPunchKey = $k;
                            }
                        }
                    }
                    if ($punchType === null) {
                        $alreadyRecorded = true;
                        $multipleScanned = true;
                        $limitReached    = true;
                        $punchType       = 'completed';
                        $limitMessage    = "You are already done for the day ({$today}). Daily attendance time keeping is already completed.";
                    } elseif ($lastPunchTs !== null && (time() - $lastPunchTs) < 60) {
                        $elapsedSec           = max(0, time() - $lastPunchTs);
                        $cooldownRemainingSec = max(1, 60 - $elapsedSec);
                        $alreadyRecorded      = true;
                        $multipleScanned      = true;
                        $punchType            = 'cooldown_' . ($lastPunchKey ?: 'checked');
                        $lastLabel            = $stepNames[$lastPunchKey] ?? 'attendance check';
                        $limitMessage         = "Multiple scan detected — {$matchedFullName}'s {$lastLabel} was already recorded {$elapsedSec}s ago. Please wait {$cooldownRemainingSec}s before scanning again.";
                    }
                } elseif ($punchType === null) {
                    $alreadyRecorded = true;
                    $multipleScanned = true;
                    $limitReached    = true;
                    $punchType       = 'completed';
                    $limitMessage    = "You are already done for the day ({$today}). Daily attendance time keeping is already completed.";
                }
            }

            if (!$alreadyRecorded) {
                if ($punchType === 'time_in') {
                    if (!empty($ti)) {
                        $alreadyRecorded = true;
                        $multipleScanned = true;
                        $punchType       = 'cooldown_time_in';
                        $limitMessage    = "Multiple scan detected — {$matchedFullName} has already clocked Time In today.";
                    } elseif (!empty($to)) {
                        $alreadyRecorded = true;
                        $multipleScanned = true;
                        $limitReached    = true;
                        $punchType       = 'completed';
                        $limitMessage    = "You are already done for the day ({$today}). Daily attendance time keeping is already completed.";
                    } else {
                        $upd = $conn->prepare("UPDATE attendance_shift SET time_in = ?, time_in_address = ?, attendance_source = 'face_recognition', updated_at = NOW(), updated_by = ? WHERE id = ? LIMIT 1");
                        $upd->bind_param('sssi', $nowStr, $kioskAddr, $matchedUserId, $shiftRow['id']);
                        $upd->execute();
                        $upd->close();
                    }
                } elseif ($punchType === 'break_in') {
                    if (empty($ti)) throw new Exception("{$matchedFullName} must Time In before starting break.");
                    if (!empty($to)) {
                        $alreadyRecorded = true;
                        $multipleScanned = true;
                        $limitReached    = true;
                        $punchType       = 'completed';
                        $limitMessage    = "You are already done for the day ({$today}). Daily attendance time keeping is already completed.";
                    } elseif (!empty($bi)) {
                        $alreadyRecorded = true;
                        $multipleScanned = true;
                        $punchType       = 'cooldown_break_in';
                        $limitMessage    = empty($bo)
                            ? "Multiple scan detected — {$matchedFullName} is already on break today."
                            : "Multiple scan detected — {$matchedFullName} already completed break today.";
                    } else {
                        $upd = $conn->prepare("UPDATE attendance_shift SET break_in = ?, break_out = NULL, attendance_source = COALESCE(NULLIF(attendance_source, ''), 'face_recognition'), updated_at = NOW(), updated_by = ? WHERE id = ? LIMIT 1");
                        $upd->bind_param('ssi', $nowStr, $matchedUserId, $shiftRow['id']);
                        $upd->execute();
                        $upd->close();
                    }
                } elseif ($punchType === 'break_out') {
                    if (empty($ti)) throw new Exception("{$matchedFullName} must Time In first.");
                    if (!empty($to)) {
                        $alreadyRecorded = true;
                        $multipleScanned = true;
                        $limitReached    = true;
                        $punchType       = 'completed';
                        $limitMessage    = "You are already done for the day ({$today}). Daily attendance time keeping is already completed.";
                    } elseif (empty($bi)) {
                        throw new Exception("{$matchedFullName} is not currently on break.");
                    } elseif (!empty($bo)) {
                        $alreadyRecorded = true;
                        $multipleScanned = true;
                        $punchType       = 'cooldown_break_out';
                        $limitMessage    = "Multiple scan detected — {$matchedFullName} already ended break today.";
                    } else {
                        $upd = $conn->prepare("UPDATE attendance_shift SET break_out = ?, attendance_source = COALESCE(NULLIF(attendance_source, ''), 'face_recognition'), updated_at = NOW(), updated_by = ? WHERE id = ? LIMIT 1");
                        $upd->bind_param('ssi', $nowStr, $matchedUserId, $shiftRow['id']);
                        $upd->execute();
                        $upd->close();
                    }
                } elseif ($punchType === 'time_out') {
                    if (empty($ti)) throw new Exception("{$matchedFullName} must Time In first.");
                    if (!empty($to)) {
                        $alreadyRecorded = true;
                        $multipleScanned = true;
                        $limitReached    = true;
                        $punchType       = 'cooldown_time_out';
                        $limitMessage    = "Multiple scan detected — {$matchedFullName} has already clocked Time Out today.";
                    } else {
                        if (!empty($bi) && empty($bo)) {
                            $upd = $conn->prepare("UPDATE attendance_shift SET break_out = ?, time_out = ?, attendance_source = COALESCE(NULLIF(attendance_source, ''), 'face_recognition'), updated_at = NOW(), updated_by = ? WHERE id = ? LIMIT 1");
                            $upd->bind_param('sssi', $nowStr, $nowStr, $matchedUserId, $shiftRow['id']);
                        } else {
                            $upd = $conn->prepare("UPDATE attendance_shift SET time_out = ?, attendance_source = COALESCE(NULLIF(attendance_source, ''), 'face_recognition'), updated_at = NOW(), updated_by = ? WHERE id = ? LIMIT 1");
                            $upd->bind_param('ssi', $nowStr, $matchedUserId, $shiftRow['id']);
                        }
                        $upd->execute();
                        $upd->close();
                    }
                }
            }

            if (!$alreadyRecorded) {
                $rowStmt = $conn->prepare("SELECT * FROM attendance_shift WHERE id = ? LIMIT 1");
                $rowStmt->bind_param('i', $shiftRow['id']);
                $rowStmt->execute();
                $updatedRow = $rowStmt->get_result()->fetch_assoc();
                $rowStmt->close();

                fk_log_event($conn, $branchId, $matchedUserId, $punchType, $bestSim, $passiveScore, $qualityScore, 'accepted', 'Face match & liveness passed', $clientIp, $captureRelPath);
            } else {
                $updatedRow = $shiftRow;
                fk_log_event($conn, $branchId, $matchedUserId, 'status_check', $bestSim, $passiveScore, $qualityScore, 'accepted', 'Attendance verified (cooldown/completed)', $clientIp, $captureRelPath);
            }

            $punchLabels = [
                'time_in'            => 'Time In',
                'break_in'           => 'Break Start',
                'break_out'          => 'Break End',
                'time_out'           => 'Time Out',
                'cooldown_time_in'   => 'Multiple Scan · Already Timed In',
                'cooldown_break_in'  => 'Multiple Scan · Break Already Started',
                'cooldown_break_out' => 'Multiple Scan · Break Already Ended',
                'cooldown_time_out'  => 'Multiple Scan · Already Timed Out',
                'cooldown_checked'   => 'Multiple Scan · Already Checked',
                'completed'          => 'Multiple Scan · Already Done for Today',
            ];

            $feedData = fk_build_feed_and_stats($conn, $branchId, $today);

            fk_json_out([
                'success' => true,
                'data'    => [
                    'punch_type'             => $punchType,
                    'punch_label'            => $punchLabels[$punchType] ?? $punchType,
                    'already_recorded'       => $alreadyRecorded,
                    'multiple_scanned'       => $multipleScanned,
                    'cooldown_remaining_sec' => $cooldownRemainingSec,
                    'limit_reached'          => $limitReached,
                    'limit_message'          => $limitMessage,
                    'capture_image_url'      => $captureFullUrl,
                    'punch_time'             => $nowStr,
                    'similarity'             => round($bestSim, 4),
                    'liveness'               => round($passiveScore, 4),
                    'quality'                => round($qualityScore, 4),
                    'employee'               => [
                        'user_id'    => $matchedUserId,
                        'username'   => $matchedUsername,
                        'full_name'  => $matchedFullName,
                        'dept_name'  => (string)($bestMatch['dept_name'] ?? ''),
                        'avatar_url' => fk_resolve_avatar_url((string)($bestMatch['image'] ?? '')),
                    ],
                    'record' => [
                        'work_date'  => (string)$updatedRow['work_date'],
                        'time_in'    => $updatedRow['time_in'],
                        'break_in'   => $updatedRow['break_in'],
                        'break_out'  => $updatedRow['break_out'],
                        'time_out'   => $updatedRow['time_out'],
                        'worked_hms' => fk_hms(fk_compute_worked_sec($updatedRow, time())),
                    ],
                    'stats' => $feedData['stats'],
                    'feed'  => $feedData['feed'],
                ],
                'error' => null,
            ]);
        }

        case 'capture_attempt': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }
            $nonce  = trim((string)($input['nonce'] ?? ''));
            $reason = mb_substr(trim((string)($input['reason'] ?? 'Incomplete scan attempt')), 0, 200);
            if (!preg_match('/^[a-f0-9]{64}$/', $nonce)) {
                throw new Exception('Invalid scan token.');
            }

            $cStmt = $conn->prepare("SELECT id, status FROM face_attendance_nonces WHERE nonce = ? AND branch_id = ? LIMIT 1");
            $cStmt->bind_param('si', $nonce, $branchId);
            $cStmt->execute();
            $cRow = $cStmt->get_result()->fetch_assoc();
            $cStmt->close();
            if (!$cRow || (string)$cRow['status'] !== 'issued') {
                fk_json_out(['success' => true, 'data' => ['capture_image_url' => null], 'error' => null]);
            }

            $exp = $conn->prepare("UPDATE face_attendance_nonces SET status = 'expired' WHERE id = ? AND status = 'issued' LIMIT 1");
            $exp->bind_param('i', $cRow['id']);
            $exp->execute();
            $exp->close();

            $captureRelPath = fk_save_capture(is_string($input['snapshot'] ?? null) ? $input['snapshot'] : null, $branchId, $today);
            $captureFullUrl = ($captureRelPath !== null && $basePublic !== '') ? ($basePublic . '/' . $captureRelPath) : $captureRelPath;
            $lastCaptureUrl = $captureFullUrl;
            fk_log_event($conn, $branchId, null, 'failed_attempt', 0.0, 0.0, 0.0, 'rejected', $reason, $clientIp, $captureRelPath);

            fk_json_out([
                'success' => true,
                'data'    => ['capture_image_url' => $captureFullUrl],
                'error'   => null,
            ]);
        }

        default:
            throw new Exception('Unknown action.');
    }
} catch (\Throwable $e) {
    fk_json_out([
        'success' => false,
        'data'    => $lastCaptureUrl !== null ? ['capture_image_url' => $lastCaptureUrl] : null,
        'error'   => $e->getMessage(),
    ], 200);
}
