<?php

namespace App\Tests\Functional;

use App\Entity\Message;
use App\Service\CrudService;

final class SiteTest extends AppTestCase
{
    public function testHomeRendersContentFromDatabase(): void
    {
        $crud = static::getContainer()->get(CrudService::class);
        $crud->update('profile', $crud->singleton('profile'), [
            'name' => 'Yoan Test', 'handle' => 'ytest', 'intro' => "Salut, moi c'est Yoan. Je développe des applications web.",
            'bio' => 'Présentation <script>x</script>', 'searchPeriod' => '13 avril → 2 août 2027',
        ]);
        $crud->create('projects', ['title' => 'Troco', 'slug' => 'troco', 'summary' => 'Application de troc', 'languages' => ['Vue', 'PHP'], 'pinned' => true,
            'demoUrl' => 'https://troco.example.com', 'kind' => 'web', 'color' => '#2fb55a']);
        $crud->create('projects', ['title' => 'Calculatrice', 'slug' => 'calculatrice', 'summary' => 'En terminal', 'languages' => ['Python'], 'kind' => 'terminal']);
        $crud->create('projects', ['title' => 'Caché', 'slug' => 'cache', 'summary' => 'Brouillon', 'published' => false]);
        $crud->create('skills', ['category' => 'Interface web et mobile', 'name' => 'vuejs', 'position' => 1]);
        $crud->create('skills', ['category' => 'Outils du quotidien', 'name' => 'git', 'position' => 2]);

        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();
        self::assertSame('Salut, moi c’est Yoan.', $crawler->filter('h1 span')->first()->text(), 'Accroche : première phrase, apostrophe courbe');
        self::assertSelectorTextContains('.when dd', "13\u{A0}avril → 2\u{A0}août 2027", 'Date et mois solidaires');

        $tile = $crawler->filter('.grid > .t a[data-pm="troco"]');
        self::assertSame('/projets/troco', $tile->attr('href'), 'Sans JavaScript, la vignette mène à la page du projet');
        self::assertStringContainsString('--pc:#2fb55a', (string) $crawler->filter('.grid > .t')->attr('style'));
        self::assertSame(1, $tile->filter('svg.stk.on-ui.on-api')->count(), 'Couches déduites des langages');
        self::assertSame(1, $crawler->filter('.minor a[data-pm="calculatrice"]')->count(), 'Projet non épinglé dans la rangée du dessous');
        self::assertSelectorTextContains('.t-note h3', 'Premiers programmes');
        self::assertSelectorExists('template#pm-troco');

        $data = json_decode($crawler->filter('script#pdata')->text(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame(['troco', 'calculatrice'], $data['order']);
        self::assertSame('frame', $data['p']['troco']['mode']);
        self::assertSame('https://troco.example.com', $data['p']['troco']['frame']);
        self::assertSame('emulator', $data['p']['calculatrice']['mode']);
        self::assertSame('Lancer', $data['p']['calculatrice']['tab']);

        self::assertSame(['Interface web et mobile', 'Outils du quotidien'], $crawler->filter('.skg h4')->each(fn ($h) => $h->text()));
        self::assertSame(['Vue.js'], $crawler->filter('.skg')->first()->filter('.tags li')->each(fn ($l) => $l->text()));
        self::assertSame(1, $crawler->filter('.skg')->first()->filter('svg.stk.on-ui')->count(), 'Repère des couches sur le groupe « interface »');
        self::assertSame(0, $crawler->filter('.skg')->last()->filter('svg.stk')->count());

        self::assertStringNotContainsString('Brouillon', $html);
        self::assertStringNotContainsString('<script>x</script>', $html);
        self::assertSelectorExists('script[type="application/ld+json"]');
        self::assertSelectorExists('link[rel="canonical"]');
    }

    public function testProjectPage(): void
    {
        $crud = static::getContainer()->get(CrudService::class);
        $crud->create('projects', ['title' => 'Troco', 'slug' => 'troco', 'summary' => 'Application de troc', 'pinned' => true,
            'description' => "### Ce que j'ai réalisé\n- **API REST** avec `API Platform`", 'repoUrl' => 'https://github.com/ydeloustal/troco']);
        $crud->create('projects', ['title' => 'Datarail', 'slug' => 'datarail', 'summary' => 'Train contre voiture', 'pinned' => true]);
        $crud->create('projects', ['title' => 'Caché', 'slug' => 'cache', 'summary' => 'Brouillon', 'published' => false]);

        $crawler = $this->client->request('GET', '/projets/troco');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('h1', 'Troco');
        self::assertSelectorTextContains('.doc h3', 'Ce que j’ai réalisé');
        self::assertSelectorTextSame('.doc code', 'API Platform');
        self::assertSame('https://github.com/ydeloustal/troco', $crawler->filter('.phead .acts a')->attr('href'));
        self::assertSame('/projets/datarail', $crawler->filter('a.next')->attr('href'));
        self::assertSelectorExists('link[rel="canonical"][href$="/projets/troco"]');

        $this->client->request('GET', '/projets/cache');
        self::assertResponseStatusCodeSame(404, 'Projet non publié');
        $this->client->request('GET', '/projets/inconnu');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/sitemap.xml');
        self::assertStringContainsString('/projets/troco</loc>', (string) $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('/projets/cache', (string) $this->client->getResponse()->getContent());
    }

    public function testFrontendAssetsAreCspCompatible(): void
    {
        $this->client->request('GET', '/');
        $html = (string) $this->client->getResponse()->getContent();
        // La CSP de production (script-src 'self') bloque les modules « data: » : tout le JS tomberait.
        self::assertStringNotContainsString('data:application/javascript', $html);
        self::assertSelectorExists('link[rel="stylesheet"][href^="/assets/styles/app-"]');
        self::assertSelectorExists('nav[aria-label="Sections"] a[href="#contact"]');
        self::assertSelectorExists('link[rel="preload"][as="font"][href^="/assets/fonts/SchibstedGrotesk-latin-"]');
    }

    public function testSeoAndLegacyRoutes(): void
    {
        $this->client->request('GET', '/sitemap.xml');
        self::assertResponseHeaderSame('Content-Type', 'application/xml; charset=UTF-8');
        $this->client->request('GET', '/robots.txt');
        self::assertStringContainsString('Disallow: /admin', (string) $this->client->getResponse()->getContent());
        $this->client->request('GET', '/privacy-policy');
        self::assertResponseRedirects('/confidentialite', 301);
        $this->client->request('GET', '/confidentialite');
        self::assertResponseIsSuccessful();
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
    }
}
