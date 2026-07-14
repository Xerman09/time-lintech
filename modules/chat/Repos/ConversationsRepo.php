<?php
class ConversationsRepo {
  private mysqli $db;
  public function __construct() { $this->db = getDatabaseConnection(); }

  private function ensureTenantConv(int $conversationId, string $businessAccount): void {
    $stmt = $this->db->prepare("SELECT 1 FROM conversations WHERE id=? AND business_account=?");
    $stmt->bind_param('is', $conversationId, $businessAccount);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_row()) {
      http_response_code(404);
      echo json_encode(['success'=>false,'error'=>'Conversation not found']);
      exit;
    }
  }

  private function ensureMember(int $conversationId, int $userId): void {
    $stmt = $this->db->prepare("SELECT 1 FROM conversation_members WHERE conversation_id=? AND user_id=?");
    $stmt->bind_param('ii', $conversationId, $userId);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_row()) {
      http_response_code(403);
      echo json_encode(['success'=>false,'error'=>'Not a member']);
      exit;
    }
  }

  private function roleOf(int $conversationId, int $userId): ?string {
    $stmt = $this->db->prepare("SELECT role FROM conversation_members WHERE conversation_id=? AND user_id=?");
    $stmt->bind_param('ii', $conversationId, $userId);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_row();
    return $r[0] ?? null;
  }

  public function listForUser(int $userId, string $businessAccount, string $q, int $page, int $limit): array {
    $offset = ($page-1)*$limit;
    $like = '%'.$this->db->real_escape_string($q).'%';

    $sql = "SELECT c.*
            FROM conversations c
            JOIN conversation_members m ON m.conversation_id=c.id
            WHERE c.business_account='".$this->db->real_escape_string($businessAccount)."'
              AND m.user_id=$userId";
    if ($q !== '') {
      $sql .= " AND (
        c.name LIKE '$like'
        OR EXISTS (
          SELECT 1 FROM conversation_members m2
          JOIN users u ON u.id=m2.user_id
          WHERE m2.conversation_id=c.id
            AND (u.username LIKE '$like'
              OR TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.middle_name,''), u.last_name)) LIKE '$like'
            )
        )
      )";
    }
    $sql .= " ORDER BY c.updated_at DESC LIMIT $limit OFFSET $offset";
    $res = $this->db->query($sql);
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;

    return ['items'=>$rows, 'page'=>$page, 'limit'=>$limit, 'next_cursor'=>count($rows)===$limit ? ($page+1) : null];
  }

  public function getOrCreateDM(int $meUserId, string $businessAccount, int $peerUserId): array {
    // Ensure both users are from same tenant
    $chk = $this->db->prepare("SELECT u1.account, u2.account FROM users u1, users u2 WHERE u1.id=? AND u2.id=?");
    $chk->bind_param('ii', $meUserId, $peerUserId);
    $chk->execute();
    [$a1, $a2] = $chk->get_result()->fetch_row() ?? [null,null];
    if (!$a1 || !$a2 || $a1 !== $businessAccount || $a2 !== $businessAccount) {
      http_response_code(400);
      echo json_encode(['success'=>false,'error'=>'Cross-tenant DM not allowed']);
      exit;
    }

    // Find exact DM
    $sql = "SELECT c.*
            FROM conversations c
            WHERE c.type='DM'
              AND c.business_account=?
              AND EXISTS(SELECT 1 FROM conversation_members m WHERE m.conversation_id=c.id AND m.user_id=?)
              AND EXISTS(SELECT 1 FROM conversation_members m WHERE m.conversation_id=c.id AND m.user_id=?)
              AND (SELECT COUNT(*) FROM conversation_members m WHERE m.conversation_id=c.id)=2
            LIMIT 1";
    $st = $this->db->prepare($sql);
    $st->bind_param('sii', $businessAccount, $meUserId, $peerUserId);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    if ($r) return $r;

    // Create DM
    $this->db->begin_transaction();
    $ins = $this->db->prepare("INSERT INTO conversations (type,business_account) VALUES('DM',?)");
    $ins->bind_param('s', $businessAccount);
    $ins->execute();
    $cid = (int)$this->db->insert_id;

    $insm = $this->db->prepare("INSERT INTO conversation_members(conversation_id,user_id,role) VALUES(?,?, 'member')");
    foreach ([$meUserId,$peerUserId] as $uid) {
      $insm->bind_param('ii', $cid, $uid);
      $insm->execute();
    }
    $this->db->commit();
    return $this->db->query("SELECT * FROM conversations WHERE id=$cid")->fetch_assoc();
  }

  public function createGroup(int $ownerUserId, string $businessAccount, string $name, ?array $theme, array $memberUserIds): array {
    // verify all members are in same tenant
    if (empty($memberUserIds)) {
      http_response_code(400);
      echo json_encode(['success'=>false,'error'=>'Members required']);
      exit;
    }
    $memberUserIds = array_values(array_unique(array_map('intval', $memberUserIds)));
    $in = implode(',', $memberUserIds);
    $q  = $this->db->query("SELECT COUNT(*) FROM users WHERE id IN ($in) AND account='".$this->db->real_escape_string($businessAccount)."'");
    $countOk = (int)$q->fetch_row()[0];
    if ($countOk !== count($memberUserIds)) {
      http_response_code(400);
      echo json_encode(['success'=>false,'error'=>'All members must be in the same business']);
      exit;
    }

    if (!in_array($ownerUserId, $memberUserIds, true)) $memberUserIds[] = $ownerUserId;

    $this->db->begin_transaction();
    $stmt = $this->db->prepare("INSERT INTO conversations(type,business_account,owner_user_id,name,theme) VALUES('GROUP',?,?,?,?)");
    $themeJson = $theme ? json_encode($theme, JSON_UNESCAPED_SLASHES) : null;
    $stmt->bind_param('siss', $businessAccount, $ownerUserId, $name, $themeJson);
    $stmt->execute();
    $cid = (int)$this->db->insert_id;

    $ins = $this->db->prepare("INSERT INTO conversation_members(conversation_id,user_id,role) VALUES(?,?,?)");
    foreach ($memberUserIds as $uid) {
      $role = ($uid === $ownerUserId) ? 'owner' : 'member';
      $ins->bind_param('iis', $cid, $uid, $role);
      $ins->execute();
    }
    $this->db->commit();
    return $this->db->query("SELECT * FROM conversations WHERE id=$cid")->fetch_assoc();
  }

  public function updateMeta(int $conversationId, int $actorUserId, string $businessAccount, ?string $name, ?array $theme): array {
    $this->ensureTenantConv($conversationId, $businessAccount);
    $role = $this->roleOf($conversationId, $actorUserId);
    if (!in_array($role, ['owner','admin'], true)) {
      http_response_code(403); echo json_encode(['success'=>false,'error'=>'Forbidden']); exit;
    }
    $sets = [];
    if ($name !== null)  $sets[] = "name='".$this->db->real_escape_string($name)."'";
    if ($theme !== null) $sets[] = "theme='".$this->db->real_escape_string(json_encode($theme))."'";
    if ($sets) $this->db->query("UPDATE conversations SET ".implode(',', $sets).", updated_at=NOW() WHERE id=$conversationId");
    return $this->db->query("SELECT * FROM conversations WHERE id=$conversationId")->fetch_assoc();
  }

  public function modifyMembers(int $conversationId, int $actorUserId, string $businessAccount, array $add, array $remove): array {
    $this->ensureTenantConv($conversationId, $businessAccount);
    $role = $this->roleOf($conversationId, $actorUserId);
    if (!in_array($role, ['owner','admin'], true)) {
      http_response_code(403); echo json_encode(['success'=>false,'error'=>'Forbidden']); exit;
    }
    $add    = array_values(array_unique(array_map('intval', (array)$add)));
    $remove = array_values(array_unique(array_map('intval', (array)$remove)));

    // Ensure all add/remove users belong to the same tenant
    if ($add) {
      $in = implode(',', $add);
      $q  = $this->db->query("SELECT COUNT(*) FROM users WHERE id IN ($in) AND account='".$this->db->real_escape_string($businessAccount)."'");
      if ((int)$q->fetch_row()[0] !== count($add)) {
        http_response_code(400); echo json_encode(['success'=>false,'error'=>'Cross-tenant add blocked']); exit;
      }
    }
    if ($remove) {
      $in = implode(',', $remove);
      $q  = $this->db->query("SELECT COUNT(*) FROM users WHERE id IN ($in) AND account='".$this->db->real_escape_string($businessAccount)."'");
      if ((int)$q->fetch_row()[0] !== count($remove)) {
        http_response_code(400); echo json_encode(['success'=>false,'error'=>'Cross-tenant remove blocked']); exit;
      }
    }

    $this->db->begin_transaction();
    foreach ($add as $uid) {
      $this->db->query("INSERT IGNORE INTO conversation_members(conversation_id,user_id,role) VALUES($conversationId,$uid,'member')");
    }
    foreach ($remove as $uid) {
      // cannot remove owner
      $this->db->query("DELETE FROM conversation_members WHERE conversation_id=$conversationId AND user_id=$uid AND role<>'owner'");
    }
    $this->db->query("UPDATE conversations SET updated_at=NOW() WHERE id=$conversationId");
    $this->db->commit();

    return $this->db->query("SELECT * FROM conversations WHERE id=$conversationId")->fetch_assoc();
  }

  public function members(int $conversationId, int $userId, string $businessAccount): array {
    $this->ensureTenantConv($conversationId, $businessAccount);
    $this->ensureMember($conversationId, $userId);
    $sql = "SELECT cm.user_id, cm.role, u.username,
            TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.middle_name,''), u.last_name)) AS full_name
            FROM conversation_members cm
            JOIN users u ON u.id=cm.user_id
            WHERE cm.conversation_id=$conversationId
            ORDER BY full_name";
    $res = $this->db->query($sql);
    return $res->fetch_all(MYSQLI_ASSOC);
  }
}
