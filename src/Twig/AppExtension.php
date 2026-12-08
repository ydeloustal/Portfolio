<?php

namespace App\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFilter;

final class AppExtension
{
    public function __construct(#[Autowire('%kernel.project_dir%/public')] private readonly string $publicDir)
    {
    }

    private const LANG_CLASSES = [
        'vue' => 'l-vue', 'php' => 'l-php', 'javascript' => 'l-js', 'js' => 'l-js', 'typescript' => 'l-ts',
        'python' => 'l-py', 'twig' => 'l-twig', 'html' => 'l-html', 'css' => 'l-css', 'react native' => 'l-rn',
        'react' => 'l-rn', 'c#' => 'l-cs', 'json' => 'l-json',
    ];

    private const TECH_LABELS = [
        'html' => 'HTML', 'css' => 'CSS', 'scss' => 'SCSS', 'javascript' => 'JavaScript', 'typescript' => 'TypeScript',
        'vuejs' => 'Vue.js', 'react' => 'React', 'php' => 'PHP', 'symfony' => 'Symfony', 'api-platform' => 'API Platform',
        'nodejs' => 'Node.js', 'python' => 'Python', 'rest-api' => 'API REST', 'react-native' => 'React Native',
        'sql' => 'SQL', 'mongodb' => 'MongoDB', 'git' => 'Git', 'github' => 'GitHub', 'docker' => 'Docker', 'unity' => 'Unity',
        'linux' => 'Linux', 'bash' => 'Bash', 'nuxt' => 'Nuxt', 'wordpress' => 'WordPress', 'three.js' => 'Three.js',
        'photoshop' => 'Photoshop', 'illustrator' => 'Illustrator',
    ];

    /**
     * Couches servies par une compétence, pour le repère à trois barres des groupes de compétences.
     * Liste plus stricte que Project::layers() : Unity ou Three.js ne font pas d'un groupe un groupe « interface ».
     */
    private const SKILL_LAYERS = [
        'ui' => ['html', 'css', 'javascript', 'typescript', 'vue', 'nuxt', 'react', 'svelte', 'angular'],
        'api' => ['php', 'symfony', 'api', 'node', 'python', 'wordpress', 'express', 'laravel'],
        'db' => ['sql', 'mongo', 'maria', 'postgres', 'doctrine', 'redis'],
    ];

    /** Nom lisible d'une compétence enregistrée sous forme d'identifiant (« vuejs » → « Vue.js »). */
    #[AsTwigFilter('tech_label')]
    public function techLabel(string $name): string
    {
        return self::TECH_LABELS[mb_strtolower(trim($name))] ?? $name;
    }

    /**
     * Couches couvertes par un groupe de compétences : une couche est allumée dès qu'une compétence du groupe la sert.
     *
     * @param list<string> $names
     *
     * @return list<'ui'|'api'|'db'>
     */
    #[AsTwigFilter('skill_layers')]
    public function skillLayers(array $names): array
    {
        $names = array_map(static fn (string $n) => mb_strtolower($n), $names);
        $layers = [];
        foreach (self::SKILL_LAYERS as $layer => $keywords) {
            foreach ($names as $n) {
                foreach ($keywords as $k) {
                    if (str_contains($n, $k)) {
                        $layers[] = $layer;
                        continue 3;
                    }
                }
            }
        }

        return $layers;
    }

    /** Taille lisible d'un fichier public (« 92 Ko »), ou null s'il n'existe pas en local. */
    #[AsTwigFilter('public_file_size')]
    public function publicFileSize(?string $path): ?string
    {
        if (null === $path || !str_starts_with($path, '/') || str_contains($path, '..')) {
            return null;
        }
        $file = $this->publicDir.$path;
        if (!is_file($file)) {
            return null;
        }
        $kb = (int) max(1, round(filesize($file) / 1024));

        return $kb >= 1024 ? number_format($kb / 1024, 1, ',', ' ').' Mo' : $kb.' Ko';
    }

    /**
     * Typographie française d'un texte brut, renvoyé échappé : apostrophes courbes, espaces insécables
     * avant « : ; ? ! » et autour des guillemets, nombre et unité solidaires, exposant des ordinaux (3e).
     */
    #[AsTwigFilter('typo', isSafe: ['html'])]
    public function typo(?string $text): string
    {
        return self::ordinals(htmlspecialchars(self::french((string) $text), \ENT_QUOTES | \ENT_SUBSTITUTE));
    }

    /** Même typographie appliquée au texte d'un fragment HTML (sortie Markdown), sans toucher aux balises ni au code. */
    #[AsTwigFilter('typo_html', isSafe: ['html'])]
    public function typoHtml(?string $html): string
    {
        $out = '';
        $code = 0;
        foreach (preg_split('/(<[^>]*>)/', (string) $html, -1, \PREG_SPLIT_DELIM_CAPTURE | \PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
            if ('<' === $part[0]) {
                if (preg_match('#^<(/?)(code|pre)\b#i', $part, $m)) {
                    $code = max(0, $code + ('/' === $m[1] ? -1 : 1));
                }
                $out .= $part;
            } else {
                $out .= $code > 0 ? $part : self::ordinals(self::french(str_replace(['&#039;', '&#39;'], "'", $part)));
            }
        }

        return $out;
    }

    private static function french(string $s): string
    {
        $nb = "\u{00A0}";

        return (string) preg_replace(
            ['/ ([:;?!»])/u', '/« /u', '/(\d) (semaines?|secondes?|s|Ko|Mo|janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre)\b/u'],
            [$nb.'$1', '«'.$nb, '$1'.$nb.'$2'],
            str_replace("'", '’', $s),
        );
    }

    private static function ordinals(string $s): string
    {
        return (string) preg_replace('/\b(\d{1,2})(e|er|re)(?=[\s\x{00A0}])/u', '$1<sup>$2</sup>', $s);
    }

    /** Classe CSS de la pastille de couleur d'un langage. */
    #[AsTwigFilter('lang_class')]
    public function langClass(string $lang): string
    {
        return self::LANG_CLASSES[mb_strtolower(trim($lang))] ?? 'l-other';
    }
}
