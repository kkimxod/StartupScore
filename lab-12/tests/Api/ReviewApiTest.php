<?php
declare(strict_types=1);

namespace App\Tests\Api;

final class ReviewApiTest extends ApiTestCase
{
    private function makeReview(): int
    {
        $user = $this->makeUser();
        $startup = $this->makeStartup();
        $this->json('POST', '/api/reviews', [
            'startupId' => $startup->id, 'userId' => $user->id,
            'rating' => 5, 'text' => 'Отличный стартап для теста.',
        ]);
        self::assertResponseStatusCodeSame(201);
        return $this->body()['id'];
    }

    public function testCreateReview(): void
    {
        $id = $this->makeReview();
        self::assertGreaterThan(0, $id);
        self::assertSame('pending', $this->body()['status']);
    }

    public function testRatingOutOfRange(): void
    {
        $user = $this->makeUser();
        $startup = $this->makeStartup();
        $this->json('POST', '/api/reviews', [
            'startupId' => $startup->id, 'userId' => $user->id, 'rating' => 9, 'text' => 'Слишком высокая оценка.',
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testUnknownStartup(): void
    {
        $user = $this->makeUser();
        $this->json('POST', '/api/reviews', [
            'startupId' => 999, 'userId' => $user->id, 'rating' => 4, 'text' => 'Нет такого стартапа.',
        ]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testStatusRequiresAdmin(): void
    {
        $id = $this->makeReview();
        $this->client->jsonRequest('PATCH', '/api/reviews/' . $id . '/status', ['status' => 'approved']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminApproves(): void
    {
        $id = $this->makeReview();
        $this->client->jsonRequest('PATCH', '/api/reviews/' . $id . '/status', ['status' => 'approved'], ['HTTP_X_ROLE' => 'admin']);
        self::assertResponseIsSuccessful();
        self::assertSame('approved', $this->body()['status']);
    }

    public function testUnknownStatus(): void
    {
        $id = $this->makeReview();
        $this->client->jsonRequest('PATCH', '/api/reviews/' . $id . '/status', ['status' => 'done'], ['HTTP_X_ROLE' => 'admin']);
        self::assertResponseStatusCodeSame(422);
    }

    public function testSameStatusConflict(): void
    {
        $id = $this->makeReview();
        $this->client->jsonRequest('PATCH', '/api/reviews/' . $id . '/status', ['status' => 'rejected'], ['HTTP_X_ROLE' => 'admin']);
        $this->client->jsonRequest('PATCH', '/api/reviews/' . $id . '/status', ['status' => 'rejected'], ['HTTP_X_ROLE' => 'admin']);
        self::assertResponseStatusCodeSame(409);
    }
}
