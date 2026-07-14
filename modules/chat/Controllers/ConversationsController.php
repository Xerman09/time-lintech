<?php
require_once __DIR__.'/../Repos/ConversationsRepo.php';

class ConversationsController {
  public function __construct(private int $userId, private string $businessAccount) {}

  public function list(): void {
    $q = trim($_GET['query'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
    $repo = new ConversationsRepo();
    $res = $repo->listForUser($this->userId, $this->businessAccount, $q, $page, $limit);
    echo json_encode(['success'=>true] + $res);
  }

  public function createOrGetDM(): void {
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $peerId = (int)($b['peer_user_id'] ?? 0);
    if ($peerId<=0 || $peerId===$this->userId) {
      http_response_code(400); echo json_encode(['success'=>false,'error'=>'Invalid peer']); return;
    }
    $repo = new ConversationsRepo();
    $conv = $repo->getOrCreateDM($this->userId, $this->businessAccount, $peerId);
    echo json_encode(['success'=>true,'conversation'=>$conv]);
  }

  public function createGroup(): void {
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $name   = trim((string)($b['name'] ?? ''));
    $theme  = $b['theme'] ?? null;
    $members= array_values(array_unique(array_map('intval', (array)($b['members'] ?? []))));
    if (!$name || empty($members)) {
      http_response_code(400); echo json_encode(['success'=>false,'error'=>'Name and members required']); return;
    }
    if (!in_array($this->userId, $members, true)) $members[] = $this->userId;
    $repo = new ConversationsRepo();
    $conv = $repo->createGroup($this->userId, $this->businessAccount, $name, $theme, $members);
    echo json_encode(['success'=>true,'conversation'=>$conv]);
  }

  public function update(int $id): void {
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $repo = new ConversationsRepo();
    $conv = $repo->updateMeta($id, $this->userId, $this->businessAccount, $b['name'] ?? null, $b['theme'] ?? null);
    echo json_encode(['success'=>true,'conversation'=>$conv]);
  }

  public function updateMembers(int $id): void {
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $repo = new ConversationsRepo();
    $conv = $repo->modifyMembers($id, $this->userId, $this->businessAccount, (array)($b['add'] ?? []), (array)($b['remove'] ?? []));
    echo json_encode(['success'=>true,'conversation'=>$conv]);
  }

  public function members(int $id): void {
    $repo = new ConversationsRepo();
    $list = $repo->members($id, $this->userId, $this->businessAccount);
    echo json_encode(['success'=>true,'members'=>$list]);
  }
}
