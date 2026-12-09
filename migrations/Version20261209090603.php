<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261209090603 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE INDEX idx_game_title ON game (title)');
        $this->addSql('CREATE INDEX idx_game_released_date ON game (released_date)');
        $this->addSql('CREATE INDEX idx_game_request_status_upvotes_created ON game_request (status, upvotes_count, created_at)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX idx_game_title ON game');
        $this->addSql('DROP INDEX idx_game_released_date ON game');
        $this->addSql('DROP INDEX idx_game_request_status_upvotes_created ON game_request');
    }
}
