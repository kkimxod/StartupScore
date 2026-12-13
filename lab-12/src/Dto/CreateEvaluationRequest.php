<?php
declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateEvaluationRequest
{
    #[Assert\Positive]
    public int $startupId = 0;

    #[Assert\Positive]
    public int $expertId = 0;

    public string $comment = '';

    #[Assert\Choice(choices: ['draft', 'submitted', 'approved', 'rejected'])]
    public string $status = 'draft';

    /** @var array<int, array{criterionId: int, score: int}> */
    public array $scores = [];
}
