<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000007 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add schedule JSON column to lessons';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons ADD COLUMN schedule JSON NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons DROP COLUMN schedule');
    }
}
