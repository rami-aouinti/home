<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208173000 extends AbstractMigration
{
 public function getDescription(): string {return 'Finite recurring calendar series and reminder delivery ledger';}
 public function isTransactional(): bool {return false;}
 public function up(Schema $schema): void {
  $this->addSql("ALTER TABLE workspace_calendar_event ADD series_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, ADD reminder_minutes INT DEFAULT NULL, ADD reminder_at DATETIME DEFAULT NULL, ADD INDEX calendar_series (owner_id,series_id), ADD INDEX calendar_reminder (reminder_at)");
  $this->addSql('CREATE TABLE workspace_calendar_reminder (event_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, reminder_at DATETIME NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(event_id,reminder_at), CONSTRAINT calendar_reminder_fk FOREIGN KEY(event_id) REFERENCES workspace_calendar_event(id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema): void {$this->addSql('DROP TABLE workspace_calendar_reminder');$this->addSql('ALTER TABLE workspace_calendar_event DROP INDEX calendar_series, DROP INDEX calendar_reminder, DROP series_id, DROP reminder_minutes, DROP reminder_at');}
}
