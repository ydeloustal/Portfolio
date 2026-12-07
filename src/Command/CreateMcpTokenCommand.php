<?php

namespace App\Command;

use App\Service\Actor;
use App\Service\TokenService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/** Crée un jeton MCP et écrit uniquement le jeton en clair sur la sortie (pour le passer à un script sans l'afficher). */
#[AsCommand(name: 'app:mcp:create-token', description: 'Crée un jeton MCP (affiché une seule fois)')]
final class CreateMcpTokenCommand extends Command
{
    public function __construct(private readonly TokenService $tokens, private readonly Actor $actor)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('name', InputArgument::REQUIRED, 'Nom du jeton (ex. « Claude Code PC »)')
            ->addOption('scope', null, InputOption::VALUE_REQUIRED, 'read ou write', 'read')
            ->addOption('days', null, InputOption::VALUE_REQUIRED, 'Durée de validité en jours', '90');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->actor->as('console');
        [, $plain] = $this->tokens->create((string) $input->getArgument('name'), (string) $input->getOption('scope'), (int) $input->getOption('days'));
        $output->writeln($plain);

        return Command::SUCCESS;
    }
}
