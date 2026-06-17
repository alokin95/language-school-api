<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000014 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add lesson_participants join table for standalone lesson participants';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE lesson_participants (
                lesson_id    VARCHAR(255) NOT NULL,
                student_id   VARCHAR(255) NOT NULL,
                PRIMARY KEY (lesson_id, student_id),
                INDEX idx_lesson_participants_lesson (lesson_id),
                INDEX idx_lesson_participants_student (student_id)
            )
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE lesson_participants');
    }
}
