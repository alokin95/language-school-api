<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260420140905 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE packages (package_id VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, number_of_lessons INT DEFAULT NULL, weekly_frequency INT NOT NULL, duration_in_days INT DEFAULT NULL, pricing_model VARCHAR(255) NOT NULL, price JSON NOT NULL, description LONGTEXT DEFAULT NULL, installment_plan JSON DEFAULT NULL, UNIQUE INDEX UNIQ_9BB5C0A75E237E06 (name), PRIMARY KEY (package_id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE packages');
    }
}
