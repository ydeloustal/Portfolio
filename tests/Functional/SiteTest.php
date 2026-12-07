<?php

namespace App\Tests\Functional;

use App\Entity\Message;
use App\Service\CrudService;

final class SiteTest extends AppTestCase
{
    public function testHomeRendersContentFromDatabase(): void
    {
        $crud = static::getContainer()->get(CrudService::class);
        $crud->update('profile', $crud->singleton('profile'), ['name' => 'Yoan Test', 'handle' => 'ytest', 'readme' => '# Bonjour <script>x</script>']);
        $crud->create('projects', ['title' => 'Troco', 'slug' => 'troco', 'summary' => 'Application de troc', 'languages' => ['Vue', 'PHP'], 'pinned' => true, 'demoUrl' => 'https://troco.example.com']);
        $crud->create('projects', ['title' => 'Caché', 'slug' => 'cache', 'summary' => 'Brouillon', 'published' => false]);

        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Yoan Test');
        self::assertSame(1, $crawler->filter('.projs a[href="https://troco.example.com"]')->count(), 'Carte du projet');
        self::assertSelectorExists('dialog#p-troco');
        self::assertSame('ui api', $crawler->filter('.projs li[data-layers]')->attr('data-layers'), 'Couches déduites des langages');
        self::assertStringNotContainsString('Brouillon', (string) $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('<script>x</script>', (string) $this->client->getResponse()->getContent());
        self::assertSelectorExists('script[type="application/ld+json"]');
        self::assertSelectorExists('link[rel="canonical"]');
    }

    public function testFrontendAssetsAreCspCompatible(): void
    {
        $this->client->request('GET', '/');
        $html = (string) $this->client->getResponse()->getContent();
        // La CSP de production (script-src 'self') bloque les modules « data: » : tout le JS tomberait.
        self::assertStringNotContainsString('data:application/javascript', $html);
        self::assertSelectorExists('link[rel="stylesheet"][href^="/assets/styles/app-"]');
        self::assertSelectorExists('nav[aria-label="Sections"] a[href="#contact"]');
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
