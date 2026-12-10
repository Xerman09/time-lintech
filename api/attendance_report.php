<?php

declare(strict_types=1);
header('Content-Type: application/json');
session_start();

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/attendance_source_helper.php';

function json_out($payload)
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

try {
    $conn = getDatabaseConnection();
    ensureAttendanceSourceColumn($conn);

    $branchId = (int)($_SESSION['acc_no'] ?? 0);
    if ($branchId <= 0) {
        json_out(['success' => false, 'error' => 'Branch missing.']);
    }

    $action = $_GET['action'] ?? $_POST['action'] ?? 'list';

    // Inputs
    $dateFrom = $_GET['date_from'] ?? $_POST['date_from'] ?? '';
    $dateTo   = $_GET['date_to']   ?? $_POST['date_to']   ?? '';
    $q        = trim((string)($_GET['q'] ?? $_POST['q'] ?? ''));

    // Defaults: last 7 days (inclusive)
    if ($dateFrom === '' || $dateTo === '') {
        $dateTo = date('Y-m-d');
        $dateFrom = date('Y-m-d', strtotime('-6 days'));
    }

    // Pagination
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(200, max(1, (int)($_GET['limit'] ?? 25)));
    $offset = ($page - 1) * $limit;

    // Sorting
    $sortBy  = $_GET['sort_by']  ?? 'work_date'; // work_date | last_name | first_name | dept_name | worked_sec
    $sortDir = strtolower($_GET['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
    $allowedSort = ['work_date', 'last_name', 'first_name', 'dept_name', 'worked_sec'];
    if (!in_array($sortBy, $allowedSort, true)) $sortBy = 'work_date';

    // Build WHERE
    $where = "a.branch_id = ? AND a.work_date BETWEEN ? AND ?";
    $params = [$branchId, $dateFrom, $dateTo];
    $types  = 'iss';

    if ($q !== '') {
        // search by name, username, email, department
        $where .= " AND (ui.last_name LIKE CONCAT('%', ?, '%')
                  OR ui.first_name LIKE CONCAT('%', ?, '%')
                  OR u.username LIKE CONCAT('%', ?, '%')
                  OR u.email LIKE CONCAT('%', ?, '%')
                  OR COALESCE(d.dept_name,'') LIKE CONCAT('%', ?, '%'))";
        $params = array_merge($params, [$q, $q, $q, $q, $q]);
        $types  .= 'sssss';
    }

    // SQL fragments
    $workedExpr = "
    GREATEST(
      0,
      TIMESTAMPDIFF(
        SECOND,
        a.time_in,
        COALESCE(a.time_out, NOW())
      )
      -
      IF(
        a.break_in IS NULL,
        0,
        GREATEST(
          0,
          TIMESTAMPDIFF(
            SECOND,
            a.break_in,
            COALESCE(a.break_out, COALESCE(a.time_out, NOW()))
          )
        )
      )
    )
  ";

    // Sort map
    $sortMap = [
        'work_date'  => "a.work_date",
        'last_name'  => "ui.last_name",
        'first_name' => "ui.first_name",
        'dept_name'  => "d.dept_name",
        'worked_sec' => "worked_sec"
    ];
    $sortCol = $sortMap[$sortBy];

    if ($action === 'export') {
        // CSV Export (no pagination)
        $sql = "
      SELECT
        a.work_date,
        u.user_id,
        ui.last_name,
        ui.first_name,
        COALESCE(ui.middle_name,'') AS middle_name,
        COALESCE(d.dept_name,'')     AS dept_name,
        a.time_in,
        a.break_in,
        a.break_out,
        a.time_out,
        a.time_in_lat,
        a.time_in_lng,
        a.time_in_address,
        a.attendance_source,
        $workedExpr AS worked_sec
      FROM attendance_shift a
      JOIN users u ON u.user_id = a.user_id AND u.acc_no = a.branch_id
      LEFT JOIN user_information ui ON ui.user_id = u.user_id
      LEFT JOIN departments d ON d.id = u.department_id
      WHERE $where
      ORDER BY $sortCol $sortDir, ui.last_name ASC, ui.first_name ASC
    ";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            die('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="attendance_report_' . $dateFrom . '_to_' . $dateTo . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'User ID', 'Last Name', 'First Name', 'Middle Name', 'Department', 'Attendance Source', 'Time In', 'Break In', 'Break Out', 'Time Out', 'Worked (HH:MM:SS)', 'Worked Seconds']);

        while ($row = $res->fetch_assoc()) {
            $ws = (int)$row['worked_sec'];
            $hh = floor($ws / 3600);
            $mm = floor(($ws % 3600) / 60);
            $ss = $ws % 60;
            $hms = sprintf('%02d:%02d:%02d', $hh, $mm, $ss);
            $srcMeta = resolveAttendanceSource($row);
            fputcsv($out, [
                $row['work_date'],
                $row['user_id'],
                $row['last_name'],
                $row['first_name'],
                $row['middle_name'],
                $row['dept_name'],
                $srcMeta['label'],
                $row['time_in'],
                $row['break_in'],
                $row['break_out'],
                $row['time_out'],
                $hms,
                $ws
            ]);
        }
        fclose($out);
        exit;
    }

    if ($action === 'summary') {
        // per-user totals within range
        $sql = "
      SELECT
        u.user_id,
        ui.last_name,
        ui.first_name,
        COALESCE(ui.middle_name,'') AS middle_name,
        COALESCE(d.dept_name,'')     AS dept_name,
        SUM($workedExpr) AS worked_sec
      FROM attendance_shift a
      JOIN users u ON u.user_id = a.user_id AND u.acc_no = a.branch_id
      LEFT JOIN user_information ui ON ui.user_id = u.user_id
      LEFT JOIN departments d ON d.id = u.department_id
      WHERE $where
      GROUP BY u.user_id, ui.last_name, ui.first_name, ui.middle_name, d.dept_name
      ORDER BY $sortCol $sortDir, ui.last_name ASC, ui.first_name ASC
    ";
        $stmt = $conn->prepare($sql);
        if (!$stmt) json_out(['success' => false, 'error' => 'Prepare failed (summary): ' . $conn->error]);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Grand total
        $sql2 = "
      SELECT SUM($workedExpr) AS total_worked_sec
      FROM attendance_shift a
      JOIN users u ON u.user_id = a.user_id AND u.acc_no = a.branch_id
      LEFT JOIN user_information ui ON ui.user_id = u.user_id
      LEFT JOIN departments d ON d.id = u.department_id
      WHERE $where
    ";
        $stmt = $conn->prepare($sql2);
        if (!$stmt) json_out(['success' => false, 'error' => 'Prepare failed (sum): ' . $conn->error]);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $tot = (int)($stmt->get_result()->fetch_assoc()['total_worked_sec'] ?? 0);
        $stmt->close();

        json_out(['success' => true, 'data' => ['items' => $rows, 'total_worked_sec' => $tot]]);
    }

    // Default: list (paged rows)
    // Count
    $sqlCount = "
    SELECT COUNT(*) AS c
    FROM attendance_shift a
    JOIN users u ON u.user_id = a.user_id AND u.acc_no = a.branch_id
    LEFT JOIN user_information ui ON ui.user_id = u.user_id
    LEFT JOIN departments d ON d.id = u.department_id
    WHERE $where
  ";
    $stmt = $conn->prepare($sqlCount);
    if (!$stmt) json_out(['success' => false, 'error' => 'Prepare failed (count): ' . $conn->error]);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $total = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();

    // Grand total worked (for the whole filtered set, not just page)
    $sqlSum = "
    SELECT SUM($workedExpr) AS total_worked_sec
    FROM attendance_shift a
    JOIN users u ON u.user_id = a.user_id AND u.acc_no = a.branch_id
    LEFT JOIN user_information ui ON ui.user_id = u.user_id
    LEFT JOIN departments d ON d.id = u.department_id
    WHERE $where
  ";
    $stmt = $conn->prepare($sqlSum);
    if (!$stmt) json_out(['success' => false, 'error' => 'Prepare failed (sum): ' . $conn->error]);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $grandWorked = (int)($stmt->get_result()->fetch_assoc()['total_worked_sec'] ?? 0);
    $stmt->close();

    $pages = (int)ceil($total / $limit);

    // Page data
    $sql = "
    SELECT
      a.id,
      a.work_date,
      u.user_id,
      u.username,
      u.email,
      ui.last_name,
      ui.first_name,
      COALESCE(ui.middle_name,'') AS middle_name,
      COALESCE(d.dept_name,'')     AS dept_name,
      a.time_in,
      a.break_in,
      a.break_out,
      a.time_out,
      a.time_in_lat,
      a.time_in_lng,
      a.time_in_address,
      a.attendance_source,
      $workedExpr AS worked_sec
    FROM attendance_shift a
    JOIN users u ON u.user_id = a.user_id AND u.acc_no = a.branch_id
    LEFT JOIN user_information ui ON ui.user_id = u.user_id
    LEFT JOIN departments d ON d.id = u.department_id
    WHERE $where
    ORDER BY $sortCol $sortDir, ui.last_name ASC, ui.first_name ASC, a.work_date DESC
    LIMIT ? OFFSET ?
  ";
    $stmt = $conn->prepare($sql);
    if (!$stmt) json_out(['success' => false, 'error' => 'Prepare failed (list): ' . $conn->error]);
    $types2 = $types . 'ii';
    $params2 = array_merge($params, [$limit, $offset]);
    $stmt->bind_param($types2, ...$params2);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($rows as &$r) {
        $srcMeta = resolveAttendanceSource($r);
        $r['attendance_source']       = $srcMeta['source'];
        $r['attendance_source_label'] = $srcMeta['label'];
    }
    unset($r);

    json_out([
        'success' => true,
        'data' => [
            'items' => $rows,
            'page'  => $page,
            'pages' => $pages,
            'total' => $total,
            'total_worked_sec' => $grandWorked
        ]
    ]);
} catch (Throwable $e) {
    json_out(['success' => false, 'error' => $e->getMessage()]);
}
