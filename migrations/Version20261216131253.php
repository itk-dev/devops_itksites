<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216131253 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store the harvester version of each server';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE server ADD harvester_version VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE server DROP harvester_version');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
