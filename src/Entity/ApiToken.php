<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Jeton d'accès au serveur MCP. Seule l'empreinte SHA-256 est stockée. */
#[ORM\Entity]
class ApiToken
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank, Assert\Length(max: 120)]
    public string $name = '';

    #[ORM\Column(length: 64, unique: true)]
    public string $tokenHash = '';

    /** read ou write */
    #[ORM\Column(length: 10)]
    #[Assert\Choice(choices: ['read', 'write'])]
    public string $scope = 'read';

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $lastUsedAt = null;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $revokedAt = null;

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function isValid(): bool
    {
        return null === $this->revokedAt && (null === $this->expiresAt || $this->expiresAt > new \DateTimeImmutable());
    }
}
