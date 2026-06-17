<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000016 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop lessons.participant_id (replaced by lesson_participants join table)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons DROP COLUMN participant_id');
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE lessons ADD COLUMN participant_id VARCHAR(255) NULL COMMENT '(DC2Type:participant_id)'");
    }
}
