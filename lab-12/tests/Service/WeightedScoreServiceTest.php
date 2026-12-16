<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\WeightedScoreService;
use PHPUnit\Framework\TestCase;

class WeightedScoreServiceTest extends TestCase
{
    public function testWeightedAverage(): void
    {
        $service = new WeightedScoreService();

        $this->assertSame(7.5, $service->weightedAverage([8.0, 6.0], [0.75, 0.25]));
    }

    public function testZeroWeightsReturnZero(): void
    {
        $service = new WeightedScoreService();

        $this->assertSame(0.0, $service->weightedAverage([9.0, 5.0], [0.0, 0.0]));
    }

    public function testEmptyInputReturnsZero(): void
    {
        $service = new WeightedScoreService();

        $this->assertSame(0.0, $service->weightedAverage([], []));
    }
}
