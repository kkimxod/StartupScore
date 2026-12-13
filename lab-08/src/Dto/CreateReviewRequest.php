<?php
declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateReviewRequest
{
    #[Assert\Positive]
    public int $startupId = 0;

    #[Assert\Positive]
    public int $userId = 0;

    #[Assert\Range(min: 1, max: 5, notInRangeMessage: 'Оценка должна быть от 1 до 5.')]
    public int $rating = 5;

    #[Assert\NotBlank]
    #[Assert\Length(min: 10, max: 1000)]
    public string $text = '';
}
