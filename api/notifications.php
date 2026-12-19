<?php
// api/notifications.php
// Live navbar notifications feed (pending approvals for admins, request updates & upcoming holidays for all users)

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../modules/db_connect.php';

if (empty($_SESSION['user_id_crm']) || empty($_SESSION['acc_no'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'data' => null, 'error' => 'Unauthorized']);
    exit;
}

$userId  = (string)$_SESSION['user_id_crm'];
$accNo   = (int)$_SESSION['acc_no'];
$role    = strtolower(trim((string)($_SESSION['role'] ?? 'employee')));
$isAdmin = in_array($role, ['admin', 'superadmin'], true);

$items = [];

try {
    $conn = getDatabaseConnection();
    $conn->set_charset('utf8mb4');
    @$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");

    // 1. Admin / Superadmin: Pending Leave Approvals
    if ($isAdmin) {
        try {
            $stmt = $conn->prepare("
                SELECT l.id, l.leave_type, l.start_date, l.end_date, l.created_at,
                       u.first_name, u.last_name, u.username
                FROM leave_requests l
                JOIN users u ON l.user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci AND u.acc_no = l.acc_no
                WHERE l.acc_no = ? AND l.status = 'pending'
                ORDER BY l.created_at DESC
                LIMIT 5
            ");
            if ($stmt) {
                $stmt->bind_param('i', $accNo);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($r = $res->fetch_assoc()) {
                    $name = trim((string)($r['first_name'] ?? '') . ' ' . (string)($r['last_name'] ?? '')) ?: (string)($r['username'] ?? 'Employee');
                    $items[] = [
                        'id'       => 'leave_pending_' . (int)$r['id'],
                        'type'     => 'leave_approval',
                        'icon'     => 'fa-solid fa-calendar-check',
                        'tone'     => 'amber',
                        'title'    => "Pending Leave: {$name}",
                        'subtitle' => "{$r['leave_type']} ({$r['start_date']}" . ($r['end_date'] !== $r['start_date'] ? " to {$r['end_date']}" : '') . ')',
                        'time'     => (string)$r['created_at'],
                        'href'     => 'pages/leave_approvals.php',
                        'unread'   => true,
                    ];
                }
                $stmt->close();
            }
        } catch (Throwable $ignored) {}

        // 2. Admin / Superadmin: Pending Overtime Approvals
        try {
            $chkOt = $conn->query("SHOW TABLES LIKE 'overtime_requests'");
            if ($chkOt && $chkOt->num_rows > 0) {
                $stmt = $conn->prepare("
                    SELECT o.id, o.overtime_date, o.total_hours, o.created_at,
                           u.first_name, u.last_name, u.username
                    FROM overtime_requests o
                    JOIN users u ON o.user_id COLLATE utf8mb4_general_ci = u.user_id COLLATE utf8mb4_general_ci AND u.acc_no = o.acc_no
                    WHERE o.acc_no = ? AND o.status = 'pending'
                    ORDER BY o.created_at DESC
                    LIMIT 5
                ");
                if ($stmt) {
                    $stmt->bind_param('i', $accNo);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    while ($r = $res->fetch_assoc()) {
                        $name = trim((string)($r['first_name'] ?? '') . ' ' . (string)($r['last_name'] ?? '')) ?: (string)($r['username'] ?? 'Employee');
                        $hrs  = number_format((float)$r['total_hours'], 2);
                        $items[] = [
                            'id'       => 'ot_pending_' . (int)$r['id'],
                            'type'     => 'overtime_approval',
                            'icon'     => 'fa-solid fa-business-time',
                            'tone'     => 'indigo',
                            'title'    => "Pending Overtime: {$name}",
                            'subtitle' => "{$r['overtime_date']} · {$hrs} hrs",
                            'time'     => (string)$r['created_at'],
                            'href'     => 'pages/overtime_approvals.php',
                            'unread'   => true,
                        ];
                    }
                    $stmt->close();
                }
            }
        } catch (Throwable $ignored) {}
    }

    // 3. Employee's own recent Leave Request updates (last 14 days)
    try {
        $stmt = $conn->prepare("
            SELECT id, leave_type, start_date, end_date, status, COALESCE(updated_at, created_at) AS event_time
            FROM leave_requests
            WHERE acc_no = ? AND user_id COLLATE utf8mb4_general_ci = ?
              AND status IN ('approved', 'rejected')
              AND COALESCE(updated_at, created_at) >= DATE_SUB(NOW(), INTERVAL 14 DAY)
            ORDER BY COALESCE(updated_at, created_at) DESC
            LIMIT 5
        ");
        if ($stmt) {
            $stmt->bind_param('is', $accNo, $userId);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($r = $res->fetch_assoc()) {
                $st = strtolower((string)$r['status']);
                $items[] = [
                    'id'       => "my_leave_{$st}_" . (int)$r['id'],
                    'type'     => 'leave_status',
                    'icon'     => $st === 'approved' ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-xmark',
                    'tone'     => $st === 'approved' ? 'emerald' : 'rose',
                    'title'    => 'Leave Request ' . ucfirst($st),
                    'subtitle' => "{$r['leave_type']} ({$r['start_date']}" . ($r['end_date'] !== $r['start_date'] ? " to {$r['end_date']}" : '') . ')',
                    'time'     => (string)$r['event_time'],
                    'href'     => 'pages/leave_requests.php',
                    'unread'   => true,
                ];
            }
            $stmt->close();
        }
    } catch (Throwable $ignored) {}

    // 4. Employee's own recent Overtime Request updates (last 14 days)
    try {
        $chkOt = $conn->query("SHOW TABLES LIKE 'overtime_requests'");
        if ($chkOt && $chkOt->num_rows > 0) {
            $stmt = $conn->prepare("
                SELECT id, overtime_date, total_hours, status, COALESCE(reviewed_at, updated_at, created_at) AS event_time
                FROM overtime_requests
                WHERE acc_no = ? AND user_id COLLATE utf8mb4_general_ci = ?
                  AND status IN ('approved', 'rejected')
                  AND COALESCE(reviewed_at, updated_at, created_at) >= DATE_SUB(NOW(), INTERVAL 14 DAY)
                ORDER BY COALESCE(reviewed_at, updated_at, created_at) DESC
                LIMIT 5
            ");
            if ($stmt) {
                $stmt->bind_param('is', $accNo, $userId);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($r = $res->fetch_assoc()) {
                    $st = strtolower((string)$r['status']);
                    $hrs = number_format((float)$r['total_hours'], 2);
                    $items[] = [
                        'id'       => "my_ot_{$st}_" . (int)$r['id'],
                        'type'     => 'overtime_status',
                        'icon'     => $st === 'approved' ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-xmark',
                        'tone'     => $st === 'approved' ? 'emerald' : 'rose',
                        'title'    => 'Overtime Request ' . ucfirst($st),
                        'subtitle' => "{$r['overtime_date']} · {$hrs} hrs",
                        'time'     => (string)$r['event_time'],
                        'href'     => 'pages/overtime_requests.php',
                        'unread'   => true,
                    ];
                }
                $stmt->close();
            }
        }
    } catch (Throwable $ignored) {}

    // 5. Upcoming Holidays (next 14 days)
    try {
        $chkHol = $conn->query("SHOW TABLES LIKE 'holidays'");
        if ($chkHol && $chkHol->num_rows > 0) {
            $stmt = $conn->prepare("
                SELECT id, holiday_name, holiday_date, is_paid
                FROM holidays
                WHERE (branch_id IS NULL OR branch_id = ?)
                  AND holiday_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)
                ORDER BY holiday_date ASC
                LIMIT 3
            ");
            if ($stmt) {
                $stmt->bind_param('i', $accNo);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($r = $res->fetch_assoc()) {
                    $paidLabel = ((int)($r['is_paid'] ?? 1) === 1) ? 'Paid Holiday' : 'Unpaid Holiday';
                    $items[] = [
                        'id'       => 'holiday_' . (int)$r['id'] . '_' . $r['holiday_date'],
                        'type'     => 'holiday',
                        'icon'     => 'fa-solid fa-calendar-day',
                        'tone'     => 'teal',
                        'title'    => (string)$r['holiday_name'],
                        'subtitle' => "{$r['holiday_date']} · {$paidLabel}",
                        'time'     => (string)$r['holiday_date'] . ' 00:00:00',
                        'href'     => $isAdmin ? 'pages/holidays.php' : 'pages/shifts.php',
                        'unread'   => false,
                    ];
                }
                $stmt->close();
            }
        }
    } catch (Throwable $ignored) {}

    usort($items, static function (array $a, array $b): int {
        return strcmp((string)$b['time'], (string)$a['time']);
    });

    echo json_encode([
        'success' => true,
        'data'    => [
            'items' => array_slice($items, 0, 12),
        ],
        'error'   => null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'data' => null, 'error' => $e->getMessage()]);
}
