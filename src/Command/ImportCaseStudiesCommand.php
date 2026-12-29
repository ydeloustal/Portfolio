<?php

namespace App\Command;

use App\Entity\Project;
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

/**
 * À lancer une fois après la mise en ligne de la refonte. Ne remplit que les champs encore vides et ne remplace
 * les captures que si aucune n'a été ajoutée depuis l'admin : relançable sans rien écraser. Tout est journalisé.
 */
#[AsCommand(name: 'app:import-case-studies', description: 'Remplit les études de cas et les captures des projets (data/etudes)')]
final class ImportCaseStudiesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CrudService $crud,
        private readonly UploadService $uploads,
        private readonly Actor $actor,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Montre ce qui changerait, sans rien enregistrer');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $this->actor->as('import');
        $dir = $this->projectDir.'/data/etudes';
        foreach (require $dir.'/contenu.php' as $slug => $content) {
            $project = $this->em->getRepository(Project::class)->findOneBy(['slug' => $slug]);
            if (!$project) {
                $io->writeln("<comment>$slug</comment> : absent de la base, ignoré");
                continue;
            }
            $current = $this->crud->normalize('projects', $project);
            $new = [];
            foreach (['tagline', 'problem', 'role', 'choices', 'difficulty', 'result', 'demoUrl'] as $field) {
                if (isset($content[$field]) && '' === (string) $current[$field]) {
                    $new[$field] = $content[$field];
                }
            }
            if (isset($new['demoUrl'], $content['embed'])) {
                $new['embed'] = $content['embed'];
            }
            if (isset($content['color']) && $content['color'][0] === strtolower($project->color)) {
                $new['color'] = $content['color'][1];
            }
            if (isset($content['shots']) && null === $project->screens) {
                $new['screens'] = [];
                foreach ($content['shots'] as $file => $label) {
                    $src = $input->getOption('dry-run') ? '/uploads/'.$file.'.webp' : $this->uploads->storeLocal("$dir/captures/$file.webp");
                    if (!isset($new['image'])) {
                        $new['image'] = $src;
                    } else {
                        $new['screens'][] = ['src' => $src, 'label' => $label];
                    }
                }
            }
            $io->writeln(\sprintf('<info>%s</info> : %s', $slug, $new ? implode(', ', array_keys($new)) : 'rien à faire'));
            if ($new && !$input->getOption('dry-run')) {
                $this->crud->update('projects', $project, $new);
            }
        }

        return Command::SUCCESS;
    }
}
