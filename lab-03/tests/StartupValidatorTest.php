<?php
declare(strict_types=1);

namespace App\Tests;

use App\Validation\StartupValidator;
use PHPUnit\Framework\TestCase;

final class StartupValidatorTest extends TestCase
{
    private function valid(): array
    {
        return [
            'name' => 'Gamma', 'category_id' => '1', 'description' => 'Достаточно длинное описание',
            'founded_year' => '2022', 'website' => 'https://gamma.example',
            'financial' => '80', 'market' => '70', 'team' => '60', 'innovation' => '90',
            'competitiveness' => '50', 'scalability' => '40', 'risk' => '30',
        ];
    }

    public function testValidInput(): void
    {
        $r = (new StartupValidator())->validate($this->valid(), [1, 2], 2026);
        self::assertSame([], $r['errors']);
        self::assertSame(1, $r['data']['category_id']);
        self::assertSame(80.0, $r['data']['financial']);
    }

    public function testCommaDecimalAccepted(): void
    {
        $r = (new StartupValidator())->validate(['financial' => '80,5'] + $this->valid(), [1], 2026);
        self::assertSame([], $r['errors']);
        self::assertSame(80.5, $r['data']['financial']);
    }

    public function testInvalidFieldsProduceErrors(): void
    {
        $input = ['name' => 'A', 'category_id' => '99', 'description' => 'коротко', 'founded_year' => '1900', 'website' => 'javascript:alert(1)', 'risk' => '101', 'team' => 'abc'] + $this->valid();
        $e = (new StartupValidator())->validate($input, [1, 2], 2026)['errors'];
        foreach (['name', 'category_id', 'description', 'founded_year', 'website', 'risk', 'team'] as $key) {
            self::assertArrayHasKey($key, $e, $key);
        }
        self::assertArrayNotHasKey('financial', $e);
    }

    public function testFutureYearRejected(): void
    {
        $e = (new StartupValidator())->validate(['founded_year' => '2027'] + $this->valid(), [1], 2026)['errors'];
        self::assertArrayHasKey('founded_year', $e);
    }

    public function testMissingCriterionRejected(): void
    {
        $input = $this->valid();
        unset($input['scalability']);
        self::assertArrayHasKey('scalability', (new StartupValidator())->validate($input, [1], 2026)['errors']);
    }
}
