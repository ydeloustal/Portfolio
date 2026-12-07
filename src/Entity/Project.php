<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Index(columns: ['published', 'position'])]
#[UniqueEntity('slug')]
class Project
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank, Assert\Length(max: 120)]
    public string $title = '';

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank, Assert\Regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Slug : minuscules, chiffres et tirets.')]
    public string $slug = '';

    #[ORM\Column(length: 300)]
    #[Assert\NotBlank, Assert\Length(max: 300)]
    public string $summary = '';

    #[ORM\Column(type: 'text')]
    public string $description = '';

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $image = null;

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    #[Assert\All([new Assert\Type('string'), new Assert\Length(max: 40)])]
    public array $technologies = [];

    /**
     * Langages affichés avec une pastille de couleur (Vue, PHP, JavaScript…).
     *
     * @var list<string>
     */
    #[ORM\Column(type: 'json')]
    #[Assert\All([new Assert\Type('string'), new Assert\Length(max: 40)])]
    public array $languages = [];

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $date = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(requireTld: true)]
    public ?string $demoUrl = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url(requireTld: true)]
    public ?string $repoUrl = null;

    /** Étiquette affichée à côté du nom (SAÉ 401, Perso…). */
    #[ORM\Column(length: 40)]
    #[Assert\Length(max: 40)]
    public string $label = '';

    #[ORM\Column]
    public bool $pinned = false;

    #[ORM\Column]
    public int $position = 0;

    #[ORM\Column]
    public bool $published = true;

    /**
     * Couches de l'application travaillées sur le projet, déduites des technologies :
     * « ui » (interface), « api » (serveur) et « db » (données).
     *
     * @return list<'ui'|'api'|'db'>
     */
    public function layers(): array
    {
        $map = [
            'ui' => ['vue', 'react', 'html', 'css', 'scss', 'twig', 'javascript', 'typescript', 'dataviz', 'i18n', 'figma', 'unity'],
            'api' => ['symfony', 'api platform', 'api rest', 'rest', 'node', 'express', 'jwt', 'mcp', 'php'],
            'db' => ['sql', 'mysql', 'mariadb', 'postgres', 'mongodb', 'doctrine', 'api platform', 'sqlite'],
        ];
        $techs = array_map(static fn (string $t) => mb_strtolower($t), [...$this->technologies, ...$this->languages]);
        $layers = [];
        foreach ($map as $layer => $keywords) {
            foreach ($techs as $t) {
                foreach ($keywords as $k) {
                    if (str_contains($t, $k)) {
                        $layers[] = $layer;
                        continue 3;
                    }
                }
            }
        }

        return $layers;
    }

    public function mainUrl(): ?string
    {
        return $this->demoUrl ?? $this->repoUrl;
    }
}
