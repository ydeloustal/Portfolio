<?php

namespace App\Command;

use App\Entity\AuditLog;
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
 * À lancer une fois après la mise en ligne de la refonte. Ne remplit que les champs vides, ne remplace une capture que
 * si c'est encore l'ancienne, et ne repasse jamais sur un projet déjà traité (le journal en garde la trace).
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
        private readonly string $uploadDir,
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
        $dry = (bool) $input->getOption('dry-run');
        if (!$dry && !is_writable($this->uploadDir)) {
            $io->error("Impossible d'écrire dans $this->uploadDir. Sur le serveur, lancez la commande avec « sudo -u www-data ».");

            return Command::FAILURE;
        }
        foreach (require $dir.'/contenu.php' as $slug => $content) {
            $project = $this->em->getRepository(Project::class)->findOneBy(['slug' => $slug]);
            if (!$project) {
                $io->writeln("<comment>$slug</comment> : absent de la base, ignoré");
                continue;
            }
            if ($this->em->getRepository(AuditLog::class)->count(['actor' => 'import', 'action' => 'update', 'resource' => 'projects', 'resourceId' => $project->id])) {
                $io->writeln("<info>$slug</info> : déjà importé, rien à faire");
                continue;
            }
            $current = $this->crud->normalize('projects', $project);
            $new = [];
            foreach (['tagline', 'problem', 'role', 'choices', 'difficulty', 'result', 'demoUrl'] as $field) {
                if (isset($content[$field]) && '' === (string) $current[$field]) {
                    $new[$field] = $content[$field];
                }
            }
            if (isset($content['embed'])) {
                $new['embed'] = $content['embed'];
            }
            if (isset($content['color']) && $content['color'][0] === strtolower($project->color)) {
                $new['color'] = $content['color'][1];
            }
            if (isset($content['shots']) && !$project->screens) {
                $replace = \in_array($project->image, [null, $content['cover']], true);
                $shots = [];
                foreach ($content['shots'] as $file => $label) {
                    $shots[] = ['src' => $dry ? '/uploads/'.$file.'.webp' : $this->uploads->storeLocal("$dir/captures/$file.webp"), 'label' => $label];
                }
                if ($replace && $shots) {
                    $new['image'] = $shots[0]['src'];
                    $shots = \array_slice($shots, 1);
                }
                if ($shots) {
                    $new['screens'] = $shots;
                }
            }
            $io->writeln(\sprintf('<info>%s</info> : %s', $slug, $new ? implode(', ', array_keys($new)) : 'rien à faire'));
            if ($new && !$dry) {
                $this->crud->update('projects', $project, $new);
            }
        }

        return Command::SUCCESS;
    }
}
