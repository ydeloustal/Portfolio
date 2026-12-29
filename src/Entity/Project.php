<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\HasLifecycleCallbacks]
#[ORM\Index(columns: ['published', 'position'])]
#[UniqueEntity('slug')]
class Project
{
    /** Type de projet : il choisit le repère de la vignette et l'aperçu de la fenêtre. */
    public const KINDS = [
        'web' => 'Site web',
        'mobile' => 'Application mobile',
        'interactive' => 'Expérience interactive',
        'terminal' => 'Programme en terminal',
    ];

    /** Projets dont l'aperçu est reproduit en JavaScript (assets/previews/emulators.js). */
    public const EMULATED = ['task-simulator', 'calculatrice', 'guess-the-number'];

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

    #[ORM\Column(length: 20, options: ['default' => 'web'])]
    #[Assert\Choice(choices: ['web', 'mobile', 'interactive', 'terminal'], message: 'Type inconnu.')]
    public string $kind = 'web';

    /** Couleur du projet (#rrggbb) : teinte de la vignette, de la fenêtre et de la page. */
    #[ORM\Column(length: 7, options: ['default' => ''])]
    #[Assert\Regex('/^(#[0-9a-fA-F]{6})?$/', message: 'Couleur au format #rrggbb.')]
    public string $color = '';

    /** Phrase d'aide affichée sous l'aperçu interactif (comment s'en servir). */
    #[ORM\Column(length: 200, options: ['default' => ''])]
    #[Assert\Length(max: 200)]
    public string $previewNote = '';

    /** Une phrase qui dit à quoi sert le projet : accueil, liste des projets, description pour les moteurs de recherche. */
    #[ORM\Column(length: 160, options: ['default' => ''])]
    #[Assert\Length(max: 160)]
    public string $tagline = '';

    /** Étude de cas : le rôle tenu et la taille de l'équipe, puis problème, choix, difficulté et résultat. */
    #[ORM\Column(length: 300, options: ['default' => ''])]
    #[Assert\Length(max: 300)]
    public string $role = '';

    #[ORM\Column(length: 600, options: ['default' => ''])]
    #[Assert\Length(max: 600)]
    public string $problem = '';

    #[ORM\Column(length: 600, options: ['default' => ''])]
    #[Assert\Length(max: 600)]
    public string $choices = '';

    #[ORM\Column(length: 600, options: ['default' => ''])]
    #[Assert\Length(max: 600)]
    public string $difficulty = '';

    #[ORM\Column(length: 600, options: ['default' => ''])]
    #[Assert\Length(max: 600)]
    public string $result = '';

    /**
     * Autres captures, dans l'ordre : elles défilent dans la fenêtre quand le projet ne s'essaie pas en ligne.
     * La première en hauteur sert d'écran de téléphone sur l'accueil.
     *
     * @var list<array{src: string, label: string}>|null
     */
    #[ORM\Column(type: 'json', nullable: true)]
    public ?array $screens = null;

    /** Faux si le site en ligne refuse de s'afficher dans un cadre (X-Frame-Options) ou n'y montrerait rien d'utile. */
    #[ORM\Column(options: ['default' => true])]
    public bool $embed = true;

    #[ORM\Column(nullable: true)]
    public ?\DateTimeImmutable $updatedAt = null;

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

    #[ORM\PrePersist, ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /** Phrase d'accroche, ou à défaut la première phrase du résumé. */
    public function pitch(): string
    {
        return '' !== $this->tagline ? $this->tagline : (string) preg_replace('/(?<=[.!?])\s.*$/su', '', $this->summary);
    }

    /**
     * Étude de cas : seules les parties remplies, dans l'ordre de lecture.
     *
     * @return array<string, string> titre => texte
     */
    public function caseStudy(): array
    {
        return array_filter([
            'Le problème' => $this->problem,
            'Mon rôle' => $this->role,
            'Mes choix' => $this->choices,
            'La difficulté' => $this->difficulty,
            'Le résultat' => $this->result,
        ], static fn (string $t) => '' !== $t);
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? self::KINDS['web'];
    }

    /** Couleur de teinte, avec un gris neutre si aucune n'est définie. */
    public function tint(): string
    {
        return '' !== $this->color ? $this->color : '#8a8a93';
    }

    /**
     * Ce que montre l'onglet « Aperçu » de la fenêtre du projet :
     * « emulator » pour les programmes reproduits dans la page (assets/previews), « frame » pour le site
     * en ligne dans un cadre, sinon « cover », la capture.
     *
     * @return 'emulator'|'frame'|'cover'
     */
    public function previewMode(): string
    {
        if (\in_array($this->slug, self::EMULATED, true)) {
            return 'emulator';
        }

        return $this->embed && null !== $this->demoUrl && \in_array($this->kind, ['web', 'interactive', 'mobile'], true) ? 'frame' : 'cover';
    }

    /** Le même mot partout : « Essayer » si le projet fonctionne dans la fenêtre, « Voir » s'il n'y a que des captures. */
    public function previewVerb(): string
    {
        return 'cover' === $this->previewMode() ? 'Voir' : 'Essayer';
    }
}
