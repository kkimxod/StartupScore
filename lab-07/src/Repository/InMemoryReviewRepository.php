<?php
declare(strict_types=1);

namespace App\Repository;

use App\Domain\Review;

final class InMemoryReviewRepository implements ReviewRepositoryInterface
{
    /** @var list<Review> */
    private array $items = [];
    private int $nextId = 1;

    public function __construct(array $seed = [])
    {
        foreach ($seed as $row) {
            $this->items[] = $this->make($row);
            $this->nextId = max($this->nextId, (int) $row['id'] + 1);
        }
    }

    private function make(array $row): Review
    {
        return new Review(
            (int) $row['id'],
            (int) $row['startup_id'],
            (int) $row['user_id'],
            (string) ($row['user_name'] ?? 'Пользователь'),
            (int) $row['rating'],
            (string) $row['text'],
            (string) ($row['created_at'] ?? '2026-01-01 00:00:00'),
        );
    }

    public function forStartup(int $startupId): array
    {
        $rows = array_values(array_filter($this->items, static fn (Review $r) => $r->startupId === $startupId));
        usort($rows, static fn (Review $a, Review $b) => $b->id <=> $a->id);
        return $rows;
    }

    public function findByUser(int $startupId, int $userId): ?Review
    {
        foreach ($this->items as $r) {
            if ($r->startupId === $startupId && $r->userId === $userId) {
                return $r;
            }
        }
        return null;
    }

    public function create(int $startupId, int $userId, int $rating, string $text): int
    {
        $id = $this->nextId++;
        $this->items[] = new Review($id, $startupId, $userId, 'Вы', $rating, $text, date('Y-m-d H:i:s'));
        return $id;
    }

    public function delete(int $id): void
    {
        $this->items = array_values(array_filter($this->items, static fn (Review $r) => $r->id !== $id));
    }

    public function find(int $id): ?Review
    {
        foreach ($this->items as $r) {
            if ($r->id === $id) {
                return $r;
            }
        }
        return null;
    }

    public function average(int $startupId): float
    {
        $list = $this->forStartup($startupId);
        if ($list === []) {
            return 0.0;
        }
        return round(array_sum(array_map(static fn (Review $r) => $r->rating, $list)) / count($list), 2);
    }

    public function count(int $startupId): int
    {
        return count($this->forStartup($startupId));
    }
}
