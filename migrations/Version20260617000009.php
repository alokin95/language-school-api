<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000009 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make schedule NOT NULL after backfill';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons MODIFY COLUMN schedule JSON NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons MODIFY COLUMN schedule JSON NULL');
    }
}
