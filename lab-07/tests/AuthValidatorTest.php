<?php
declare(strict_types=1);

namespace App\Tests;

use App\Repository\InMemoryUserRepository;
use App\Validation\AuthValidator;
use PHPUnit\Framework\TestCase;

final class AuthValidatorTest extends TestCase
{
    private function users(): InMemoryUserRepository
    {
        return new InMemoryUserRepository([
            ['id' => 1, 'name' => 'Old', 'email' => 'old@test.ru', 'password_hash' => 'x', 'role' => 'user'],
        ]);
    }

    public function testValidRegistration(): void
    {
        $r = (new AuthValidator($this->users()))->validateRegistration([
            'name' => 'Новый', 'email' => 'New@Test.RU', 'password' => 'secret123', 'password_confirm' => 'secret123',
        ]);
        self::assertSame([], $r['errors']);
        self::assertSame('new@test.ru', $r['data']['email']);
    }

    public function testShortPasswordAndMismatch(): void
    {
        $e = (new AuthValidator($this->users()))->validateRegistration([
            'name' => 'А', 'email' => 'bad', 'password' => '123', 'password_confirm' => '456',
        ])['errors'];
        foreach (['name', 'email', 'password', 'password_confirm'] as $key) {
            self::assertArrayHasKey($key, $e, $key);
        }
    }

    public function testDuplicateEmailRejected(): void
    {
        $e = (new AuthValidator($this->users()))->validateRegistration([
            'name' => 'Другой', 'email' => 'OLD@test.ru', 'password' => 'secret123', 'password_confirm' => 'secret123',
        ])['errors'];
        self::assertArrayHasKey('email', $e);
    }
}
