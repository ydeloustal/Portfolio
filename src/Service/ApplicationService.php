<?php

namespace App\Service;

use App\Entity\Application;
use App\Entity\ApplicationEvent;
use App\Entity\Message;
use App\Exception\ValidationFailed;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Règles métier du suivi des candidatures : historique, relances, statistiques. */
final class ApplicationService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AuditLogger $audit,
        #[Autowire('%app.followup_first_days%')] private readonly int $firstDelay = 7,
        #[Autowire('%app.followup_next_days%')] private readonly int $nextDelay = 14,
    ) {
    }

    /**
     * Enregistre un événement daté et met à jour la candidature en conséquence.
     * sent → statut « Envoyée », relance à J+7 ; followup → relance suivante à J+14 ;
     * response → date et résumé de la réponse, plus de relance ; interview → statut « Entretien ».
     */
    public function logEvent(Application $app, string $type, ?string $note = null, ?\DateTimeImmutable $at = null, ?string $newStatus = null): ApplicationEvent
    {
        if (!\array_key_exists($type, ApplicationEvent::TYPES)) {
            throw new ValidationFailed(['type' => 'Type d\'événement invalide.']);
        }
        if (null !== $newStatus && !\array_key_exists($newStatus, Application::STATUSES)) {
            throw new ValidationFailed(['status' => 'Statut invalide.']);
        }
        $at ??= new \DateTimeImmutable();
        $day = $at->setTime(0, 0);
        $event = new ApplicationEvent($app, $type, $note, $at);
        $this->em->persist($event);

        switch ($type) {
            case 'sent':
                $app->sentAt = $day;
                $app->status = 'sent';
                $app->nextFollowUpAt = $day->modify("+{$this->firstDelay} days");
                break;
            case 'followup':
                ++$app->followUpCount;
                if (\in_array($app->status, ['to_apply', 'sent'], true)) {
                    $app->status = 'followed_up';
                }
                $app->nextFollowUpAt = $day->modify("+{$this->nextDelay} days");
                break;
            case 'response':
                $app->responseAt = $day;
                $app->responseSummary = $note ?? $app->responseSummary;
                $app->nextFollowUpAt = null;
                break;
            case 'interview':
                $app->status = 'interview';
                $app->nextFollowUpAt = null;
                break;
        }
        if (null !== $newStatus) {
            $app->status = $newStatus;
        }
        if ($app->isClosed()) {
            $app->nextFollowUpAt = null;
        }
        $app->touch();
        $this->em->flush();
        $this->audit->log('event:'.$type, 'applications', $app->id, array_filter(['note' => $note, 'statut' => $app->status]));
        $this->em->flush();

        return $event;
    }

    /** Appelé quand le statut est modifié depuis un formulaire : garde les dates cohérentes. */
    public function onStatusChange(Application $app, ?string $previous): void
    {
        if ($previous === $app->status) {
            return;
        }
        if ('sent' === $app->status && null === $app->sentAt) {
            $app->sentAt = (new \DateTimeImmutable())->setTime(0, 0);
        }
        if (\in_array($app->status, ['sent', 'followed_up'], true) && null === $app->nextFollowUpAt && null !== $app->sentAt) {
            $app->nextFollowUpAt = $app->sentAt->modify("+{$this->firstDelay} days");
        }
        if ($app->isClosed() || \in_array($app->status, ['interview', 'offer'], true)) {
            $app->nextFollowUpAt = null;
        }
        if (null !== $previous && null !== $app->id) {
            $this->em->persist(new ApplicationEvent($app, 'status', (Application::STATUSES[$previous] ?? $previous).' → '.(Application::STATUSES[$app->status] ?? $app->status)));
        }
    }

    /** @return list<ApplicationEvent> */
    public function events(Application $app): array
    {
        return $this->em->getRepository(ApplicationEvent::class)->findBy(['application' => $app], ['occurredAt' => 'DESC', 'id' => 'DESC']);
    }

    /**
     * Candidatures ouvertes dont la relance est due à la date donnée (ou en retard).
     *
     * @return list<Application>
     */
    public function dueFollowUps(?\DateTimeImmutable $on = null): array
    {
        $on ??= new \DateTimeImmutable('today');

        return $this->em->createQueryBuilder()->select('a')->from(Application::class, 'a')
            ->where('a.nextFollowUpAt IS NOT NULL AND a.nextFollowUpAt <= :d')
            ->andWhere('a.status NOT IN (:closed)')
            ->setParameter('d', $on->format('Y-m-d'))->setParameter('closed', Application::CLOSED)
            ->orderBy('a.nextFollowUpAt', 'ASC')->getQuery()->getResult();
    }

    /** @return array<string, mixed> */
    public function stats(): array
    {
        $rows = $this->em->createQueryBuilder()->select('a.status AS status, COUNT(a.id) AS n')->from(Application::class, 'a')->groupBy('a.status')->getQuery()->getArrayResult();
        $by = array_fill_keys(array_keys(Application::STATUSES), 0);
        foreach ($rows as $r) {
            $by[$r['status']] = (int) $r['n'];
        }
        $total = array_sum($by);
        $sent = $total - $by['to_apply'];
        $answered = (int) $this->em->createQueryBuilder()->select('COUNT(a.id)')->from(Application::class, 'a')
            ->where('a.responseAt IS NOT NULL OR a.status IN (:s)')->setParameter('s', ['interview', 'offer', 'accepted', 'rejected'])
            ->getQuery()->getSingleScalarResult();
        $interviews = $this->em->createQueryBuilder()->select('e')->from(ApplicationEvent::class, 'e')
            ->where('e.type = :t AND e.occurredAt >= :now')->setParameter('t', 'interview')->setParameter('now', new \DateTimeImmutable('today'))
            ->orderBy('e.occurredAt', 'ASC')->setMaxResults(10)->getQuery()->getResult();
        $unread = (int) $this->em->createQueryBuilder()->select('COUNT(m.id)')->from(Message::class, 'm')
            ->where('m.readAt IS NULL AND m.archived = false')->getQuery()->getSingleScalarResult();

        return [
            'total' => $total,
            'byStatus' => $by,
            'sent' => $sent,
            'answered' => $answered,
            'responseRate' => $sent > 0 ? round(100 * $answered / $sent) : 0,
            'pending' => $by['sent'] + $by['followed_up'],
            'dueFollowUps' => \count($this->dueFollowUps()),
            'unreadMessages' => $unread,
            'upcomingInterviews' => array_map(fn (ApplicationEvent $e) => ['applicationId' => $e->application->id, 'label' => $e->application->label(), 'at' => $e->occurredAt->format(\DATE_ATOM), 'note' => $e->note], $interviews),
        ];
    }
}
