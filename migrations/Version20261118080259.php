<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261118080259 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game CHANGE is_dlc is_dlc TINYINT NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX unique_user_achievement ON user_achievement (user_id, achievement_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game CHANGE is_dlc is_dlc TINYINT DEFAULT NULL');
        $this->addSql('DROP INDEX unique_user_achievement ON user_achievement');
    }
}
