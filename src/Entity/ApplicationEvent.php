<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Historique daté d'une candidature. */
#[ORM\Entity]
class ApplicationEvent
{
    public const TYPES = ['sent' => 'Envoi', 'followup' => 'Relance', 'response' => 'Réponse', 'interview' => 'Entretien', 'status' => 'Changement de statut', 'note' => 'Note'];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Application $application;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['sent', 'followup', 'response', 'interview', 'status', 'note'])]
    public string $type = 'note';

    #[ORM\Column]
    public \DateTimeImmutable $occurredAt;

    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $note = null;

    public function __construct(Application $application, string $type, ?string $note = null, ?\DateTimeImmutable $at = null)
    {
        $this->application = $application;
        $this->type = $type;
        $this->note = $note;
        $this->occurredAt = $at ?? new \DateTimeImmutable();
    }
}
