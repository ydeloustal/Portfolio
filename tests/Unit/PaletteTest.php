<?php

namespace App\Tests\Unit;

use App\Service\Palette;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PaletteTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function colors(): iterable
    {
        foreach (['#c2185b', '#c4f03c', '#5850dc', '#2fb55a', '#ef7a2c', '#c87754', '#33465a', '#14776f', '#645c44', '#000000', '#ffffff', '#ffff00', '#808080', '', 'rouge'] as $c) {
            yield '' === $c ? 'vide' : $c => [$c];
        }
    }

    /** Quelle que soit la couleur choisie dans l'admin, les textes restent lisibles (WCAG AA : 4,5). */
    #[DataProvider('colors')]
    public function testContrastIsGuaranteed(string $color): void
    {
        foreach (Palette::of($color) as $theme => $p) {
            self::assertGreaterThanOrEqual(7, Palette::contrast($p['ink'], $p['surface']), "$theme : texte sur l'aplat");
            foreach ('light' === $theme ? ['#f1f1f3', '#ffffff'] : ['#17181b', '#1f2024'] as $page) {
                self::assertGreaterThanOrEqual(4.5, Palette::contrast($p['accent'], $page), "$theme : accent sur $page");
            }
        }
    }

    public function testCssNeverLetsASlugEscape(): void
    {
        self::assertStringNotContainsString('</style>', Palette::css(['x"]{}</style><script>' => '#c2185b']));
    }
}
