<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Profil public (une seule ligne). */
#[ORM\Entity]
class Profile
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank, Assert\Length(max: 120)]
    public string $name = '';

    #[ORM\Column(length: 60)]
    #[Assert\NotBlank, Assert\Length(max: 60)]
    public string $handle = '';

    #[ORM\Column(length: 120)]
    #[Assert\Length(max: 120)]
    public string $headline = '';

    #[ORM\Column(type: 'text')]
    public string $bio = '';

    #[ORM\Column(length: 120)]
    #[Assert\Length(max: 120)]
    public string $status = '';

    #[ORM\Column(length: 120)]
    public string $city = '';

    #[ORM\Column(length: 180)]
    #[Assert\Email]
    public string $email = '';

    #[ORM\Column(length: 40, nullable: true)]
    public ?string $phone = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(requireTld: true)]
    public ?string $githubUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(requireTld: true)]
    public ?string $linkedinUrl = null;

    /** Markdown affiché dans le bloc README. */
    #[ORM\Column(type: 'text')]
    public string $readme = '';

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $cvPath = null;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $photoPath = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    public int $yearsExperience = 0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    public int $technologiesCount = 0;

    #[ORM\Column(length: 300)]
    #[Assert\Length(max: 300)]
    public string $seoDescription = '';
}
