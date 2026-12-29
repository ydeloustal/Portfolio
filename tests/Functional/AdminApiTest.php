<?php

namespace App\Tests\Functional;

use App\Entity\Application;
use App\Entity\AuditLog;
use App\Entity\Message;
use App\Service\CsvService;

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

    public function testCsrfIsCheckedOnEncodedPaths(): void
    {
        $this->loginAdmin();
        // Le routeur décode « %61 » en « a » : sans décodage dans ApiListener, le contrôle était contourné.
        foreach (['/%61pi/skills', '/ap%69/skills', '/api/skills'] as $path) {
            $this->client->request('POST', $path, server: ['CONTENT_TYPE' => 'application/json'], content: '{"category":"Back","name":"php"}');
            self::assertResponseStatusCodeSame(403, $path);
        }
    }

    public function testFileFieldsOnlyAcceptUploads(): void
    {
        $csrf = $this->loginAdmin();
        foreach (['javascript:alert(1)', 'https://ailleurs.example/cv.pdf', '/uploads/../.env'] as $path) {
            $res = $this->api('PATCH', '/profile', ['name' => 'Yoan', 'handle' => 'y', 'cvPath' => $path], $csrf);
            self::assertResponseStatusCodeSame(422, $path);
            self::assertArrayHasKey('cvPath', $res['errors']);
        }
        $res = $this->api('PATCH', '/profile', ['name' => 'Yoan', 'handle' => 'y', 'cvPath' => '/uploads/cv-yoan-1a2b3c4d.pdf'], $csrf);
        self::assertSame('/uploads/cv-yoan-1a2b3c4d.pdf', $res['cvPath']);
    }

    public function testDeletedMessageLeavesNoPersonalDataInAuditLog(): void
    {
        $csrf = $this->loginAdmin();
        $m = new Message();
        [$m->name, $m->email, $m->body] = ['Camille Recruteur', 'camille@example.com', 'Bonjour'];
        $this->em->persist($m);
        $this->em->flush();

        $this->api('DELETE', '/messages/'.$m->id, null, $csrf);
        self::assertResponseStatusCodeSame(204);
        $log = $this->em->getRepository(AuditLog::class)->findOneBy(['resource' => 'messages', 'action' => 'delete']);
        self::assertNotNull($log, 'La suppression reste tracée');
        self::assertSame([], $log->changes);
    }

    public function testInvalidEventDateIsAValidationError(): void
    {
        $csrf = $this->loginAdmin();
        $app = $this->api('POST', '/applications', ['jobTitle' => 'Dev', 'type' => 'stage', 'source' => 'other'], $csrf);
        $res = $this->api('POST', '/applications/'.$app['id'].'/events', ['type' => 'sent', 'at' => 'pas une date'], $csrf);
        self::assertResponseStatusCodeSame(422);
        self::assertArrayHasKey('at', $res['errors']);
    }

    public function testCsvRoundTripKeepsMultilineNotesAndNeutralisesFormulas(): void
    {
        $csrf = $this->loginAdmin();
        $notes = "=SOMME(A1)\nDeuxième ligne ; avec un point-virgule";
        $this->api('POST', '/applications', ['jobTitle' => 'Dev PHP', 'type' => 'stage', 'source' => 'other', 'notes' => $notes], $csrf);
        $csv = static::getContainer()->get(CsvService::class);
        $export = $csv->export();
        self::assertStringContainsString("\"'=SOMME(A1)\n", $export);

        self::assertSame(['created' => 1, 'errors' => []], $csv->import($export));
        $copies = $this->em->getRepository(Application::class)->findBy(['jobTitle' => 'Dev PHP']);
        self::assertSame([$notes, $notes], array_map(static fn (Application $a) => $a->notes, $copies));
        // Une colonne en trop ne doit pas faire échouer tout l'import.
        self::assertSame(1, $csv->import("poste;type;source\nDev;stage;other;en trop")['created']);
    }
}
