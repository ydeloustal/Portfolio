<?php

namespace App\Service;

/**
 * Couleurs d'un projet, calculées à partir de la seule couleur choisie dans l'admin :
 * un aplat (surface), le texte posé dessus (ink) et un accent lisible sur le fond des pages.
 * Le contraste est vérifié ici : quelle que soit la couleur choisie, les textes restent lisibles (WCAG AA).
 */
final class Palette
{
    /** Fond le plus défavorable de chaque thème : gris des pages en clair, feuille en sombre (assets/styles/app.css). */
    private const PAGE = ['light' => '#f1f1f3', 'dark' => '#1f2024'];
    private const NEUTRAL = '#8a8a93';

    /** @return array{light: array{surface: string, ink: string, accent: string}, dark: array{surface: string, ink: string, accent: string}} */
    public static function of(string $color): array
    {
        $c = preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : self::NEUTRAL;
        $light = self::until($c, '#ffffff', static fn (string $x) => self::luminance($x) >= 0.7);
        $dark = self::until($c, '#101114', static fn (string $x) => self::luminance($x) <= 0.035);

        return [
            'light' => ['surface' => $light, 'ink' => self::until($c, '#000000', static fn (string $x) => self::contrast($x, $light) >= 7), 'accent' => self::readable($c, 'light')],
            'dark' => ['surface' => $dark, 'ink' => self::until($c, '#ffffff', static fn (string $x) => self::contrast($x, $dark) >= 7), 'accent' => self::readable($c, 'dark')],
        ];
    }

    /**
     * Règles CSS de plusieurs projets, à placer dans une balise <style> : [data-p="slug"] donne --surf, --si et --t.
     *
     * @param iterable<string, string> $colors slug => couleur
     */
    public static function css(iterable $colors): string
    {
        $css = '';
        foreach ($colors as $slug => $color) {
            foreach (self::of($color) as $theme => $p) {
                $css .= \sprintf('%s[data-p="%s"]{--surf:%s;--si:%s;--t:%s}', 'dark' === $theme ? ':root[data-theme=dark] ' : '', preg_replace('/[^a-z0-9-]/', '', $slug), $p['surface'], $p['ink'], $p['accent']);
            }
        }

        return $css;
    }

    public static function contrast(string $a, string $b): float
    {
        $l = [self::luminance($a), self::luminance($b)];

        return (max($l) + 0.05) / (min($l) + 0.05);
    }

    private static function readable(string $c, string $theme): string
    {
        return self::until($c, 'light' === $theme ? '#000000' : '#ffffff', static fn (string $x) => self::contrast($x, self::PAGE[$theme]) >= 4.6);
    }

    /** Mélange $from vers $to par petits pas, et s'arrête à la première teinte qui convient. */
    private static function until(string $from, string $to, \Closure $ok): string
    {
        [$a, $b] = [self::rgb($from), self::rgb($to)];
        for ($i = 0; $i <= 50; ++$i) {
            $mix = vsprintf('#%02x%02x%02x', array_map(static fn (int $x, int $y) => (int) round($x + ($y - $x) * $i / 50), $a, $b));
            if ($ok($mix)) {
                return $mix;
            }
        }

        return $to;
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(static fn (int $v) => ($v /= 255) <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, self::rgb($hex));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hex): array
    {
        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }
}
