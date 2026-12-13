<?php
declare(strict_types=1);

namespace App\Repository;

interface StartupRepositoryInterface
{
    /** @return list<array<string,mixed>> стартапы по убыванию итогового балла */
    public function ranking(): array;

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array;

    /** @return list<array{id:int,name:string}> */
    public function categories(): array;

    public function nameExists(string $name, ?int $exceptId = null): bool;

    /** @param array<string,mixed> $data поля стартапа, 7 критериев, score и rating */
    public function create(array $data): int;

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): void;

    public function delete(int $id): void;
}
