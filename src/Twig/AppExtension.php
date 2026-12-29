<?php

namespace App\Twig;

use App\Entity\Profile;
use App\Entity\Project;
use App\Security\CspNonce;
use App\Service\ImageVariants;
use App\Service\Palette;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

final class AppExtension
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public')] private readonly string $publicDir,
        private readonly CspNonce $nonce,
        private readonly ImageVariants $images,
        private readonly EntityManagerInterface $em,
    ) {
    }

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

    #[AsTwigFunction('csp_nonce')]
    public function cspNonce(): string
    {
        return $this->nonce->get();
    }

    /** Profil public, pour les pages qui ne passent pas par SiteController (404). */
    #[AsTwigFunction('site_profile')]
    public function siteProfile(): Profile
    {
        return $this->em->getRepository(Profile::class)->findOneBy([], ['id' => 'ASC']) ?? new Profile();
    }

    /**
     * Couleurs des projets d'une page, à écrire dans une balise <style> portant le nonce.
     *
     * @param iterable<Project> $projects
     */
    #[AsTwigFunction('palette_css', isSafe: ['html'])]
    public function paletteCss(iterable $projects): string
    {
        $colors = [];
        foreach ($projects as $p) {
            $colors[$p->slug] = $p->color;
        }

        return Palette::css($colors);
    }

    /** @return array{src: string, srcset: string, width: int, height: int}|null */
    #[AsTwigFunction('image')]
    public function image(?string $path): ?array
    {
        return null === $path ? null : $this->images->describe($path);
    }

    /**
     * Captures d'un projet, séparées en « larges » (ordinateur) et « hautes » (téléphone).
     *
     * @return array{wide: list<array{src: string, srcset: string, width: int, height: int, label: string}>, tall: list<array{src: string, srcset: string, width: int, height: int, label: string}>}
     */
    #[AsTwigFunction('project_shots')]
    public function shots(Project $p): array
    {
        $out = ['wide' => [], 'tall' => []];
        foreach ([['src' => (string) $p->image, 'label' => 'Vue d’ensemble'], ...($p->screens ?? [])] as $s) {
            if ($img = $this->images->describe($s['src'])) {
                $out[$img['height'] > $img['width'] ? 'tall' : 'wide'][] = $img + ['label' => $s['label']];
            }
        }

        return $out;
    }

    /**
     * Projets où l'on peut vérifier un groupe de compétences : les plus concernés, dans l'ordre d'affichage du site.
     *
     * @param list<string>  $names
     * @param list<Project> $projects
     *
     * @return list<Project>
     */
    #[AsTwigFunction('seen_in')]
    public function seenIn(array $names, array $projects, int $max = 3): array
    {
        $key = static function (string $n): string {
            $n = (string) preg_replace('/[^a-z0-9#]/', '', mb_strtolower($n));

            return ['vue' => 'vuejs', 'restapi' => 'apirest', 'rest' => 'apirest', 'mariadb' => 'sql', 'mysql' => 'sql', 'sqlite' => 'sql', 'postgresql' => 'sql'][$n] ?? $n;
        };
        $wanted = array_map($key, $names);
        $score = [];
        foreach ($projects as $i => $p) {
            // « HTML/CSS » compte pour les deux.
            $techs = array_merge(...array_map(static fn (string $t) => array_map($key, explode('/', $t)), [...$p->technologies, ...$p->languages, '']));
            $score[$i] = \count(array_intersect($wanted, array_unique($techs)));
        }
        $score = array_filter($score);
        arsort($score); // tri stable : à égalité, l'ordre d'affichage des projets est gardé

        $best = \array_slice(array_keys($score), 0, $max);
        sort($best);

        return array_map(static fn (int $i) => $projects[$i], $best);
    }

    /**
     * Semaines d'une période écrite en français (« 12 avril → 2 août 2027 »), comptées par mois de début de semaine.
     *
     * @return array<string, int>|null null si le texte ne contient pas deux dates lisibles
     */
    #[AsTwigFunction('period_weeks')]
    public function periodWeeks(string $period): ?array
    {
        $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $text = (string) preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $period);
        $re = '(\d{1,2})(?:er)? ('.implode('|', $months).')(?: (\d{4}))?';
        if (!preg_match("/$re.*?$re/iu", $text, $m) || '' === ($m[6] ?? '')) {
            return null;
        }
        $date = static fn (string $d, string $month, string $y) => new \DateTimeImmutable(\sprintf('%d-%02d-%02d', $y, 1 + (int) array_search(mb_strtolower($month), $months, true), $d));
        $from = $date($m[1], $m[2], $m[3] ?: $m[6]);
        $weeks = intdiv((int) $from->diff($date($m[4], $m[5], $m[6]))->format('%r%a'), 7);
        if ($weeks < 1 || $weeks > 60) {
            return null;
        }
        $out = [];
        for ($i = 0; $i < $weeks; ++$i) {
            $month = $months[(int) $from->modify("+$i weeks")->format('n') - 1];
            $out[$month] = ($out[$month] ?? 0) + 1;
        }

        return $out;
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
            ['/ ([:;?!»%])/u', '/« /u', '/(\d) (semaines?|secondes?|s|Ko|Mo|janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre)\b/u'],
            [$nb.'$1', '«'.$nb, '$1'.$nb.'$2'],
            // « reste-t-il » ne se coupe pas en fin de ligne (gluon de mots après chaque trait d'union)
            preg_replace('/-t-(ils?|elles?|on)\b/u', "-\u{2060}t-\u{2060}$1", str_replace("'", '’', $s)) ?? $s,
        );
    }

    private static function ordinals(string $s): string
    {
        return (string) preg_replace('/\b(\d{1,2})(e|er|re)(?=[\s\x{00A0}])/u', '$1<sup>$2</sup>', $s);
    }

    /** « Développeur web » au milieu d'une phrase : « développeur web ». */
    #[AsTwigFilter('lcfirst')]
    public function lcfirst(string $s): string
    {
        return mb_strtolower(mb_substr($s, 0, 1)).mb_substr($s, 1);
    }
}
