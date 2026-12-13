<?php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ORM\Table(name: 'api_reviews')]
class Review
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['review:read'])]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Startup::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Startup $startup = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?User $user = null;

    #[ORM\Column]
    #[Groups(['review:read'])]
    public int $rating = 5;

    #[ORM\Column(type: 'text')]
    #[Groups(['review:read'])]
    public string $text = '';

    /** pending | approved | rejected */
    #[ORM\Column(length: 20)]
    #[Groups(['review:read'])]
    public string $status = 'pending';

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['review:read'])]
    public \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}
