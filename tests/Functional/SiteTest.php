<?php

namespace App\Tests\Functional;

use App\Entity\Message;
use App\Entity\Project;
use App\Service\CrudService;
use PHPUnit\Framework\Attributes\DataProvider;

final class SiteTest extends AppTestCase
{
    private CrudService $crud;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crud = static::getContainer()->get(CrudService::class);
    }

    /** @param array<string, mixed> $fields */
    private function project(string $slug, array $fields = []): void
    {
        $this->crud->create('projects', $fields + ['title' => ucfirst($slug), 'slug' => $slug, 'summary' => 'Résumé de '.$slug, 'pinned' => true]);
    }

    public function testHomeRendersContentFromDatabase(): void
    {
        $this->crud->update('profile', $this->crud->singleton('profile'), [
            'name' => 'Yoan Test', 'handle' => 'ytest', 'headline' => 'Développeur web', 'intro' => "Je développe des applications web, de l'API à l'interface.",
            'bio' => "J'étudie à Troyes. Présentation <script>x</script>", 'status' => 'Recherche un stage', 'searchPeriod' => '12 avril → 2 août 2027',
        ]);
        $this->project('troco', ['summary' => 'Application de troc', 'languages' => ['Vue', 'PHP'], 'demoUrl' => 'https://troco.example.com', 'kind' => 'web', 'color' => '#2fb55a', 'problem' => "Mettre en relation sans argent, c'est possible ?"]);
        $this->project('calculatrice', ['summary' => 'En terminal', 'languages' => ['Python'], 'kind' => 'terminal', 'pinned' => false]);
        $this->project('cache', ['title' => 'Caché', 'summary' => 'Brouillon', 'published' => false]);
        $this->crud->create('skills', ['category' => 'Interface web et mobile', 'name' => 'vuejs', 'position' => 1]);
        $this->crud->create('skills', ['category' => 'Outils du quotidien', 'name' => 'git', 'position' => 2]);

        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();
        self::assertSame('Yoan Test, développeur web', $crawler->filter('title')->text());
        self::assertSame('Je développe des applications web, de l’API à l’interface.', $crawler->filter('h1')->text(), 'Accroche : apostrophes courbes');
        self::assertSelectorTextSame('.lead', 'J’étudie à Troyes.');
        self::assertSelectorTextContains('.seek', "Recherche un stage, 12\u{A0}avril → 2\u{A0}août 2027", 'Date et mois solidaires');
        self::assertCount(16, $crawler->filter('.cal li'), 'Une barre par semaine de stage');

        $case = $crawler->filter('.case[data-p="troco"]');
        self::assertSame('/projets/troco', $case->filter('a[data-pm="troco"]')->attr('href'), 'Sans JavaScript, le bouton mène à la page du projet');
        self::assertStringStartsWith('Essayer', $case->filter('a[data-pm]')->text(), 'Un site en ligne s’essaie');
        self::assertStringContainsString("c’est possible\u{A0}?", $case->filter('.study dd')->text(), 'Étude de cas, typographie française');
        self::assertStringContainsString('[data-p="troco"]{--surf:#', $crawler->filter('style')->text(), 'Couleurs du projet');
        self::assertSame('/projets/calculatrice', $crawler->filter('.more a[data-pm="calculatrice"]')->attr('href'), 'Projet non épinglé dans la liste');
        self::assertSelectorTextSame('.h-more', 'Et un autre');
        self::assertSelectorExists('template#pm-troco');

        $data = json_decode($crawler->filter('script#pdata')->text(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(['troco', 'calculatrice'], $data['order']);
        self::assertSame('frame', $data['p']['troco']['mode']);
        self::assertSame('https://troco.example.com', $data['p']['troco']['frame']);
        self::assertSame('emulator', $data['p']['calculatrice']['mode']);
        self::assertSame('Essayer', $crawler->filter('.more [data-pm="calculatrice"]')->closest('li')?->filter('.go')->text());

        self::assertSame(['Interface web et mobile', 'Outils du quotidien'], $crawler->filter('.skg h3')->each(fn ($h) => $h->text()));
        self::assertSame('Vue.js', $crawler->filter('.skg')->first()->filter('p')->first()->text());
        self::assertSame(1, $crawler->filter('.skg')->first()->filter('svg.stk.on-ui')->count(), 'Repère des couches sur le groupe « interface »');
        self::assertSame(0, $crawler->filter('.skg')->last()->filter('svg.stk')->count());
        self::assertSame(['troco'], $crawler->filter('.skg')->first()->filter('.seen a')->each(fn ($a) => $a->attr('data-pm')), 'Compétence vérifiable dans un projet');
        self::assertSame(0, $crawler->filter('.skg')->last()->filter('.seen')->count());

        self::assertStringNotContainsString('Brouillon', $html);
        self::assertStringNotContainsString('<script>x</script>', $html);
        self::assertSelectorExists('script[type="application/ld+json"]');
        self::assertSelectorExists('link[rel="canonical"]');
    }

    public function testThreeFirstPinnedProjectsOpenTheHome(): void
    {
        foreach (['un', 'deux', 'trois', 'quatre'] as $i => $slug) {
            $this->project($slug, ['position' => $i + 2, 'languages' => 'un' === $slug ? ['Vue', 'PHP'] : []]);
        }
        $this->project('zero', ['position' => 1, 'pinned' => false]);
        $crawler = $this->client->request('GET', '/');
        self::assertSame(['un', 'deux', 'trois'], $crawler->filter('.pick button')->each(fn ($b) => $b->attr('data-p')));
        self::assertSame(1, $crawler->filter('.pick [data-p="un"] svg.stk.on-ui.on-api')->count(), 'Couches déduites des langages');
        self::assertSame(['un', 'deux', 'trois'], $crawler->filter('.case')->each(fn ($c) => $c->attr('data-p')));
        self::assertSame(['quatre', 'zero'], $crawler->filter('.more li')->each(fn ($c) => $c->attr('data-p')));
        // Le même ordre partout : scène, fenêtre de projet, plan du site
        self::assertSame(['un', 'deux', 'trois'], $crawler->filter('.win')->each(fn ($c) => $c->attr('data-p')));
        self::assertSame(['un', 'deux', 'trois', 'quatre', 'zero'], json_decode($crawler->filter('script#pdata')->text(), true, 512, \JSON_THROW_ON_ERROR)['order']);
    }

    /** Aucun projet, aucun texte : la page reste utilisable (première installation). */
    public function testEmptyHome(): void
    {
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.scene');
        self::assertSelectorExists('#contact form');
    }

    public function testWindowDataFollowsTheWayAProjectCanBeTried(): void
    {
        $this->project('refuse', ['demoUrl' => 'https://moni.example.com', 'embed' => false, 'kind' => 'mobile']);
        $this->project('portfolio');
        $portfolio = $this->em->getRepository(Project::class)->findOneBy(['slug' => 'portfolio']);
        \assert(null !== $portfolio);
        $portfolio->demoUrl = 'http://localhost/'; // refusé par la validation, qui veut un vrai domaine
        $this->em->flush();
        $crawler = $this->client->request('GET', '/');
        $data = json_decode($crawler->filter('script#pdata')->text(), true, 512, \JSON_THROW_ON_ERROR)['p'];
        self::assertSame(['cover', null], [$data['refuse']['mode'], $data['refuse']['frame']], 'Site qui refuse le cadre : captures et lien');
        self::assertSame('Voir Refuse', $crawler->filter('.case[data-p="refuse"] a[data-pm]')->text());
        self::assertSame('https://moni.example.com', $data['refuse']['open']);
        self::assertSame('/', $data['portfolio']['frame'], 'Le portfolio s’affiche lui-même depuis la même origine');
    }

    public function testProjectPage(): void
    {
        $this->project('troco', ['summary' => 'Application de troc.', 'tagline' => 'Échanger des services', 'role' => 'Chef de projet',
            'description' => "### Ce que j'ai réalisé\n- **API REST** avec `API Platform`\n\n<script>alert(1)</script> [piège](javascript:alert(1))", 'repoUrl' => 'https://github.com/ydeloustal/troco']);
        $this->project('datarail', ['summary' => 'Train contre voiture']);
        $this->project('cache', ['title' => 'Caché', 'summary' => 'Brouillon', 'published' => false]);

        $crawler = $this->client->request('GET', '/projets/troco');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Troco');
        self::assertSelectorTextContains('.doc h3', 'Ce que j’ai réalisé');
        self::assertSelectorTextSame('.doc code', 'API Platform');
        self::assertSame(['Mon rôle'], $crawler->filter('.study dt')->each(fn ($d) => $d->text()), 'Les parties vides ne s’affichent pas');
        self::assertSame('https://github.com/ydeloustal/troco', $crawler->filter('.phead .acts a')->attr('href'));
        self::assertSame('/projets/datarail', $crawler->filter('a.next')->attr('href'));
        self::assertSelectorExists('link[rel="canonical"][href$="/projets/troco"]');
        self::assertSame('Échanger des services', $crawler->filter('meta[name="description"]')->attr('content'));
        self::assertStringEndsWith('/projets/troco/partage.jpg', (string) $crawler->filter('meta[property="og:image"]')->attr('content'));
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('<script>alert(1)', $html, 'HTML du Markdown échappé');
        self::assertStringNotContainsString('href="javascript:', $html);

        $this->client->request('GET', '/projets/cache');
        self::assertResponseStatusCodeSame(404, 'Projet non publié');
        $this->client->request('GET', '/projets/cache/partage.jpg');
        self::assertResponseStatusCodeSame(404, 'Image d’un projet non publié');
        $this->client->request('GET', '/projets/inconnu');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/sitemap.xml');
        $xml = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('/projets/troco</loc><lastmod>'.date('Y-m-d').'</lastmod>', $xml);
        self::assertStringNotContainsString('/projets/cache', $xml);
    }

    public function testShareImageFallsBackToTheSiteImage(): void
    {
        $this->project('sans-capture');
        $this->client->request('GET', '/projets/sans-capture/partage.jpg');
        self::assertResponseRedirects();
        self::assertStringContainsString('/images/partage', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testStructuredDataIsValid(): void
    {
        $this->project('troco', ['technologies' => ['Vue.js'], 'date' => '2026-06-01']);
        foreach (['/' => 'ProfilePage', '/projets/troco' => 'SoftwareApplication'] as $path => $type) {
            $crawler = $this->client->request('GET', $path);
            $data = json_decode($crawler->filter('script[type="application/ld+json"]')->text(), true, 512, \JSON_THROW_ON_ERROR);
            self::assertSame($type, $data['@type'] ?? $data['@graph'][0]['@type']);
        }
    }

    public function testFrontendAssetsAreCspCompatible(): void
    {
        $this->project('troco');
        foreach (['/', '/projets/troco', '/confidentialite', '/admin/login', '/_error/404', '/_error/500'] as $path) {
            $crawler = $this->client->request('GET', $path);
            $csp = (string) $this->client->getResponse()->headers->get('Content-Security-Policy');
            self::assertMatchesRegularExpression("/script-src 'self' 'nonce-([^']+)'(;|$)/", $csp, $path);
            preg_match("/script-src 'self' 'nonce-([^']+)'/", $csp, $m);
            foreach ($crawler->filter('script:not([src]), style') as $tag) {
                \assert($tag instanceof \DOMElement || $tag instanceof \Dom\Element);
                self::assertSame($m[1], $tag->getAttribute('nonce'), "$path : balise en ligne sans le nonce de la page");
            }
            $html = (string) $this->client->getResponse()->getContent();
            // Un module « data: » ou un script tiers serait bloqué : tout le JavaScript tomberait.
            self::assertStringNotContainsString('data:application/javascript', $html);
            self::assertStringNotContainsString('jspm.io', $html);
            self::assertSame(0, $crawler->filter('[style], [onclick], [onload]')->count(), "$path : attribut bloqué par la CSP");
        }
        $this->client->request('GET', '/');
        self::assertSelectorExists('link[rel="stylesheet"][href^="/assets/styles/app-"]');
        self::assertSelectorExists('nav[aria-label="Sections"] a[href="#contact"]');
        self::assertSelectorExists('button[popovertarget="menu"][aria-label="Menu"]', 'Menu du téléphone, sans JavaScript');
        self::assertSelectorExists('button + nav[id="menu"][popover]');
        self::assertSelectorExists('link[rel="preload"][as="font"][href^="/assets/fonts/SchibstedGrotesk-latin-"]');
        self::assertSelectorExists('#pm[data-project-window-css-value^="/assets/styles/window-"]');
    }

    public function testHomeDoesNotStartASession(): void
    {
        $this->client->request('GET', '/');
        self::assertSame([], $this->client->getResponse()->headers->getCookies());
    }

    public function testNotFoundPageIsOurs(): void
    {
        $this->client->request('GET', '/page-inconnue');
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/_error/404');
        self::assertResponseStatusCodeSame(404);
        self::assertSelectorTextContains('h1', 'Cette page n’existe pas');
        self::assertSelectorExists('html[lang="fr"]');
        self::assertSelectorExists('a[href="/#projets"]');
        self::assertSelectorNotExists('link[rel="canonical"]');
    }

    public function testSeoRoutes(): void
    {
        $this->client->request('GET', '/sitemap.xml');
        self::assertResponseHeaderSame('Content-Type', 'application/xml; charset=UTF-8');
        $this->client->request('GET', '/robots.txt');
        self::assertStringContainsString('Disallow: /admin', (string) $this->client->getResponse()->getContent());
        $this->client->request('GET', '/confidentialite');
        self::assertResponseIsSuccessful();
    }

    /** @return iterable<string, array{string, string}> */
    public static function legacyUrls(): iterable
    {
        yield 'confidentialité' => ['/privacy-policy', '/confidentialite'];
        yield 'à propos' => ['/about', '/#parcours'];
        yield 'projets' => ['/projects', '/#projets'];
        yield 'projets en français' => ['/projets', '/#projets'];
        yield 'contact' => ['/contact', '/#contact'];
        yield 'accueil' => ['/overview', '/'];
    }

    #[DataProvider('legacyUrls')]
    public function testLegacyUrlsRedirectPermanently(string $from, string $to): void
    {
        $this->client->request('GET', $from);
        self::assertResponseRedirects($to, 301);
    }

    public function testContactStoresMessageAndRejectsInvalid(): void
    {
        $server = ['HTTP_ACCEPT' => 'application/json', 'HTTP_ORIGIN' => 'http://localhost'];
        $this->client->request('POST', '/contact', ['_token' => 'csrf-token', 'name' => '', 'email' => 'pas-un-email', 'message' => ''], server: $server);
        self::assertResponseStatusCodeSame(422);

        $this->client->request('POST', '/contact', ['_token' => 'csrf-token', 'name' => 'Recruteur', 'email' => 'rh@example.com', 'message' => 'Bonjour !'], server: $server);
        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->em->getRepository(Message::class)->count([]));

        // Champ piège rempli : réponse « ok » mais rien d'enregistré
        $this->client->request('POST', '/contact', ['_token' => 'csrf-token', 'website' => 'spam', 'name' => 'Bot', 'email' => 'b@b.fr', 'message' => 'x'], server: $server);
        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->em->getRepository(Message::class)->count([]));

        // Envoi depuis un autre site : refusé
        $this->client->request('POST', '/contact', ['_token' => 'csrf-token', 'name' => 'A', 'email' => 'a@b.fr', 'message' => 'x'], server: ['HTTP_ORIGIN' => 'https://ailleurs.example', 'HTTP_REFERER' => 'https://ailleurs.example/'] + $server);
        self::assertResponseStatusCodeSame(400);
    }

    public function testContactWorksWithoutJavascript(): void
    {
        $crawler = $this->client->request('GET', '/');
        $this->client->submit($crawler->selectButton('Envoyer le message')->form(['name' => 'Recruteur', 'email' => 'rh@example.com', 'message' => 'Bonjour']), serverParameters: ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseRedirects('/#contact');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.cform .ok.on', 'Message envoyé');
        $this->client->request('GET', '/');
        self::assertSelectorNotExists('.cform .ok.on', 'La confirmation ne s’affiche qu’une fois');
    }
}
