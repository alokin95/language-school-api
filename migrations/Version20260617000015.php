<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000015 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add students_draft staging table for import cleanup';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE students_draft (
                id       VARCHAR(255) NOT NULL PRIMARY KEY,
                raw_name VARCHAR(255) NOT NULL,
                status   VARCHAR(20)  NOT NULL DEFAULT \'pending\'
            )
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE students_draft');
    }
}
