<?php

namespace App\Command;

use App\Entity\Project;
use App\Service\ImageVariants;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Pour les images envoyées avant cette version ; les suivantes sont préparées à l'envoi. Relançable sans risque. */
#[AsCommand(name: 'app:images:variants', description: 'Crée les tailles réduites des captures de projets')]
final class ImageVariantsCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly ImageVariants $variants)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $n = 0;
        foreach ($this->em->getRepository(Project::class)->findAll() as $p) {
            foreach (array_filter([$p->image, ...array_column($p->screens ?? [], 'src')]) as $path) {
                $n += $this->variants->generate($path);
            }
        }
        $output->writeln("$n image(s) créée(s).");

        return Command::SUCCESS;
    }
}
