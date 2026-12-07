<?php

namespace App\Command;

use App\Service\ApplicationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

/** Récapitulatif quotidien des relances (à lancer par cron chaque matin). */
#[AsCommand(name: 'app:followups:digest', description: 'Envoie par email la liste des candidatures à relancer')]
final class FollowUpDigestCommand extends Command
{
    public function __construct(
        private readonly ApplicationService $applications,
        private readonly MailerInterface $mailer,
        #[Autowire('%env(APP_CONTACT_TO)%')] private readonly string $to,
        #[Autowire('%env(APP_MAIL_FROM)%')] private readonly string $from,
        #[Autowire('%env(DEFAULT_URI)%')] private readonly string $baseUrl,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Affiche sans envoyer');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $due = $this->applications->dueFollowUps();
        if (!$due) {
            $output->writeln('Aucune relance due.');

            return Command::SUCCESS;
        }
        $lines = array_map(fn ($a) => \sprintf('- %s (relance prévue le %s) : %s/admin/candidatures/%d', $a->label(), $a->nextFollowUpAt?->format('d/m/Y'), rtrim($this->baseUrl, '/'), $a->id), $due);
        $text = \sprintf("%d candidature(s) à relancer aujourd'hui :\n\n%s\n", \count($due), implode("\n", $lines));
        if ($input->getOption('dry-run')) {
            $output->writeln($text);

            return Command::SUCCESS;
        }
        $this->mailer->send((new Email())->from($this->from)->to($this->to)->subject(\sprintf('[Portfolio] %d relance(s) à faire', \count($due)))->text($text));
        $output->writeln(\count($due).' relance(s) envoyée(s) par email.');

        return Command::SUCCESS;
    }
}
