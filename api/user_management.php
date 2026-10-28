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

$res = ['success' => false, 'data' => null, 'error' => null];

try {
    $branchId = (int)($_SESSION['acc_no'] ?? 0);
    if ($branchId <= 0) throw new Exception('Branch missing.');
    $actorId  = (string)($_SESSION['user_id_crm'] ?? ($_SESSION['id'] ?? '0'));

    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    if (!$action) throw new Exception('Action required.');

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');

    // Auto-fix users table schema if created_by is still INT
    try {
        @$conn->query("ALTER TABLE users MODIFY created_by VARCHAR(50) NULL");
    } catch (\Throwable $ignored) {
    }

    // Ensure geolocation columns exist on users table
    $userGeoCols = [
        'track_location' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'geo_lat'        => 'DECIMAL(10, 7) NULL',
        'geo_lng'        => 'DECIMAL(10, 7) NULL',
        'geo_radius'     => 'INT NOT NULL DEFAULT 100',
        'geo_address'    => 'VARCHAR(500) NULL',
    ];
    foreach ($userGeoCols as $colName => $colDef) {
        try {
            $colCheck = $conn->query("SHOW COLUMNS FROM `users` LIKE '{$colName}'");
            if ($colCheck && $colCheck->num_rows === 0) {
                $conn->query("ALTER TABLE `users` ADD COLUMN `{$colName}` {$colDef}");
            }
        } catch (\Throwable $ignored) {
        }
    }

    // ---------- Helpers ----------
    $validEmail = static function (string $email): bool {
        if ($email === '') return true; // allow blank
        return (bool)filter_var($email, FILTER_VALIDATE_EMAIL);
    };

    $hashPassword = static function (?string $raw): ?string {
        if ($raw === null) return null;
        $raw = trim($raw);
        if ($raw === '') return null;
        return password_hash($raw, PASSWORD_BCRYPT);
    };

    /**
     * Generate a numeric user_id (INT) that's unique.
     * Strategy: millisecond timestamp + 3 random digits, then verify uniqueness.
     * Fits in 64-bit signed integer; ensure DB column is BIGINT/INT as needed.
     */
    $makeUserId = static function (mysqli $conn): string {
        while (true) {
            $ms   = (int)round(microtime(true) * 1000);               // e.g., 1731041234567
            $rand = random_int(100, 999);                              // 3 digits
            $candidate = (string)($ms * 1000 + $rand);                 // e.g., '1731041234567999'

            $stmt = $conn->prepare("SELECT 1 FROM `users` WHERE `user_id`=? LIMIT 1");
            $stmt->bind_param('s', $candidate);
            $stmt->execute();
            $exists = (bool)$stmt->get_result()->fetch_row();
            $stmt->close();

            if (!$exists) return $candidate;
            usleep(1000);
        }
    };

    $resolveDepartment = function (mysqli $conn, int $branchId, $deptIdRaw) {
        if ($deptIdRaw === null || $deptIdRaw === '' || (string)$deptIdRaw === 'null') return null;
        $deptId = (int)$deptIdRaw;
        if ($deptId <= 0) return null;
        $stmt = $conn->prepare("SELECT id FROM departments WHERE id=? AND branch_id=? AND is_active=1 AND deleted_at IS NULL LIMIT 1");
        $stmt->bind_param('ii', $deptId, $branchId);
        $stmt->execute();
        $ok = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$ok) throw new Exception('Invalid department selected.');
        return $deptId;
    };

    // ---------- WEEKLY SCHEDULE HELPERS ----------

    /**
     * Normalize "HH:MM" -> "HH:MM:SS" or NULL.
     */
    function um_normalize_time(?string $time): ?string
    {
        $time = trim((string)$time);
        if ($time === '') return null;

        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
            return $time; // already HH:MM:SS
        }
        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            return $time . ':00';
        }
        return null;
    }

    /**
     * Get weekly schedule for a user.
     * Returns array with 7 items (day_of_week 1..7).
     */
    function um_get_user_schedule(mysqli $conn, string $userId): array
    {
        $stmt = $conn->prepare("
            SELECT
                day_of_week,
                is_rest_day,
                TIME_FORMAT(time_in, '%H:%i')    AS time_in,
                TIME_FORMAT(break_in, '%H:%i')   AS break_in,
                TIME_FORMAT(break_out, '%H:%i')  AS break_out,
                TIME_FORMAT(time_out, '%H:%i')   AS time_out
            FROM user_weekly_schedule
            WHERE user_id = ?
            ORDER BY day_of_week ASC
        ");
        if (!$stmt) {
            throw new Exception('Failed to prepare get schedule: ' . $conn->error);
        }
        $stmt->bind_param('s', $userId);
        $stmt->execute();
        $res = $stmt->get_result();

        $rows = [];
        while ($r = $res->fetch_assoc()) {
            $dow = (int)$r['day_of_week'];
            $rows[$dow] = [
                'day_of_week' => $dow,
                'is_rest_day' => (int)$r['is_rest_day'],
                'time_in'     => $r['time_in'],
                'break_in'    => $r['break_in'],
                'break_out'   => $r['break_out'],
                'time_out'    => $r['time_out'],
            ];
        }
        $stmt->close();

        // Ensure 1..7 always exist
        for ($i = 1; $i <= 7; $i++) {
            if (!isset($rows[$i])) {
                $rows[$i] = [
                    'day_of_week' => $i,
                    'is_rest_day' => 0,
                    'time_in'     => null,
                    'break_in'    => null,
                    'break_out'   => null,
                    'time_out'    => null,
                ];
            }
        }

        ksort($rows);
        return array_values($rows);
    }

    /**
     * Save weekly schedule for a user (replace all 7 rows).
     * $scheduleRows: [
     *   ['day_of_week' => 1..7, 'is_rest_day' => 0|1, 'time_in' => 'HH:MM', ...],
     *   ...
     * ]
     */
    function um_save_user_schedule(mysqli $conn, string $userId, array $scheduleRows): void
    {
        // If no data passed, we'll still ensure 7 blank rows? Here: if empty, just delete.
        $conn->begin_transaction();
        try {
            // Delete existing
            $del = $conn->prepare("DELETE FROM user_weekly_schedule WHERE user_id = ?");
            if (!$del) throw new Exception('Failed to prepare delete schedule: ' . $conn->error);
            $del->bind_param('s', $userId);
            $del->execute();
            $del->close();

            if (!empty($scheduleRows)) {
                $ins = $conn->prepare("
                    INSERT INTO user_weekly_schedule
                        (user_id, day_of_week, is_rest_day, time_in, break_in, break_out, time_out)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                if (!$ins) throw new Exception('Failed to prepare insert schedule: ' . $conn->error);

                foreach ($scheduleRows as $row) {
                    $dow = (int)($row['day_of_week'] ?? $row['dow'] ?? 0);
                    if ($dow < 1 || $dow > 7) continue;

                    $isRest   = !empty($row['is_rest_day']) ? 1 : 0;
                    $timeIn   = um_normalize_time($row['time_in']   ?? null);
                    $breakIn  = um_normalize_time($row['break_in']  ?? null);
                    $breakOut = um_normalize_time($row['break_out'] ?? null);
                    $timeOut  = um_normalize_time($row['time_out']  ?? null);

                    $ins->bind_param(
                        'siissss',
                        $userId,
                        $dow,
                        $isRest,
                        $timeIn,
                        $breakIn,
                        $breakOut,
                        $timeOut
                    );
                    $ins->execute();
                }

                $ins->close();
            }

            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollback();
            throw $e;
        }
    }

    // ==========================================
    //                 ACTIONS
    // ==========================================

    switch ($action) {
        // --------- Departments for dropdown ---------
        case 'departments': {
            $stmt = $conn->prepare("SELECT id, dept_name FROM departments WHERE branch_id=? AND is_active=1 AND deleted_at IS NULL ORDER BY dept_name ASC");
            $stmt->bind_param('i', $branchId);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            $res['success'] = true;
            $res['data'] = $rows;
            break;
        }

        // --------- List ---------
        case 'list': {
            $q        = trim((string)($_GET['q'] ?? ''));
            $page     = max(1, (int)($_GET['page'] ?? 1));
            $limit    = min(100, max(1, (int)($_GET['limit'] ?? 10)));
            $sortBy   = $_GET['sort_by'] ?? 'user_id';
            $sortDir  = strtolower($_GET['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
            $offset   = ($page - 1) * $limit;

            $allowedSort = ['user_id', 'username', 'email', 'role', 'position', 'status', 'track_location', 'dept_name', 'created_at'];
            if (!in_array($sortBy, $allowedSort, true)) $sortBy = 'user_id';
            $sortCol = ($sortBy === 'dept_name') ? 'd.dept_name' : 'u.' . $sortBy;

            $where = "WHERE u.acc_no=?";
            $params = [$branchId];
            $types  = 'i';

            if ($q !== '') {
                $where .= " AND (
                    u.username    LIKE CONCAT('%', ?, '%') OR
                    u.email       LIKE CONCAT('%', ?, '%') OR
                    u.last_name   LIKE CONCAT('%', ?, '%') OR
                    u.first_name  LIKE CONCAT('%', ?, '%') OR
                    u.middle_name LIKE CONCAT('%', ?, '%') OR
                    d.dept_name   LIKE CONCAT('%', ?, '%') OR
                    u.role        LIKE CONCAT('%', ?, '%') OR
                    u.position    LIKE CONCAT('%', ?, '%') OR
                    u.status      LIKE CONCAT('%', ?, '%') OR
                    u.geo_address LIKE CONCAT('%', ?, '%')
                )";
                $params = array_merge($params, array_fill(0, 10, $q));
                $types .= str_repeat('s', 10);
            }

            // Count
            $sqlCount = "SELECT COUNT(*) AS c
                         FROM users u
                         LEFT JOIN departments d ON d.id = u.department_id
                         $where";
            $stmt = $conn->prepare($sqlCount);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $total = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
            $stmt->close();

            $pages = (int)ceil($total / $limit);

            // Data
            $sql = "SELECT
                        u.user_id, u.username, u.email, u.role, u.position, u.status,
                        u.track_location, u.geo_lat, u.geo_lng, u.geo_radius, u.geo_address,
                        u.department_id, u.created_at,
                        u.last_name, u.first_name, u.middle_name,
                        d.dept_name AS department_name
                    FROM users u
                    LEFT JOIN departments d ON d.id = u.department_id
                    $where
                    ORDER BY $sortCol $sortDir
                    LIMIT ? OFFSET ?";
            $stmt = $conn->prepare($sql);
            $types2  = $types . 'ii';
            $params2 = array_merge($params, [$limit, $offset]);
            $stmt->bind_param($types2, ...$params2);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            $res['success'] = true;
            // Count how many users in this branch currently have track_location = 1
            $stmtGeo = $conn->prepare("SELECT COUNT(*) AS gc FROM users WHERE acc_no=? AND track_location=1");
            $stmtGeo->bind_param('i', $branchId);
            $stmtGeo->execute();
            $geoEnabledCount = (int)($stmtGeo->get_result()->fetch_assoc()['gc'] ?? 0);
            $stmtGeo->close();

            $res['data'] = [
                'items'             => $rows,
                'page'              => $page,
                'pages'             => max(1, $pages),
                'total'             => $total,
                'geo_enabled_count' => $geoEnabledCount
            ];
            break;
        }

        // --------- Get ---------
        case 'get': {
            $id = trim((string)($_GET['id'] ?? ''));
            if ($id === '' || $id === '0') throw new Exception('Invalid ID.');
            $sql = "SELECT
                        u.user_id, u.acc_no, u.username, u.email, u.role, u.position, u.status,
                        u.track_location, u.geo_lat, u.geo_lng, u.geo_radius, u.geo_address,
                        u.department_id,
                        u.last_name, u.first_name, u.middle_name,
                        d.dept_name AS department_name
                    FROM users u
                    LEFT JOIN departments d ON d.id = u.department_id
                    WHERE u.user_id=? AND u.acc_no=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('si', $id, $branchId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row) throw new Exception('Not found.');

            // Optional: bring contact from user_information
            $info = ['contact_number' => null];
            $s2 = $conn->prepare("SELECT contact_number, email FROM user_information WHERE user_id=? LIMIT 1");
            $s2->bind_param('s', $id);
            $s2->execute();
            if ($r2 = $s2->get_result()->fetch_assoc()) $info = $r2;
            $s2->close();

            // Weekly schedule
            $schedule = um_get_user_schedule($conn, $id);
            $row['schedule'] = $schedule;

            $res['success'] = true;
            $res['data'] = array_merge($row, $info);
            break;
        }

        // --------- Save (Insert/Update) ---------
        case 'save': {
            // Accept form-data or JSON
            $input = $_POST;
            if (empty($input) && ($raw = file_get_contents('php://input'))) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) $input = $decoded;
            }

            $userId     = isset($input['user_id']) ? (string)$input['user_id'] : '0';
            $username   = trim((string)($input['username'] ?? ''));
            $email      = trim((string)($input['email'] ?? ''));
            $status     = (string)($input['status'] ?? '1'); // users.status is varchar in your table
            $trackLocation = !empty($input['track_location']) && (string)$input['track_location'] !== '0' ? 1 : 0;

            $rawLat     = $input['geo_lat'] ?? null;
            $rawLng     = $input['geo_lng'] ?? null;
            $rawRadius  = $input['geo_radius'] ?? 100;
            $rawGeoAddr = trim((string)($input['geo_address'] ?? ''));

            $geoLat     = ($rawLat !== null && $rawLat !== '' && is_numeric($rawLat)) ? (float)$rawLat : null;
            $geoLng     = ($rawLng !== null && $rawLng !== '' && is_numeric($rawLng)) ? (float)$rawLng : null;
            $geoRadius  = max(10, min(50000, (int)($rawRadius ?: 100)));
            $geoAddress = $rawGeoAddr !== '' ? mb_substr($rawGeoAddr, 0, 500) : null;

            if ($trackLocation === 1 && ($geoLat === null || $geoLng === null)) {
                throw new Exception('Please select a target area on the map when Geolocation Tracking is enabled.');
            }

            $password   = isset($input['password']) ? (string)$input['password'] : null;

            // Names live in users per your structure
            $lastName   = trim((string)($input['last_name'] ?? ''));
            $firstName  = trim((string)($input['first_name'] ?? ''));
            $middleName = trim((string)($input['middle_name'] ?? ''));
            $suffix     = trim((string)($input['suffix'] ?? ''));
            $sex        = trim((string)($input['sex'] ?? ''));
            $birthday   = trim((string)($input['birthday'] ?? ''));
            if ($birthday === '') {
                $birthday = '1970-01-01'; // Default valid date for MySQL strict mode
            }
            $birthplace = trim((string)($input['birthplace'] ?? ''));
            $civilStatus = trim((string)($input['civil_status'] ?? ''));
            $address    = trim((string)($input['address'] ?? ''));
            $image      = trim((string)($input['image'] ?? ''));

            // extra info (stored in user_information)
            $contact    = trim((string)($input['contact_number'] ?? ''));

            $defaultTheme = 'light';

            // Department (nullable)
            $deptRaw    = $input['department_id'] ?? null;
            $departmentId = null;
            if ($deptRaw !== null && $deptRaw !== '') {
                $departmentId = $resolveDepartment($conn, $branchId, $deptRaw);
            }

            // Weekly schedule JSON from frontend
            $scheduleJson = $input['schedule_json'] ?? null;
            $scheduleRows = [];
            if ($scheduleJson !== null && $scheduleJson !== '') {
                $dec = json_decode($scheduleJson, true);
                if (is_array($dec)) $scheduleRows = $dec;
            }

            if ($username === '') throw new Exception('Username is required.');
            if (!$validEmail($email)) throw new Exception('Invalid email.');
            if ($status === '') $status = '1';

            // Duplicate checks (per branch)
            if ($userId !== '0') {
                $stmt = $conn->prepare("SELECT user_id FROM users WHERE acc_no=? AND username=? AND user_id<>?");
                $stmt->bind_param('iss', $branchId, $username, $userId);
                $stmt->execute();
                $dup = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($dup) throw new Exception("Username '{$username}' already exists.");

                if ($email !== '') {
                    $stmt = $conn->prepare("SELECT user_id FROM users WHERE acc_no=? AND email=? AND user_id<>?");
                    $stmt->bind_param('iss', $branchId, $email, $userId);
                    $stmt->execute();
                    $dup = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                    if ($dup) throw new Exception("Email '{$email}' already exists.");
                }
            } else {
                $stmt = $conn->prepare("SELECT user_id FROM users WHERE acc_no=? AND username=?");
                $stmt->bind_param('is', $branchId, $username);
                $stmt->execute();
                $dup = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($dup) throw new Exception("Username '{$username}' already exists.");

                if ($email !== '') {
                    $stmt = $conn->prepare("SELECT user_id FROM users WHERE acc_no=? AND email=?");
                    $stmt->bind_param('is', $branchId, $email);
                    $stmt->execute();
                    $dup = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                    if ($dup) throw new Exception("Email '{$email}' already exists.");
                }
            }

            $conn->begin_transaction();

            if ($userId !== '0') {
                // --------- UPDATE (preserve role/position if absent in UI) ---------
                $q = $conn->prepare("SELECT role, position, theme FROM users WHERE user_id=? AND acc_no=?");
                $q->bind_param('si', $userId, $branchId);
                $q->execute();
                $cur = $q->get_result()->fetch_assoc();
                $q->close();
                $role     = (string)($cur['role'] ?? 'user');
                $position = (string)($cur['position'] ?? 'user');
                $theme    = (string)($cur['theme'] ?? $defaultTheme);

                if ($password !== null && trim($password) !== '') {
                    $pwdHash = $hashPassword($password);
                    $sql = "UPDATE `users`
                            SET username=?, email=?, last_name=?, first_name=?, middle_name=?,
                                role=?, position=?, status=?,
                                track_location=?, geo_lat=?, geo_lng=?, geo_radius=?, geo_address=?,
                                department_id=?, password=?, theme=?,
                                created_by=?, created_date=created_date
                            WHERE user_id=? AND acc_no=?";
                    $stmt = $conn->prepare($sql);
                    $deptParam = $departmentId;
                    $stmt->bind_param(
                        'ssssssssiddisissssi',
                        $username,
                        $email,
                        $lastName,
                        $firstName,
                        $middleName,
                        $role,
                        $position,
                        $status,
                        $trackLocation,
                        $geoLat,
                        $geoLng,
                        $geoRadius,
                        $geoAddress,
                        $deptParam,
                        $pwdHash,
                        $theme,
                        $actorId,
                        $userId,
                        $branchId
                    );
                } else {
                    $sql = "UPDATE `users`
                            SET username=?, email=?, last_name=?, first_name=?, middle_name=?,
                                role=?, position=?, status=?,
                                track_location=?, geo_lat=?, geo_lng=?, geo_radius=?, geo_address=?,
                                department_id=?, theme=?,
                                created_by=?, created_date=created_date
                            WHERE user_id=? AND acc_no=?";
                    $stmt = $conn->prepare($sql);
                    $deptParam = $departmentId;
                    $stmt->bind_param(
                        'ssssssssiddisisssi',
                        $username,
                        $email,
                        $lastName,
                        $firstName,
                        $middleName,
                        $role,
                        $position,
                        $status,
                        $trackLocation,
                        $geoLat,
                        $geoLng,
                        $geoRadius,
                        $geoAddress,
                        $deptParam,
                        $theme,
                        $actorId,
                        $userId,
                        $branchId
                    );
                }
                $stmt->execute();
                $stmt->close();

                // Check if user_information row exists
                $sel = $conn->prepare("SELECT user_id FROM `user_information` WHERE user_id=? LIMIT 1");
                $sel->bind_param('s', $userId);
                $sel->execute();
                $exists = $sel->get_result()->fetch_assoc();
                $sel->close();

                if ($exists) {
                    $sql = "UPDATE `user_information`
                            SET last_name=?, first_name=?, middle_name=?, suffix=?, sex=?, birthday=?, birthplace=?, civil_status=?, address=?, contact_number=?, email=?, image=?
                            WHERE user_id=?";
                    $si = $conn->prepare($sql);
                    $si->bind_param('sssssssssssss', $lastName, $firstName, $middleName, $suffix, $sex, $birthday, $birthplace, $civilStatus, $address, $contact, $email, $image, $userId);
                    $si->execute();
                    $si->close();
                } else {
                    $sql = "INSERT INTO `user_information`
                            (user_id, last_name, first_name, middle_name, suffix, sex, birthday, birthplace, civil_status, address, contact_number, email, image)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $si = $conn->prepare($sql);
                    $si->bind_param('sssssssssssss', $userId, $lastName, $firstName, $middleName, $suffix, $sex, $birthday, $birthplace, $civilStatus, $address, $contact, $email, $image);
                    $si->execute();
                    $si->close();
                }

                // Weekly schedule save
                um_save_user_schedule($conn, $userId, $scheduleRows);

                $conn->commit();
                $res['success'] = true;
                $res['data'] = ['user_id' => $userId, 'mode' => 'update'];
            } else {
                // --------- INSERT (role/position => 'user', theme => 'light') ---------
                if ($password === null || trim($password) === '') {
                    throw new Exception('Password is required for new users.');
                }
                $pwdHash  = $hashPassword($password);
                $role     = 'user';
                $position = 'user';
                $theme    = $defaultTheme;

                $newId = $makeUserId($conn); // STRING

                $sql = "INSERT INTO `users`
                        (user_id, acc_no, username, email, last_name, first_name, middle_name, password,
                         role, position, department_id, created_date, created_by, remember_token, rfid,
                         status, track_location, geo_lat, geo_lng, geo_radius, geo_address, theme, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, NULL, NULL, ?, ?, ?, ?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($sql);
                $deptParam = $departmentId;
                $stmt->bind_param(
                    'sissssssssisssiddiss',
                    $newId,
                    $branchId,
                    $username,
                    $email,
                    $lastName,
                    $firstName,
                    $middleName,
                    $pwdHash,
                    $role,
                    $position,
                    $deptParam,
                    $actorId,
                    $status,
                    $trackLocation,
                    $geoLat,
                    $geoLng,
                    $geoRadius,
                    $geoAddress,
                    $theme
                );
                $stmt->execute();
                $stmt->close();

                // child info row
                $sql = "INSERT INTO `user_information` 
                        (user_id, last_name, first_name, middle_name, suffix, sex, birthday, birthplace, civil_status, address, contact_number, email, image)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $s2 = $conn->prepare($sql);
                $s2->bind_param('sssssssssssss', $newId, $lastName, $firstName, $middleName, $suffix, $sex, $birthday, $birthplace, $civilStatus, $address, $contact, $email, $image);
                $s2->execute();
                $s2->close();

                // Weekly schedule save
                um_save_user_schedule($conn, $newId, $scheduleRows);

                $conn->commit();
                $res['success'] = true;
                $res['data'] = ['user_id' => $newId, 'mode' => 'insert'];
            }

            break;
        }

        // --------- Delete (soft via status='0') ---------
        case 'delete': {
            $id = trim((string)($_POST['id'] ?? ($_GET['id'] ?? '')));
            if ($id === '' || $id === '0') throw new Exception('Invalid ID.');
            $stmt = $conn->prepare("UPDATE users SET status='0' WHERE user_id=? AND acc_no=?");
            $stmt->bind_param('si', $id, $branchId);
            $stmt->execute();
            if ($stmt->affected_rows <= 0) throw new Exception('Delete failed or already inactive.');
            $stmt->close();
            $res['success'] = true;
            break;
        }

        // --------- Toggle status ---------
        case 'toggle_status': {
            $id = trim((string)($_POST['id'] ?? ''));
            if ($id === '' || $id === '0') throw new Exception('Invalid ID.');
            $stmt = $conn->prepare("SELECT status FROM users WHERE user_id=? AND acc_no=?");
            $stmt->bind_param('si', $id, $branchId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row) throw new Exception('Not found.');
            $newStatus = ($row['status'] === '1') ? '0' : '1';
            $stmt = $conn->prepare("UPDATE users SET status=? WHERE user_id=? AND acc_no=?");
            $stmt->bind_param('ssi', $newStatus, $id, $branchId);
            $stmt->execute();
            $stmt->close();
            $res['success'] = true;
            $res['data'] = ['user_id' => $id, 'status' => $newStatus];
            break;
        }

        // --------- Toggle or Save geolocation settings ---------
        case 'toggle_location': {
            $id = trim((string)($_POST['id'] ?? ''));
            if ($id === '' || $id === '0') throw new Exception('Invalid ID.');
            $stmt = $conn->prepare("SELECT track_location, geo_lat, geo_lng FROM users WHERE user_id=? AND acc_no=?");
            $stmt->bind_param('si', $id, $branchId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row) throw new Exception('Not found.');
            if (isset($_POST['state']) && $_POST['state'] !== '') {
                $newVal = ((int)$_POST['state'] === 1) ? 1 : 0;
            } else {
                $newVal = ((int)($row['track_location'] ?? 0) === 1) ? 0 : 1;
            }
            $stmt = $conn->prepare("UPDATE users SET track_location=? WHERE user_id=? AND acc_no=?");
            $stmt->bind_param('isi', $newVal, $id, $branchId);
            $stmt->execute();
            $stmt->close();
            $res['success'] = true;
            $res['data'] = ['user_id' => $id, 'track_location' => $newVal];
            break;
        }

        // --------- Bulk enable / stop geolocation checking (all or selected users) ---------
        case 'bulk_location': {
            $input = $_POST;
            if (empty($input) && ($raw = file_get_contents('php://input'))) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) $input = $decoded;
            }

            $mode     = strtolower(trim((string)($input['mode'] ?? 'all'))); // 'all' | 'selected'
            $newState = !empty($input['track_location']) && (string)$input['track_location'] !== '0' ? 1 : 0;

            if ($mode === 'selected') {
                $rawIds = $input['user_ids'] ?? [];
                if (is_string($rawIds)) {
                    $dec = json_decode($rawIds, true);
                    $rawIds = is_array($dec) ? $dec : array_filter(array_map('trim', explode(',', $rawIds)));
                }
                if (!is_array($rawIds) || empty($rawIds)) {
                    throw new Exception('Please select at least one user.');
                }
                $cleanIds = array_values(array_filter(array_map('strval', $rawIds), fn($v) => $v !== '' && $v !== '0'));
                if (empty($cleanIds)) {
                    throw new Exception('No valid users selected.');
                }

                $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
                $sql = "UPDATE users SET track_location=? WHERE acc_no=? AND user_id IN ($placeholders)";
                $stmt = $conn->prepare($sql);
                $types = 'ii' . str_repeat('s', count($cleanIds));
                $params = array_merge([$newState, $branchId], $cleanIds);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $affected = $stmt->affected_rows;
                $stmt->close();
            } else {
                $stmt = $conn->prepare("UPDATE users SET track_location=? WHERE acc_no=?");
                $stmt->bind_param('ii', $newState, $branchId);
                $stmt->execute();
                $affected = $stmt->affected_rows;
                $stmt->close();
            }

            $res['success'] = true;
            $res['data'] = [
                'mode'           => $mode,
                'track_location' => $newState,
                'updated_count'  => $affected
            ];
            break;
        }

        default:
            throw new Exception('Unknown action.');
    }
} catch (Throwable $e) {
    try {
        if (isset($conn)) $conn->rollback();
    } catch (\Throwable $ignored) {
    }
    $res['error'] = $e->getMessage();
}

echo json_encode($res);
