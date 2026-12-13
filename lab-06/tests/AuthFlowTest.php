<?php
declare(strict_types=1);

namespace App\Tests;

use App\Http\Kernel;
use App\Http\Session;
use App\Repository\InMemoryStartupRepository;
use App\Repository\InMemoryUserRepository;
use PHPUnit\Framework\TestCase;

final class AuthFlowTest extends TestCase
{
    private array $store = [];

    /** @return array{0:Kernel,1:InMemoryUserRepository,2:Session} */
    private function make(): array
    {
        $this->store = [];
        $session = new Session($this->store);
        $users = new InMemoryUserRepository([
            ['id' => 1, 'name' => 'Иван', 'email' => 'ivan@test.ru', 'password_hash' => password_hash('secret123', PASSWORD_DEFAULT), 'role' => 'user'],
            ['id' => 2, 'name' => 'Админ', 'email' => 'admin@test.ru', 'password_hash' => password_hash('admin123', PASSWORD_DEFAULT), 'role' => 'admin'],
        ]);
        $kernel = new Kernel(new InMemoryStartupRepository([]), $session, null, $users);
        return [$kernel, $users, $session];
    }

    public function testLoginPageShowsForm(): void
    {
        [$k] = $this->make();
        [$status, , $body] = $k->handle('GET', '/login');
        self::assertSame(200, $status);
        self::assertStringContainsString('name="_csrf"', $body);
    }

    public function testLoginSuccess(): void
    {
        [$k, , $session] = $this->make();
        $r = $k->handle('POST', '/login', [], ['_csrf' => $session->token(), 'email' => 'IVAN@test.ru', 'password' => 'secret123']);
        self::assertSame(302, $r[0]);
        self::assertSame('/' , $r[3]['Location']);
        self::assertSame(1, $session->get('user_id'));
    }

    public function testLoginFailureStaysOnForm(): void
    {
        [$k, , $session] = $this->make();
        $r = $k->handle('POST', '/login', [], ['_csrf' => $session->token(), 'email' => 'ivan@test.ru', 'password' => 'wrong']);
        self::assertSame(422, $r[0]);
        self::assertStringContainsString('Неверный email или пароль', $r[2]);
        self::assertNull($session->get('user_id'));
    }

    public function testLoginRequiresCsrf(): void
    {
        [$k, , $session] = $this->make();
        self::assertSame(403, $k->handle('POST', '/login', [], ['_csrf' => 'bad', 'email' => 'ivan@test.ru', 'password' => 'secret123'])[0]);
    }

    public function testRegistrationCreatesUserAndLogsIn(): void
    {
        [$k, $users, $session] = $this->make();
        $r = $k->handle('POST', '/register', [], [
            '_csrf' => $session->token(), 'name' => 'Новый', 'email' => 'new@test.ru',
            'password' => 'secret123', 'password_confirm' => 'secret123',
        ]);
        self::assertSame(302, $r[0]);
        $user = $users->findByEmail('new@test.ru');
        self::assertNotNull($user);
        self::assertSame('user', $user['role']);
        // В базе не должен лежать исходный пароль, только хеш.
        self::assertNotSame('secret123', $user['password_hash']);
        self::assertTrue(password_verify('secret123', $user['password_hash']));
        self::assertSame($user['id'], $session->get('user_id'));
    }

    public function testRegistrationRejectsDuplicateEmail(): void
    {
        [$k, , $session] = $this->make();
        $r = $k->handle('POST', '/register', [], [
            '_csrf' => $session->token(), 'name' => 'Иван', 'email' => 'ivan@test.ru',
            'password' => 'secret123', 'password_confirm' => 'secret123',
        ]);
        self::assertSame(422, $r[0]);
        self::assertStringContainsString('уже существует', $r[2]);
    }

    public function testLogoutClearsSession(): void
    {
        [$k, , $session] = $this->make();
        $session->set('user_id', 1);
        $r = $k->handle('POST', '/logout', [], ['_csrf' => $session->token()]);
        self::assertSame(302, $r[0]);
        self::assertNull($session->get('user_id'));
    }
}
