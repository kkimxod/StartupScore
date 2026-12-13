<?php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'media')]
class Media
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(type: 'string', length: 64, unique: true)]
    public string $storageKey = '';

    #[ORM\Column(type: 'string', length: 255)]
    public string $originalName = '';

    #[ORM\Column(type: 'string', length: 100)]
    public string $mimeType = '';

    #[ORM\Column(type: 'integer')]
    public int $size = 0;

    #[ORM\Column(type: 'string', length: 64)]
    public string $checksum = '';

    #[ORM\Column(type: 'integer', nullable: true)]
    public ?int $width = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    public ?int $height = null;

    #[ORM\Column(type: 'string', length: 64, nullable: true)]
    public ?string $thumbnailKey = null;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    public ?Product $product = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?User $uploadedBy = null;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}
