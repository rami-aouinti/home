<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209125800 extends AbstractMigration
{
 public function getDescription():string{return 'Read-only Google Calendar imported event cache';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE workspace_google_event (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, owner_id INT NOT NULL, calendar_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, event_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, calendar_id VARCHAR(1024) NOT NULL, external_id VARCHAR(1024) NOT NULL, title VARCHAR(200) NOT NULL, description TEXT NOT NULL, location VARCHAR(250) NOT NULL, category VARCHAR(24) NOT NULL, all_day TINYINT(1) NOT NULL, start_at DATETIME DEFAULT NULL, end_at DATETIME DEFAULT NULL, start_date DATE DEFAULT NULL, end_date DATE DEFAULT NULL, synced_at DATETIME NOT NULL, UNIQUE KEY google_event_identity(owner_id,calendar_hash,event_hash), INDEX google_event_time(owner_id,start_at,end_at), INDEX google_event_date(owner_id,start_date,end_date)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE workspace_google_event');}
}
