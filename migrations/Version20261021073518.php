<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261021073518 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE game_request (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, external_url VARCHAR(255) DEFAULT NULL, status VARCHAR(50) NOT NULL, admin_feedback LONGTEXT DEFAULT NULL, upvotes_count INT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, requested_by_id INT NOT NULL, INDEX IDX_AE55F0B04DA1E751 (requested_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE game_request_votes (game_request_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_A6785A81ACA27F48 (game_request_id), INDEX IDX_A6785A81A76ED395 (user_id), PRIMARY KEY (game_request_id, user_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE game_request ADD CONSTRAINT FK_AE55F0B04DA1E751 FOREIGN KEY (requested_by_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE game_request_votes ADD CONSTRAINT FK_A6785A81ACA27F48 FOREIGN KEY (game_request_id) REFERENCES game_request (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE game_request_votes ADD CONSTRAINT FK_A6785A81A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game_request DROP FOREIGN KEY FK_AE55F0B04DA1E751');
        $this->addSql('ALTER TABLE game_request_votes DROP FOREIGN KEY FK_A6785A81ACA27F48');
        $this->addSql('ALTER TABLE game_request_votes DROP FOREIGN KEY FK_A6785A81A76ED395');
        $this->addSql('DROP TABLE game_request');
        $this->addSql('DROP TABLE game_request_votes');
    }
}
