<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Étude de cas, captures et date de modification des projets. Ajouts seulement : la release précédente continue de fonctionner. */
final class Version20261229020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Projets : accroche, étude de cas (problème, rôle, choix, difficulté, résultat), captures, cadre et date de modification.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE project ADD tagline VARCHAR(160) DEFAULT \'\' NOT NULL, ADD role VARCHAR(300) DEFAULT \'\' NOT NULL, ADD problem VARCHAR(600) DEFAULT \'\' NOT NULL, ADD choices VARCHAR(600) DEFAULT \'\' NOT NULL, ADD difficulty VARCHAR(600) DEFAULT \'\' NOT NULL, ADD result VARCHAR(600) DEFAULT \'\' NOT NULL, ADD screens JSON DEFAULT NULL, ADD embed TINYINT DEFAULT 1 NOT NULL, ADD updated_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE project DROP tagline, DROP role, DROP problem, DROP choices, DROP difficulty, DROP result, DROP screens, DROP embed, DROP updated_at');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
