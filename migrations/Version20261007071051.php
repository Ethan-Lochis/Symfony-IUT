<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261007071051 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE achievement (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT NOT NULL, icon_url VARCHAR(255) DEFAULT NULL, is_secret TINYINT DEFAULT NULL, created_at DATETIME NOT NULL, game_id INT NOT NULL, INDEX IDX_96737FF1E48FD905 (game_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE user_achievement (id INT AUTO_INCREMENT NOT NULL, unlocked_at DATETIME NOT NULL, user_id INT NOT NULL, achievement_id INT NOT NULL, INDEX IDX_3F68B664A76ED395 (user_id), INDEX IDX_3F68B664B3EC99FE (achievement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE achievement ADD CONSTRAINT FK_96737FF1E48FD905 FOREIGN KEY (game_id) REFERENCES game (id)');
        $this->addSql('ALTER TABLE user_achievement ADD CONSTRAINT FK_3F68B664A76ED395 FOREIGN KEY (user_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE user_achievement ADD CONSTRAINT FK_3F68B664B3EC99FE FOREIGN KEY (achievement_id) REFERENCES achievement (id)');
        $this->addSql('ALTER TABLE game ADD is_dlc TINYINT DEFAULT NULL, ADD submission_status VARCHAR(255) DEFAULT NULL, ADD created_at DATETIME NOT NULL, ADD parent_game_id INT DEFAULT NULL, ADD submitted_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE game ADD CONSTRAINT FK_232B318C96C7AD43 FOREIGN KEY (parent_game_id) REFERENCES game (id)');
        $this->addSql('ALTER TABLE game ADD CONSTRAINT FK_232B318C79F7D87D FOREIGN KEY (submitted_by_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_232B318C96C7AD43 ON game (parent_game_id)');
        $this->addSql('CREATE INDEX IDX_232B318C79F7D87D ON game (submitted_by_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE achievement DROP FOREIGN KEY FK_96737FF1E48FD905');
        $this->addSql('ALTER TABLE user_achievement DROP FOREIGN KEY FK_3F68B664A76ED395');
        $this->addSql('ALTER TABLE user_achievement DROP FOREIGN KEY FK_3F68B664B3EC99FE');
        $this->addSql('DROP TABLE achievement');
        $this->addSql('DROP TABLE user_achievement');
        $this->addSql('ALTER TABLE game DROP FOREIGN KEY FK_232B318C96C7AD43');
        $this->addSql('ALTER TABLE game DROP FOREIGN KEY FK_232B318C79F7D87D');
        $this->addSql('DROP INDEX IDX_232B318C96C7AD43 ON game');
        $this->addSql('DROP INDEX IDX_232B318C79F7D87D ON game');
        $this->addSql('ALTER TABLE game DROP is_dlc, DROP submission_status, DROP created_at, DROP parent_game_id, DROP submitted_by_id');
    }
}
