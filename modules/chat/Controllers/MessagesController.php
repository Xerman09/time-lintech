<?php
require_once __DIR__.'/../Repos/MessagesRepo.php';

class MessagesController {
  public function __construct(private int $userId, private string $businessAccount) {}

  public function list(int $convId): void {
    $before = $_GET['before'] ?? null;
    $after  = $_GET['after']  ?? null;
    $limit  = min(100, max(1, (int)($_GET['limit'] ?? 30)));
    $repo = new MessagesRepo();
    $res = $repo->list($convId, $this->userId, $this->businessAccount, $before, $after, $limit);
    echo json_encode(['success'=>true] + $res);
  }

  public function send(int $convId): void {
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    foreach (['ciphertext','nonce','alg','signed_by'] as $k) {
      if (!isset($b[$k])) { http_response_code(400); echo json_encode(['success'=>false,'error'=>"Missing $k"]); return; }
    }
    $repo = new MessagesRepo();
    $msg = $repo->send($convId, $this->userId, $this->businessAccount, $b);
    echo json_encode(['success'=>true,'message'=>$msg]);
  }

  public function edit(int $msgId): void {
    $b = json_decode(file_get_contents('php://input'), true) ?? [];
    $repo = new MessagesRepo();
    $msg = $repo->edit($msgId, $this->userId, $this->businessAccount, $b['new_ciphertext'] ?? null, $b['nonce'] ?? null);
    echo json_encode(['success'=>true,'message'=>$msg]);
  }

  public function softDelete(int $msgId): void {
    $repo = new MessagesRepo();
    $msg = $repo->softDelete($msgId, $this->userId, $this->businessAccount);
    echo json_encode(['success'=>true,'message'=>$msg]);
  }

  public function read(int $msgId): void {
    echo json_encode(['success'=>true,'read'=>['message_id'=>$msgId,'user_id'=>$this->userId]]);
  }
}
