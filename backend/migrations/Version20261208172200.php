<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208172200 extends AbstractMigration
{
 public function getDescription(): string {return 'Private calendar events with exclusive end dates and UTC timed events';}
 public function isTransactional(): bool {return false;}
 public function up(Schema $schema): void {
  $this->addSql('CREATE TABLE workspace_calendar_event (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, owner_id INT NOT NULL, title VARCHAR(200) NOT NULL, description TEXT NOT NULL, location VARCHAR(250) NOT NULL, category VARCHAR(24) NOT NULL, all_day TINYINT(1) NOT NULL, start_at DATETIME DEFAULT NULL, end_at DATETIME DEFAULT NULL, start_date DATE DEFAULT NULL, end_date DATE DEFAULT NULL, revision INT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX calendar_owner_time (owner_id,start_at,end_at), INDEX calendar_owner_date (owner_id,start_date,end_date)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema): void {$this->addSql('DROP TABLE workspace_calendar_event');}
}
