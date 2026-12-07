<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Interlocuteur dans une entreprise. */
#[ORM\Entity]
class Contact
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    public ?Company $company = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank, Assert\Length(max: 160)]
    public string $name = '';

    #[ORM\Column(length: 120, nullable: true)]
    public ?string $role = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email]
    public ?string $email = null;

    #[ORM\Column(length: 40, nullable: true)]
    public ?string $phone = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(requireTld: true)]
    public ?string $linkedinUrl = null;
}
