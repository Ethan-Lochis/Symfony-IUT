<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261118073111 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game DROP FOREIGN KEY `FK_232B318C79F7D87D`');
        $this->addSql('DROP INDEX IDX_232B318C79F7D87D ON game');
        $this->addSql('ALTER TABLE game DROP submission_status, DROP submitted_by_id');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game ADD submission_status VARCHAR(255) DEFAULT NULL, ADD submitted_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE game ADD CONSTRAINT `FK_232B318C79F7D87D` FOREIGN KEY (submitted_by_id) REFERENCES user (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE INDEX IDX_232B318C79F7D87D ON game (submitted_by_id)');
    }
}
