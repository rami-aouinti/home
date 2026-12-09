<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209130100 extends AbstractMigration
{
 public function getDescription():string{return 'Google Calendar selected sync sources and bounded execution history';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void {
  $this->addSql('CREATE TABLE workspace_google_sync_source (owner_id INT NOT NULL, calendar_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, calendar_id VARCHAR(1024) NOT NULL, enabled TINYINT(1) NOT NULL DEFAULT 1, revision INT NOT NULL DEFAULT 1, next_run_at DATETIME NOT NULL, lease_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, lease_until DATETIME DEFAULT NULL, last_success_at DATETIME DEFAULT NULL, failures INT NOT NULL DEFAULT 0, PRIMARY KEY(owner_id,calendar_hash), INDEX google_sync_due(enabled,next_run_at)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $this->addSql('CREATE TABLE workspace_google_sync_run (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, owner_id INT NOT NULL, calendar_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, status VARCHAR(16) NOT NULL, created_count INT NOT NULL DEFAULT 0, updated_count INT NOT NULL DEFAULT 0, removed_count INT NOT NULL DEFAULT 0, error_code VARCHAR(64) DEFAULT NULL, finished_at DATETIME NOT NULL, INDEX google_sync_history(owner_id,id)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema):void {$this->addSql('DROP TABLE workspace_google_sync_run');$this->addSql('DROP TABLE workspace_google_sync_source');}
}
