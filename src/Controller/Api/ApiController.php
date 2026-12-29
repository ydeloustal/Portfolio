<?php

namespace App\Controller\Api;

use App\Entity\ApiToken;
use App\Entity\Application;
use App\Entity\LetterTemplate;
use App\Exception\ValidationFailed;
use App\Resource\ResourceRegistry;
use App\Service\ApplicationService;
use App\Service\CrudService;
use App\Service\CsvService;
use App\Service\LetterService;
use App\Service\MessageService;
use App\Service\TokenService;
use App\Service\UploadService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** API JSON de l'admin (session + jeton CSRF). Toute la logique est dans les services. */
#[Route('/api', format: 'json')]
final class ApiController extends AbstractController
{
    public function __construct(
        private readonly CrudService $crud,
        private readonly ApplicationService $applications,
        private readonly LetterService $letters,
    ) {
    }

    #[Route('/_schema', methods: ['GET'], priority: 10)]
    public function schema(): JsonResponse
    {
        $resources = [];
        foreach (ResourceRegistry::all() as $name => $def) {
            unset($def['class']);
            $resources[$name] = $def;
        }

        return $this->json([
            'resources' => $resources,
            'letterVariables' => LetterService::VARIABLES,
            'eventTypes' => \App\Entity\ApplicationEvent::TYPES,
            'user' => $this->getUser()?->getUserIdentifier(),
        ]);
    }

    #[Route('/dashboard', methods: ['GET'], priority: 10)]
    public function dashboard(): JsonResponse
    {
        return $this->json([
            'stats' => $this->applications->stats(),
            'due' => array_map(fn ($a) => $this->crud->normalize('applications', $a), $this->applications->dueFollowUps()),
            'messages' => $this->crud->list('messages', ['archived' => false], 5)['items'],
        ]);
    }

    #[Route('/upload', methods: ['POST'], priority: 10)]
    public function upload(Request $request, UploadService $uploads): JsonResponse
    {
        $file = $request->files->get('file') ?? throw new ValidationFailed(['file' => 'Aucun fichier reçu.']);

        return $this->json(['path' => $uploads->store($file, (string) $request->request->get('kind', 'image'))]);
    }

    #[Route('/profile', methods: ['GET'], priority: 10)]
    public function profile(): JsonResponse
    {
        return $this->json($this->crud->normalize('profile', $this->crud->singleton('profile')));
    }

    #[Route('/profile', methods: ['PATCH', 'PUT'], priority: 10)]
    public function updateProfile(Request $request): JsonResponse
    {
        return $this->json($this->crud->normalize('profile', $this->crud->update('profile', $this->crud->singleton('profile'), $this->body($request))));
    }

    #[Route('/applications/export.csv', methods: ['GET'], priority: 10, format: 'csv')]
    public function exportCsv(CsvService $csv): Response
    {
        $res = new Response($csv->export());
        $res->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $res->headers->set('Content-Disposition', HeaderUtils::makeDisposition('attachment', 'candidatures-'.date('Y-m-d').'.csv'));

        return $res;
    }

    #[Route('/applications/import', methods: ['POST'], priority: 10)]
    public function importCsv(Request $request, CsvService $csv): JsonResponse
    {
        $file = $request->files->get('file') ?? throw new ValidationFailed(['file' => 'Aucun fichier reçu.']);

        return $this->json($csv->import((string) file_get_contents($file->getPathname())));
    }

    #[Route('/applications/{id}/events', methods: ['GET'], requirements: ['id' => '\d+'], priority: 10)]
    public function events(int $id): JsonResponse
    {
        $app = $this->crud->find('applications', $id);
        \assert($app instanceof Application);

        return $this->json(array_map(fn ($e) => ['id' => $e->id, 'type' => $e->type, 'occurredAt' => $e->occurredAt->format(\DATE_ATOM), 'note' => $e->note], $this->applications->events($app)));
    }

    #[Route('/applications/{id}/events', methods: ['POST'], requirements: ['id' => '\d+'], priority: 10)]
    public function logEvent(int $id, Request $request): JsonResponse
    {
        $app = $this->crud->find('applications', $id);
        \assert($app instanceof Application);
        $b = $this->body($request);
        try {
            $at = empty($b['at']) ? null : new \DateTimeImmutable((string) $b['at']);
        } catch (\Exception) {
            throw new ValidationFailed(['at' => 'Date invalide (format AAAA-MM-JJ).']);
        }
        $this->applications->logEvent($app, (string) ($b['type'] ?? 'note'), ($b['note'] ?? null) ?: null, $at, ($b['status'] ?? null) ?: null);

        return $this->json($this->crud->normalize('applications', $app));
    }

    #[Route('/applications/{id}/letter', methods: ['GET'], requirements: ['id' => '\d+'], priority: 10)]
    public function applicationLetter(int $id): JsonResponse
    {
        $app = $this->crud->find('applications', $id);
        \assert($app instanceof Application);
        $l = $this->letters->forApplication($app);

        return $this->json($l ? $this->crud->normalize('letters', $l) : null);
    }

    #[Route('/applications/{id}/letter', methods: ['POST'], requirements: ['id' => '\d+'], priority: 10)]
    public function generateLetter(int $id, Request $request): JsonResponse
    {
        $app = $this->crud->find('applications', $id);
        \assert($app instanceof Application);
        $b = $this->body($request);
        $tpl = empty($b['templateId']) ? null : $this->crud->find('letter_templates', (int) $b['templateId']);
        \assert(null === $tpl || $tpl instanceof LetterTemplate);

        return $this->json($this->crud->normalize('letters', $this->letters->generate($app, $tpl, (bool) ($b['regenerate'] ?? false))));
    }

    #[Route('/letters/preview', methods: ['POST'], priority: 10)]
    public function previewLetter(Request $request): JsonResponse
    {
        $b = $this->body($request);
        $vars = [];
        if (!empty($b['applicationId'])) {
            $app = $this->crud->find('applications', (int) $b['applicationId']);
            \assert($app instanceof Application);
            $vars = $this->letters->variablesFor($app);
        }

        return $this->json(['html' => $this->letters->sanitize($this->letters->render((string) ($b['body'] ?? ''), $vars)), 'variables' => $vars]);
    }

    #[Route('/letters/{id}/pdf', methods: ['GET'], requirements: ['id' => '\d+'], priority: 10, format: 'pdf')]
    public function letterPdf(int $id): Response
    {
        $letter = $this->crud->find('letters', $id);
        \assert($letter instanceof \App\Entity\Letter);

        return new Response($this->letters->pdf($letter), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition('inline', $this->letters->filename($letter)),
        ]);
    }

    #[Route('/messages/{id}/read', methods: ['POST'], requirements: ['id' => '\d+'], priority: 10)]
    public function markRead(int $id, Request $request, MessageService $messages): JsonResponse
    {
        $m = $this->crud->find('messages', $id);
        \assert($m instanceof \App\Entity\Message);
        $messages->markRead($m, (bool) ($this->body($request)['read'] ?? true));

        return $this->json($this->crud->normalize('messages', $m));
    }

    #[Route('/tokens', methods: ['POST'], priority: 10)]
    public function createToken(Request $request, TokenService $tokens): JsonResponse
    {
        $b = $this->body($request);
        [$t, $plain] = $tokens->create((string) ($b['name'] ?? ''), (string) ($b['scope'] ?? 'read'), isset($b['days']) && '' !== $b['days'] ? (int) $b['days'] : null);

        return $this->json(['token' => $plain, 'item' => $this->crud->normalize('tokens', $t)], 201);
    }

    #[Route('/tokens/{id}/revoke', methods: ['POST'], requirements: ['id' => '\d+'], priority: 10)]
    public function revokeToken(int $id, TokenService $tokens): JsonResponse
    {
        $t = $this->crud->find('tokens', $id);
        \assert($t instanceof ApiToken);
        $tokens->revoke($t);

        return $this->json($this->crud->normalize('tokens', $t));
    }

    #[Route('/{resource}/reorder', methods: ['POST'], requirements: ['resource' => '[a-z_]+'])]
    public function reorder(string $resource, Request $request): JsonResponse
    {
        $this->crud->reorder($resource, array_map('intval', (array) ($this->body($request)['ids'] ?? [])));

        return $this->json(['ok' => true]);
    }

    #[Route('/{resource}', methods: ['GET'], requirements: ['resource' => '[a-z_]+'])]
    public function list(string $resource, Request $request): JsonResponse
    {
        $filters = array_filter($request->query->all(), fn ($v, $k) => \is_scalar($v) && !\in_array($k, ['limit', 'offset'], true), \ARRAY_FILTER_USE_BOTH);

        return $this->json($this->crud->list($resource, $filters, $request->query->getInt('limit', 200), $request->query->getInt('offset')));
    }

    #[Route('/{resource}', methods: ['POST'], requirements: ['resource' => '[a-z_]+'])]
    public function create(string $resource, Request $request): JsonResponse
    {
        return $this->json($this->crud->normalize($resource, $this->crud->create($resource, $this->body($request))), 201);
    }

    #[Route('/{resource}/{id}', methods: ['GET'], requirements: ['resource' => '[a-z_]+', 'id' => '\d+'])]
    public function show(string $resource, int $id): JsonResponse
    {
        return $this->json($this->crud->normalize($resource, $this->crud->find($resource, $id)));
    }

    #[Route('/{resource}/{id}', methods: ['PATCH', 'PUT'], requirements: ['resource' => '[a-z_]+', 'id' => '\d+'])]
    public function update(string $resource, int $id, Request $request): JsonResponse
    {
        return $this->json($this->crud->normalize($resource, $this->crud->update($resource, $this->crud->find($resource, $id), $this->body($request))));
    }

    #[Route('/{resource}/{id}', methods: ['DELETE'], requirements: ['resource' => '[a-z_]+', 'id' => '\d+'])]
    public function delete(string $resource, int $id): JsonResponse
    {
        $this->crud->delete($resource, $this->crud->find($resource, $id));

        return $this->json(null, 204);
    }

    /** @return array<string, mixed> */
    private function body(Request $request): array
    {
        try {
            $data = $request->getContent() ? $request->toArray() : [];
        } catch (\Throwable) {
            throw new ValidationFailed(['_' => 'JSON invalide.']);
        }

        return $data;
    }
}
