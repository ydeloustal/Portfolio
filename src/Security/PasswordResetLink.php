<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Lien de réinitialisation du mot de passe, sans table dédiée.
 *
 * Le jeton contient l'identifiant et l'expiration, signés (HMAC-SHA256 avec APP_SECRET) avec le hash
 * du mot de passe actuel : dès que le mot de passe change, tous les liens déjà envoyés deviennent invalides.
 */
final class PasswordResetLink
{
    public const TTL = 1800;

    public function __construct(
        private readonly EntityManagerInterface $em,
        #[Autowire('%kernel.secret%')] private readonly string $secret,
    ) {
    }

    public function create(User $user, ?int $now = null): string
    {
        $expires = ($now ?? time()) + self::TTL;

        return $user->id.'.'.$expires.'.'.$this->sign($user, $expires);
    }

    public function verify(string $token, ?int $now = null): ?User
    {
        if (!preg_match('/^(\d+)\.(\d+)\.([a-f0-9]{64})$/', $token, $m) || (int) $m[2] < ($now ?? time())) {
            return null;
        }
        $user = $this->em->find(User::class, (int) $m[1]);

        return $user instanceof User && hash_equals($this->sign($user, (int) $m[2]), $m[3]) ? $user : null;
    }

    private function sign(User $user, int $expires): string
    {
        return hash_hmac('sha256', 'password-reset|'.$user->id.'|'.$expires.'|'.$user->password, $this->secret);
    }
}
