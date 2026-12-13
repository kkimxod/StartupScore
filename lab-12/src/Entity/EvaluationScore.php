<?php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'api_evaluation_scores')]
class EvaluationScore
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['evaluation:read'])]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Evaluation::class, inversedBy: 'scores')]
    #[ORM\JoinColumn(nullable: false)]
    public ?Evaluation $evaluation = null;

    #[ORM\ManyToOne(targetEntity: Criterion::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['evaluation:read'])]
    public ?Criterion $criterion = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    #[Groups(['evaluation:read'])]
    public int $score = 0;

    public function __construct()
    {
    }
}