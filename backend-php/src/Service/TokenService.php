<?php
declare(strict_types=1);

namespace App\Service;

use PDO;

/** Opaque bearer tokens. Only the SHA-256 hash is stored, so a DB leak does not leak sessions. */
final class TokenService
{
    public function __construct(private readonly PDO $pdo, private readonly int $ttlHours = 24)
    {
    }

    public function issue(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $this->pdo->prepare('INSERT INTO tokens (token_hash, user_id, expires_at) VALUES (?,?,?)')
            ->execute([hash('sha256', $token), $userId, time() + $this->ttlHours * 3600]);
        return $token;
    }

    /** @return int|null the user id for a valid, unexpired token */
    public function userIdFor(string $token): ?int
    {
        $stmt = $this->pdo->prepare('SELECT user_id FROM tokens WHERE token_hash = ? AND expires_at > ?');
        $stmt->execute([hash('sha256', $token), time()]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function revoke(string $token): void
    {
        $this->pdo->prepare('DELETE FROM tokens WHERE token_hash = ?')->execute([hash('sha256', $token)]);
    }
}
