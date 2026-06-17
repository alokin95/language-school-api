<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260617000011 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Make lessons.participant_id nullable (engagement lessons have no direct participant)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons MODIFY participant_id VARCHAR(255) NULL COMMENT \'(DC2Type:participant_id)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE lessons MODIFY participant_id VARCHAR(255) NOT NULL COMMENT \'(DC2Type:participant_id)\'');
    }
}
