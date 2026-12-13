<?php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'api_evaluations')]
class Evaluation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['evaluation:read'])]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Startup::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['evaluation:read'])]
    public ?Startup $startup = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    #[Groups(['evaluation:read'])]
    public ?User $expert = null;

    /** draft | submitted | approved | rejected */
    #[ORM\Column(length: 20)]
    #[Groups(['evaluation:read'])]
    public string $status = 'draft';

    #[ORM\Column(type: 'text')]
    #[Groups(['evaluation:read'])]
    public string $comment = '';

    #[ORM\Column]
    #[Groups(['evaluation:read'])]
    public float $totalScore = 0.0;

    /** @var Collection<int, EvaluationScore> */
    #[ORM\OneToMany(mappedBy: 'evaluation', targetEntity: EvaluationScore::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(['evaluation:read'])]
    public Collection $scores;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['evaluation:read'])]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['evaluation:read'])]
    public \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->scores = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }
}