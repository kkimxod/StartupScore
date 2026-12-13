<?php
declare(strict_types=1);

namespace App\Tests\Api;

final class UserApiTest extends ApiTestCase
{
    public function testListReturnsDataAndMeta(): void
    {
        $this->makeUser();
        $this->json('GET', '/api/users');
        self::assertResponseIsSuccessful();
        $b = $this->body();
        self::assertArrayHasKey('data', $b);
        self::assertSame(1, $b['meta']['total']);
        self::assertArrayNotHasKey('password', $b['data'][0]);
    }

    public function testShowUnknownId(): void
    {
        $this->json('GET', '/api/users/999');
        self::assertResponseStatusCodeSame(404);
        self::assertSame(404, $this->body()['status']);
    }

    public function testCreateUser(): void
    {
        $this->json('POST', '/api/users', [
            'name' => 'Мария', 'email' => 'maria@test.ru', 'password' => 'secret123',
        ]);
        self::assertResponseStatusCodeSame(201);
        self::assertNotNull($this->body()['id']);
        self::assertResponseHeaderSame('Location', '/api/users/1');
    }

    public function testInvalidEmail(): void
    {
        $this->json('POST', '/api/users', ['name' => 'Мария', 'email' => 'bad', 'password' => 'secret123']);
        self::assertResponseStatusCodeSame(422);
        self::assertNotEmpty($this->body()['errors']);
    }

    public function testEmptyName(): void
    {
        $this->json('POST', '/api/users', ['name' => '', 'email' => 'a@test.ru', 'password' => 'secret123']);
        self::assertResponseStatusCodeSame(422);
    }

    public function testDuplicateEmail(): void
    {
        $this->makeUser('dup@test.ru');
        $this->json('POST', '/api/users', ['name' => 'Другой', 'email' => 'dup@test.ru', 'password' => 'secret123']);
        self::assertResponseStatusCodeSame(409);
    }

    public function testBrokenJson(): void
    {
        $this->client->request('POST', '/api/users', [], [], ['CONTENT_TYPE' => 'application/json'], '{"name":');
        self::assertResponseStatusCodeSame(400);
    }

    public function testWrongContentType(): void
    {
        $this->client->request('POST', '/api/users', [], [], ['CONTENT_TYPE' => 'text/plain'], '{"name":"A"}');
        self::assertResponseStatusCodeSame(400);
    }

    public function testPageMustBePositive(): void
    {
        $this->json('GET', '/api/users?page=-1');
        self::assertResponseStatusCodeSame(400);
    }
}
