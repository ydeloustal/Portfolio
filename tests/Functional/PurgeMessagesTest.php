<?php

namespace App\Tests\Functional;

use App\Entity\AuditLog;
use App\Entity\Message;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class PurgeMessagesTest extends AppTestCase
{
    public function testOldMessagesAndTheirTracesAreRemoved(): void
    {
        foreach (['ancien' => '-3 years -1 day', 'recent' => '-1 year'] as $name => $date) {
            $m = new Message();
            [$m->name, $m->email, $m->body, $m->createdAt] = [$name, $name.'@example.com', 'Bonjour', new \DateTimeImmutable($date)];
            $this->em->persist($m);
        }
        $this->em->persist(new AuditLog('admin', 'delete', 'messages', 7, ['id' => 7, 'name' => 'Camille', 'email' => 'c@example.com', 'body' => 'Texte']));
        $this->em->flush();

        $run = function (array $options): void {
            $tester = new CommandTester((new Application(static::$kernel))->find('app:messages:purge'));
            $tester->execute($options);
            $tester->assertCommandIsSuccessful();
            self::assertStringContainsString('1 message(s) de plus de 3 ans, 1 entrée(s)', $tester->getDisplay());
        };
        $run(['--dry-run' => true]);
        self::assertSame(2, $this->em->getRepository(Message::class)->count([]));

        $run([]);
        $this->em->clear();
        self::assertSame(['recent'], array_map(static fn (Message $m) => $m->name, $this->em->getRepository(Message::class)->findAll()));
        foreach ($this->em->getRepository(AuditLog::class)->findBy(['resource' => 'messages']) as $log) {
            self::assertSame([], array_intersect(['name', 'email', 'body'], array_keys($log->changes)));
        }
    }
}
