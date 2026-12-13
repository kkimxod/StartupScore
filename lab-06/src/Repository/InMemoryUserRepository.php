<?php
declare(strict_types=1);

namespace App\Repository;

/** Пользователи в памяти: нужен для тестов без базы данных. */
final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @param list<array<string,mixed>> $rows */
    public function __construct(private array $rows = [])
    {
    }

    public function findById(int $id): ?array
    {
        foreach ($this->rows as $row) {
            if ((int) $row['id'] === $id) {
                return $row;
            }
        }
        return null;
    }

    public function findByEmail(string $email): ?array
    {
        $email = mb_strtolower(trim($email));
        foreach ($this->rows as $row) {
            if (mb_strtolower($row['email']) === $email) {
                return $row;
            }
        }
        return null;
    }

    public function emailExists(string $email): bool
    {
        return $this->findByEmail($email) !== null;
    }

    public function create(array $data): int
    {
        $id = $this->rows === [] ? 1 : max(array_column($this->rows, 'id')) + 1;
        $this->rows[] = $data + [
            'id' => $id,
            'role' => 'user',
            'created_at' => date('Y-m-d H:i:s'),
        ];
        return $id;
    }
}
