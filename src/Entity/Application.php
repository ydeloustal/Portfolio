<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Candidature de stage ou d'alternance. */
#[ORM\Entity]
#[ORM\Index(columns: ['status'])]
#[ORM\Index(columns: ['next_follow_up_at'])]
#[ORM\HasLifecycleCallbacks]
class Application
{
    public const STATUSES = [
        'to_apply' => 'À postuler',
        'sent' => 'Envoyée',
        'followed_up' => 'Relancée',
        'interview' => 'Entretien',
        'offer' => 'Offre',
        'accepted' => 'Acceptée',
        'rejected' => 'Refusée',
        'no_answer' => 'Sans réponse',
        'abandoned' => 'Abandonnée',
    ];
    /** Statuts pour lesquels aucune relance n'a de sens. */
    public const CLOSED = ['accepted', 'rejected', 'no_answer', 'abandoned'];
    public const TYPES = ['alternance' => 'Alternance', 'stage' => 'Stage'];
    public const SOURCES = ['linkedin' => 'LinkedIn', 'indeed' => 'Indeed', 'wttj' => 'Welcome to the Jungle', 'hellowork' => 'HelloWork', 'spontaneous' => 'Spontanée', 'network' => 'Réseau', 'school' => 'École', 'other' => 'Autre'];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Company $company = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Contact $contact = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank, Assert\Length(max: 160)]
    public string $jobTitle = '';

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['alternance', 'stage'])]
    public string $type = 'alternance';

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Url(requireTld: true)]
    public ?string $offerUrl = null;

    #[ORM\Column(length: 30)]
    #[Assert\Choice(callback: [self::class, 'sourceKeys'])]
    public string $source = 'other';

    #[ORM\Column(length: 120, nullable: true)]
    public ?string $location = null;

    #[ORM\Column(length: 60, nullable: true)]
    public ?string $remote = null;

    /** Rythme de l'alternance, ex. « 3 sem. entreprise / 1 sem. école ». */
    #[ORM\Column(length: 120, nullable: true)]
    public ?string $rhythm = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $contractStart = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $contractEnd = null;

    #[ORM\Column(length: 60, nullable: true)]
    public ?string $salary = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(callback: [self::class, 'statusKeys'])]
    public string $status = 'to_apply';

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $sentAt = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $responseAt = null;

    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $responseSummary = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $nextFollowUpAt = null;

    #[ORM\Column]
    public int $followUpCount = 0;

    /** 1 = haute, 2 = normale, 3 = basse. */
    #[ORM\Column]
    #[Assert\Range(min: 1, max: 3)]
    public int $priority = 2;

    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $notes = null;

    #[ORM\Column(length: 60, nullable: true)]
    public ?string $cvVersion = null;

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column]
    public \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->createdAt = $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function isClosed(): bool
    {
        return \in_array($this->status, self::CLOSED, true);
    }

    public function label(): string
    {
        return trim(($this->company?->name ?? 'Sans entreprise').' — '.$this->jobTitle);
    }

    /** @return list<string> */
    public static function statusKeys(): array
    {
        return array_keys(self::STATUSES);
    }

    /** @return list<string> */
    public static function sourceKeys(): array
    {
        return array_keys(self::SOURCES);
    }
}
