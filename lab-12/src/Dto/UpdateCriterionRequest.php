<?php
declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateCriterionRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 40)]
    public string $code = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 160)]
    public string $name = '';

    public string $description = '';

    #[Assert\Positive]
    public float $weight = 1.0;

    #[Assert\Positive]
    public int $maxScore = 10;

    public bool $active = true;
}
