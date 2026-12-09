<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209153500 extends AbstractMigration {
 public function getDescription(): string {return 'Optional career application metadata';}
 public function isTransactional(): bool {return false;}
 public function up(Schema $schema): void {$this->addSql("ALTER TABLE portfolio_opportunity ADD job_url VARCHAR(1000) DEFAULT NULL, ADD location VARCHAR(200) DEFAULT NULL, ADD work_mode VARCHAR(20) DEFAULT NULL, ADD salary_min INT DEFAULT NULL, ADD salary_max INT DEFAULT NULL, ADD priority VARCHAR(16) NOT NULL DEFAULT 'normal', ADD technologies VARCHAR(500) DEFAULT NULL, ADD applied_date DATE DEFAULT NULL, ADD follow_up_date DATE DEFAULT NULL, ADD INDEX career_followup (follow_up_date,status)");}
 public function down(Schema $schema): void {$this->addSql('ALTER TABLE portfolio_opportunity DROP INDEX career_followup, DROP job_url, DROP location, DROP work_mode, DROP salary_min, DROP salary_max, DROP priority, DROP technologies, DROP applied_date, DROP follow_up_date');}
}
