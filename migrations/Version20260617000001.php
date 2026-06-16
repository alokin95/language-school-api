<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create lessons table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE lessons (
            id VARCHAR(255) NOT NULL,
            participant_id VARCHAR(255) NOT NULL,
            date DATE NOT NULL COMMENT \'(DC2Type:date_immutable)\',
            amount JSON NOT NULL COMMENT \'(DC2Type:money)\',
            payment_status VARCHAR(50) NOT NULL,
            status VARCHAR(50) NOT NULL,
            PRIMARY KEY (id)
        ) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE lessons');
    }
}
