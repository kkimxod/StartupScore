<?php
declare(strict_types=1);

namespace App\Repository;

use App\Database\Connection;

final class PdoStartupRepository implements StartupRepositoryInterface
{
    private const SELECT = 'SELECT s.id, s.name, c.name AS category, s.description, s.founded_year, s.website, s.is_demo,
            e.financial, e.market, e.team, e.innovation, e.competitiveness, e.scalability, e.risk, e.score, e.rating
        FROM startups s
        INNER JOIN categories c ON c.id = s.category_id
        INNER JOIN evaluations e ON e.startup_id = s.id';

    public function __construct(private readonly Connection $connection)
    {
    }

    public function ranking(): array
    {
        $stmt = $this->connection->pdo()->query(self::SELECT . ' ORDER BY e.score DESC, s.name ASC');
        return array_map($this->cast(...), $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->connection->pdo()->prepare(self::SELECT . ' WHERE s.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->cast($row);
    }

    /** @param array<string,mixed> $row */
    private function cast(array $row): array
    {
        foreach (['id', 'founded_year', 'is_demo'] as $key) {
            $row[$key] = (int) $row[$key];
        }
        foreach (['financial', 'market', 'team', 'innovation', 'competitiveness', 'scalability', 'risk', 'score'] as $key) {
            $row[$key] = (float) $row[$key];
        }
        return $row;
    }
}
