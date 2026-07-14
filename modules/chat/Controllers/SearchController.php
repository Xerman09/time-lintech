<?php
require_once __DIR__.'/../Repos/SearchRepo.php';

class SearchController {
  public function __construct(private int $userId, private string $businessAccount) {}

  public function search(): void {
    $q = trim($_GET['q'] ?? '');
    $limit = min(20, max(1, (int)($_GET['limit'] ?? 10)));
    $offset= max(0, (int)($_GET['offset'] ?? 0));
    $repo = new SearchRepo();
    $users = $q ? $repo->searchUsers($this->businessAccount, $q, $limit, $offset) : [];
    $convs = $q ? $repo->searchConversations($this->userId, $this->businessAccount, $q, $limit, $offset) : [];
    echo json_encode(['success'=>true,'users'=>$users,'conversations'=>$convs]);
  }
}
