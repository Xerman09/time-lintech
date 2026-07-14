<?php
class MessagesRepo {
  private mysqli $db;
  public function __construct() { $this->db = getDatabaseConnection(); }

  private function ensureTenantAndMember(int $conversationId, int $userId, string $businessAccount): void {
    $stmt = $this->db->prepare("
      SELECT 1
      FROM conversations c
      JOIN conversation_members m ON m.conversation_id=c.id AND m.user_id=?
      WHERE c.id=? AND c.business_account=?
    ");
    $stmt->bind_param('iis', $userId, $conversationId, $businessAccount);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_row()) {
      http_response_code(403);
      echo json_encode(['success'=>false,'error'=>'Forbidden or not in tenant']);
      exit;
    }
  }

  public function list(int $conversationId, int $userId, string $businessAccount, ?string $before, ?string $after, int $limit): array {
    $this->ensureTenantAndMember($conversationId, $userId, $businessAccount);

    $where = "conversation_id=$conversationId";
    if ($before) $where .= " AND created_at < '".$this->db->real_escape_string($before)."'";
    if ($after)  $where .= " AND created_at > '".$this->db->real_escape_string($after)."'";

    $res = $this->db->query("
      SELECT * FROM messages
      WHERE $where
      ORDER BY created_at ASC
      LIMIT $limit
    ");
    $rows = [];
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    $next = count($rows)===$limit ? end($rows)['created_at'] : null;
    return ['items'=>$rows,'next_cursor'=>$next];
  }

  public function send(int $conversationId, int $senderUserId, string $businessAccount, array $payload): array {
    $this->ensureTenantAndMember($conversationId, $senderUserId, $businessAccount);

    $ciphertext = (string)$payload['ciphertext'];
    $nonce      = hex2bin(bin2hex((string)$payload['nonce'])); // trust binary; sanitize format upstream
    $alg        = (string)$payload['alg'];
    $signed_by  = hex2bin(bin2hex((string)$payload['signed_by']));

    $stmt = $this->db->prepare("
      INSERT INTO messages(conversation_id, sender_user_id, ciphertext, nonce, alg, signed_by, has_attachments)
      VALUES(?,?,?,?,?,?,?)
    ");
    $hasAtt = !empty($payload['attachments']) ? 1 : 0;
    $stmt->bind_param('iissssi', $conversationId, $senderUserId, $ciphertext, $nonce, $alg, $signed_by, $hasAtt);
    $stmt->execute();
    $msgId = (int)$this->db->insert_id;

    if (!empty($payload['attachments'])) {
      $ins = $this->db->prepare("
        INSERT INTO attachments(message_id,file_name,mime_type,size_bytes,storage_url)
        VALUES(?,?,?,?,?)
      ");
      foreach ($payload['attachments'] as $a) {
        $name = (string)($a['file_name'] ?? '');
        $mime = (string)($a['mime_type'] ?? '');
        $size = (int)($a['size_bytes'] ?? 0);
        $url  = (string)($a['storage_url'] ?? '');
        $ins->bind_param('issis', $msgId, $name, $mime, $size, $url);
        $ins->execute();
      }
    }

    // touch conversation updated_at for sorting
    $this->db->query("UPDATE conversations SET updated_at=NOW() WHERE id=$conversationId");

    return $this->db->query("SELECT * FROM messages WHERE id=$msgId")->fetch_assoc();
  }

  public function edit(int $messageId, int $actorUserId, string $businessAccount, ?string $newCipher, ?string $nonce): array {
    // Ensure message is in tenant and actor is sender
    $sql = "SELECT m.conversation_id, m.sender_user_id, c.business_account
            FROM messages m JOIN conversations c ON c.id=m.conversation_id
            WHERE m.id=$messageId";
    $row = $this->db->query($sql)->fetch_assoc();
    if (!$row || $row['business_account'] !== $businessAccount || (int)$row['sender_user_id'] !== $actorUserId) {
      http_response_code(403); echo json_encode(['success'=>false,'error'=>'Forbidden']); exit;
    }

    $sets = ["edited_at=NOW()"];
    if ($newCipher!==null) $sets[] = "ciphertext='".$this->db->real_escape_string($newCipher)."'";
    if ($nonce!==null)     $sets[] = "nonce=".$this->hexOrBin($nonce);
    $this->db->query("UPDATE messages SET ".implode(',', $sets)." WHERE id=$messageId");

    return $this->db->query("SELECT * FROM messages WHERE id=$messageId")->fetch_assoc();
  }

  public function softDelete(int $messageId, int $actorUserId, string $businessAccount): array {
    $sql = "SELECT m.conversation_id, m.sender_user_id, c.business_account
            FROM messages m JOIN conversations c ON c.id=m.conversation_id
            WHERE m.id=$messageId";
    $row = $this->db->query($sql)->fetch_assoc();
    if (!$row || $row['business_account'] !== $businessAccount) {
      http_response_code(404); echo json_encode(['success'=>false,'error'=>'Not found']); exit;
    }
    // Sender or conversation admin/owner can delete
    $convId = (int)$row['conversation_id'];
    $sender = (int)$row['sender_user_id'];

    $can = ($sender === $actorUserId);
    if (!$can) {
      $r = $this->db->query("SELECT role FROM conversation_members WHERE conversation_id=$convId AND user_id=$actorUserId")->fetch_row();
      $can = in_array($r[0] ?? null, ['owner','admin'], true);
    }
    if (!$can) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Forbidden']); exit; }

    $this->db->query("UPDATE messages SET deleted_at=NOW() WHERE id=$messageId");
    return $this->db->query("SELECT * FROM messages WHERE id=$messageId")->fetch_assoc();
  }

  private function hexOrBin(string $maybeHex): string {
    // Helper to store nonce if client re-sends hex; otherwise escape
    if (ctype_xdigit($maybeHex) && strlen($maybeHex)%2===0) {
      return "UNHEX('".$this->db->real_escape_string($maybeHex)."')";
    }
    return "CAST('".$this->db->real_escape_string($maybeHex)."' AS BINARY)";
  }
}
