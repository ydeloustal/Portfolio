<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Modèle de lettre de motivation avec variables {{entreprise}}, {{poste}}… */
#[ORM\Entity]
class LetterTemplate
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank, Assert\Length(max: 120)]
    public string $name = '';

    #[ORM\Column(length: 255)]
    #[Assert\Length(max: 255)]
    public string $subject = '';

    /** Corps en HTML simple (paragraphes, gras, listes). */
    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    public string $body = '';

    #[ORM\Column]
    public bool $isDefault = false;
}
