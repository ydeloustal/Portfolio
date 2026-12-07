<?php

namespace App\Service;

use Symfony\Bundle\SecurityBundle\Security;

/** Qui agit : l'admin connecté, un jeton MCP, ou la console. */
final class Actor
{
    private ?string $override = null;

    public function __construct(private readonly Security $security)
    {
    }

    public function name(): string
    {
        return $this->override ?? $this->security->getUser()?->getUserIdentifier() ?? 'système';
    }

    public function as(string $name): void
    {
        $this->override = $name;
    }
}
