<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Message reçu via le formulaire de contact. */
#[ORM\Entity]
#[ORM\Index(columns: ['created_at'])]
class Message
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Indiquez votre nom.'), Assert\Length(max: 120)]
    public string $name = '';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Adresse email invalide.'), Assert\Email(message: 'Adresse email invalide.'), Assert\Length(max: 180)]
    public string $email = '';

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Le message est vide.'), Assert\Length(max: 5000)]
    public string $body = '';

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $readAt = null;

    #[ORM\Column]
    public bool $archived = false;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }
}
