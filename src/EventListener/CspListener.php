<?php

namespace App\EventListener;

use App\Security\CspNonce;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Politique de sécurité du contenu des pages HTML.
 *
 * Elle s'ajoute à celle, plus large, de deploy/nginx.conf (qui couvre aussi les réponses sans PHP) :
 * le navigateur applique les deux, donc la plus stricte.
 */
final class CspListener
{
    public function __construct(private readonly CspNonce $nonce)
    {
    }

    /** Après ResponseListener (priorité 0), qui pose le type de contenu par défaut. */
    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -10)]
    public function onResponse(ResponseEvent $event): void
    {
        $response = $event->getResponse();
        // La page d'erreur détaillée de Symfony (développement) a ses propres scripts en ligne.
        if ($response->headers->has('X-Debug-Exception')) {
            return;
        }
        if (!$event->isMainRequest() || !str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            return;
        }
        $nonce = "'nonce-".$this->nonce->get()."'";
        // Tiptap (éditeur des lettres) ajoute sa propre balise <style> dans l'admin.
        $style = str_starts_with($event->getRequest()->getPathInfo(), '/admin') ? "'unsafe-inline'" : $nonce;
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self' $nonce",
            "style-src 'self' $style",
            "img-src 'self' data: blob:",
            // La fenêtre d'un projet affiche son site : l'adresse se choisit dans l'admin.
            "frame-src 'self' https:",
            "object-src 'none'",
            "base-uri 'none'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]));
    }
}
