<?php

namespace App\Command;

use App\Entity\AuditLog;
use App\Entity\Message;
use App\Service\Actor;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/** Tient la promesse de la page Confidentialité : 3 ans au plus, puis plus rien (à lancer par cron chaque mois). */
#[AsCommand(name: 'app:messages:purge', description: 'Supprime les messages de contact de plus de 3 ans et leurs traces dans le journal')]
final class PurgeMessagesCommand extends Command
{
    private const PERSONAL = ['name', 'email', 'body'];

    public function __construct(private readonly EntityManagerInterface $em, private readonly AuditLogger $audit, private readonly Actor $actor)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Compte sans rien supprimer');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->actor->as('purge');
        $old = $this->em->createQuery('SELECT m FROM '.Message::class.' m WHERE m.createdAt < :limit')->setParameter('limit', new \DateTimeImmutable('-3 years'))->getResult();
        // Avant décembre 2026, supprimer un message recopiait son contenu dans le journal.
        $traces = array_filter(
            $this->em->getRepository(AuditLog::class)->findBy(['resource' => 'messages']),
            static fn (AuditLog $l) => [] !== array_intersect(self::PERSONAL, array_keys($l->changes)),
        );
        $output->writeln(\sprintf('%d message(s) de plus de 3 ans, %d entrée(s) du journal à nettoyer.', \count($old), \count($traces)));
        if ($input->getOption('dry-run')) {
            return Command::SUCCESS;
        }
        foreach ($old as $m) {
            $this->audit->log('delete', 'messages', $m->id);
            $this->em->remove($m);
        }
        foreach ($traces as $l) {
            $l->changes = array_diff_key($l->changes, array_flip(self::PERSONAL));
        }
        $this->em->flush();

        return Command::SUCCESS;
    }
}
