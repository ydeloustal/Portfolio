<?php

namespace App\Security;

use Symfony\Contracts\Service\ResetInterface;

/** Jeton à usage unique qui autorise les balises <script> et <style> écrites par nos gabarits, et elles seules. */
final class CspNonce implements ResetInterface
{
    private ?string $value = null;

    public function get(): string
    {
        return $this->value ??= base64_encode(random_bytes(18));
    }

    public function reset(): void
    {
        $this->value = null;
    }
}
