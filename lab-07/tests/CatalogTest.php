<?php
declare(strict_types=1);

namespace App\Tests;

use App\Domain\Catalog;
use PHPUnit\Framework\TestCase;

final class CatalogTest extends TestCase
{
    private function rows(): array
    {
        return [
            ['id' => 1, 'name' => 'Alpha', 'category' => 'FinTech', 'score' => 90.0, 'founded_year' => 2019],
            ['id' => 2, 'name' => 'Beta', 'category' => 'AI', 'score' => 70.0, 'founded_year' => 2023],
            ['id' => 3, 'name' => 'Gamma', 'category' => 'AI', 'score' => 80.0, 'founded_year' => 2021],
            ['id' => 4, 'name' => 'Delta', 'category' => 'Health', 'score' => 50.0, 'founded_year' => 2018],
        ];
    }

    public function testFilterByPartOfName(): void
    {
        $c = new Catalog();
        self::assertSame(['Alpha', 'Beta', 'Gamma', 'Delta'], array_column($c->filter($this->rows(), 'a'), 'name'));
        self::assertSame(['Alpha'], array_column($c->filter($this->rows(), 'ALP'), 'name'));
        self::assertCount(4, $c->filter($this->rows(), ''));
    }

    public function testFilterNoMatch(): void
    {
        self::assertSame([], (new Catalog())->filter($this->rows(), 'zzz'));
    }

    public function testSortVariants(): void
    {
        $c = new Catalog();
        self::assertSame(['Alpha', 'Gamma', 'Beta', 'Delta'], array_column($c->sort($this->rows(), 'score_desc'), 'name'));
        self::assertSame(['Delta', 'Beta', 'Gamma', 'Alpha'], array_column($c->sort($this->rows(), 'score_asc'), 'name'));
        self::assertSame(['Beta', 'Gamma', 'Alpha', 'Delta'], array_column($c->sort($this->rows(), 'year_desc'), 'name'));
        self::assertSame(['Alpha', 'Beta', 'Delta', 'Gamma'], array_column($c->sort($this->rows(), 'name'), 'name'));
        self::assertSame('Alpha', $c->sort($this->rows(), 'unknown')[0]['name']);
    }

    public function testPaginate(): void
    {
        $c = new Catalog();
        $p = $c->paginate($this->rows(), 2, 3);
        self::assertSame(2, $p['page']);
        self::assertSame(2, $p['pages']);
        self::assertSame(4, $p['total']);
        self::assertSame(['Delta'], array_column($p['items'], 'name'));
    }

    public function testPageIsClamped(): void
    {
        $c = new Catalog();
        self::assertSame(2, $c->paginate($this->rows(), 99, 3)['page']);
        self::assertSame(1, $c->paginate($this->rows(), -5, 3)['page']);
        self::assertSame(1, $c->paginate([], 5, 3)['page']);
    }
}
