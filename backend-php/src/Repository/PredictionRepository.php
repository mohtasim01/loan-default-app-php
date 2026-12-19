<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;

final class PredictionRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<string,mixed> $input
     * @param array<string,mixed> $result
     */
    public function save(int $userId, array $input, array $result): int
    {
        $this->pdo->prepare('INSERT INTO predictions
            (user_id, input_json, result_json, probability, label, risk_band, created_at) VALUES (?,?,?,?,?,?,?)')
            ->execute([
                $userId,
                json_encode($input, JSON_THROW_ON_ERROR),
                json_encode($result, JSON_THROW_ON_ERROR),
                (float) $result['default_probability'],
                (string) $result['label'],
                (string) $result['risk_band'],
                gmdate('c'),
            ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** @return list<array<string,mixed>> newest first (catalog listing) */
    public function listFor(int $userId, int $limit = 50): array
    {
        $stmt = $this->pdo->prepare('SELECT id, probability, label, risk_band, created_at, input_json
            FROM predictions WHERE user_id = ? ORDER BY id DESC LIMIT ' . max(1, min(200, $limit)));
        $stmt->execute([$userId]);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $input = json_decode((string) $r['input_json'], true);
            $rows[] = [
                'id' => (int) $r['id'],
                'default_probability' => (float) $r['probability'],
                'label' => $r['label'],
                'risk_band' => $r['risk_band'],
                'created_at' => $r['created_at'],
                'loan_amount' => is_array($input) ? ($input['loan_amount'] ?? null) : null,
                'Credit_Score' => is_array($input) ? ($input['Credit_Score'] ?? null) : null,
            ];
        }
        return $rows;
    }

    /** @return array<string,mixed>|null a record only if it belongs to the user */
    public function findFor(int $userId, int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM predictions WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $r = $stmt->fetch();
        if (!is_array($r)) {
            return null;
        }
        return [
            'id' => (int) $r['id'],
            'created_at' => $r['created_at'],
            'input' => json_decode((string) $r['input_json'], true),
            'result' => json_decode((string) $r['result_json'], true),
        ];
    }
}
