<?php

namespace App\Tests;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;

/** Base SQLite recréée avant chaque test. */
trait DatabaseTrait
{
    protected function resetDatabase(EntityManagerInterface $em): void
    {
        $tool = new SchemaTool($em);
        $meta = $em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($meta);
        $tool->createSchema($meta);
    }
}
