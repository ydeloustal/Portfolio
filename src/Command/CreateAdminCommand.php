<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-admin', description: 'Crée ou met à jour le compte admin (mot de passe + double authentification TOTP)')]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly TotpAuthenticatorInterface $totp,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED)
            ->addOption('password-env', null, InputOption::VALUE_REQUIRED, 'Lire le mot de passe dans cette variable d\'environnement (sinon demandé)')
            ->addOption('keep-2fa', null, InputOption::VALUE_NONE, 'Conserver le secret TOTP existant');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = (string) $input->getArgument('email');
        $env = $input->getOption('password-env');
        $password = $env ? (string) getenv((string) $env) : (string) $io->askHidden('Mot de passe (12 caractères minimum)');
        if (mb_strlen($password) < 12) {
            $io->error('Mot de passe trop court (12 caractères minimum).');

            return Command::FAILURE;
        }
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]) ?? new User();
        $user->email = $email;
        $user->roles = ['ROLE_ADMIN'];
        $user->password = $this->hasher->hashPassword($user, $password);
        if (!$input->getOption('keep-2fa') || null === $user->totpSecret) {
            $user->totpSecret = $this->totp->generateSecret();
        }
        $this->em->persist($user);
        $this->em->flush();

        $io->success("Compte admin prêt : $email");
        $io->writeln('Ajoutez ce compte dans votre application d\'authentification (Google Authenticator, Aegis, 1Password…) :');
        $io->writeln('  Clé secrète : <info>'.$user->totpSecret.'</info>');
        $io->writeln('  Lien otpauth : '.$this->totp->getQRContent($user));

        return Command::SUCCESS;
    }
}
