<?php
declare(strict_types=1);

namespace App\Controller;

use App\Http\Session;
use App\Repository\UserRepositoryInterface;
use App\Security\Auth;
use App\Validation\AuthValidator;
use App\View\View;

/**
 * Регистрация, вход и выход.
 *
 * Правило безопасности: любой POST-запрос сначала проверяет CSRF-токен.
 * Пароль хранится только в виде хеша (password_hash), проверяется через password_verify.
 */
final class AuthController extends AbstractController
{
    private readonly AuthValidator $validator;

    public function __construct(
        View $view,
        Session $session,
        private readonly UserRepositoryInterface $users,
        Auth $auth,
    ) {
        parent::__construct($view, $session, $auth);
        $this->validator = new AuthValidator($users);
    }

    public function loginForm(array $params, array $query, array $post): array
    {
        return $this->loginPage([], '', 200);
    }

    public function login(array $params, array $query, array $post): array
    {
        if (!$this->session->isValidToken($post['_csrf'] ?? null)) {
            return $this->error(403, 'Недействительный CSRF-токен. Обновите страницу и повторите вход.');
        }

        $email = mb_strtolower(trim((string) ($post['email'] ?? '')));
        $password = (string) ($post['password'] ?? '');

        // Одна общая ошибка: не подсказываем, что именно неверно — email или пароль.
        if ($email === '' || $password === '' || !$this->auth?->attempt($email, $password)) {
            return $this->loginPage(['email' => $email], 'Неверный email или пароль.', 422);
        }

        $user = $this->auth->user();
        $this->session->flash('success', 'Вы вошли как ' . ($user['name'] ?? 'пользователь') . '.');
        return $this->redirect('/');
    }

    public function registerForm(array $params, array $query, array $post): array
    {
        return $this->registerPage([], [], 200);
    }

    public function register(array $params, array $query, array $post): array
    {
        if (!$this->session->isValidToken($post['_csrf'] ?? null)) {
            return $this->error(403, 'Недействительный CSRF-токен. Обновите страницу и повторите регистрацию.');
        }

        $result = $this->validator->validateRegistration($post);
        if ($result['errors'] !== []) {
            return $this->registerPage($post, $result['errors'], 422);
        }

        // Хешируем пароль. В базе сохраняется только хеш, восстановить пароль из него нельзя.
        $id = $this->users->create([
            'name' => $result['data']['name'],
            'email' => $result['data']['email'],
            'password_hash' => password_hash($result['data']['password'], PASSWORD_DEFAULT),
            'role' => 'user',
        ]);
        $this->auth?->login($id);
        $this->session->flash('success', 'Регистрация завершена. Добро пожаловать!');

        return $this->redirect('/');
    }

    public function logout(array $params, array $query, array $post): array
    {
        if (!$this->session->isValidToken($post['_csrf'] ?? null)) {
            return $this->error(403, 'Недействительный CSRF-токен.');
        }
        $this->auth?->logout();
        $this->session->flash('success', 'Вы вышли из системы.');

        return $this->redirect('/');
    }

    /** @param array<string,mixed> $values */
    private function loginPage(array $values, string $error, int $status): array
    {
        return $this->render('Вход', 'login', ['values' => $values, 'error' => $error], $status);
    }

    /** @param array<string,mixed> $values @param array<string,string> $errors */
    private function registerPage(array $values, array $errors, int $status): array
    {
        return $this->render('Регистрация', 'register', ['values' => $values, 'errors' => $errors], $status);
    }
}
