<?php
require_once __DIR__.'/../Repos/PrefsRepo.php';

class PrefsController {
  public function __construct(private int $userId, private string $businessAccount) {}

  public function get(): void {
    $repo = new PrefsRepo();
    echo json_encode(['success'=>true,'prefs'=>$repo->get($this->userId)]);
  }

  public function patch(): void {
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $repo = new PrefsRepo();
    $prefs = $repo->patch($this->userId, $b['theme'] ?? null, $b['notifications'] ?? null);
    echo json_encode(['success'=>true,'prefs'=>$prefs]);
  }
}
