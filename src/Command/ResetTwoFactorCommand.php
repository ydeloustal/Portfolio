<?php

namespace App\Command;

use App\Entity\User;
use App\Service\Actor;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Totp\TotpAuthenticatorInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/** Nouvelle clé de double authentification, envoyée uniquement par email à l'adresse du compte (jamais affichée). */
#[AsCommand(name: 'app:admin:reset-2fa', description: 'Remplace la clé TOTP du compte admin et l\'envoie à son adresse email')]
final class ResetTwoFactorCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TotpAuthenticatorInterface $totp,
        private readonly MailerInterface $mailer,
        private readonly AuditLogger $audit,
        private readonly Actor $actor,
        #[Autowire('%env(APP_MAIL_FROM)%')] private readonly string $from,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => (string) $input->getArgument('email')]);
        if (!$user instanceof User) {
            $io->error('Aucun compte avec cette adresse.');

            return Command::FAILURE;
        }
        $user->totpSecret = $this->totp->generateSecret();
        $this->mailer->send((new Email())
            ->from(new Address($this->from, 'Portfolio'))
            ->to($user->email)
            ->subject('[Portfolio] Nouvelle clé de double authentification')
            ->text("Bonjour,\n\nVoici la nouvelle clé de double authentification de l'administration du portfolio. L'ancienne ne fonctionne plus.\n\n"
                ."Dans votre application (Google Authenticator, Microsoft Authenticator…) : Ajouter un compte → Saisir une clé de configuration.\n"
                ."  Nom du compte : Portfolio\n  Clé : ".$user->totpSecret."\n  Type : basé sur l'heure\n\n"
                ."Ou touchez ce lien depuis le téléphone qui a l'application :\n".$this->totp->getQRContent($user)."\n\n"
                ."Supprimez cet email une fois la clé ajoutée.\n"));
        $this->actor->as('console');
        $this->audit->log('reset_2fa', 'user', $user->id);
        $this->em->flush();
        $io->success('Nouvelle clé envoyée à '.$user->email.'.');

        return Command::SUCCESS;
    }
}
