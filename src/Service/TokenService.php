<?php

namespace App\Service;

use App\Entity\ApiToken;
use App\Exception\ValidationFailed;
use Doctrine\ORM\EntityManagerInterface;

/** Jetons d'accès MCP : le jeton en clair n'est renvoyé qu'à la création. */
final class TokenService
{
    public const PREFIX = 'pf_';

    public function __construct(private readonly EntityManagerInterface $em, private readonly AuditLogger $audit)
    {
    }

    /** @return array{0: ApiToken, 1: string} */
    public function create(string $name, string $scope, ?int $days = 90): array
    {
        if ('' === trim($name)) {
            throw new ValidationFailed(['name' => 'Nom obligatoire.']);
        }
        if (!\in_array($scope, ['read', 'write'], true)) {
            throw new ValidationFailed(['scope' => 'Droits invalides.']);
        }
        $plain = self::PREFIX.bin2hex(random_bytes(24));
        $t = new ApiToken();
        $t->name = trim($name);
        $t->scope = $scope;
        $t->tokenHash = self::hash($plain);
        $t->expiresAt = $days ? new \DateTimeImmutable("+$days days") : null;
        $this->em->persist($t);
        $this->em->flush();
        $this->audit->log('create', 'tokens', $t->id, ['nom' => $t->name, 'droits' => $scope]);
        $this->em->flush();

        return [$t, $plain];
    }

    public function revoke(ApiToken $t): void
    {
        $t->revokedAt ??= new \DateTimeImmutable();
        $this->audit->log('revoke', 'tokens', $t->id, ['nom' => $t->name]);
        $this->em->flush();
    }

    public function findValid(string $plain): ?ApiToken
    {
        $t = $this->em->getRepository(ApiToken::class)->findOneBy(['tokenHash' => self::hash($plain)]);

        return $t?->isValid() ? $t : null;
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
