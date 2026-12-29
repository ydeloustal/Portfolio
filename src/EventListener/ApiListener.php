<?php

namespace App\EventListener;

use App\Exception\Forbidden;
use App\Exception\NotFound;
use App\Exception\ValidationFailed;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** /api : contrôle CSRF des écritures (en-tête X-CSRF-Token) et erreurs en JSON. */
final class ApiListener
{
    public function __construct(private readonly CsrfTokenManagerInterface $csrf, private readonly LoggerInterface $logger)
    {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 0)]
    public function onRequest(RequestEvent $event): void
    {
        $r = $event->getRequest();
        if (!$event->isMainRequest() || !self::isApi($r) || $r->isMethodSafe()) {
            return;
        }
        if (!$this->csrf->isTokenValid(new CsrfToken('api', (string) $r->headers->get('X-CSRF-Token')))) {
            $event->setResponse(new JsonResponse(['error' => 'Jeton CSRF invalide : rechargez la page.'], 403));
        }
    }

    #[AsEventListener(event: KernelEvents::EXCEPTION)]
    public function onException(ExceptionEvent $event): void
    {
        if (!self::isApi($event->getRequest())) {
            return;
        }
        $e = $event->getThrowable();
        [$status, $body] = match (true) {
            $e instanceof ValidationFailed => [422, ['error' => 'Certains champs sont invalides.', 'errors' => $e->errors]],
            $e instanceof NotFound => [404, ['error' => $e->getMessage()]],
            $e instanceof Forbidden => [403, ['error' => $e->getMessage()]],
            $e instanceof HttpExceptionInterface => [$e->getStatusCode(), ['error' => $e->getMessage() ?: 'Erreur']],
            default => [500, ['error' => 'Erreur interne.']],
        };
        if (500 === $status) {
            $this->logger->error('Erreur API', ['exception' => $e]);
        }
        $event->setResponse(new JsonResponse($body, $status));
    }

    /** Le routeur décode l'adresse (« /%61pi/ » mène à « /api/ ») : le contrôle doit porter sur la même forme. */
    private static function isApi(Request $request): bool
    {
        return str_starts_with(rawurldecode($request->getPathInfo()), '/api/');
    }
}
