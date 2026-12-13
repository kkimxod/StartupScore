<?php
declare(strict_types=1);

namespace App\Repository;

use App\Domain\Review;

interface ReviewRepositoryInterface
{
    /** @return list<Review> */
    public function forStartup(int $startupId): array;

    public function findByUser(int $startupId, int $userId): ?Review;

    public function create(int $startupId, int $userId, int $rating, string $text): int;

    public function delete(int $id): void;

    public function find(int $id): ?Review;

    /** Средняя оценка пользователей, 0.0 если отзывов нет. */
    public function average(int $startupId): float;

    public function count(int $startupId): int;
}
