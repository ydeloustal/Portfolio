<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Lettre générée pour une candidature. */
#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
class Letter
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Application $application;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?LetterTemplate $template = null;

    /** @var array<string, string> */
    #[ORM\Column(type: 'json')]
    public array $variables = [];

    #[ORM\Column(length: 255)]
    public string $subject = '';

    #[ORM\Column(type: 'text')]
    public string $body = '';

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column]
    public \DateTimeImmutable $updatedAt;

    public function __construct(Application $application)
    {
        $this->application = $application;
        $this->createdAt = $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
