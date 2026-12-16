<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216095849 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the stats_snapshot table for the dashboard trends';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE stats_snapshot (id BINARY(16) NOT NULL, created_at DATETIME NOT NULL, modified_at DATETIME NOT NULL, created_by VARCHAR(255) DEFAULT \'\' NOT NULL, modified_by VARCHAR(255) DEFAULT \'\' NOT NULL, day DATE NOT NULL, metrics JSON NOT NULL, UNIQUE INDEX UNIQ_390E823DE5A02990 (day), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE stats_snapshot');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
