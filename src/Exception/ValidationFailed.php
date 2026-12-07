<?php

namespace App\Exception;

/** Données refusées : erreurs par champ, prêtes à afficher. */
final class ValidationFailed extends \RuntimeException
{
    /** @param array<string, string> $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Données invalides : '.implode(' ; ', array_map(fn ($k, $v) => "$k : $v", array_keys($errors), $errors)));
    }
}
