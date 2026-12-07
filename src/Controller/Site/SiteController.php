<?php

namespace App\Controller\Site;

use App\Entity\Profile;
use App\Entity\Project;
use App\Entity\Skill;
use App\Entity\TimelineItem;
use App\Exception\ValidationFailed;
use App\Service\MessageService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

final class SiteController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('/', name: 'home', methods: ['GET'])]
    public function home(): Response
    {
        $projects = $this->em->getRepository(Project::class)->findBy(['published' => true], ['position' => 'ASC', 'id' => 'ASC']);
        $skills = [];
        foreach ($this->em->getRepository(Skill::class)->findBy([], ['position' => 'ASC', 'id' => 'ASC']) as $s) {
            $skills[$s->category][] = $s->name;
        }
        $languages = [];
        foreach ($projects as $p) {
            foreach ($p->languages as $l) {
                $languages[$l] = true;
            }
        }
        ksort($languages);

        $timeline = $this->em->getRepository(TimelineItem::class)->findBy([], ['position' => 'ASC', 'id' => 'ASC']);
        // Frise des années du widget « Parcours » : de la première année citée jusqu'à aujourd'hui (4 au plus).
        $now = (int) date('Y');
        $first = $now;
        foreach ($timeline as $t) {
            if (preg_match_all('/\b(19|20)\d{2}\b/', $t->period.' '.$t->title, $m)) {
                $first = min($first, ...array_map('intval', $m[0]));
            }
        }
        $featured = null;
        foreach ($projects as $p) {
            if ($p->pinned && $p->image) {
                $featured = $p;
                break;
            }
        }

        $response = $this->render('site/home.html.twig', [
            'profile' => $this->profile(),
            'projects' => $projects,
            'pinned' => array_values(array_filter($projects, fn (Project $p) => $p->pinned)),
            'languages' => array_keys($languages),
            'skills' => $skills,
            'timeline' => $timeline,
            'years' => range(max($first, $now - 3), $now),
            'featured' => $featured,
        ]);
        $response->setPublic()->setMaxAge(0)->setSharedMaxAge(300);

        return $response;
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
        $last = $this->em->createQuery('SELECT MAX(p.date) FROM '.Project::class.' p')->getSingleScalarResult();
        $res = $this->render('site/sitemap.xml.twig', ['lastmod' => $last ? substr((string) $last, 0, 10) : null]);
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

    private function profile(): Profile
    {
        return $this->em->getRepository(Profile::class)->findOneBy([], ['id' => 'ASC']) ?? new Profile();
    }
}
