<?php
declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateReviewStatusRequest
{
    #[Assert\NotBlank]
    #[Assert\Choice(choices: ['approved', 'rejected'], message: 'Неизвестный статус.')]
    public string $status = '';
}
