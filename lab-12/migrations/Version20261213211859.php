<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213211859 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE api_evaluation_scores (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, score INTEGER NOT NULL, evaluation_id INTEGER NOT NULL, criterion_id INTEGER NOT NULL, CONSTRAINT FK_A16B09E1456C5646 FOREIGN KEY (evaluation_id) REFERENCES api_evaluations (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_A16B09E197766307 FOREIGN KEY (criterion_id) REFERENCES api_criteria (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_A16B09E1456C5646 ON api_evaluation_scores (evaluation_id)');
        $this->addSql('CREATE INDEX IDX_A16B09E197766307 ON api_evaluation_scores (criterion_id)');
        $this->addSql('CREATE TABLE api_evaluations (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, status VARCHAR(20) NOT NULL, comment CLOB NOT NULL, total_score DOUBLE PRECISION NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, startup_id INTEGER NOT NULL, expert_id INTEGER NOT NULL, CONSTRAINT FK_5105E39367B339C5 FOREIGN KEY (startup_id) REFERENCES api_startups (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_5105E393C5568CE4 FOREIGN KEY (expert_id) REFERENCES api_users (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_5105E39367B339C5 ON api_evaluations (startup_id)');
        $this->addSql('CREATE INDEX IDX_5105E393C5568CE4 ON api_evaluations (expert_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE api_evaluation_scores');
        $this->addSql('DROP TABLE api_evaluations');
    }
}
