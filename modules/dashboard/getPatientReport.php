<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../db_connect.php';

function respond(int $status, array $data): void {
  http_response_code($status);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

/**
 * Normalize incoming status to DB integer (0=ACTIVE, 1=INACTIVE).
 * Accepts: "ACTIVE"/"INACTIVE" (any case) or "0"/"1".
 * Returns: 0, 1, or null if not provided/invalid.
 */
function normalize_status(?string $raw): ?int {
  if ($raw === null || $raw === '') return null;
  $v = strtoupper(trim($raw));
  if ($v === '0' || $v === 'ACTIVE') return 0;
  if ($v === '1' || $v === 'INACTIVE') return 1;
  return null;
}

/**
 * Build WHERE clause and params based on filters.
 * $mode:
 *   - 'full' : include all filters (status, status_2, date)
 *   - 'base' : exclude status_2 (used to populate status_2 options consistently)
 */
function build_where(array $filters, string $mode = 'full'): array {
  $where = [];
  $params = [];
  $types  = '';

  // Acc_no scoping
  if ($filters['acc_no'] !== 1) {
    $where[] = 'acc_no = ?';
    $params[] = $filters['acc_no'];
    $types   .= 'i';
  }

  // Status filter (integer 0/1)
  if ($filters['status'] !== null) {
    $where[] = 'status = ?';
    $params[] = $filters['status'];   // int
    $types   .= 'i';
  }

  // status_2 filter (only in full mode)
  if ($mode === 'full' && $filters['status_2'] !== null && $filters['status_2'] !== '') {
    $where[] = 'status_2 = ?';
    $params[] = $filters['status_2'];
    $types   .= 's';
  }

  // Date filter (created_time)
  if ($filters['start'] && $filters['end']) {
    $where[] = 'DATE(created_time) BETWEEN ? AND ?';
    $params[] = $filters['start'];
    $params[] = $filters['end'];
    $types   .= 'ss';
  }

  $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
  return [$whereSql, $types, $params];
}

try {
  $conn = getDatabaseConnection();
  if ($conn->connect_error) {
    respond(500, ['success'=>false, 'message'=>'Database connection failed']);
  }
  $conn->set_charset('utf8mb4');

  // ---- Auth / scope ----
  if (!isset($_SESSION['business_info']['acc_no'])) {
    respond(401, ['success'=>false, 'message'=>'Unauthorized: Business account not found']);
  }
  $acc_no = (int) $_SESSION['business_info']['acc_no'];

  // ---- Inputs ----
  $statusParam = $_GET['status'] ?? null;
  $statusInt   = normalize_status(is_string($statusParam) ? $statusParam : null);

  $status2 = isset($_GET['status_2']) ? trim((string)$_GET['status_2']) : null;
  $start   = isset($_GET['start']) ? trim((string)$_GET['start']) : null;   // yyyy-mm-dd
  $end     = isset($_GET['end'])   ? trim((string)$_GET['end'])   : null;

  $page  = isset($_GET['page'])  ? max(1, (int)$_GET['page'])  : 1;
  $limit = isset($_GET['limit']) ? max(1, min(200, (int)$_GET['limit'])) : 25;
  $offset = ($page - 1) * $limit;

  $filters = [
    'acc_no'   => $acc_no,
    'status'   => $statusInt,  // int 0/1 or null
    'status_2' => $status2,
    'start'    => $start,
    'end'      => $end,
  ];

  // ---- Summary counts (Active/Inactive) ----
  [$whereFull, $typesFull, $paramsFull] = build_where($filters, 'full');

  $sqlSummary = "
    SELECT
      COUNT(*) AS total,
      SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) AS active_count,
      SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) AS inactive_count
    FROM patient_information
    $whereFull
  ";
  $stmt = $conn->prepare($sqlSummary);
  if (!$stmt) respond(500, ['success'=>false, 'message'=>'Failed to prepare summary']);
  if ($typesFull) $stmt->bind_param($typesFull, ...$paramsFull);
  $stmt->execute();
  $summary = $stmt->get_result()->fetch_assoc() ?: ['total'=>0,'active_count'=>0,'inactive_count'=>0];
  $stmt->close();

  // ---- Breakdown by status_2 (with current filters) ----
  $sqlReasons = "
    SELECT COALESCE(status_2, '') AS status_2, COUNT(*) AS cnt
    FROM patient_information
    $whereFull
    GROUP BY COALESCE(status_2, '')
    ORDER BY cnt DESC, status_2 ASC
  ";
  $stmt = $conn->prepare($sqlReasons);
  if (!$stmt) respond(500, ['success'=>false, 'message'=>'Failed to prepare reasons']);
  if ($typesFull) $stmt->bind_param($typesFull, ...$paramsFull);
  $stmt->execute();
  $res = $stmt->get_result();
  $reasons = [];
  while ($row = $res->fetch_assoc()) {
    $reasons[] = ['status_2' => $row['status_2'], 'count' => (int)$row['cnt']];
  }
  $stmt->close();

  // ---- Options for status_2 (exclude status_2 from filter to populate choices) ----
  [$whereBase, $typesBase, $paramsBase] = build_where($filters, 'base');
  $sqlReasonOptions = "
    SELECT DISTINCT COALESCE(status_2, '') AS status_2
    FROM patient_information
    $whereBase
    ORDER BY status_2 ASC
  ";
  $stmt = $conn->prepare($sqlReasonOptions);
  if (!$stmt) respond(500, ['success'=>false, 'message'=>'Failed to prepare reason options']);
  if ($typesBase) $stmt->bind_param($typesBase, ...$paramsBase);
  $stmt->execute();
  $res = $stmt->get_result();
  $reasonOptions = [];
  while ($row = $res->fetch_assoc()) {
    $reasonOptions[] = $row['status_2'];
  }
  $stmt->close();

  // ---- Paginated patient list (with all filters) ----
  // Count for pagination
  $sqlCount = "SELECT COUNT(*) AS total FROM patient_information $whereFull";
  $stmt = $conn->prepare($sqlCount);
  if (!$stmt) respond(500, ['success'=>false, 'message'=>'Failed to prepare count']);
  if ($typesFull) $stmt->bind_param($typesFull, ...$paramsFull);
  $stmt->execute();
  $totalRows = (int)($stmt->get_result()->fetch_assoc()['total'] ?? 0);
  $stmt->close();

  $totalPages = max(1, (int)ceil($totalRows / $limit));

  // Data page (include status_label so UI can show text)
  $sqlPage = "
    SELECT id, acc_no, last_name, first_name, middle_name, birthdate, sex,
           phone, email, address, city, state, zip,
           status,
           CASE WHEN status = 0 THEN 'ACTIVE'
                WHEN status = 1 THEN 'INACTIVE'
                ELSE '' END AS status_label,
           status_2, created_time, created_by, modified_time, modified_by
    FROM patient_information
    $whereFull
    ORDER BY last_name ASC, first_name ASC
    LIMIT ? OFFSET ?
  ";
  $stmt = $conn->prepare($sqlPage);
  if (!$stmt) respond(500, ['success'=>false, 'message'=>'Failed to prepare page']);
  if ($typesFull) {
    $bindTypes = $typesFull . 'ii';
    $bindParams = array_merge($paramsFull, [$limit, $offset]);
    $stmt->bind_param($bindTypes, ...$bindParams);
  } else {
    $stmt->bind_param('ii', $limit, $offset);
  }

  $stmt->execute();
  $res = $stmt->get_result();
  $patients = [];
  while ($row = $res->fetch_assoc()) {
    $patients[] = $row; // contains status (0/1) and status_label
  }
  $stmt->close();

  // ---- Pie dataset ----
  $pie = [
    ['label' => 'ACTIVE',   'value' => (int)($summary['active_count'] ?? 0)],
    ['label' => 'INACTIVE', 'value' => (int)($summary['inactive_count'] ?? 0)],
  ];

  respond(200, [
    'success'  => true,
    'filters'  => [
      'status'   => $statusInt,          // 0/1/null
      'status_2' => $status2,
      'start'    => $start,
      'end'      => $end,
    ],
    'summary'  => [
      'total'          => (int)($summary['total'] ?? 0),
      'active_count'   => (int)($summary['active_count'] ?? 0),
      'inactive_count' => (int)($summary['inactive_count'] ?? 0),
    ],
    'pie'            => $pie,
    'reasons'        => $reasons,
    'reasonOptions'  => $reasonOptions,
    'pagination'     => [
      'page'        => $page,
      'limit'       => $limit,
      'totalRows'   => $totalRows,
      'totalPages'  => $totalPages,
    ],
    'patients'       => $patients,
  ]);

} catch (Throwable $e) {
  respond(500, ['success'=>false, 'message'=>$e->getMessage()]);
}
