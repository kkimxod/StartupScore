<?php
declare(strict_types=1);

namespace App\Repository;

/** Репозиторий в памяти: для тестов без базы данных. */
final class InMemoryStartupRepository implements StartupRepositoryInterface
{
    /**
     * @param list<array<string,mixed>> $rows
     * @param list<array{id:int,name:string}> $categories
     */
    public function __construct(private array $rows, private readonly array $categories = [])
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

    public function categories(): array
    {
        return $this->categories;
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        foreach ($this->rows as $row) {
            if (mb_strtolower($row['name']) === mb_strtolower($name) && $row['id'] !== $exceptId) {
                return true;
            }
        }
        return false;
    }

    public function create(array $data): int
    {
        $id = $this->rows === [] ? 1 : max(array_column($this->rows, 'id')) + 1;
        $this->rows[] = $data + ['id' => $id, 'category' => $this->categoryName((int) $data['category_id']), 'is_demo' => 0];
        return $id;
    }

    public function update(int $id, array $data): void
    {
        foreach ($this->rows as $i => $row) {
            if ($row['id'] === $id) {
                $this->rows[$i] = $data + ['id' => $id, 'category' => $this->categoryName((int) $data['category_id']), 'is_demo' => $row['is_demo']];
            }
        }
    }

    public function delete(int $id): void
    {
        $this->rows = array_values(array_filter($this->rows, static fn (array $r) => $r['id'] !== $id));
    }

    private function categoryName(int $id): string
    {
        foreach ($this->categories as $c) {
            if ($c['id'] === $id) {
                return $c['name'];
            }
        }
        return '';
    }
}
