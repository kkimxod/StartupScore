<?php
declare(strict_types=1);

namespace App\Tests\Api;

final class StartupApiTest extends ApiTestCase
{
    public function testListAndPagination(): void
    {
        $this->makeStartup('Alpha');
        $this->makeStartup('Beta');
        $this->json('GET', '/api/startups?limit=1&page=2');
        self::assertResponseIsSuccessful();
        $b = $this->body();
        self::assertCount(1, $b['data']);
        self::assertSame(2, $b['meta']['total']);
        self::assertSame(2, $b['meta']['page']);
    }

    public function testLimitTooLarge(): void
    {
        $this->json('GET', '/api/startups?limit=100000');
        self::assertResponseStatusCodeSame(400);
    }

    public function testSearch(): void
    {
        $this->makeStartup('Alpha');
        $this->makeStartup('Beta');
        $this->json('GET', '/api/startups?search=alph');
        self::assertSame(1, $this->body()['meta']['total']);
    }

    public function testUnknownStatusFilter(): void
    {
        $this->json('GET', '/api/startups?status=weird');
        self::assertResponseStatusCodeSame(400);
    }

    public function testCreate(): void
    {
        $this->json('POST', '/api/startups', [
            'name' => 'Gamma', 'category' => 'AI', 'description' => 'Описание проекта',
            'foundedYear' => 2022, 'website' => 'https://gamma.test', 'score' => 77.5,
        ]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('Gamma', $this->body()['name']);
    }

    public function testCreateInvalid(): void
    {
        $this->json('POST', '/api/startups', ['name' => '', 'category' => '', 'description' => 'x', 'website' => 'no']);
        self::assertResponseStatusCodeSame(422);
    }
}
