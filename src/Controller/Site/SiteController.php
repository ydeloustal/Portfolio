<?php

namespace App\Controller\Site;

use App\Entity\Profile;
use App\Entity\Project;
use App\Entity\Skill;
use App\Entity\TimelineItem;
use App\Exception\ValidationFailed;
use App\Service\MessageService;
use App\Service\ShareImage;
use App\Twig\AppExtension;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

final class SiteController extends AbstractController
{
    private const SLUG = '[a-z0-9]+(?:-[a-z0-9]+)*';
    /** Nombre de projets ouverts en grand sur l'accueil. */
    private const FEATURED = 3;

    public function __construct(private readonly EntityManagerInterface $em, private readonly AppExtension $twig)
    {
    }

    #[Route('/', name: 'home', methods: ['GET'])]
    public function home(Request $request): Response
    {
        $projects = $this->publishedProjects();
        $skills = [];
        foreach ($this->em->getRepository(Skill::class)->findBy([], ['position' => 'ASC', 'id' => 'ASC']) as $s) {
            $skills[$s->category][] = $s->name;
        }
        [$featured, $others] = $this->split($projects);

        return $this->render('site/home.html.twig', [
            'profile' => $this->profile(),
            'featured' => $featured,
            'others' => $others,
            'skills' => $skills,
            'timeline' => $this->em->getRepository(TimelineItem::class)->findBy([], ['position' => 'ASC', 'id' => 'ASC']),
            // Données de la fenêtre de projet, dans l'ordre d'affichage (assets/controllers/project_window_controller.js)
            'windowData' => $this->windowData([...$featured, ...$others], $request),
        ]);
    }

    /** Page d'un projet : la version sans JavaScript de la fenêtre, l'étude de cas complète et l'adresse à partager. */
    #[Route('/projets/{slug}', name: 'project', requirements: ['slug' => self::SLUG], methods: ['GET'])]
    public function project(string $slug): Response
    {
        $projects = array_merge(...$this->split($this->publishedProjects()));
        $i = array_search($slug, array_map(static fn (Project $p) => $p->slug, $projects), true);
        if (false === $i) {
            throw $this->createNotFoundException();
        }

        return $this->render('site/project.html.twig', [
            'profile' => $this->profile(),
            'project' => $projects[$i],
            'next' => \count($projects) > 1 ? $projects[($i + 1) % \count($projects)] : null,
        ]);
    }

    /** Image de partage d'un projet (Open Graph, 1200 × 630), créée à la première demande puis gardée sur le disque. */
    #[Route('/projets/{slug}/partage.jpg', name: 'project_share', requirements: ['slug' => self::SLUG], methods: ['GET'])]
    public function share(string $slug, ShareImage $images, Packages $assets): Response
    {
        $project = $this->em->getRepository(Project::class)->findOneBy(['slug' => $slug, 'published' => true]) ?? throw $this->createNotFoundException();
        $file = $images->file($project);
        if (null === $file) {
            return $this->redirect($assets->getUrl('images/partage.jpg'));
        }

        return $this->file($file, 'partage.jpg', ResponseHeaderBag::DISPOSITION_INLINE)->setPublic()->setMaxAge(86400);
    }

    /** Une adresse qu'on tape à la main : les projets sont sur l'accueil. */
    #[Route('/projets', name: 'projects', methods: ['GET'])]
    public function projects(): RedirectResponse
    {
        return $this->redirect('/#projets', 301);
    }

    #[Route('/contact', name: 'contact', methods: ['POST'])]
    public function contact(Request $request, MessageService $messages, #[Autowire(service: 'limiter.contact')] RateLimiterFactory $contactLimiter): Response
    {
        $json = str_contains((string) $request->headers->get('Accept'), 'application/json');
        $reply = fn (array $data, int $status) => $json ? new JsonResponse($data, $status) : $this->redirect($this->generateUrl('home').'#contact');

        if (!$this->isCsrfTokenValid('contact', (string) $request->request->get('_token'))) {
            return $reply(['ok' => false, 'errors' => ['_' => 'Session expirée, rechargez la page.']], 400);
        }
        // Champ piège : rempli uniquement par les robots. On répond « ok » sans rien enregistrer.
        if ('' !== (string) $request->request->get('website', '')) {
            return $reply(['ok' => true], 200);
        }
        if (!$contactLimiter->create($request->getClientIp() ?? 'anon')->consume()->isAccepted()) {
            return $reply(['ok' => false, 'errors' => ['_' => 'Trop de messages envoyés. Réessayez dans quelques minutes.']], 429);
        }
        try {
            $messages->submit((string) $request->request->get('name'), (string) $request->request->get('email'), (string) $request->request->get('message'));
        } catch (ValidationFailed $e) {
            return $reply(['ok' => false, 'errors' => $e->errors], 422);
        }
        if (!$json) {
            $this->addFlash('contact', 'Message envoyé, merci ! Je vous réponds rapidement.');
        }

        return $reply(['ok' => true], 200);
    }

    #[Route('/confidentialite', name: 'privacy', methods: ['GET'])]
    public function privacy(): Response
    {
        return $this->render('site/privacy.html.twig', ['profile' => $this->profile()]);
    }

    #[Route('/sitemap.xml', name: 'sitemap', methods: ['GET'], format: 'xml')]
    public function sitemap(): Response
    {
        $res = $this->render('site/sitemap.xml.twig', ['projects' => $this->publishedProjects()]);
        $res->headers->set('Content-Type', 'application/xml; charset=UTF-8');

        return $res;
    }

    #[Route('/robots.txt', name: 'robots', methods: ['GET'])]
    public function robots(): Response
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /api\nDisallow: /_mcp\n\nSitemap: ".$this->generateUrl('sitemap', [], 0)."\n";

        return new Response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** Anciennes adresses de la version Vue : redirections permanentes vers les sections. */
    #[Route('/{old}', name: 'legacy_redirect', requirements: ['old' => 'about|projects|contact|privacy-policy|overview'], methods: ['GET'])]
    public function legacy(string $old): RedirectResponse
    {
        return match ($old) {
            'privacy-policy' => $this->redirectToRoute('privacy', [], 301),
            'about' => $this->redirect('/#parcours', 301),
            'projects' => $this->redirect('/#projets', 301),
            'contact' => $this->redirect('/#contact', 301),
            default => $this->redirect('/', 301),
        };
    }

    #[Route('/assets/Deloustal_Yoan_CV.pdf', name: 'legacy_cv', methods: ['GET'])]
    public function legacyCv(): RedirectResponse
    {
        return $this->redirect($this->profile()->cvPath ?? '/', 301);
    }

    /** @return list<Project> */
    private function publishedProjects(): array
    {
        return $this->em->getRepository(Project::class)->findBy(['published' => true], ['position' => 'ASC', 'id' => 'ASC']);
    }

    /**
     * Les trois premiers projets épinglés ouvrent l'accueil ; les autres suivent, épinglés d'abord.
     *
     * @param list<Project> $projects
     *
     * @return array{list<Project>, list<Project>}
     */
    private function split(array $projects): array
    {
        $pinned = array_values(array_filter($projects, static fn (Project $p) => $p->pinned));
        $rest = array_values(array_filter($projects, static fn (Project $p) => !$p->pinned));

        return [\array_slice($pinned, 0, self::FEATURED), [...\array_slice($pinned, self::FEATURED), ...$rest]];
    }

    /**
     * @param list<Project> $projects
     *
     * @return array{base: string, order: list<string>, p: array<string, array<string, mixed>>}
     */
    private function windowData(array $projects, Request $request): array
    {
        $data = ['base' => $this->generateUrl('projects').'/', 'order' => [], 'p' => []];
        foreach ($projects as $p) {
            $mode = $p->previewMode();
            $host = null !== $p->demoUrl ? (string) parse_url($p->demoUrl, \PHP_URL_HOST) : '';
            // Le portfolio s'affiche lui-même : sur le même domaine, le cadre charge la page d'accueil locale.
            $frame = $host === $request->getHost() ? $this->generateUrl('home') : $p->demoUrl;
            $shots = 'cover' === $mode ? $this->twig->shots($p) : ['wide' => [], 'tall' => []];
            $data['order'][] = $p->slug;
            $data['p'][$p->slug] = [
                'slug' => $p->slug,
                'title' => str_replace("'", '’', $p->title),
                'kind' => $p->kind,
                'mode' => $mode,
                'verb' => $p->previewVerb(),
                'frame' => 'frame' === $mode ? $frame : null,
                'open' => $p->demoUrl,
                'host' => $host,
                'repo' => $p->repoUrl,
                'note' => $p->previewNote,
                'pitch' => str_replace("'", '’', $p->pitch()),
                // Une application mobile montre d'abord son téléphone, les autres leur grand écran.
                'shots' => 'mobile' === $p->kind ? [...$shots['tall'], ...$shots['wide']] : [...$shots['wide'], ...$shots['tall']],
            ];
        }

        return $data;
    }

    private function profile(): Profile
    {
        return $this->em->getRepository(Profile::class)->findOneBy([], ['id' => 'ASC']) ?? new Profile();
    }
}
