<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * `foydalanuvchilar` jadvali. Eski PHP loyihadagi bazaga to'g'ridan-to'g'ri ulanadi,
 * shuning uchun jadval va ustun nomlari o'zgartirilmagan.
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'foydalanuvchilar')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const ROLES = ['student', 'teacher', 'admin', 'super_admin'];
    public const STATUSES = ['active', 'pending', 'blocked'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER, options: ['unsigned' => true])]
    private ?int $id = null;

    #[ORM\Column(name: 'ism', length: 100)]
    private string $ism = '';

    #[ORM\Column(name: 'familiya', length: 100)]
    private string $familiya = '';

    #[ORM\Column(name: 'elektron_pochta', length: 190, unique: true)]
    private string $email = '';

    #[ORM\Column(name: 'parol_xeshi', length: 255)]
    private string $password = '';

    #[ORM\Column(name: 'rol', length: 20)]
    private string $rol = 'student';

    #[ORM\Column(name: 'holat', length: 20)]
    private string $holat = 'active';

    #[ORM\Column(name: 'yaratilgan_vaqt', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $yaratilganVaqt;

    public function __construct()
    {
        $this->yaratilganVaqt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getIsm(): string { return $this->ism; }
    public function setIsm(string $ism): static { $this->ism = $ism; return $this; }

    public function getFamiliya(): string { return $this->familiya; }
    public function setFamiliya(string $familiya): static { $this->familiya = $familiya; return $this; }

    public function getFullName(): string { return trim($this->ism . ' ' . $this->familiya); }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): static { $this->email = mb_strtolower(trim($email)); return $this; }

    public function getPassword(): string { return $this->password; }
    public function setPassword(string $hash): static { $this->password = $hash; return $this; }

    public function getRol(): string { return $this->rol; }
    public function setRol(string $rol): static { $this->rol = $rol; return $this; }

    public function getHolat(): string { return $this->holat; }
    public function setHolat(string $holat): static { $this->holat = $holat; return $this; }

    public function getYaratilganVaqt(): \DateTimeImmutable { return $this->yaratilganVaqt; }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return ['ROLE_USER', 'ROLE_' . strtoupper($this->rol)];
    }

    public function eraseCredentials(): void
    {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'ism' => $this->ism,
            'familiya' => $this->familiya,
            'fullName' => $this->getFullName(),
            'email' => $this->email,
            'rol' => $this->rol,
            'holat' => $this->holat,
            'yaratilganVaqt' => $this->yaratilganVaqt->format(\DATE_ATOM),
        ];
    }
}
