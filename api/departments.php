<?php

declare(strict_types=1);
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../modules/db_connect.php';

$response = ['success' => false, 'data' => null, 'error' => null];

try {
    $branchId = (int)($_SESSION['acc_no'] ?? 0);
    if ($branchId <= 0) throw new Exception('Branch missing.');
    $userId = (string)($_SESSION['user_id_crm'] ?? ($_SESSION['id'] ?? '0'));

    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    if (!$action) throw new Exception('Action required.');

    $conn = getDatabaseConnection();
    @$conn->query("ALTER TABLE departments MODIFY created_by VARCHAR(50) NULL");
    @$conn->query("ALTER TABLE departments MODIFY updated_by VARCHAR(50) NULL");
    @$conn->query("ALTER TABLE departments MODIFY deleted_by VARCHAR(50) NULL");

    switch ($action) {
        /* ---------------- LIST ---------------- */
        case 'list': {
                $q        = trim((string)($_GET['q'] ?? ''));
                $page     = max(1, (int)($_GET['page'] ?? 1));
                $limit    = min(100, max(1, (int)($_GET['limit'] ?? 10)));
                $sortBy   = $_GET['sort_by'] ?? 'id';
                $sortDir  = strtolower($_GET['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

                $allowedSort = ['id', 'dept_name'];
                if (!in_array($sortBy, $allowedSort, true)) $sortBy = 'id';

                $offset = ($page - 1) * $limit;

                $where = "WHERE branch_id = ? AND deleted_at IS NULL";
                $params = [$branchId];
                $types  = 'i';

                if ($q !== '') {
                    $where .= " AND (dept_name LIKE CONCAT('%', ?, '%'))";
                    $params[] = $q;
                    $types   .= 's';
                }

                // Count
                $sqlCount = "SELECT COUNT(*) AS c FROM departments $where";
                $stmt = $conn->prepare($sqlCount);
                if (!$stmt) throw new Exception('Prepare failed (count): ' . $conn->error);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $res  = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                $total = (int)($res['c'] ?? 0);
                $pages = (int)ceil($total / $limit);

                // Data
                $sql = "SELECT id, dept_name, created_at, updated_at
              FROM departments
              $where
              ORDER BY $sortBy $sortDir
              LIMIT ? OFFSET ?";
                $stmt = $conn->prepare($sql);
                if (!$stmt) throw new Exception('Prepare failed (list): ' . $conn->error);

                $types2 = $types . 'ii';
                $params2 = array_merge($params, [$limit, $offset]);
                $stmt->bind_param($types2, ...$params2);
                $stmt->execute();
                $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();

                $response['success'] = true;
                $response['data'] = [
                    'items' => $rows,
                    'page'  => $page,
                    'pages' => $pages,
                    'total' => $total
                ];
                break;
            }

            /* ---------------- GET ---------------- */
        case 'get': {
                $id = (int)($_GET['id'] ?? 0);
                if ($id <= 0) throw new Exception('Invalid ID.');

                $stmt = $conn->prepare("SELECT id, dept_name, created_at, updated_at
                              FROM departments
                              WHERE id = ? AND branch_id = ? AND deleted_at IS NULL");
                if (!$stmt) throw new Exception('Prepare failed (get): ' . $conn->error);
                $stmt->bind_param('ii', $id, $branchId);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$row) throw new Exception('Not found.');

                $response['success'] = true;
                $response['data'] = $row;
                break;
            }

            /* ---------------- SAVE (INSERT/UPDATE) ---------------- */
        case 'save': {
                // Accept both form-data and JSON
                $input = $_POST;
                if (empty($input) && ($raw = file_get_contents('php://input'))) {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) $input = $decoded;
                }

                $id        = isset($input['id']) ? (int)$input['id'] : 0;
                $dept_name = trim((string)($input['dept_name'] ?? ''));

                if ($dept_name === '') throw new Exception('Department name is required.');

                // Duplicate per branch (not deleted)
                if ($id > 0) {
                    $sqlDup = "SELECT id FROM departments
                   WHERE branch_id = ? AND deleted_at IS NULL
                     AND dept_name = ? AND id <> ?";
                    $stmt = $conn->prepare($sqlDup);
                    if (!$stmt) throw new Exception('Prepare failed (dup-u): ' . $conn->error);
                    $stmt->bind_param('isi', $branchId, $dept_name, $id);
                } else {
                    $sqlDup = "SELECT id FROM departments
                   WHERE branch_id = ? AND deleted_at IS NULL
                     AND dept_name = ?";
                    $stmt = $conn->prepare($sqlDup);
                    if (!$stmt) throw new Exception('Prepare failed (dup-i): ' . $conn->error);
                    $stmt->bind_param('is', $branchId, $dept_name);
                }
                $stmt->execute();
                $dup = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($dup) throw new Exception("Department '{$dept_name}' already exists.");

                if ($id > 0) {
                    // Update
                    $sql = "UPDATE departments
                SET dept_name = ?, updated_at = NOW(), updated_by = ?
                WHERE id = ? AND branch_id = ? AND deleted_at IS NULL";
                    $stmt = $conn->prepare($sql);
                    if (!$stmt) throw new Exception('Prepare failed (upd): ' . $conn->error);
                    $stmt->bind_param('ssii', $dept_name, $userId, $id, $branchId);
                    $stmt->execute();
                    if ($stmt->affected_rows < 0) throw new Exception('Update failed.');
                    $stmt->close();

                    $response['success'] = true;
                    $response['data'] = ['id' => $id, 'mode' => 'update'];
                } else {
                    // Insert
                    $sql = "INSERT INTO departments (branch_id, dept_code, dept_name, created_at, created_by)
                VALUES (?, '', ?, NOW(), ?)";
                    $stmt = $conn->prepare($sql);
                    if (!$stmt) throw new Exception('Prepare failed (ins): ' . $conn->error);
                    $stmt->bind_param('iss', $branchId, $dept_name, $userId);
                    $stmt->execute();
                    if ($stmt->affected_rows <= 0) throw new Exception('Insert failed.');
                    $newId = $stmt->insert_id;
                    $stmt->close();

                    $response['success'] = true;
                    $response['data'] = ['id' => (int)$newId, 'mode' => 'insert'];
                }
                break;
            }

            /* ---------------- DELETE (SOFT) ---------------- */
        case 'delete': {
                $id = (int)($_POST['id'] ?? ($_GET['id'] ?? 0));
                if ($id <= 0) throw new Exception('Invalid ID.');

                $stmt = $conn->prepare("UPDATE departments
                              SET deleted_at = NOW(), deleted_by = ?
                              WHERE id = ? AND branch_id = ? AND deleted_at IS NULL");
                if (!$stmt) throw new Exception('Prepare failed (del): ' . $conn->error);
                $stmt->bind_param('sii', $userId, $id, $branchId);
                $stmt->execute();
                if ($stmt->affected_rows <= 0) throw new Exception('Delete failed or already deleted.');
                $stmt->close();

                $response['success'] = true;
                break;
            }

        default:
            throw new Exception('Unknown action.');
    }
} catch (Throwable $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
