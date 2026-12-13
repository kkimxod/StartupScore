<?php
declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateStartupRequest
{
    #[Assert\NotBlank(message: 'Название обязательно.')]
    #[Assert\Length(min: 2, max: 160)]
    public string $name = '';

    #[Assert\NotBlank]
    public string $category = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 10, max: 2000)]
    public string $description = '';

    #[Assert\Range(min: 1900, max: 2100)]
    public int $foundedYear = 2020;

    #[Assert\NotBlank]
    #[Assert\Url]
    public string $website = '';

    #[Assert\Range(min: 0, max: 100)]
    public float $score = 0.0;

    #[Assert\Choice(choices: ['active', 'archived'])]
    public string $status = 'active';
}
