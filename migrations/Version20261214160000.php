<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261214160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Record when a handler processed a detection result';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE detection_result ADD processed_at DATETIME DEFAULT NULL');
        // The handlers already processed the existing results of their types in the 1.x format.
        // Other results stay NULL, so a handler that supports them later processes them.
        $this->addSql("UPDATE detection_result SET processed_at = modified_at WHERE type IN ('dir', 'docker', 'drupal', 'git', 'nginx', 'symfony') AND (harvester_version IS NULL OR harvester_version LIKE '1.%')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE detection_result DROP processed_at');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
