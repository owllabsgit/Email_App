<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260219095329 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__scheduled_email AS SELECT id, sender, recipient, subject, content, is_html, send_at, created_at FROM scheduled_email');
        $this->addSql('DROP TABLE scheduled_email');
        $this->addSql('CREATE TABLE scheduled_email (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, sender VARCHAR(255) NOT NULL, recipient VARCHAR(255) NOT NULL, subject VARCHAR(255) NOT NULL, content CLOB NOT NULL, is_html BOOLEAN NOT NULL, send_at DATETIME NOT NULL, created_at DATETIME NOT NULL, sent BOOLEAN DEFAULT 0 NOT NULL)');
        $this->addSql('INSERT INTO scheduled_email (id, sender, recipient, subject, content, is_html, send_at, created_at) SELECT id, sender, recipient, subject, content, is_html, send_at, created_at FROM __temp__scheduled_email');
        $this->addSql('DROP TABLE __temp__scheduled_email');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__scheduled_email AS SELECT id, sender, recipient, subject, content, is_html, send_at, created_at FROM scheduled_email');
        $this->addSql('DROP TABLE scheduled_email');
        $this->addSql('CREATE TABLE scheduled_email (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, sender VARCHAR(255) NOT NULL, recipient VARCHAR(255) NOT NULL, subject VARCHAR(255) NOT NULL, content CLOB NOT NULL, is_html BOOLEAN NOT NULL, send_at DATETIME NOT NULL, created_at DATETIME NOT NULL, status VARCHAR(20) NOT NULL, error_message CLOB DEFAULT NULL, sent_at DATETIME DEFAULT NULL)');
        $this->addSql('INSERT INTO scheduled_email (id, sender, recipient, subject, content, is_html, send_at, created_at) SELECT id, sender, recipient, subject, content, is_html, send_at, created_at FROM __temp__scheduled_email');
        $this->addSql('DROP TABLE __temp__scheduled_email');
    }
}
