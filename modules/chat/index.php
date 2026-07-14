<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
session_start();

require_once __DIR__.'/../db_connect.php';

function require_chat_scope(): array {
  $userId  = $_SESSION['id'] ?? $_SESSION['user_id_crm'] ?? null;   // users.id
  $account = $_SESSION['account'] ?? null;                      // users.account (tenant)
  if (!$userId || !$account) {
    http_response_code(401);
    echo json_encode(['success'=>false,'error'=>'Unauthenticated']);
    exit;
  }
  return [ (int)$userId, (string)$account ];
}

function respond($code, $payload){ http_response_code($code); echo json_encode($payload); exit; }

[$userId, $business] = require_chat_scope();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
// Normalize path to remove /api/chat prefix
$path   = preg_replace('#^/api/chat#', '', $uri);

// --- DB ---
$db = getDatabaseConnection();  // must be a valid mysqli

// Small helpers
function qstr(mysqli $db, string $s){ return "'".$db->real_escape_string($s)."'"; }

// --------- ROUTES ---------

// GET /conversations
if ($method==='GET' && $path==='/conversations') {
  $q     = trim($_GET['query'] ?? '');
  $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
  $page  = max(1, (int)($_GET['page'] ?? 1));
  $offset= ($page-1)*$limit;

  $where = "c.business_account=".qstr($db,$business)." AND m.user_id={$userId}";
  if ($q !== '') {
    $like = '%'.$db->real_escape_string($q).'%';
    $where .= " AND (c.name LIKE '{$like}' OR EXISTS (
      SELECT 1 FROM conversation_members m2
      JOIN users u2 ON u2.id=m2.user_id
      WHERE m2.conversation_id=c.id AND (
        u2.username LIKE '{$like}'
        OR TRIM(CONCAT_WS(' ', u2.first_name, NULLIF(u2.middle_name,''), u2.last_name)) LIKE '{$like}'
      )
    ))";
  }

  $sql = "SELECT c.*
          FROM conversations c
          JOIN conversation_members m ON m.conversation_id=c.id
          WHERE {$where}
          ORDER BY c.updated_at DESC
          LIMIT {$limit} OFFSET {$offset}";
  $res = $db->query($sql);
  if (!$res) respond(500, ['success'=>false,'error'=>$db->error]);

  $items=[]; while($r=$res->fetch_assoc()) $items[]=$r;
  respond(200, ['success'=>true, 'items'=>$items, 'page'=>$page, 'limit'=>$limit, 'next_cursor'=>count($items)===$limit?($page+1):null]);
}

// GET /me/prefs
if ($method==='GET' && $path==='/me/prefs') {
  $res = $db->query("SELECT user_id, theme, notifications, updated_at FROM user_prefs WHERE user_id={$userId}");
  if (!$res) respond(500, ['success'=>false,'error'=>$db->error]);
  $row = $res->fetch_assoc();
  respond(200, ['success'=>true, 'prefs'=>$row ?: ['user_id'=>$userId,'theme'=>null,'notifications'=>null,'updated_at'=>null]]);
}

// PATCH /me/prefs
if ($method==='PATCH' && $path==='/me/prefs') {
  $body = json_decode(file_get_contents('php://input'), true) ?? [];
  $theme = isset($body['theme']) ? json_encode($body['theme'], JSON_UNESCAPED_SLASHES) : null;
  $notif = isset($body['notifications']) ? json_encode($body['notifications'], JSON_UNESCAPED_SLASHES) : null;

  $stmt = $db->prepare("
    INSERT INTO user_prefs(user_id, theme, notifications)
    VALUES(?,?,?)
    ON DUPLICATE KEY UPDATE theme=VALUES(theme), notifications=VALUES(notifications), updated_at=NOW()
  ");
  $stmt->bind_param('iss', $userId, $theme, $notif);
  if (!$stmt->execute()) respond(500, ['success'=>false,'error'=>$stmt->error]);

  $res = $db->query("SELECT user_id, theme, notifications, updated_at FROM user_prefs WHERE user_id={$userId}");
  respond(200, ['success'=>true, 'prefs'=>$res->fetch_assoc()]);
}

// Fallback
respond(404, ['success'=>false,'error'=>'Not Found', 'path'=>$path]);
