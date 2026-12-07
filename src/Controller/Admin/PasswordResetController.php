<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Security\PasswordResetLink;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** « Mot de passe oublié » : lien valable 30 minutes envoyé à l'adresse du compte. La double authentification reste demandée ensuite. */
final class PasswordResetController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PasswordResetLink $links,
    ) {
    }

    #[Route('/admin/login/reset', name: 'admin_reset_request', methods: ['GET', 'POST'])]
    public function request(
        Request $request,
        MailerInterface $mailer,
        LoggerInterface $logger,
        #[Autowire(service: 'limiter.password_reset')] RateLimiterFactory $limiter,
        #[Autowire('%env(APP_MAIL_FROM)%')] string $from,
    ): Response {
        $sent = false;
        $error = null;
        if ($request->isMethod('POST')) {
            $email = mb_strtolower(trim((string) $request->request->get('email')));
            if (!$this->isCsrfTokenValid('password_reset', (string) $request->request->get('_token'))) {
                $error = 'Session expirée, rechargez la page.';
            } elseif (!$limiter->create($request->getClientIp() ?? 'anon')->consume()->isAccepted()) {
                $error = 'Trop de demandes. Réessayez dans une heure.';
            } else {
                $user = '' === $email ? null : $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
                if ($user instanceof User) {
                    $url = $this->generateUrl('admin_reset', ['token' => $this->links->create($user)], UrlGeneratorInterface::ABSOLUTE_URL);
                    try {
                        $mailer->send((new Email())
                            ->from(new Address($from, 'Portfolio'))
                            ->to($user->email)
                            ->subject('[Portfolio] Réinitialisation du mot de passe')
                            ->text("Bonjour,\n\nPour choisir un nouveau mot de passe d'administration, ouvrez ce lien (valable 30 minutes, une seule fois) :\n\n".$url."\n\nLa double authentification restera demandée à la connexion.\nSi vous n'êtes pas à l'origine de cette demande, ignorez cet email : rien ne change.\n"));
                    } catch (\Throwable $e) {
                        $logger->error('Envoi du lien de réinitialisation impossible', ['exception' => $e]);
                    }
                }
                // Même réponse que l'adresse existe ou non, pour ne pas révéler le compte.
                $sent = true;
            }
        }

        return $this->render('admin/reset_request.html.twig', ['sent' => $sent, 'error' => $error]);
    }

    #[Route('/admin/login/reset/{token}', name: 'admin_reset', requirements: ['token' => '[0-9a-f.]+'], methods: ['GET', 'POST'])]
    public function reset(string $token, Request $request, UserPasswordHasherInterface $hasher, AuditLogger $audit): Response
    {
        $user = $this->links->verify($token);
        if (!$user) {
            return $this->render('admin/reset.html.twig', ['invalid' => true, 'error' => null], new Response('', Response::HTTP_GONE));
        }
        $error = null;
        if ($request->isMethod('POST')) {
            $password = (string) $request->request->get('password');
            if (!$this->isCsrfTokenValid('password_reset_'.$user->id, (string) $request->request->get('_token'))) {
                $error = 'Session expirée, rechargez la page.';
            } elseif (mb_strlen($password) < 12) {
                $error = 'Le mot de passe doit faire au moins 12 caractères.';
            } elseif ($password !== (string) $request->request->get('confirm')) {
                $error = 'Les deux mots de passe ne sont pas identiques.';
            } else {
                $user->password = $hasher->hashPassword($user, $password);
                $audit->log('password_reset', 'user', $user->id);
                $this->em->flush();
                $this->addFlash('login', 'Mot de passe changé. Connectez-vous, puis saisissez votre code de double authentification.');

                return $this->redirectToRoute('admin_login');
            }
        }

        return $this->render('admin/reset.html.twig', ['invalid' => false, 'error' => $error, 'user' => $user, 'token' => $token]);
    }
}
