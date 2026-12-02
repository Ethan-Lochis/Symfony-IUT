<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261125105726 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE game_request_vote (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, game_request_id INT NOT NULL, user_id INT NOT NULL, UNIQUE INDEX unique_game_request_vote (game_request_id, user_id), INDEX IDX_CB6796F0ACA27F48 (game_request_id), INDEX IDX_CB6796F0A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE game_request_vote ADD CONSTRAINT FK_CB6796F0ACA27F48 FOREIGN KEY (game_request_id) REFERENCES game_request (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE game_request_vote ADD CONSTRAINT FK_CB6796F0A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('INSERT INTO game_request_vote (game_request_id, user_id, created_at) SELECT game_request_id, user_id, NOW() FROM game_request_votes');
        $this->addSql('ALTER TABLE game_request_votes DROP FOREIGN KEY `FK_A6785A81A76ED395`');
        $this->addSql('ALTER TABLE game_request_votes DROP FOREIGN KEY `FK_A6785A81ACA27F48`');
        $this->addSql('DROP TABLE game_request_votes');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE game_request_votes (game_request_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_A6785A81A76ED395 (user_id), INDEX IDX_A6785A81ACA27F48 (game_request_id), PRIMARY KEY (game_request_id, user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci` ENGINE = InnoDB COMMENT = \'\' ');
        $this->addSql('ALTER TABLE game_request_votes ADD CONSTRAINT `FK_A6785A81A76ED395` FOREIGN KEY (user_id) REFERENCES user (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE game_request_votes ADD CONSTRAINT `FK_A6785A81ACA27F48` FOREIGN KEY (game_request_id) REFERENCES game_request (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('ALTER TABLE game_request_vote DROP FOREIGN KEY FK_CB6796F0ACA27F48');
        $this->addSql('ALTER TABLE game_request_vote DROP FOREIGN KEY FK_CB6796F0A76ED395');
        $this->addSql('DROP TABLE game_request_vote');
    }
}
