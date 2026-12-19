<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;

final class UserRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array{id:int,email:string,name:string}|null null when the e-mail already exists */
    public function create(string $email, string $name, string $password): ?array
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() !== false) {
            return null;
        }
        $this->pdo->prepare('INSERT INTO users (email, name, password_hash, created_at) VALUES (?,?,?,?)')
            ->execute([$email, $name, password_hash($password, PASSWORD_DEFAULT), gmdate('c')]);
        return ['id' => (int) $this->pdo->lastInsertId(), 'email' => $email, 'name' => $name];
    }

    /** @return array{id:int,email:string,name:string}|null */
    public function verify(string $email, string $password): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, email, name, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        if (!is_array($row) || !password_verify($password, (string) $row['password_hash'])) {
            return null;
        }
        return ['id' => (int) $row['id'], 'email' => (string) $row['email'], 'name' => (string) $row['name']];
    }

    /** @return array{id:int,email:string,name:string}|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, email, name FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row)
            ? ['id' => (int) $row['id'], 'email' => (string) $row['email'], 'name' => (string) $row['name']]
            : null;
    }
}
