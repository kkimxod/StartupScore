<?php
declare(strict_types=1);

namespace App\Repository;

/** Репозиторий в памяти: для тестов без базы данных. */
final class InMemoryStartupRepository implements StartupRepositoryInterface
{
    /** @param list<array<string,mixed>> $rows */
    public function __construct(private array $rows)
    {
    }

    public function ranking(): array
    {
        $rows = $this->rows;
        usort($rows, static fn (array $a, array $b) => $b['score'] <=> $a['score']);
        return $rows;
    }

    public function find(int $id): ?array
    {
        foreach ($this->rows as $row) {
            if ($row['id'] === $id) {
                return $row;
            }
        }
        return null;
    }
}
