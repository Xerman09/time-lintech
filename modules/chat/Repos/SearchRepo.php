<?php
class SearchRepo {
  private mysqli $db;
  public function __construct() { $this->db = getDatabaseConnection(); }

  public function searchUsers(string $businessAccount, string $q, int $limit, int $offset): array {
    $like = '%'.$this->db->real_escape_string($q).'%';
    $sql = "SELECT u.id AS user_id, u.username,
                   TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.middle_name,''), u.last_name)) AS full_name
            FROM users u
            WHERE u.account='".$this->db->real_escape_string($businessAccount)."'
              AND (u.username LIKE '$like'
                OR TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.middle_name,''), u.last_name)) LIKE '$like')
            ORDER BY full_name
            LIMIT $limit OFFSET $offset";
    $res = $this->db->query($sql);
    return $res->fetch_all(MYSQLI_ASSOC);
  }

  public function searchConversations(int $userId, string $businessAccount, string $q, int $limit, int $offset): array {
    $like = '%'.$this->db->real_escape_string($q).'%';
    $sql = "SELECT DISTINCT c.*
            FROM conversations c
            JOIN conversation_members m ON m.conversation_id=c.id AND m.user_id=$userId
            LEFT JOIN conversation_members m2 ON m2.conversation_id=c.id
            LEFT JOIN users u ON u.id=m2.user_id
            WHERE c.business_account='".$this->db->real_escape_string($businessAccount)."'
              AND (
                c.name LIKE '$like'
                OR u.username LIKE '$like'
                OR TRIM(CONCAT_WS(' ', u.first_name, NULLIF(u.middle_name,''), u.last_name)) LIKE '$like'
              )
            ORDER BY c.updated_at DESC
            LIMIT $limit OFFSET $offset";
    $res = $this->db->query($sql);
    return $res->fetch_all(MYSQLI_ASSOC);
  }
}
