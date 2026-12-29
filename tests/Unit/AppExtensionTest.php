<?php

namespace App\Tests\Unit;

use App\Entity\Project;
use App\Security\CspNonce;
use App\Service\ImageVariants;
use App\Twig\AppExtension;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AppExtensionTest extends TestCase
{
    private function ext(): AppExtension
    {
        return new AppExtension('/nulle-part', new CspNonce(), new ImageVariants('/nulle-part'), $this->createStub(EntityManagerInterface::class));
    }

    /** @return iterable<string, array{string, array<string, int>|null}> */
    public static function periods(): iterable
    {
        yield 'stage de 2027' => ['12 avril → 2 août 2027, 16 semaines', ['avril' => 3, 'mai' => 5, 'juin' => 4, 'juillet' => 4]];
        yield 'espaces insécables' => ["12\u{A0}avril → 2\u{A0}août 2027", ['avril' => 3, 'mai' => 5, 'juin' => 4, 'juillet' => 4]];
        yield 'à cheval sur deux ans' => ['1er décembre 2026 au 4 janvier 2027', ['décembre' => 4]];
        yield 'texte libre' => ['Dès que possible', null];
        yield 'dates inversées' => ['2 août 2027 → 12 avril 2027', null];
    }

    /** @param array<string, int>|null $expected */
    #[DataProvider('periods')]
    public function testPeriodIsCountedInWeeks(string $period, ?array $expected): void
    {
        self::assertSame($expected, $this->ext()->periodWeeks($period));
    }

    public function testSkillsPointToTheProjectsThatUseThem(): void
    {
        $make = static function (string $slug, array $techs, array $languages): Project {
            $p = new Project();
            [$p->slug, $p->technologies, $p->languages] = [$slug, $techs, $languages];

            return $p;
        };
        $projects = [$make('jeu', ['Unity'], ['C#']), $make('api', ['Symfony', 'MariaDB'], ['PHP']), $make('site', ['HTML/CSS', 'API REST'], ['Vue'])];
        $slugs = fn (array $names) => array_map(static fn (Project $p) => $p->slug, $this->ext()->seenIn($names, $projects));
        self::assertSame(['api', 'site'], $slugs(['vuejs', 'css', 'rest-api', 'php']), 'Ordre du site, même si le second est plus concerné');
        self::assertSame(['site'], array_map(static fn (Project $p) => $p->slug, $this->ext()->seenIn(['vuejs', 'css', 'php'], $projects, 1)), 'Les plus concernés sont gardés');
        self::assertSame(['site'], $slugs(['vuejs', 'css']));
        self::assertSame([], $slugs(['photoshop']));
    }

    public function testInvertedQuestionsAreNotCutAtTheEndOfALine(): void
    {
        $j = "\u{2060}";
        self::assertSame("reste-{$j}t-{$j}il, peut-être", $this->ext()->typo('reste-t-il, peut-être'));
    }
}
