<?php
declare(strict_types=1);

namespace App\Security;

use App\Http\Session;
use App\Repository\UserRepositoryInterface;

/**
 * Вход и выход из системы.
 *
 * Как это работает:
 * 1. Пользователь вводит email и пароль.
 * 2. Мы находим пользователя по email.
 * 3. password_verify сравнивает пароль с хешем из базы.
 * 4. Если всё верно, запоминаем id пользователя в сессии.
 *
 * Сам пароль мы никогда не храним. В базе лежит только хеш.
 */
final class Auth
{
    public function __construct(
        private readonly Session $session,
        private readonly UserRepositoryInterface $users,
    ) {
    }

    /** Текущий пользователь или null, если никто не вошёл. */
    public function user(): ?array
    {
        $id = $this->session->get('user_id');
        if (!is_int($id)) {
            return null;
        }
        return $this->users->findById($id);
    }

    /** Вошёл ли кто-то в систему. */
    public function check(): bool
    {
        return $this->user() !== null;
    }

    /** Является ли текущий пользователь администратором. */
    public function isAdmin(): bool
    {
        $user = $this->user();
        return $user !== null && $user['role'] === 'admin';
    }

    /** Проверить email и пароль. При успехе запомнить вход. */
    public function attempt(string $email, string $password): bool
    {
        $user = $this->users->findByEmail($email);
        if ($user === null) {
            return false;
        }
        if (!password_verify($password, $user['password_hash'])) {
            return false;
        }
        $this->session->set('user_id', $user['id']);
        return true;
    }

    /** Запомнить вход для только что зарегистрированного пользователя. */
    public function login(int $userId): void
    {
        $this->session->set('user_id', $userId);
    }

    /** Выйти из системы. */
    public function logout(): void
    {
        $this->session->remove('user_id');
    }
}
