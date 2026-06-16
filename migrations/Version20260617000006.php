<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000006 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create lesson_import_ledger table for idempotent import tracking';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE lesson_import_ledger (
            date DATE NOT NULL,
            participant_id VARCHAR(255) NOT NULL,
            occurrence SMALLINT UNSIGNED NOT NULL,
            PRIMARY KEY (date, participant_id, occurrence)
        ) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE lesson_import_ledger');
    }
}
