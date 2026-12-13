<?php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'api_criteria')]
class Criterion
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['criterion:read'])]
    public ?int $id = null;

    #[ORM\Column(length: 40, unique: true)]
    #[Assert\NotBlank]
    #[Groups(['criterion:read'])]
    public string $code = '';

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    #[Groups(['criterion:read'])]
    public string $name = '';

    #[ORM\Column(type: 'text')]
    #[Groups(['criterion:read'])]
    public string $description = '';

    #[ORM\Column]
    #[Assert\Positive]
    #[Groups(['criterion:read'])]
    public float $weight = 1.0;

    #[ORM\Column]
    #[Assert\Positive]
    #[Groups(['criterion:read'])]
    public int $maxScore = 10;

    #[ORM\Column]
    #[Groups(['criterion:read'])]
    public bool $active = true;

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['criterion:read'])]
    public \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}