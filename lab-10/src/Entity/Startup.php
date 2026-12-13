<?php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'api_startups')]
class Startup
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['startup:read'])]
    public ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    #[Groups(['startup:read'])]
    public string $name = '';

    #[ORM\Column(length: 80)]
    #[Groups(['startup:read'])]
    public string $category = '';

    #[ORM\Column(type: 'text')]
    #[Groups(['startup:read'])]
    public string $description = '';

    #[ORM\Column]
    #[Groups(['startup:read'])]
    public int $foundedYear = 2020;

    #[ORM\Column(length: 255)]
    #[Groups(['startup:read'])]
    public string $website = '';

    #[ORM\Column]
    #[Groups(['startup:read'])]
    public float $score = 0.0;

    /** active | archived */
    #[ORM\Column(length: 20)]
    #[Groups(['startup:read'])]
    public string $status = 'active';

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['startup:read'])]
    public \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}
