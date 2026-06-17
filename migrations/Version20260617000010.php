<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000010 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop legacy date column from lessons (replaced by schedule)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons DROP COLUMN date');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons ADD COLUMN date DATE NULL');
    }
}
