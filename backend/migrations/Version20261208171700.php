<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208171700 extends AbstractMigration
{
 public function getDescription(): string {return 'Task recurrence and idempotent deadline reminders';}
 public function isTransactional(): bool {return false;}
 public function up(Schema $schema): void {
  $this->addSql("ALTER TABLE workspace_task ADD recurrence VARCHAR(16) NOT NULL DEFAULT 'none', ADD reminder_days SMALLINT DEFAULT NULL, ADD next_task_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, ADD INDEX task_automation (owner_id,status,due_date)");
  $this->addSql('CREATE TABLE workspace_task_reminder (task_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, due_date DATE NOT NULL, lead_days SMALLINT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(task_id,due_date,lead_days), CONSTRAINT task_reminder_fk FOREIGN KEY(task_id) REFERENCES workspace_task(id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema): void {$this->addSql('DROP TABLE workspace_task_reminder');$this->addSql('ALTER TABLE workspace_task DROP INDEX task_automation, DROP recurrence, DROP reminder_days, DROP next_task_id');}
}
