<?php

namespace App\Command;

use App\Service\Actor;
use App\Service\CrudService;
use App\Service\UploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:import-legacy', description: "Reprend le contenu de l'ancien site (profil, projets, compétences, parcours, images, CV)")]
final class ImportLegacyCommand extends Command
{
    public function __construct(
        private readonly CrudService $crud,
        private readonly UploadService $uploads,
        private readonly EntityManagerInterface $em,
        private readonly Actor $actor,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Importer même si des projets existent déjà');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $this->actor->as('import');
        if (!$input->getOption('force') && $this->crud->list('projects', [], 1)['total'] > 0) {
            $io->warning('Des projets existent déjà : rien à faire (utilisez --force pour réimporter).');

            return Command::SUCCESS;
        }
        $dir = $this->projectDir.'/data/legacy';
        $seed = require $dir.'/seed.php';

        $profile = $seed['profile'];
        $profile['photoPath'] = $this->uploads->storeLocal($dir.'/photo.jpg', 'yoan-deloustal.jpg');
        $profile['cvPath'] = $this->uploads->storeLocal($dir.'/Deloustal_Yoan_CV.pdf', 'Deloustal_Yoan_CV.pdf');
        $this->crud->update('profile', $this->crud->singleton('profile'), $profile);
        if (!is_file($this->projectDir.'/public/favicon.png')) {
            copy($dir.'/icon.png', $this->projectDir.'/public/favicon.png');
        }

        foreach ($seed['projects'] as $i => $p) {
            $file = $p['image'] ? $dir.'/projects/'.$p['image'] : null;
            $p['image'] = $file && is_file($file) ? $this->uploads->storeLocal($file, 'projet-'.$p['image']) : null;
            $this->crud->create('projects', $p + ['position' => $i + 1, 'published' => true]);
        }
        $pos = 0;
        foreach ($seed['skills'] as $category => $names) {
            foreach ($names as $name) {
                $this->crud->create('skills', ['category' => $category, 'name' => $name, 'position' => ++$pos]);
            }
        }
        foreach ($seed['timeline'] as $i => $t) {
            $this->crud->create('timeline', $t + ['position' => $i + 1]);
        }
        if (0 === $this->crud->list('letter_templates', [], 1)['total']) {
            $this->crud->create('letter_templates', $seed['letter_template'] + ['isDefault' => true]);
        }
        $io->success(\sprintf('%d projets, %d compétences et %d étapes importés.', \count($seed['projects']), $pos, \count($seed['timeline'])));

        return Command::SUCCESS;
    }
}
