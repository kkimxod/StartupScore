<?php
declare(strict_types=1);

namespace App\Repository;

use App\Database\Connection;

/** Пользователи в MySQL через PDO. Все запросы подготовленные. */
final class PdoUserRepository implements UserRepositoryInterface
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->connection->pdo()->prepare('SELECT id, name, email, password_hash, role FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->cast($row);
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->connection->pdo()->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = :email');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->cast($row);
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->connection->pdo()->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $stmt = $this->connection->pdo()->prepare(
            'INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)',
        );
        $stmt->execute([
            'name' => $data['name'],
            'email' => mb_strtolower(trim($data['email'])),
            'password_hash' => $data['password_hash'],
            'role' => $data['role'] ?? 'user',
        ]);
        return (int) $this->connection->pdo()->lastInsertId();
    }

    /** @param array<string,mixed> $row */
    private function cast(array $row): array
    {
        $row['id'] = (int) $row['id'];
        return $row;
    }
}
