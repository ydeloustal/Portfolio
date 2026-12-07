<?php

namespace App\Service;

use App\Entity\Message;
use App\Exception\ValidationFailed;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** Formulaire de contact : enregistrement en base puis notification par email. */
final class MessageService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ValidatorInterface $validator,
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(APP_CONTACT_TO)%')] private readonly string $to,
        #[Autowire('%env(APP_MAIL_FROM)%')] private readonly string $from,
    ) {
    }

    public function submit(string $name, string $email, string $body): Message
    {
        $m = new Message();
        $m->name = trim($name);
        $m->email = trim($email);
        $m->body = trim($body);
        $errors = [];
        foreach ($this->validator->validate($m) as $v) {
            $errors[$v->getPropertyPath()] ??= (string) $v->getMessage();
        }
        if ($errors) {
            throw new ValidationFailed($errors);
        }
        $this->em->persist($m);
        $this->em->flush();

        try {
            $this->mailer->send((new Email())
                ->from(new Address($this->from, 'Portfolio'))
                ->to($this->to)
                ->replyTo(new Address($m->email, $m->name))
                ->subject('[Portfolio] Message de '.$m->name)
                ->text($m->body."\n\n— ".$m->name.' <'.$m->email.'>'));
        } catch (\Throwable $e) {
            // Le message reste consultable dans /admin même si l'email échoue.
            $this->logger->error('Envoi du message de contact impossible', ['exception' => $e]);
        }

        return $m;
    }

    public function markRead(Message $m, bool $read = true): void
    {
        $m->readAt = $read ? ($m->readAt ?? new \DateTimeImmutable()) : null;
        $this->em->flush();
    }
}
