<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216125144 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store the advisories of each installation, from its composer audit and drupal.org';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE installation_advisory (installation_id BINARY(16) NOT NULL, advisory_id BINARY(16) NOT NULL, INDEX IDX_81F7421A167B88B4 (installation_id), INDEX IDX_81F7421A46CB6A73 (advisory_id), PRIMARY KEY (installation_id, advisory_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE installation_advisory ADD CONSTRAINT FK_81F7421A167B88B4 FOREIGN KEY (installation_id) REFERENCES installation (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE installation_advisory ADD CONSTRAINT FK_81F7421A46CB6A73 FOREIGN KEY (advisory_id) REFERENCES advisory (id) ON DELETE CASCADE');
        // Start from the advisories of the installed versions. The next audit of each site replaces them.
        $this->addSql('INSERT IGNORE INTO installation_advisory (installation_id, advisory_id) SELECT ipv.installation_id, pva.advisory_id FROM installation_package_version ipv JOIN package_version_advisory pva ON pva.package_version_id = ipv.package_version_id');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE installation_advisory DROP FOREIGN KEY FK_81F7421A167B88B4');
        $this->addSql('ALTER TABLE installation_advisory DROP FOREIGN KEY FK_81F7421A46CB6A73');
        $this->addSql('DROP TABLE installation_advisory');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
