<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000004 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add unique constraint on lessons(date, participant_id) to enforce import dedup at DB level';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons ADD UNIQUE INDEX uniq_lesson_import_key (date, participant_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons DROP INDEX uniq_lesson_import_key');
    }
}
