<?php
declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'api_users')]
class User
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['user:read'])]
    public ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Groups(['user:read'])]
    public string $name = '';

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank, Assert\Email]
    #[Groups(['user:read'])]
    public string $email = '';

    /** Пароль никогда не попадает в JSON: у свойства нет группы сериализации. */
    #[ORM\Column(length: 255)]
    public string $password = '';

    #[ORM\Column(length: 20)]
    #[Groups(['user:read'])]
    public string $role = 'user';

    #[ORM\Column(type: 'datetime_immutable')]
    #[Groups(['user:read'])]
    public \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}
