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
 * Map of allowed HCPCS/product codes to labels and weights.
 * (You can move this to a config table if preferred.)
 */
function code_catalog(): array {
  return [
    'T4521' => ['label' => 'DIAPER S',            'weight' => 0.50],
    'T4522' => ['label' => 'DIAPER M',            'weight' => 0.60],
    'T4523' => ['label' => 'DIAPER L',            'weight' => 0.68],
    'T4524' => ['label' => 'DIAPER XL',           'weight' => 0.89],
    'T4543' => ['label' => 'DIAPER 2XL, 3XL',     'weight' => 1.51],
    'T4525' => ['label' => 'PULL-UPS S',          'weight' => 0.64],
    'T4526' => ['label' => 'PULL-UPS M',          'weight' => 0.79],
    'T4527' => ['label' => 'PULL-UPS L',          'weight' => 0.79],
    'T4528' => ['label' => 'PULL-UPS XL',         'weight' => 0.79],
    'T4544' => ['label' => 'PULL-UPS 2XL, 3XL',   'weight' => 1.51],
  ];
}

/** Parse YYYY-MM -> [startDate(YYYY-MM-01), endDate(last day)] */
function month_bounds(string $ym): array {
  if (!preg_match('/^\d{4}\-\d{2}$/', $ym)) {
    throw new InvalidArgumentException('Month must be YYYY-MM');
  }
  [$y, $m] = array_map('intval', explode('-', $ym));
  $start = sprintf('%04d-%02d-01', $y, $m);
  $end = date('Y-m-t', strtotime($start)); // last day of month
  return [$start, $end];
}

/** Build list of YYYY-MM (inclusive), ensure <= 3 months total */
function list_months(string $startYM, string $endYM): array {
  [$sY, $sM] = array_map('intval', explode('-', $startYM));
  [$eY, $eM] = array_map('intval', explode('-', $endYM));
  $s = new DateTime(sprintf('%04d-%02d-01', $sY, $sM));
  $e = new DateTime(sprintf('%04d-%02d-01', $eY, $eM));
  if ($e < $s) throw new InvalidArgumentException('end_month must be >= start_month');

  $months = [];
  $cur = clone $s;
  while ($cur <= $e) {
    $months[] = $cur->format('Y-m');
    $cur->modify('+1 month');
  }
  if (count($months) > 3) {
    throw new InvalidArgumentException('The selected range can only span up to 3 months.');
  }
  return $months;
}

try {
  // ---- Auth / scope ----
  // Enforce business account scope like your sample API.
  if (!isset($_SESSION['business_info']['acc_no'])) {
    respond(401, ['success'=>false, 'message'=>'Unauthorized: Business account not found']);
  }
  $acc_no = (int) $_SESSION['business_info']['acc_no'];

  // ---- Inputs ----
  // Expect ?start_month=YYYY-MM&end_month=YYYY-MM  (inclusive, max 3 months)
  $startYM = isset($_GET['start_month']) ? trim((string)$_GET['start_month']) : '';
  $endYM   = isset($_GET['end_month'])   ? trim((string)$_GET['end_month'])   : '';
  if ($startYM === '' || $endYM === '') {
    respond(400, ['success'=>false, 'message'=>'start_month and end_month are required (YYYY-MM).']);
  }

  $months = list_months($startYM, $endYM);
  [$windowStart, ] = month_bounds($months[0]);
  [, $windowEnd]   = month_bounds($months[count($months)-1]);

  // Allowed codes
  $catalog = code_catalog();
  $allowed = array_keys($catalog); // HCPCS codes

  // ---- DB ----
  $conn = getDatabaseConnection();
  if ($conn->connect_error) {
    respond(500, ['success'=>false, 'message'=>'Database connection failed']);
  }
  $conn->set_charset('utf8mb4');

  /**
   * We will:
   * - Join items -> barcodes on barcode
   * - Join barcodes -> patient_information (by patient_acc = patient_information.id)
   * - Scope by business acc_no (barcodes.acc_no and patient_information.acc_no must match session acc_no)
   * - Only include rows whose HCPCS code is in $allowed
   * - Date = COALESCE(barcodes.deliver_date, barcodes.created_date, items.created_at)
   * - Filter that date to [windowStart, windowEnd]
   */
  $placeholders = implode(',', array_fill(0, count($allowed), '?'));
  $sql = "
    SELECT
      pi.id                         AS patient_id,
      CONCAT_WS(', ', TRIM(pi.last_name), TRIM(pi.first_name)) AS patient_name, -- LAST, FIRST
      pi.first_name, pi.last_name, pi.middle_name,
      b.patient_acc                 AS patient_identifier,
      i.hcpc                       AS code,
      DATE(
        COALESCE(
          NULLIF(b.deliver_date, ''),
          NULLIF(b.created_date, ''),
          i.created_at
        )
      ) AS dte
    FROM items i
    INNER JOIN barcodes b
      ON b.barcode = i.barcode
    INNER JOIN patient_information pi
      ON pi.id = b.patient_acc
    WHERE
      b.acc_no = ?
      AND pi.acc_no = ?
      AND i.hcpc IN ($placeholders)
      AND DATE(COALESCE(NULLIF(b.deliver_date,''), NULLIF(b.created_date,''), i.created_at))
          BETWEEN ? AND ?
  ";

  // Bind params
  $types = 'ii' . str_repeat('s', count($allowed)) . 'ss';
  $params = [$acc_no, $acc_no, ...$allowed, $windowStart, $windowEnd];

  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    respond(500, ['success'=>false, 'message'=>'Failed to prepare query']);
  }
  $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $res = $stmt->get_result();

  // ---- Aggregate in PHP to build one date per month per (patient, code).
  // We’ll pick the earliest date within a month if multiple rows exist.
  $rowsByKey = []; // key = "{$patient_identifier}|{$code}"
  $nameByKey = [];
  $pidByKey  = [];

  // Initialize month buckets
  $monthKeys = $months;           // ['2025-05','2025-06',...]
  $monthCols = array_fill_keys($monthKeys, null);

  while ($r = $res->fetch_assoc()) {
    $patientId   = (string)$r['patient_id'];
    $patientName = (string)$r['patient_name'];
    $patientIdent= (string)$r['patient_identifier']; // your sheet shows "ID" column
    $code        = strtoupper(trim((string)$r['code'] ?? ''));
    $dateStr     = (string)$r['dte']; // YYYY-MM-DD

    // Skip unknown codes defensively
    if (!isset($catalog[$code])) continue;

    $ym = substr($dateStr, 0, 7);
    if (!in_array($ym, $monthKeys, true)) continue;

    $key = $patientIdent . '|' . $code;
    if (!isset($rowsByKey[$key])) {
      $rowsByKey[$key] = $monthCols; // clone empty months
      $nameByKey[$key] = $patientName !== '' ? strtoupper($patientName) : $patientIdent;
      $pidByKey[$key]  = $patientId;
    }

    // Keep earliest date in that month:
    $cur = $rowsByKey[$key][$ym];
    if ($cur === null || $dateStr < $cur) {
      $rowsByKey[$key][$ym] = $dateStr;
    }
  }
  $stmt->close();

  // ---- Format output rows
  // Sort by patient name ASC, then code ASC.
  ksort($rowsByKey);
  $outRows = [];
  $codeTally = []; // summary by code

  foreach ($rowsByKey as $key => $monthMap) {
    [$patientIdentifier, $code] = explode('|', $key, 2);
    $info = $catalog[$code];
    $row = [
      'patient_name'      => $nameByKey[$key],      // "LAST, FIRST"
      'patient_identifier'=> $patientIdentifier,    // shown as “ID” in your sheet
      'code'              => $code,
      'code_label'        => $info['label'],
      'weight'            => $info['weight'],
      'months'            => $monthMap,             // { 'YYYY-MM': 'YYYY-MM-DD' | null }
    ];
    $outRows[] = $row;

    $codeTally[$code] = ($codeTally[$code] ?? 0) + 1;
  }

  // ---- Summary
  // Count distinct patients (regardless of code) that had at least one delivery in the window.
  $patientsSeen = [];
  foreach ($outRows as $r) {
    if (!empty($r['patient_identifier'])) {
      $patientsSeen[$r['patient_identifier']] = true;
    } else {
      // fallback to DB id if needed
      // (we have it in $pidByKey but not surfaced; distinct by identifier is closer to your sheet)
    }
  }

  // Pretty month headers like MAY2025, JUN2025 …
  $prettyMonths = array_map(
    fn($ym) => strtoupper(date('M', strtotime("$ym-01"))) . date('Y', strtotime("$ym-01")),
    $months
  );

  respond(200, [
    'success' => true,
    'filters' => [
      'acc_no'      => $acc_no,
      'start_month' => $startYM,
      'end_month'   => $endYM,
      'window'      => ['start_date' => $windowStart, 'end_date' => $windowEnd],
      'max_months'  => 3,
    ],
    'columns' => [
      'name' => 'LAST, FIRST',
      'id'   => 'Patient Identifier (from barcodes.patient_acc)',
      'code' => 'HCPCS',
      'code_label' => 'Product',
      'weight'     => 'Unit Weight',
      'month_headers' => $prettyMonths, // to mirror your sheet headers
    ],
    'rows' => $outRows,
    'summary' => [
      'distinct_patients' => count($patientsSeen),
      'rows'              => count($outRows),
      'by_code'           => $codeTally,
    ]
  ]);

} catch (Throwable $e) {
  respond(500, ['success'=>false, 'message'=>$e->getMessage()]);
}
