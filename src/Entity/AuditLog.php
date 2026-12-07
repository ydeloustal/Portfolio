<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Journal des modifications (admin ou jeton MCP). */
#[ORM\Entity]
#[ORM\Index(columns: ['created_at'])]
class AuditLog
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 160)]
    public string $actor;

    #[ORM\Column(length: 40)]
    public string $action;

    #[ORM\Column(length: 60)]
    public string $resource;

    #[ORM\Column(nullable: true)]
    public ?int $resourceId;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    public array $changes;

    #[ORM\Column]
    public \DateTimeImmutable $createdAt;

    /** @param array<string, mixed> $changes */
    public function __construct(string $actor, string $action, string $resource, ?int $resourceId, array $changes = [])
    {
        $this->actor = $actor;
        $this->action = $action;
        $this->resource = $resource;
        $this->resourceId = $resourceId;
        $this->changes = $changes;
        $this->createdAt = new \DateTimeImmutable();
    }
}
