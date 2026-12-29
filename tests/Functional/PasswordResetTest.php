<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Security\PasswordResetLink;
use Symfony\Component\Yaml\Yaml;

final class PasswordResetTest extends AppTestCase
{
    private function admin(): User
    {
        $u = new User();
        $u->email = 'admin@test.local';
        $u->password = 'ancien-hash';
        $this->em->persist($u);
        $this->em->flush();

        return $u;
    }

    public function testRequestSendsLinkOnlyToExistingAccountWithSameAnswer(): void
    {
        $this->admin();
        foreach (['inconnu@test.local' => 0, 'admin@test.local' => 1] as $email => $mails) {
            $crawler = $this->client->request('GET', '/admin/login/reset');
            $this->client->submit($crawler->selectButton('Envoyer le lien')->form(['email' => $email]));
            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('[role=status]', 'Si cette adresse correspond au compte');
            self::assertEmailCount($mails);
        }
        self::assertStringContainsString('/admin/login/reset/', (string) self::getMailerMessage()?->getTextBody());
    }

    public function testLinkChangesPasswordOnceAndExpires(): void
    {
        $user = $this->admin();
        $links = static::getContainer()->get(PasswordResetLink::class);
        $token = $links->create($user);

        self::assertNull($links->verify($links->create($user, time() - PasswordResetLink::TTL - 1)), 'Lien expiré');
        self::assertNull($links->verify(substr($token, 0, -1).('0' === substr($token, -1) ? '1' : '0')), 'Signature modifiée');

        $crawler = $this->client->request('GET', '/admin/login/reset/'.$token);
        $this->client->submit($crawler->selectButton('Enregistrer')->form(['password' => 'trop-court', 'confirm' => 'trop-court']));
        self::assertSelectorTextContains('.alert', '12 caractères');

        $crawler = $this->client->request('GET', '/admin/login/reset/'.$token);
        $this->client->submit($crawler->selectButton('Enregistrer')->form(['password' => 'un-mot-de-passe-solide', 'confirm' => 'un-mot-de-passe-solide']));
        self::assertResponseRedirects('/admin/login');
        $em = static::getContainer()->get(\Doctrine\ORM\EntityManagerInterface::class);
        self::assertNotSame('ancien-hash', $em->find(User::class, $user->id)?->password);

        // Le mot de passe a changé : le même lien ne fonctionne plus.
        $this->client->request('GET', '/admin/login/reset/'.$token);
        self::assertResponseStatusCodeSame(410);
    }

    public function testForgedHostIsRefused(): void
    {
        $this->admin();
        // Sans « trusted_hosts », l'email de réinitialisation menait au site de l'attaquant.
        $this->client->request('GET', '/admin/login/reset', server: ['HTTP_HOST' => 'attaquant.example']);
        self::assertResponseStatusCodeSame(400);
        self::assertSame(['^ydeloustal\.fr$'], Yaml::parseFile(\dirname(__DIR__, 2).'/config/packages/framework.yaml')['when@prod']['framework']['trusted_hosts']);
    }
}
