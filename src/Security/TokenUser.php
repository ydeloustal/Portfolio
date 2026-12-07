<?php

namespace App\Security;

use App\Entity\ApiToken;
use Symfony\Component\Security\Core\User\UserInterface;

/** Utilisateur porté par un jeton MCP. */
final class TokenUser implements UserInterface
{
    public function __construct(public readonly ApiToken $token)
    {
    }

    public function getUserIdentifier(): string
    {
        return 'jeton:'.$this->token->name;
    }

    public function getRoles(): array
    {
        return 'write' === $this->token->scope ? ['ROLE_MCP_READ', 'ROLE_MCP_WRITE'] : ['ROLE_MCP_READ'];
    }

    public function eraseCredentials(): void
    {
    }
}
