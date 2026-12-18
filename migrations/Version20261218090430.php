<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261218090430 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store the PHP branches and their newest releases from php.net';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE php_release (id BINARY(16) NOT NULL, created_at DATETIME NOT NULL, modified_at DATETIME NOT NULL, created_by VARCHAR(255) DEFAULT \'\' NOT NULL, modified_by VARCHAR(255) DEFAULT \'\' NOT NULL, latest_version VARCHAR(20) DEFAULT NULL, latest_security_version VARCHAR(20) DEFAULT NULL, security_support_end DATE NOT NULL, branch VARCHAR(10) NOT NULL, UNIQUE INDEX UNIQ_281B5947BB861B1F (branch), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE php_release');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
