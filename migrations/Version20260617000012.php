<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000012 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add lessons.engagement_id — opaque reference to Engagement BC (null for standalone lessons)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons ADD COLUMN engagement_id VARCHAR(255) NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons DROP COLUMN engagement_id');
    }
}
