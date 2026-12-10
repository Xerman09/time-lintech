<?php

declare(strict_types=1);

/**
 * Biometric Face Embedding Cryptography & Vector Math Helper for WorkSync.
 *
 * Security design:
 *  - Zero raw images: only 128-D L2-normalized float32 embeddings are ever processed or stored.
 *  - Authenticated encryption at rest using OpenSSL AES-256-GCM with 96-bit random IV
 *    and per-user Additional Authenticated Data (AAD) so ciphertexts cannot be swapped across rows.
 *  - Supports dedicated FACE_ENCRYPTION_KEY in .env (64-char hex or base64 or passphrase),
 *    with safe HKDF-SHA256 fallback derived from JWT_SECRET if omitted.
 */

const FACE_EMBEDDING_DIM_DEFAULT = 128;
const FACE_KEY_VERSION_CURRENT   = 'v1';

/**
 * Derive a 32-byte raw AES-256 key for biometric embeddings.
 */
function face_get_encryption_key(): string
{
    if (function_exists('load_system_env')) {
        load_system_env();
    }

    $rawKey = trim((string)($_ENV['FACE_ENCRYPTION_KEY'] ?? getenv('FACE_ENCRYPTION_KEY') ?: ''));
    if ($rawKey !== '') {
        // 64 hex chars => exact 32-byte key
        if (preg_match('/^[a-fA-F0-9]{64}$/', $rawKey)) {
            return (string)hex2bin($rawKey);
        }
        // base64:... prefix
        if (str_starts_with($rawKey, 'base64:')) {
            $dec = base64_decode(substr($rawKey, 7), true);
            if ($dec !== false && strlen($dec) === 32) {
                return $dec;
            }
        }
        // Any other non-empty secret string => HKDF-SHA256 to 32 bytes
        return hash_hkdf('sha256', $rawKey, 32, 'worksync-face-embedding-aes256gcm-v1');
    }

    // Safe fallback: domain-separated HKDF key from JWT_SECRET
    $jwtSecret = trim((string)($_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET') ?: ''));
    if ($jwtSecret === '') {
        throw new Exception('Biometric encryption key is not configured (set FACE_ENCRYPTION_KEY or JWT_SECRET in .env).');
    }

    return hash_hkdf('sha256', $jwtSecret, 32, 'worksync-face-embedding-aes256gcm-v1');
}

/**
 * Return configured 1:N deduplication cosine similarity threshold (default 0.82).
 * Note: For face-api.js ResNet-34 128-D descriptors, Euclidean distance < 0.60 corresponds
 * to cosine similarity > 0.82 on unit-normalized vectors (d^2 = 2 - 2*cos).
 */
function face_get_dedup_threshold(): float
{
    if (function_exists('load_system_env')) {
        load_system_env();
    }
    $raw = trim((string)($_ENV['FACE_DEDUP_THRESHOLD'] ?? getenv('FACE_DEDUP_THRESHOLD') ?: ''));
    if ($raw !== '' && is_numeric($raw)) {
        $v = (float)$raw;
        if ($v >= 0.50 && $v <= 0.99) {
            return $v;
        }
    }
    return 0.80;
}

/**
 * Compute a keyed cryptographic HMAC-SHA256 fingerprint of a unit-normalized embedding
 * for DB-level UNIQUE index enforcement without leaking the vector itself.
 *
 * @param array<int, float> $unitVec
 */
function face_embedding_fingerprint(array $unitVec): string
{
    $key = face_get_encryption_key();
    return hash_hmac('sha256', pack('g*', ...$unitVec), $key);
}

/**
 * Build Additional Authenticated Data binding ciphertext to branch + user + key version.
 */
function face_build_aad(int $branchId, string $userId, string $keyVersion = FACE_KEY_VERSION_CURRENT): string
{
    return "worksync|face|branch:{$branchId}|user:{$userId}|kv:{$keyVersion}";
}

/**
 * Validate raw embedding array and L2-normalize to unit length.
 *
 * @param array $rawVec
 * @param int   $expectedDim
 * @return array<int, float>
 */
function face_validate_and_normalize_embedding(array $rawVec, int $expectedDim = FACE_EMBEDDING_DIM_DEFAULT): array
{
    if (count($rawVec) !== $expectedDim) {
        throw new Exception("Invalid face embedding dimension. Expected {$expectedDim} values.");
    }

    $floats = [];
    $sumSq  = 0.0;
    foreach ($rawVec as $val) {
        if (!is_int($val) && !is_float($val) && !(is_string($val) && is_numeric($val))) {
            throw new Exception('Face embedding contains non-numeric values.');
        }
        $f = (float)$val;
        if (!is_finite($f) || abs($f) > 100.0) {
            throw new Exception('Face embedding contains out-of-range values.');
        }
        $floats[] = $f;
        $sumSq += ($f * $f);
    }

    $norm = sqrt($sumSq);
    if ($norm < 1e-6) {
        throw new Exception('Invalid zero-magnitude face embedding.');
    }

    $unit = [];
    foreach ($floats as $f) {
        $unit[] = $f / $norm;
    }

    return $unit;
}

/**
 * Encrypt a unit-normalized embedding using AES-256-GCM.
 *
 * @param array<int, float> $unitVec
 * @return array{cipher:string, iv:string, tag:string, key_version:string}
 */
function face_encrypt_embedding(array $unitVec, int $branchId, string $userId, string $keyVersion = FACE_KEY_VERSION_CURRENT): array
{
    if (!extension_loaded('openssl')) {
        throw new Exception('PHP OpenSSL extension is required for biometric encryption.');
    }

    $key = face_get_encryption_key();
    $aad = face_build_aad($branchId, $userId, $keyVersion);
    $iv  = random_bytes(12); // Recommended 96-bit IV for GCM

    // Pack IEEE 754 little-endian 32-bit floats (512 bytes for 128-D)
    $plaintext = pack('g*', ...$unitVec);
    $tag = '';
    $ciphertext = openssl_encrypt(
        $plaintext,
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        $aad,
        16
    );

    if ($ciphertext === false || strlen($tag) !== 16) {
        throw new Exception('Failed to encrypt face embedding.');
    }

    return [
        'cipher'      => base64_encode($ciphertext),
        'iv'          => base64_encode($iv),
        'tag'         => base64_encode($tag),
        'key_version' => $keyVersion,
    ];
}

/**
 * Decrypt an AES-256-GCM encrypted embedding back to float array.
 *
 * @return array<int, float>
 */
function face_decrypt_embedding(
    string $cipherB64,
    string $ivB64,
    string $tagB64,
    int $branchId,
    string $userId,
    string $keyVersion = FACE_KEY_VERSION_CURRENT,
    int $expectedDim = FACE_EMBEDDING_DIM_DEFAULT
): array {
    $key        = face_get_encryption_key();
    $aad        = face_build_aad($branchId, $userId, $keyVersion);
    $ciphertext = base64_decode($cipherB64, true);
    $iv         = base64_decode($ivB64, true);
    $tag        = base64_decode($tagB64, true);

    if ($ciphertext === false || $iv === false || $tag === false) {
        throw new Exception('Corrupted biometric ciphertext encoding.');
    }

    $plaintext = openssl_decrypt(
        $ciphertext,
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        $aad
    );

    if ($plaintext === false) {
        throw new Exception('Biometric decryption authentication failed (key mismatch or tampered data).');
    }

    $unpacked = unpack('g*', $plaintext);
    if (!is_array($unpacked) || count($unpacked) !== $expectedDim) {
        throw new Exception('Decrypted biometric vector has unexpected size.');
    }

    return array_values($unpacked);
}

/**
 * Compute cosine similarity between two unit-normalized float vectors (range -1..1).
 *
 * @param array<int, float> $a
 * @param array<int, float> $b
 */
function face_cosine_similarity(array $a, array $b): float
{
    $n = min(count($a), count($b));
    if ($n === 0) return 0.0;

    $dot = 0.0;
    $normA = 0.0;
    $normB = 0.0;
    for ($i = 0; $i < $n; $i++) {
        $dot   += $a[$i] * $b[$i];
        $normA += $a[$i] * $a[$i];
        $normB += $b[$i] * $b[$i];
    }

    $denom = sqrt($normA) * sqrt($normB);
    if ($denom < 1e-12) return 0.0;

    return max(-1.0, min(1.0, $dot / $denom));
}
