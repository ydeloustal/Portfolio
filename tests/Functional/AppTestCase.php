<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\DatabaseTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class AppTestCase extends WebTestCase
{
    use DatabaseTrait;

    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->resetDatabase($this->em);
    }

    protected function loginAdmin(): string
    {
        $u = new User();
        $u->email = 'admin@test.local';
        $u->password = 'x';
        $this->em->persist($u);
        $this->em->flush();
        $this->client->loginUser($u);
        $crawler = $this->client->request('GET', '/admin');

        return (string) $crawler->filter('meta[name="csrf-token"]')->attr('content');
    }

    /** @param array<string, mixed>|null $body @return array<string, mixed>|null */
    protected function api(string $method, string $path, ?array $body, string $csrf): ?array
    {
        $this->client->request($method, '/api'.$path, server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $csrf, 'HTTP_ACCEPT' => 'application/json'], content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));
        $content = (string) $this->client->getResponse()->getContent();

        return '' === $content ? null : json_decode($content, true);
    }
}
