<?php
declare(strict_types=1);

namespace App\Repository;

interface UserRepositoryInterface
{
    /** @return array<string,mixed>|null */
    public function findById(int $id): ?array;

    /** @return array<string,mixed>|null */
    public function findByEmail(string $email): ?array;

    public function emailExists(string $email): bool;

    /** @param array<string,mixed> $data name, email, password_hash, role */
    public function create(array $data): int;
}
