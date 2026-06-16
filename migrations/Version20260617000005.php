<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000005 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop unique constraint on lessons(date, participant_id) to allow multiple lessons per participant per day';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons DROP INDEX uniq_lesson_import_key');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons ADD UNIQUE INDEX uniq_lesson_import_key (date, participant_id)');
    }
}
