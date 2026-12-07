<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Étape du parcours. */
#[ORM\Entity]
class TimelineItem
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank, Assert\Length(max: 160)]
    public string $title = '';

    /** Période affichée, ex. « 2024 → aujourd'hui ». */
    #[ORM\Column(length: 60)]
    #[Assert\Length(max: 60)]
    public string $period = '';

    #[ORM\Column(type: 'text')]
    public string $description = '';

    #[ORM\Column]
    public bool $current = false;

    #[ORM\Column]
    public int $position = 0;
}
