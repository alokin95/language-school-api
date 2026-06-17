<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make students.last_name nullable';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE students MODIFY COLUMN last_name VARCHAR(255) NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE students MODIFY COLUMN last_name VARCHAR(255) NOT NULL');
    }
}
