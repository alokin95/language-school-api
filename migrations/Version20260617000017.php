<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000017 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add lessons_draft staging table for import cleanup';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE lessons_draft (
                id                VARCHAR(255) NOT NULL PRIMARY KEY,
                student_draft_id  VARCHAR(255) NOT NULL,
                date              DATE         NOT NULL,
                time              VARCHAR(5)   NULL,
                amount            INT          NOT NULL DEFAULT 0,
                currency          VARCHAR(3)   NOT NULL DEFAULT \'RSD\',
                lesson_status     VARCHAR(20)  NOT NULL DEFAULT \'held\',
                payment_status    VARCHAR(20)  NOT NULL DEFAULT \'unpaid\',
                status            VARCHAR(20)  NOT NULL DEFAULT \'pending\',
                INDEX idx_lessons_draft_student (student_draft_id)
            )
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE lessons_draft');
    }
}
