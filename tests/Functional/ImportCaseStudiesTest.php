<?php

namespace App\Tests\Functional;

use App\Entity\Project;
use App\Service\CrudService;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class ImportCaseStudiesTest extends AppTestCase
{
    /** @param array<string, mixed> $fields */
    private function project(string $slug, array $fields): void
    {
        static::getContainer()->get(CrudService::class)->create('projects', $fields + ['title' => $slug, 'slug' => $slug, 'summary' => 'Résumé']);
    }

    /** @param array<string, mixed> $options */
    private function import(array $options = []): string
    {
        $tester = new CommandTester((new Application(static::$kernel))->find('app:import-case-studies'));
        $tester->execute($options);
        $tester->assertCommandIsSuccessful();
        $this->em->clear();

        return $tester->getDisplay();
    }

    private function get(string $slug): Project
    {
        return $this->em->getRepository(Project::class)->findOneBy(['slug' => $slug]) ?? throw new \LogicException($slug);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $dir = static::getContainer()->getParameter('app.upload_dir');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $this->project('moni', ['image' => '/uploads/cover-moni-65ddd5df.webp', 'color' => '#16a34a', 'demoUrl' => 'https://moni.ydeloustal.fr/']);
        $this->project('penderie', ['image' => '/uploads/ma-capture.webp', 'role' => 'Mon texte', 'color' => '#123456']);
    }

    public function testDryRunChangesNothing(): void
    {
        self::assertStringContainsString('moni : tagline, problem', $this->import(['--dry-run' => true]));
        self::assertSame('', $this->get('moni')->problem);
    }

    public function testFillsEmptyFieldsWithoutOverwritingTheAdmin(): void
    {
        $output = $this->import();
        self::assertStringContainsString('troco : absent de la base', $output);

        $moni = $this->get('moni');
        self::assertStringContainsString('linter', $moni->choices);
        self::assertSame('/uploads/moni-grand-ecran.webp', $moni->image, 'Ancienne couverture remplacée');
        self::assertCount(2, $moni->screens ?? []);
        self::assertSame('#c4f03c', $moni->color);
        self::assertSame('cover', $moni->previewMode(), 'Son serveur refuse le cadre, même si l’adresse était déjà saisie');

        $penderie = $this->get('penderie');
        self::assertSame('Mon texte', $penderie->role, 'Texte saisi dans l’admin gardé');
        self::assertSame('/uploads/ma-capture.webp', $penderie->image, 'Capture choisie dans l’admin gardée');
        self::assertCount(4, $penderie->screens ?? [], 'Les captures livrées s’ajoutent à côté');
        self::assertSame('#123456', $penderie->color);
    }

    public function testSecondRunLeavesLaterChangesAlone(): void
    {
        $this->import();
        $crud = static::getContainer()->get(CrudService::class);
        $crud->update('projects', $crud->find('projects', (int) $this->get('moni')->id), ['difficulty' => '', 'embed' => true]);
        self::assertStringContainsString('moni : déjà importé', $this->import());
        self::assertSame('', $this->get('moni')->difficulty, 'Champ vidé volontairement');
        self::assertTrue($this->get('moni')->embed);
    }

    /** Chaque capture citée existe, chaque texte tient dans son champ. */
    public function testContentIsComplete(): void
    {
        $dir = \dirname(__DIR__, 2).'/data/etudes';
        $used = [];
        foreach (require $dir.'/contenu.php' as $slug => $c) {
            self::assertLessThanOrEqual(160, mb_strlen($c['tagline']), $slug);
            foreach (['problem' => 600, 'role' => 300, 'choices' => 600, 'difficulty' => 600, 'result' => 600] as $field => $max) {
                self::assertLessThanOrEqual($max, mb_strlen($c[$field] ?? ''), "$slug : $field");
            }
            array_push($used, ...array_keys($c['shots'] ?? []));
        }
        sort($used);
        $files = array_map(static fn (string $f) => basename($f, '.webp'), glob($dir.'/captures/*.webp') ?: []);
        sort($files);
        self::assertSame($used, $files);
    }
}
