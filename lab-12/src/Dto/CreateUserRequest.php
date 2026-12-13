<?php
declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateUserRequest
{
    #[Assert\NotBlank(message: 'Имя обязательно.')]
    #[Assert\Length(min: 2, max: 120)]
    public string $name = '';

    #[Assert\NotBlank(message: 'Email обязателен.')]
    #[Assert\Email(message: 'Некорректный email.')]
    public string $email = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 8, max: 72)]
    public string $password = '';

    #[Assert\Choice(choices: ['user', 'expert', 'manager', 'admin'], message: 'Неизвестная роль.')]
    public string $role = 'user';
}
