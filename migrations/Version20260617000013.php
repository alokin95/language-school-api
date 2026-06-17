<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000013 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add lessons.package_template_id (non-nullable snapshot), drop participant_id';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE lessons ADD COLUMN package_template_id VARCHAR(255) NOT NULL DEFAULT 'system_standalone'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons DROP COLUMN package_template_id');
    }
}
