<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261218102906 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store the Docker containers of each server and their findings';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE host_container (id BINARY(16) NOT NULL, created_at DATETIME NOT NULL, modified_at DATETIME NOT NULL, created_by VARCHAR(255) DEFAULT \'\' NOT NULL, modified_by VARCHAR(255) DEFAULT \'\' NOT NULL, name VARCHAR(255) NOT NULL, image VARCHAR(255) NOT NULL, image_tags JSON NOT NULL, state VARCHAR(50) NOT NULL, exit_code INT NOT NULL, restart_count INT NOT NULL, container_created_at DATETIME DEFAULT NULL, started_at DATETIME DEFAULT NULL, compose_project VARCHAR(255) DEFAULT NULL, compose_service VARCHAR(255) DEFAULT NULL, working_dir VARCHAR(255) DEFAULT NULL, finding VARCHAR(50) DEFAULT NULL, server_id BINARY(16) NOT NULL, detection_result_id BINARY(16) NOT NULL, installation_id BINARY(16) DEFAULT NULL, INDEX finding_idx (finding), INDEX IDX_3327B0B61844E6B7 (server_id), INDEX IDX_3327B0B6D74ABC36 (detection_result_id), INDEX IDX_3327B0B6167B88B4 (installation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE host_container ADD CONSTRAINT FK_3327B0B61844E6B7 FOREIGN KEY (server_id) REFERENCES server (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE host_container ADD CONSTRAINT FK_3327B0B6D74ABC36 FOREIGN KEY (detection_result_id) REFERENCES detection_result (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE host_container ADD CONSTRAINT FK_3327B0B6167B88B4 FOREIGN KEY (installation_id) REFERENCES installation (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE host_container DROP FOREIGN KEY FK_3327B0B61844E6B7');
        $this->addSql('ALTER TABLE host_container DROP FOREIGN KEY FK_3327B0B6D74ABC36');
        $this->addSql('ALTER TABLE host_container DROP FOREIGN KEY FK_3327B0B6167B88B4');
        $this->addSql('DROP TABLE host_container');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
