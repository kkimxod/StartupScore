<?php
declare(strict_types=1);

namespace App\Repository;

use App\Domain\Review;
use PDO;

final class PdoReviewRepository implements ReviewRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    private function hydrate(array $row): Review
    {
        return new Review(
            (int) $row['id'],
            (int) $row['startup_id'],
            (int) $row['user_id'],
            (string) ($row['user_name'] ?? 'Пользователь'),
            (int) $row['rating'],
            (string) $row['text'],
            (string) $row['created_at'],
        );
    }

    public function forStartup(int $startupId): array
    {
        $st = $this->pdo->prepare(
            'SELECT r.*, u.name AS user_name FROM reviews r
             JOIN users u ON u.id = r.user_id
             WHERE r.startup_id = :id ORDER BY r.id DESC'
        );
        $st->execute(['id' => $startupId]);
        return array_map(fn (array $row) => $this->hydrate($row), $st->fetchAll());
    }

    public function findByUser(int $startupId, int $userId): ?Review
    {
        $st = $this->pdo->prepare('SELECT * FROM reviews WHERE startup_id = :s AND user_id = :u');
        $st->execute(['s' => $startupId, 'u' => $userId]);
        $row = $st->fetch();
        return $row === false ? null : $this->hydrate($row);
    }

    public function create(int $startupId, int $userId, int $rating, string $text): int
    {
        $st = $this->pdo->prepare('INSERT INTO reviews (startup_id, user_id, rating, text) VALUES (:s, :u, :r, :t)');
        $st->execute(['s' => $startupId, 'u' => $userId, 'r' => $rating, 't' => $text]);
        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id): void
    {
        $st = $this->pdo->prepare('DELETE FROM reviews WHERE id = :id');
        $st->execute(['id' => $id]);
    }

    public function find(int $id): ?Review
    {
        $st = $this->pdo->prepare('SELECT * FROM reviews WHERE id = :id');
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row === false ? null : $this->hydrate($row);
    }

    public function average(int $startupId): float
    {
        $st = $this->pdo->prepare('SELECT AVG(rating) FROM reviews WHERE startup_id = :id');
        $st->execute(['id' => $startupId]);
        return round((float) $st->fetchColumn(), 2);
    }

    public function count(int $startupId): int
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM reviews WHERE startup_id = :id');
        $st->execute(['id' => $startupId]);
        return (int) $st->fetchColumn();
    }
}
