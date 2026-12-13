<?php
declare(strict_types=1);

namespace App\Validation;

use App\Repository\UserRepositoryInterface;

/**
 * Проверка формы регистрации.
 * Возвращает два массива: очищенные данные и ошибки по полям.
 */
final class AuthValidator
{
    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    /** @return array{data:array<string,mixed>,errors:array<string,string>} */
    public function validateRegistration(array $input): array
    {
        $errors = [];

        $name = trim((string) ($input['name'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['name'] = 'Имя: от 2 до 100 символов.';
        }

        $email = mb_strtolower(trim((string) ($input['email'] ?? '')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Введите корректный email.';
        } elseif ($this->users->emailExists($email)) {
            $errors['email'] = 'Пользователь с таким email уже существует.';
        }

        $password = (string) ($input['password'] ?? '');
        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Пароль: минимум 8 символов.';
        }

        $confirm = (string) ($input['password_confirm'] ?? '');
        if ($password !== $confirm) {
            $errors['password_confirm'] = 'Пароли не совпадают.';
        }

        return [
            'data' => ['name' => $name, 'email' => $email, 'password' => $password],
            'errors' => $errors,
        ];
    }
}
