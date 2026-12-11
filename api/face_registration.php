<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
session_start();

require_once __DIR__ . '/../modules/db_connect.php';
require_once __DIR__ . '/../modules/function.php';
require_once __DIR__ . '/../modules/face_crypto.php';

function fr_json_out(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function fr_read_input(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $dec = json_decode($raw, true);
        if (is_array($dec)) {
            return array_merge($_POST, $dec);
        }
    }
    return $_POST;
}

function fr_ensure_tables(mysqli $conn): void
{
    try {
        @$conn->query("
            CREATE TABLE IF NOT EXISTS `user_face_biometrics` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `branch_id` INT NOT NULL,
                `user_id` VARCHAR(20) NOT NULL,
                `model_name` VARCHAR(64) NOT NULL DEFAULT 'face-api-resnet34-128d',
                `embedding_dim` SMALLINT NOT NULL DEFAULT 128,
                `embedding_cipher` MEDIUMTEXT NOT NULL,
                `embedding_iv` VARCHAR(32) NOT NULL,
                `embedding_tag` VARCHAR(32) NOT NULL,
                `embedding_sha256` CHAR(64) NULL DEFAULT NULL,
                `key_version` VARCHAR(20) NOT NULL DEFAULT 'v1',
                `liveness_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `quality_score` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
                `challenges_passed` VARCHAR(255) NOT NULL DEFAULT '',
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `registered_by` VARCHAR(50) NULL,
                `registered_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `uq_face_branch_user` (`branch_id`, `user_id`),
                UNIQUE KEY `uq_face_embedding_sha256` (`embedding_sha256`),
                KEY `idx_face_branch_active` (`branch_id`, `is_active`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        $chkSha = $conn->query("SHOW COLUMNS FROM `user_face_biometrics` LIKE 'embedding_sha256'");
        if ($chkSha && $chkSha->num_rows === 0) {
            @$conn->query("ALTER TABLE `user_face_biometrics` ADD COLUMN `embedding_sha256` CHAR(64) NULL DEFAULT NULL AFTER `embedding_tag`");
        }
        $chkIdx = $conn->query("SHOW INDEX FROM `user_face_biometrics` WHERE Key_name = 'uq_face_embedding_sha256'");
        if ($chkIdx && $chkIdx->num_rows === 0) {
            @$conn->query("ALTER TABLE `user_face_biometrics` ADD UNIQUE KEY `uq_face_embedding_sha256` (`embedding_sha256`)");
        }
        @$conn->query("
            CREATE TABLE IF NOT EXISTS `face_registration_challenges` (
                `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
                `nonce` VARCHAR(64) NOT NULL,
                `branch_id` INT NOT NULL,
                `target_user_id` VARCHAR(20) NOT NULL,
                `actor_id` VARCHAR(50) NOT NULL,
                `challenges_json` VARCHAR(255) NOT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'issued',
                `ip_address` VARCHAR(45) NULL,
                `expires_at` DATETIME NOT NULL,
                `used_at` DATETIME NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uq_face_nonce` (`nonce`),
                KEY `idx_face_actor_time` (`actor_id`, `created_at`),
                KEY `idx_face_target_time` (`branch_id`, `target_user_id`, `created_at`)
            ) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
    } catch (\Throwable $ignored) {
    }
}

function fr_is_virtual_camera_label(string $label): bool
{
    $l = strtolower(trim($label));
    if ($l === '') return false;
    $blocked = [
        'obs virtual',
        'obs-camera',
        'obs studio',
        'manycam',
        'snap camera',
        'splitcam',
        'youcam',
        'camtwist',
        'droidcam',
        'iriun',
        'epoccam',
        'virtual camera',
        'virtual webcam',
        'fake video',
        'screen capture',
        'xsplit vcam',
        'ndi video',
    ];
    foreach ($blocked as $needle) {
        if (str_contains($l, $needle)) {
            return true;
        }
    }
    return false;
}

try {
    $branchId = (int)($_SESSION['acc_no'] ?? $_SESSION['account'] ?? 0);
    $actorId  = (string)($_SESSION['user_id_crm'] ?? ($_SESSION['id'] ?? ''));
    $role     = strtolower(trim((string)($_SESSION['role'] ?? 'employee')));

    if ($branchId <= 0 || $actorId === '') {
        fr_json_out(['success' => false, 'data' => null, 'error' => 'Not authenticated. Please sign in again.'], 401);
    }
    if (!in_array($role, ['admin', 'superadmin'], true)) {
        fr_json_out(['success' => false, 'data' => null, 'error' => 'Forbidden. Admin or Superadmin access required.'], 403);
    }

    // Strict No-Raw-Image Policy: reject file uploads unconditionally
    if (!empty($_FILES)) {
        fr_json_out(['success' => false, 'data' => null, 'error' => 'Raw image/video uploads are prohibited. Submit encrypted-ready embeddings only.'], 400);
    }

    $conn = getDatabaseConnection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');
    @$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_general_ci");
    fr_ensure_tables($conn);

    $input  = fr_read_input();
    $action = trim((string)($_GET['action'] ?? $input['action'] ?? 'status'));
    $clientIp = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

    // Helper: verify target user belongs to current branch
    $verifyTargetUser = static function (string $targetUserId) use ($conn, $branchId): array {
        if ($targetUserId === '' || $targetUserId === '0') {
            throw new Exception('Please save the user account first before registering Face ID.');
        }
        $stmt = $conn->prepare("SELECT user_id, username, first_name, last_name FROM users WHERE user_id = ? AND acc_no = ? LIMIT 1");
        $stmt->bind_param('si', $targetUserId, $branchId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            throw new Exception('Target employee not found in this branch.');
        }
        return $row;
    };

    switch ($action) {
        // ---------- Check face registration status (metadata only; never returns embeddings) ----------
        case 'status': {
            $targetUserId = trim((string)($_GET['user_id'] ?? $input['user_id'] ?? ''));
            if ($targetUserId === '' || $targetUserId === '0') {
                fr_json_out([
                    'success' => true,
                    'data'    => ['registered' => false, 'record' => null],
                    'error'   => null,
                ]);
            }
            $verifyTargetUser($targetUserId);

            $stmt = $conn->prepare("
                SELECT model_name, embedding_dim, key_version, liveness_score, quality_score,
                       challenges_passed, is_active, registered_by, registered_at, updated_at
                FROM user_face_biometrics
                WHERE branch_id = ? AND user_id = ? AND is_active = 1
                LIMIT 1
            ");
            $stmt->bind_param('is', $branchId, $targetUserId);
            $stmt->execute();
            $rec = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            fr_json_out([
                'success' => true,
                'data'    => [
                    'registered' => (bool)$rec,
                    'record'     => $rec ? [
                        'model_name'        => (string)$rec['model_name'],
                        'embedding_dim'     => (int)$rec['embedding_dim'],
                        'key_version'       => (string)$rec['key_version'],
                        'liveness_score'    => round((float)$rec['liveness_score'], 4),
                        'quality_score'     => round((float)$rec['quality_score'], 4),
                        'challenges_passed' => (string)$rec['challenges_passed'],
                        'registered_at'     => (string)$rec['registered_at'],
                        'updated_at'        => (string)$rec['updated_at'],
                    ] : null,
                ],
                'error'   => null,
            ]);
        }

        // ---------- Issue single-use anti-replay nonce + randomized liveness challenges ----------
        case 'challenge': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }
            $targetUserId = trim((string)($input['user_id'] ?? ''));
            $verifyTargetUser($targetUserId);

            // Reject if employee already has a registered unique Face ID
            $ownChk = $conn->prepare("SELECT id FROM user_face_biometrics WHERE branch_id = ? AND user_id = ? AND is_active = 1 LIMIT 1");
            $ownChk->bind_param('is', $branchId, $targetUserId);
            $ownChk->execute();
            $ownRow = $ownChk->get_result()->fetch_assoc();
            $ownChk->close();
            if ($ownRow) {
                throw new Exception('This employee already has a unique registered Face ID. Remove the existing Face ID first before registering again.');
            }

            // Rate limit: max 15 challenge sessions per actor per 10 minutes
            $rl = $conn->prepare("
                SELECT COUNT(*) AS cnt
                FROM face_registration_challenges
                WHERE actor_id = ? AND created_at >= (NOW() - INTERVAL 10 MINUTE)
            ");
            $rl->bind_param('s', $actorId);
            $rl->execute();
            $recentCount = (int)($rl->get_result()->fetch_assoc()['cnt'] ?? 0);
            $rl->close();
            if ($recentCount >= 15) {
                fr_json_out([
                    'success' => false,
                    'data'    => null,
                    'error'   => 'Too many face registration attempts. Please wait a few minutes and try again.',
                ], 429);
            }

            // Expire any previous open nonces for this target user by this actor
            $expOld = $conn->prepare("
                UPDATE face_registration_challenges
                SET status = 'expired'
                WHERE branch_id = ? AND target_user_id = ? AND actor_id = ? AND status = 'issued'
            ");
            $expOld->bind_param('iss', $branchId, $targetUserId, $actorId);
            $expOld->execute();
            $expOld->close();

            // Build 3 randomized active liveness challenges (always include blink_twice + 2 distinct others)
            $pool = ['turn_left', 'turn_right', 'smile'];
            shuffle($pool);
            $selected = ['blink_twice', $pool[0], $pool[1]];
            shuffle($selected);

            $challengeDefs = [
                'blink_twice' => ['code' => 'blink_twice', 'label' => 'Blink twice naturally', 'icon' => 'fa-eye'],
                'turn_left'   => ['code' => 'turn_left',   'label' => 'Turn head slightly left', 'icon' => 'fa-arrow-left'],
                'turn_right'  => ['code' => 'turn_right',  'label' => 'Turn head slightly right', 'icon' => 'fa-arrow-right'],
                'smile'       => ['code' => 'smile',       'label' => 'Smile naturally', 'icon' => 'fa-face-smile'],
            ];

            $nonce = bin2hex(random_bytes(32)); // 64 hex chars
            $ttlSec = 120;
            $challengesJson = json_encode($selected);

            $ins = $conn->prepare("
                INSERT INTO face_registration_challenges
                    (nonce, branch_id, target_user_id, actor_id, challenges_json, status, ip_address, expires_at, created_at)
                VALUES
                    (?, ?, ?, ?, ?, 'issued', ?, DATE_ADD(NOW(), INTERVAL ? SECOND), NOW())
            ");
            $ins->bind_param('sissssi', $nonce, $branchId, $targetUserId, $actorId, $challengesJson, $clientIp, $ttlSec);
            $ins->execute();
            $ins->close();

            $challengeList = array_map(static fn($c) => $challengeDefs[$c], $selected);

            fr_json_out([
                'success' => true,
                'data'    => [
                    'nonce'      => $nonce,
                    'ttl_sec'    => $ttlSec,
                    'challenges' => $challengeList,
                ],
                'error'   => null,
            ]);
        }

        // ---------- Verify liveness, deduplicate 1:N, encrypt AES-256-GCM, and store embedding ----------
        case 'register': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }

            // Strictly forbid any raw image fields in JSON payload
            foreach (['image', 'raw_image', 'frame', 'frames', 'photo', 'snapshot', 'video'] as $forbiddenKey) {
                if (array_key_exists($forbiddenKey, $input) && !empty($input[$forbiddenKey])) {
                    throw new Exception('Privacy violation: raw face images or video frames must never be sent to the server.');
                }
            }

            $targetUserId = trim((string)($input['user_id'] ?? ''));
            $nonce        = trim((string)($input['nonce'] ?? ''));
            $embeddingRaw = $input['embedding'] ?? null;
            $liveness     = is_array($input['liveness'] ?? null) ? $input['liveness'] : [];
            $streamMeta   = is_array($input['stream_meta'] ?? null) ? $input['stream_meta'] : [];

            $verifyTargetUser($targetUserId);

            if (!preg_match('/^[a-f0-9]{64}$/', $nonce)) {
                throw new Exception('Invalid or missing registration session token.');
            }

            // 1. Validate & atomically consume one-time nonce (replay protection)
            $cStmt = $conn->prepare("
                SELECT id, challenges_json, status, (expires_at < NOW()) AS is_expired
                FROM face_registration_challenges
                WHERE nonce = ? AND branch_id = ? AND target_user_id = ? AND actor_id = ?
                LIMIT 1
            ");
            $cStmt->bind_param('siss', $nonce, $branchId, $targetUserId, $actorId);
            $cStmt->execute();
            $cRow = $cStmt->get_result()->fetch_assoc();
            $cStmt->close();

            if (!$cRow) {
                throw new Exception('Registration session not found. Please restart face capture.');
            }
            if ((string)$cRow['status'] !== 'issued') {
                throw new Exception('This capture session token was already used or invalidated (replay blocked).');
            }
            if ((int)$cRow['is_expired'] === 1) {
                $exp = $conn->prepare("UPDATE face_registration_challenges SET status = 'expired' WHERE id = ?");
                $exp->bind_param('i', $cRow['id']);
                $exp->execute();
                $exp->close();
                throw new Exception('Capture session expired (120s limit). Please start a new scan.');
            }

            // Atomically lock/consume nonce before running checks
            $consume = $conn->prepare("
                UPDATE face_registration_challenges
                SET status = 'used', used_at = NOW()
                WHERE id = ? AND status = 'issued'
                LIMIT 1
            ");
            $consume->bind_param('i', $cRow['id']);
            $consume->execute();
            $consumedRows = $consume->affected_rows;
            $consume->close();

            if ($consumedRows !== 1) {
                throw new Exception('Concurrent replay detected. Please start a fresh scan.');
            }

            $markRejected = static function () use ($conn, $cRow): void {
                try {
                    $rej = $conn->prepare("UPDATE face_registration_challenges SET status = 'rejected' WHERE id = ?");
                    $rej->bind_param('i', $cRow['id']);
                    $rej->execute();
                    $rej->close();
                } catch (\Throwable $ignored) {}
            };

            // 2. Verify active challenges match server-issued sequence
            $expectedChallenges = json_decode((string)$cRow['challenges_json'], true);
            $completedRaw = is_array($liveness['completed_challenges'] ?? null) ? $liveness['completed_challenges'] : [];
            $completedCodes = [];
            $prevTs = 0.0;
            foreach ($completedRaw as $item) {
                if (!is_array($item) || empty($item['code'])) continue;
                $code = (string)$item['code'];
                $tsMs = (float)($item['completed_at_ms'] ?? 0);
                if ($tsMs <= 0 || ($prevTs > 0 && $tsMs < $prevTs)) {
                    $markRejected();
                    throw new Exception('Invalid liveness challenge timestamps detected.');
                }
                $prevTs = $tsMs;
                $completedCodes[] = $code;
            }

            if (!is_array($expectedChallenges) || $completedCodes !== $expectedChallenges) {
                $markRejected();
                throw new Exception('Active liveness verification incomplete. All randomized challenges must be passed in order.');
            }

            // 3. Injection & liveness telemetry validation
            $durationMs       = (float)($liveness['duration_ms'] ?? 0);
            $frameCount       = (int)($liveness['frame_count'] ?? 0);
            $passiveScore     = (float)($liveness['passive_score'] ?? 0);
            $qualityScore     = (float)($liveness['quality_score'] ?? 0);
            $selfConsistency  = (float)($liveness['embedding_consistency'] ?? 0);
            $uniqueFrameRatio = (float)($liveness['unique_frame_ratio'] ?? 0);

            $camLabel = (string)($streamMeta['label'] ?? '');
            $camWidth = (int)($streamMeta['width'] ?? 0);
            $camHeight = (int)($streamMeta['height'] ?? 0);
            $camFps   = (float)($streamMeta['frame_rate'] ?? 0);

            if (fr_is_virtual_camera_label($camLabel)) {
                $markRejected();
                throw new Exception('Virtual camera detected ("' . $camLabel . '"). Please use a real physical webcam.');
            }
            if ($camWidth < 320 || $camHeight < 240) {
                $markRejected();
                throw new Exception('Camera resolution is too low (minimum 320x240 required).');
            }
            if ($camFps > 0 && $camFps < 8) {
                $markRejected();
                throw new Exception('Camera frame rate is too low for live anti-spoofing validation.');
            }
            if ($durationMs < 1200 || $durationMs > 125000) {
                $markRejected();
                throw new Exception('Abnormal capture duration detected. Please perform the liveness steps naturally.');
            }
            if ($frameCount < 12) {
                $markRejected();
                throw new Exception('Insufficient live video frames captured for anti-spoofing verification.');
            }
            if ($uniqueFrameRatio < 0.70) {
                $markRejected();
                throw new Exception('Static or looped video stream detected (injection attack protection).');
            }
            if ($passiveScore < 0.55) {
                $markRejected();
                throw new Exception('Passive anti-spoofing check failed (possible photo, screen glare, or flat surface). Try better even lighting.');
            }
            if ($qualityScore < 0.55) {
                $markRejected();
                throw new Exception('Face image quality check failed. Ensure even lighting and remove glasses/obstructions.');
            }
            if ($selfConsistency < 0.85) {
                $markRejected();
                throw new Exception('Face consistency mismatch across capture frames. Keep only one person centered in view.');
            }

            // 4. Validate & L2-normalize 128-D face embedding
            if (!is_array($embeddingRaw)) {
                $markRejected();
                throw new Exception('Face embedding vector is missing.');
            }
            $unitVec = face_validate_and_normalize_embedding($embeddingRaw, FACE_EMBEDDING_DIM_DEFAULT);
            $embSha256 = face_embedding_fingerprint($unitVec);
            $dedupThreshold = face_get_dedup_threshold();

            // 5. Strict Transactional Global Uniqueness Check (1 Face = 1 Account across ALL branches)
            $conn->begin_transaction();
            try {
                // 5a. Ensure this user does not already hold an active Face ID
                $selfStmt = $conn->prepare("
                    SELECT id FROM user_face_biometrics
                    WHERE branch_id = ? AND user_id = ? AND is_active = 1
                    LIMIT 1 FOR UPDATE
                ");
                $selfStmt->bind_param('is', $branchId, $targetUserId);
                $selfStmt->execute();
                $selfRow = $selfStmt->get_result()->fetch_assoc();
                $selfStmt->close();
                if ($selfRow) {
                    throw new Exception('This employee already has a registered Face ID and cannot be registered again.');
                }

                // 5b. Lock and scan ALL active face biometrics across every branch for 1:N deduplication
                $dedupStmt = $conn->prepare("
                    SELECT b.branch_id, b.user_id, b.embedding_cipher, b.embedding_iv, b.embedding_tag,
                           b.embedding_sha256, b.key_version, b.embedding_dim,
                           COALESCE(u.username COLLATE utf8mb4_general_ci, b.user_id COLLATE utf8mb4_general_ci) AS username
                    FROM user_face_biometrics b
                    LEFT JOIN users u ON u.user_id COLLATE utf8mb4_general_ci = b.user_id COLLATE utf8mb4_general_ci AND u.acc_no = b.branch_id
                    WHERE b.is_active = 1
                    FOR UPDATE
                ");
                $dedupStmt->execute();
                $existingFaces = $dedupStmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $dedupStmt->close();

                foreach ($existingFaces as $ef) {
                    if (!empty($ef['embedding_sha256']) && hash_equals((string)$ef['embedding_sha256'], $embSha256)) {
                        throw new Exception("Duplicate face detected: this exact face is already registered to @{$ef['username']} (Branch #{$ef['branch_id']}). Duplicate registration is blocked.");
                    }
                    try {
                        $otherVec = face_decrypt_embedding(
                            (string)$ef['embedding_cipher'],
                            (string)$ef['embedding_iv'],
                            (string)$ef['embedding_tag'],
                            (int)$ef['branch_id'],
                            (string)$ef['user_id'],
                            (string)($ef['key_version'] ?: FACE_KEY_VERSION_CURRENT),
                            (int)($ef['embedding_dim'] ?: FACE_EMBEDDING_DIM_DEFAULT)
                        );
                        $sim = face_cosine_similarity($unitVec, $otherVec);
                        if ($sim >= $dedupThreshold) {
                            $pct = number_format($sim * 100, 1);
                            throw new Exception("Duplicate face detected: this face matches existing account @{$ef['username']} in Branch #{$ef['branch_id']} ({$pct}% similarity). The same face cannot be registered twice.");
                        }
                    } catch (\Throwable $decErr) {
                        if (str_contains($decErr->getMessage(), 'Duplicate face detected')) {
                            throw $decErr;
                        }
                    }
                }

                // 6. Clean any leftover inactive row for this user, then insert unique AES-256-GCM vector
                $cleanInactive = $conn->prepare("DELETE FROM user_face_biometrics WHERE branch_id = ? AND user_id = ? AND is_active = 0");
                $cleanInactive->bind_param('is', $branchId, $targetUserId);
                $cleanInactive->execute();
                $cleanInactive->close();

                $enc = face_encrypt_embedding($unitVec, $branchId, $targetUserId, FACE_KEY_VERSION_CURRENT);
                $modelName = 'face-api-resnet34-128d';
                $dim = FACE_EMBEDDING_DIM_DEFAULT;
                $challengesPassedStr = implode(',', $completedCodes);
                $livenessClamped = max(0.0, min(1.0, round($passiveScore, 4)));
                $qualityClamped  = max(0.0, min(1.0, round($qualityScore, 4)));

                $insBio = $conn->prepare("
                    INSERT INTO user_face_biometrics
                        (branch_id, user_id, model_name, embedding_dim, embedding_cipher, embedding_iv, embedding_tag,
                         embedding_sha256, key_version, liveness_score, quality_score, challenges_passed, is_active, registered_by, registered_at, updated_at)
                    VALUES
                        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, NOW(), NOW())
                ");
                $insBio->bind_param(
                    'ississsssddss',
                    $branchId,
                    $targetUserId,
                    $modelName,
                    $dim,
                    $enc['cipher'],
                    $enc['iv'],
                    $enc['tag'],
                    $embSha256,
                    $enc['key_version'],
                    $livenessClamped,
                    $qualityClamped,
                    $challengesPassedStr,
                    $actorId
                );
                $insBio->execute();
                $insBio->close();

                $conn->commit();
            } catch (\Throwable $txErr) {
                $conn->rollback();
                $markRejected();
                throw $txErr;
            }

            fr_json_out([
                'success' => true,
                'data'    => [
                    'registered'        => true,
                    'user_id'           => $targetUserId,
                    'model_name'        => $modelName,
                    'embedding_dim'     => $dim,
                    'key_version'       => $enc['key_version'],
                    'liveness_score'    => $livenessClamped,
                    'quality_score'     => $qualityClamped,
                    'challenges_passed' => $challengesPassedStr,
                    'registered_at'     => date('Y-m-d H:i:s'),
                ],
                'error'   => null,
            ]);
        }

        // ---------- Revoke / delete stored biometric embedding ----------
        case 'revoke': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('POST method required.');
            }
            $targetUserId = trim((string)($input['user_id'] ?? ''));
            $verifyTargetUser($targetUserId);

            // Reject if employee already has a registered unique Face ID
            $ownChk = $conn->prepare("SELECT id FROM user_face_biometrics WHERE branch_id = ? AND user_id = ? AND is_active = 1 LIMIT 1");
            $ownChk->bind_param('is', $branchId, $targetUserId);
            $ownChk->execute();
            $ownRow = $ownChk->get_result()->fetch_assoc();
            $ownChk->close();
            if ($ownRow) {
                throw new Exception('This employee already has a unique registered Face ID. Remove the existing Face ID first before registering again.');
            }

            $del = $conn->prepare("DELETE FROM user_face_biometrics WHERE branch_id = ? AND user_id = ?");
            $del->bind_param('is', $branchId, $targetUserId);
            $del->execute();
            $deleted = $del->affected_rows;
            $del->close();

            fr_json_out([
                'success' => true,
                'data'    => ['revoked' => true, 'deleted_rows' => $deleted],
                'error'   => null,
            ]);
        }

        default:
            throw new Exception('Unknown action.');
    }
} catch (\Throwable $e) {
    fr_json_out([
        'success' => false,
        'data'    => null,
        'error'   => $e->getMessage(),
    ], 200);
}
