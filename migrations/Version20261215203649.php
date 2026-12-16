<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261215203649 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the Traefik routers of the servers';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE traefik_router (id BINARY(16) NOT NULL, created_at DATETIME NOT NULL, modified_at DATETIME NOT NULL, created_by VARCHAR(255) DEFAULT \'\' NOT NULL, modified_by VARCHAR(255) DEFAULT \'\' NOT NULL, container VARCHAR(255) DEFAULT NULL, name VARCHAR(255) NOT NULL, provider VARCHAR(50) NOT NULL, rule LONGTEXT NOT NULL, hosts JSON NOT NULL, entry_points JSON NOT NULL, middlewares JSON NOT NULL, service VARCHAR(255) DEFAULT NULL, status VARCHAR(50) NOT NULL, errors JSON NOT NULL, public TINYINT NOT NULL, server_id BINARY(16) NOT NULL, detection_result_id BINARY(16) NOT NULL, installation_id BINARY(16) DEFAULT NULL, INDEX IDX_EA91A3B61844E6B7 (server_id), INDEX IDX_EA91A3B6D74ABC36 (detection_result_id), INDEX IDX_EA91A3B6167B88B4 (installation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE traefik_router ADD CONSTRAINT FK_EA91A3B61844E6B7 FOREIGN KEY (server_id) REFERENCES server (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE traefik_router ADD CONSTRAINT FK_EA91A3B6D74ABC36 FOREIGN KEY (detection_result_id) REFERENCES detection_result (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE traefik_router ADD CONSTRAINT FK_EA91A3B6167B88B4 FOREIGN KEY (installation_id) REFERENCES installation (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE traefik_router DROP FOREIGN KEY FK_EA91A3B61844E6B7');
        $this->addSql('ALTER TABLE traefik_router DROP FOREIGN KEY FK_EA91A3B6D74ABC36');
        $this->addSql('ALTER TABLE traefik_router DROP FOREIGN KEY FK_EA91A3B6167B88B4');
        $this->addSql('DROP TABLE traefik_router');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
