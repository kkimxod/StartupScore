<?php
declare(strict_types=1);

namespace App\Repository;

use App\Database\Connection;
use Throwable;

final class PdoStartupRepository implements StartupRepositoryInterface
{
    private const SELECT = 'SELECT s.id, s.category_id, s.name, c.name AS category, s.description, s.founded_year, s.website, s.is_demo,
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

    public function categories(): array
    {
        $rows = $this->connection->pdo()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
        return array_map(static fn (array $r) => ['id' => (int) $r['id'], 'name' => (string) $r['name']], $rows);
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $stmt = $this->connection->pdo()->prepare('SELECT COUNT(*) FROM startups WHERE name = :name AND id <> :id');
        $stmt->execute(['name' => $name, 'id' => $exceptId ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $pdo = $this->connection->pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO startups (category_id, name, description, founded_year, website, is_demo)
                VALUES (:category_id, :name, :description, :founded_year, :website, 0)');
            $stmt->execute($this->startupParams($data));
            $id = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare('INSERT INTO evaluations (startup_id, financial, market, team, innovation, competitiveness, scalability, risk, score, rating)
                VALUES (:startup_id, :financial, :market, :team, :innovation, :competitiveness, :scalability, :risk, :score, :rating)');
            $stmt->execute($this->evaluationParams($data) + ['startup_id' => $id]);
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        $pdo = $this->connection->pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE startups SET category_id = :category_id, name = :name, description = :description,
                founded_year = :founded_year, website = :website WHERE id = :id');
            $stmt->execute($this->startupParams($data) + ['id' => $id]);

            $stmt = $pdo->prepare('UPDATE evaluations SET financial = :financial, market = :market, team = :team, innovation = :innovation,
                competitiveness = :competitiveness, scalability = :scalability, risk = :risk, score = :score, rating = :rating
                WHERE startup_id = :startup_id');
            $stmt->execute($this->evaluationParams($data) + ['startup_id' => $id]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->connection->pdo()->prepare('DELETE FROM startups WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** @return array<string,mixed> */
    private function startupParams(array $data): array
    {
        return [
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'description' => $data['description'],
            'founded_year' => $data['founded_year'],
            'website' => $data['website'],
        ];
    }

    /** @return array<string,mixed> */
    private function evaluationParams(array $data): array
    {
        $params = [];
        foreach (['financial', 'market', 'team', 'innovation', 'competitiveness', 'scalability', 'risk', 'score', 'rating'] as $key) {
            $params[$key] = $data[$key];
        }
        return $params;
    }

    /** @param array<string,mixed> $row */
    private function cast(array $row): array
    {
        foreach (['id', 'category_id', 'founded_year', 'is_demo'] as $key) {
            $row[$key] = (int) $row[$key];
        }
        foreach (['financial', 'market', 'team', 'innovation', 'competitiveness', 'scalability', 'risk', 'score'] as $key) {
            $row[$key] = (float) $row[$key];
        }
        return $row;
    }
}
