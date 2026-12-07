<?php

namespace App\Tests\Functional;

use App\Entity\AuditLog;

final class AdminApiTest extends AppTestCase
{
    public function testAdminAndApiRequireLogin(): void
    {
        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/admin/login');
        $this->client->request('GET', '/api/projects');
        self::assertResponseRedirects('/admin/login');
    }

    public function testWritesRequireCsrfHeader(): void
    {
        $this->loginAdmin();
        $this->api('POST', '/skills', ['category' => 'Back', 'name' => 'php'], 'mauvais');
        self::assertResponseStatusCodeSame(403);
    }

    public function testApplicationLifecycle(): void
    {
        $csrf = $this->loginAdmin();
        $company = $this->api('POST', '/companies', ['name' => 'ACME', 'city' => 'Troyes'], $csrf);
        self::assertResponseStatusCodeSame(201);
        $app = $this->api('POST', '/applications', ['jobTitle' => 'Dev', 'company' => $company['id'], 'type' => 'alternance', 'source' => 'linkedin'], $csrf);
        self::assertSame('to_apply', $app['status']);

        $sent = new \DateTimeImmutable('today');
        $app = $this->api('POST', '/applications/'.$app['id'].'/events', ['type' => 'sent'], $csrf);
        self::assertSame('sent', $app['status']);
        self::assertSame($sent->modify('+7 days')->format('Y-m-d'), $app['nextFollowUpAt']);

        $app = $this->api('POST', '/applications/'.$app['id'].'/events', ['type' => 'followup'], $csrf);
        self::assertSame('followed_up', $app['status']);
        self::assertSame($sent->modify('+14 days')->format('Y-m-d'), $app['nextFollowUpAt']);

        $app = $this->api('POST', '/applications/'.$app['id'].'/events', ['type' => 'response', 'note' => 'Refus poli', 'status' => 'rejected'], $csrf);
        self::assertNull($app['nextFollowUpAt']);

        $events = $this->api('GET', '/applications/'.$app['id'].'/events', null, $csrf);
        self::assertCount(3, $events);
        self::assertGreaterThan(0, $this->em->getRepository(AuditLog::class)->count([]));
    }

    public function testValidationErrorsAreReturnedPerField(): void
    {
        $csrf = $this->loginAdmin();
        $res = $this->api('POST', '/projects', ['title' => '', 'slug' => 'Pas Bon', 'summary' => 'x', 'demoUrl' => 'pas-une-url'], $csrf);
        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('title', $res['errors']);
        self::assertArrayHasKey('slug', $res['errors']);
        self::assertArrayHasKey('demoUrl', $res['errors']);
    }

    public function testLetterGenerationAndPdf(): void
    {
        $csrf = $this->loginAdmin();
        $this->api('POST', '/letter_templates', ['name' => 'Principal', 'subject' => 'Candidature {{poste}}', 'body' => '<p>{{formule}}</p><p>Poste : {{poste}} chez {{entreprise}}.</p>', 'isDefault' => true], $csrf);
        $company = $this->api('POST', '/companies', ['name' => 'Globex'], $csrf);
        $app = $this->api('POST', '/applications', ['jobTitle' => 'Dev PHP', 'company' => $company['id'], 'type' => 'stage', 'source' => 'other'], $csrf);
        $letter = $this->api('POST', '/applications/'.$app['id'].'/letter', [], $csrf);
        self::assertSame('Candidature Dev PHP', $letter['subject']);
        self::assertStringContainsString('Poste : Dev PHP chez Globex.', $letter['body']);

        $this->client->request('GET', '/api/letters/'.$letter['id'].'/pdf');
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
        self::assertResponseHeaderSame('Content-Type', 'application/pdf');
        self::assertStringStartsWith('%PDF', (string) $this->client->getResponse()->getContent());
    }
}
