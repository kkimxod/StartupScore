<?php
declare(strict_types=1);

namespace App\Repository;

interface StartupRepositoryInterface
{
    /**
     * Рейтинг: стартапы по убыванию итогового балла.
     * @return list<array<string,mixed>>
     */
    public function ranking(): array;

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array;
}
