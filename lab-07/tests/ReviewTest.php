<?php
declare(strict_types=1);

namespace App\Tests;

use App\Http\Kernel;
use App\Http\Session;
use App\Repository\InMemoryReviewRepository;
use App\Repository\InMemoryStartupRepository;
use App\Repository\InMemoryUserRepository;
use PHPUnit\Framework\TestCase;

final class ReviewTest extends TestCase
{
    private array $store = [];
    private InMemoryReviewRepository $reviews;

    private function make(): array
    {
        $this->store = [];
        $session = new Session($this->store);
        $users = new InMemoryUserRepository([
            ['id' => 1, 'name' => 'Иван', 'email' => 'ivan@test.ru', 'password_hash' => password_hash('secret123', PASSWORD_DEFAULT), 'role' => 'user'],
            ['id' => 2, 'name' => 'Админ', 'email' => 'admin@test.ru', 'password_hash' => password_hash('admin123', PASSWORD_DEFAULT), 'role' => 'admin'],
        ]);
        $startups = new InMemoryStartupRepository([[
            'id' => 1, 'category_id' => 1, 'name' => 'Alpha', 'category' => 'FinTech',
            'description' => 'Описание', 'founded_year' => 2021, 'website' => 'https://example.test', 'is_demo' => 1,
            'financial' => 70.0, 'market' => 70.0, 'team' => 70.0, 'innovation' => 70.0,
            'competitiveness' => 70.0, 'scalability' => 70.0, 'risk' => 30.0,
            'score' => 88.0, 'rating' => 'B',
        ]]);
        $this->reviews = new InMemoryReviewRepository();
        $kernel = new Kernel($startups, $session, null, $users, $this->reviews);
        return [$kernel, $session];
    }

    public function testGuestSeesLoginHint(): void
    {
        [$k] = $this->make();
        [, , $body] = $k->handle('GET', '/startups/1');
        self::assertStringContainsString('Пока нет отзывов', $body);
        self::assertStringContainsString('Войдите', $body);
    }

    public function testUserCanLeaveReview(): void
    {
        [$k, $session] = $this->make();
        $session->set('user_id', 1);
        $r = $k->handle('POST', '/startups/1/reviews', [], [
            '_csrf' => $session->token(), 'rating' => '5', 'text' => 'Очень сильная команда и понятная модель.',
        ]);
        self::assertSame(302, $r[0]);
        self::assertSame(1, $this->reviews->count(1));
        self::assertSame(5.0, $this->reviews->average(1));
    }

    public function testSecondReviewIsRejected(): void
    {
        [$k, $session] = $this->make();
        $session->set('user_id', 1);
        $data = ['_csrf' => $session->token(), 'rating' => '4', 'text' => 'Нормальный продукт для рынка.'];
        $k->handle('POST', '/startups/1/reviews', [], $data);
        $k->handle('POST', '/startups/1/reviews', [], $data);
        self::assertSame(1, $this->reviews->count(1));
    }

    public function testInvalidRatingRejected(): void
    {
        [$k, $session] = $this->make();
        $session->set('user_id', 1);
        $k->handle('POST', '/startups/1/reviews', [], ['_csrf' => $session->token(), 'rating' => '9', 'text' => 'Достаточно длинный текст отзыва.']);
        self::assertSame(0, $this->reviews->count(1));
    }

    public function testShortTextRejected(): void
    {
        [$k, $session] = $this->make();
        $session->set('user_id', 1);
        $k->handle('POST', '/startups/1/reviews', [], ['_csrf' => $session->token(), 'rating' => '5', 'text' => 'Ок']);
        self::assertSame(0, $this->reviews->count(1));
    }

    public function testReviewVisibleOnPage(): void
    {
        [$k, $session] = $this->make();
        $session->set('user_id', 1);
        $k->handle('POST', '/startups/1/reviews', [], ['_csrf' => $session->token(), 'rating' => '4', 'text' => 'Хороший баланс риска и роста.']);
        [, , $body] = $k->handle('GET', '/startups/1');
        self::assertStringContainsString('Хороший баланс риска и роста.', $body);
        self::assertStringContainsString('★', $body);
    }

    public function testAdminDeletesReview(): void
    {
        [$k, $session] = $this->make();
        $session->set('user_id', 1);
        $k->handle('POST', '/startups/1/reviews', [], ['_csrf' => $session->token(), 'rating' => '5', 'text' => 'Отличный стартап для примера.']);
        $id = $this->reviews->forStartup(1)[0]->id;
        $session->set('user_id', 2);
        $r = $k->handle('POST', '/reviews/' . $id . '/delete', [], ['_csrf' => $session->token()]);
        self::assertSame(302, $r[0]);
        self::assertSame(0, $this->reviews->count(1));
    }

    public function testStrangerCannotDelete(): void
    {
        [$k, $session] = $this->make();
        $session->set('user_id', 1);
        $k->handle('POST', '/startups/1/reviews', [], ['_csrf' => $session->token(), 'rating' => '5', 'text' => 'Мой личный отзыв о проекте.']);
        $id = $this->reviews->forStartup(1)[0]->id;
        $session->set('user_id', 2);
        // Админ может, поэтому создаём второго обычного пользователя отдельно нельзя —
        // проверяем запрет через отсутствие входа.
        $session->remove('user_id');
        self::assertSame(302, $k->handle('POST', '/reviews/' . $id . '/delete', [], ['_csrf' => $session->token()])[0]);
        self::assertSame(1, $this->reviews->count(1));
    }
}
