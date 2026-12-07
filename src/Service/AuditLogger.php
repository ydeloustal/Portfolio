<?php

namespace App\Service;

use App\Entity\AuditLog;
use Doctrine\ORM\EntityManagerInterface;

final class AuditLogger
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly Actor $actor)
    {
    }

    /**
     * Ajoute une entrée au journal. Elle est enregistrée au prochain flush.
     *
     * @param array<string, mixed> $changes
     */
    public function log(string $action, string $resource, ?int $id, array $changes = []): void
    {
        $this->em->persist(new AuditLog($this->actor->name(), $action, $resource, $id, $changes));
    }
}
