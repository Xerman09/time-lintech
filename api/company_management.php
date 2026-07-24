<?php

declare(strict_types=1);
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../modules/db_connect.php';

$res = ['success' => false, 'data' => null, 'error' => null];

try {
    $role = $_SESSION['role'] ?? '';
    if ($role !== 'superadmin') {
        throw new Exception('Unauthorized access.');
    }

    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    if (!$action) throw new Exception('Action required.');

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');

    switch ($action) {
        case 'list': {
            $q        = trim((string)($_GET['q'] ?? ''));
            $page     = max(1, (int)($_GET['page'] ?? 1));
            $limit    = min(100, max(1, (int)($_GET['limit'] ?? 10)));
            $sortBy   = $_GET['sort_by'] ?? 'acc_no';
            $sortDir  = strtolower($_GET['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
            $offset   = ($page - 1) * $limit;

            $allowedSort = ['acc_no', 'name', 'email', 'phone', 'city', 'state', 'status', 'created_at'];
            if (!in_array($sortBy, $allowedSort, true)) $sortBy = 'acc_no';
            $sortCol = 'b.' . $sortBy;

            $where = "WHERE 1=1";
            $params = [];
            $types  = '';

            if ($q !== '') {
                $where .= " AND (
                    b.name    LIKE CONCAT('%', ?, '%') OR
                    b.email   LIKE CONCAT('%', ?, '%') OR
                    b.city    LIKE CONCAT('%', ?, '%') OR
                    b.state   LIKE CONCAT('%', ?, '%') OR
                    b.phone   LIKE CONCAT('%', ?, '%') OR
                    b.status  LIKE CONCAT('%', ?, '%')
                )";
                $params = array_fill(0, 6, $q);
                $types .= str_repeat('s', 6);
            }

            // Count
            $sqlCount = "SELECT COUNT(*) AS c FROM business_information b $where";
            $stmt = $conn->prepare($sqlCount);
            if ($types !== '') {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $total = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
            $stmt->close();

            $pages = (int)ceil($total / $limit);

            // Data
            $sql = "SELECT
                        b.acc_no, b.name, b.email, b.phone, b.city, b.state, b.status, b.created_at, b.image
                    FROM business_information b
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
            $res['data'] = [
                'items' => $rows,
                'page'  => $page,
                'pages' => max(1, $pages),
                'total' => $total
            ];
            break;
        }

        case 'update_status': {
            $acc_no = (int)($_POST['acc_no'] ?? 0);
            $newStatus = trim((string)($_POST['new_status'] ?? ''));
            $allowedStatuses = ['active', 'inactive', 'pending', 'rejected', 'shutdown'];
            
            if ($acc_no <= 0) throw new Exception('Invalid Account Number.');
            if (!in_array($newStatus, $allowedStatuses, true)) throw new Exception('Invalid status.');
            
            $stmt = $conn->prepare("SELECT status FROM business_information WHERE acc_no=?");
            $stmt->bind_param('i', $acc_no);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$row) throw new Exception('Not found.');
            
            $stmt = $conn->prepare("UPDATE business_information SET status=? WHERE acc_no=?");
            $stmt->bind_param('si', $newStatus, $acc_no);
            $stmt->execute();
            $stmt->close();

            $res['success'] = true;
            $res['data'] = ['acc_no' => $acc_no, 'status' => $newStatus];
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
