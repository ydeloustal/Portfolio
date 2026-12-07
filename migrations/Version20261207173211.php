<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207173211 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE api_token (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, token_hash VARCHAR(64) NOT NULL, scope VARCHAR(10) NOT NULL, expires_at DATETIME DEFAULT NULL, last_used_at DATETIME DEFAULT NULL, revoked_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_7BA2F5EBB3BC57DA (token_hash), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, totp_secret VARCHAR(128) DEFAULT NULL, UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE application (id INT AUTO_INCREMENT NOT NULL, job_title VARCHAR(160) NOT NULL, type VARCHAR(20) NOT NULL, offer_url VARCHAR(500) DEFAULT NULL, source VARCHAR(30) NOT NULL, location VARCHAR(120) DEFAULT NULL, remote VARCHAR(60) DEFAULT NULL, rhythm VARCHAR(120) DEFAULT NULL, contract_start DATE DEFAULT NULL, contract_end DATE DEFAULT NULL, salary VARCHAR(60) DEFAULT NULL, status VARCHAR(20) NOT NULL, sent_at DATE DEFAULT NULL, response_at DATE DEFAULT NULL, response_summary LONGTEXT DEFAULT NULL, next_follow_up_at DATE DEFAULT NULL, follow_up_count INT NOT NULL, priority INT NOT NULL, notes LONGTEXT DEFAULT NULL, cv_version VARCHAR(60) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, company_id INT DEFAULT NULL, contact_id INT DEFAULT NULL, INDEX IDX_A45BDDC17B00651C (status), INDEX IDX_A45BDDC112AA5420 (next_follow_up_at), INDEX IDX_A45BDDC1979B1AD6 (company_id), INDEX IDX_A45BDDC1E7A1254A (contact_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE application_event (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, occurred_at DATETIME NOT NULL, note LONGTEXT DEFAULT NULL, application_id INT NOT NULL, INDEX IDX_D83AEDDD3E030ACD (application_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE audit_log (id INT AUTO_INCREMENT NOT NULL, actor VARCHAR(160) NOT NULL, action VARCHAR(40) NOT NULL, resource VARCHAR(60) NOT NULL, resource_id INT DEFAULT NULL, changes JSON NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_F6E1C0F58B8E8428 (created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE company (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(160) NOT NULL, address VARCHAR(255) DEFAULT NULL, city VARCHAR(120) DEFAULT NULL, website VARCHAR(255) DEFAULT NULL, notes LONGTEXT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contact (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(160) NOT NULL, role VARCHAR(120) DEFAULT NULL, email VARCHAR(180) DEFAULT NULL, phone VARCHAR(40) DEFAULT NULL, linkedin_url VARCHAR(255) DEFAULT NULL, company_id INT DEFAULT NULL, INDEX IDX_4C62E638979B1AD6 (company_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE letter (id INT AUTO_INCREMENT NOT NULL, variables JSON NOT NULL, subject VARCHAR(255) NOT NULL, body LONGTEXT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, application_id INT NOT NULL, template_id INT DEFAULT NULL, INDEX IDX_8E02EE0A3E030ACD (application_id), INDEX IDX_8E02EE0A5DA0FB8 (template_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE letter_template (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, subject VARCHAR(255) NOT NULL, body LONGTEXT NOT NULL, is_default TINYINT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE message (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, body LONGTEXT NOT NULL, created_at DATETIME NOT NULL, read_at DATETIME DEFAULT NULL, archived TINYINT NOT NULL, INDEX IDX_B6BD307F8B8E8428 (created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE profile (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, handle VARCHAR(60) NOT NULL, headline VARCHAR(120) NOT NULL, bio LONGTEXT NOT NULL, status VARCHAR(120) NOT NULL, city VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL, phone VARCHAR(40) DEFAULT NULL, github_url VARCHAR(255) DEFAULT NULL, linkedin_url VARCHAR(255) DEFAULT NULL, readme LONGTEXT NOT NULL, cv_path VARCHAR(255) DEFAULT NULL, photo_path VARCHAR(255) DEFAULT NULL, years_experience INT NOT NULL, technologies_count INT NOT NULL, seo_description VARCHAR(300) NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE project (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(120) NOT NULL, slug VARCHAR(120) NOT NULL, summary VARCHAR(300) NOT NULL, description LONGTEXT NOT NULL, image VARCHAR(255) DEFAULT NULL, technologies JSON NOT NULL, languages JSON NOT NULL, date DATE DEFAULT NULL, demo_url VARCHAR(255) DEFAULT NULL, repo_url VARCHAR(255) DEFAULT NULL, label VARCHAR(40) NOT NULL, pinned TINYINT NOT NULL, position INT NOT NULL, published TINYINT NOT NULL, UNIQUE INDEX UNIQ_2FB3D0EE989D9B62 (slug), INDEX IDX_2FB3D0EE683C6017462CE4F5 (published, position), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE skill (id INT AUTO_INCREMENT NOT NULL, category VARCHAR(60) NOT NULL, name VARCHAR(60) NOT NULL, position INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE timeline_item (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(160) NOT NULL, period VARCHAR(60) NOT NULL, description LONGTEXT NOT NULL, current TINYINT NOT NULL, position INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE application ADD CONSTRAINT FK_A45BDDC1979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE application ADD CONSTRAINT FK_A45BDDC1E7A1254A FOREIGN KEY (contact_id) REFERENCES contact (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE application_event ADD CONSTRAINT FK_D83AEDDD3E030ACD FOREIGN KEY (application_id) REFERENCES application (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE contact ADD CONSTRAINT FK_4C62E638979B1AD6 FOREIGN KEY (company_id) REFERENCES company (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE letter ADD CONSTRAINT FK_8E02EE0A3E030ACD FOREIGN KEY (application_id) REFERENCES application (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE letter ADD CONSTRAINT FK_8E02EE0A5DA0FB8 FOREIGN KEY (template_id) REFERENCES letter_template (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE application DROP FOREIGN KEY FK_A45BDDC1979B1AD6');
        $this->addSql('ALTER TABLE application DROP FOREIGN KEY FK_A45BDDC1E7A1254A');
        $this->addSql('ALTER TABLE application_event DROP FOREIGN KEY FK_D83AEDDD3E030ACD');
        $this->addSql('ALTER TABLE contact DROP FOREIGN KEY FK_4C62E638979B1AD6');
        $this->addSql('ALTER TABLE letter DROP FOREIGN KEY FK_8E02EE0A3E030ACD');
        $this->addSql('ALTER TABLE letter DROP FOREIGN KEY FK_8E02EE0A5DA0FB8');
        $this->addSql('DROP TABLE api_token');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE application');
        $this->addSql('DROP TABLE application_event');
        $this->addSql('DROP TABLE audit_log');
        $this->addSql('DROP TABLE company');
        $this->addSql('DROP TABLE contact');
        $this->addSql('DROP TABLE letter');
        $this->addSql('DROP TABLE letter_template');
        $this->addSql('DROP TABLE message');
        $this->addSql('DROP TABLE profile');
        $this->addSql('DROP TABLE project');
        $this->addSql('DROP TABLE skill');
        $this->addSql('DROP TABLE timeline_item');
    }
}
