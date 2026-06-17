<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000008 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Backfill schedule from existing date column (null time, Europe/Belgrade)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE lessons SET schedule = CONCAT('{\"date\":\"', DATE_FORMAT(date, '%Y-%m-%d'), '\",\"time\":null,\"tz\":\"Europe/Belgrade\"}')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('UPDATE lessons SET schedule = NULL');
    }
}
