<?php
class PrefsRepo {
  private mysqli $db;
  public function __construct() { $this->db = getDatabaseConnection(); }

  public function get(int $userId): array {
    $r = $this->db->query("SELECT user_id, theme, notifications, updated_at FROM user_prefs WHERE user_id=$userId")->fetch_assoc();
    return $r ?: ['user_id'=>$userId,'theme'=>null,'notifications'=>null,'updated_at'=>null];
  }

  public function patch(int $userId, ?array $theme, ?array $notifications): array {
    $themeJson = $theme ? json_encode($theme, JSON_UNESCAPED_SLASHES) : null;
    $notifJson = $notifications ? json_encode($notifications, JSON_UNESCAPED_SLASHES) : null;
    $stmt = $this->db->prepare("
      INSERT INTO user_prefs(user_id,theme,notifications)
      VALUES(?,?,?)
      ON DUPLICATE KEY UPDATE
        theme=VALUES(theme),
        notifications=VALUES(notifications),
        updated_at=NOW()
    ");
    $stmt->bind_param('iss', $userId, $themeJson, $notifJson);
    $stmt->execute();
    return $this->get($userId);
  }
}
