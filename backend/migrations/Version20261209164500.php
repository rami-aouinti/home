<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209164500 extends AbstractMigration {
 public function getDescription():string{return 'Vault quarantine scan attempts and verdict audit';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{
  $this->addSql('ALTER TABLE workspace_vault_attachment ADD scanned_at DATETIME DEFAULT NULL, ADD scan_attempts INT UNSIGNED NOT NULL DEFAULT 0, ADD INDEX vault_scan_queue (scan_state,scanned_at,created_at)');
  $this->addSql("CREATE TABLE workspace_vault_scan_event (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,owner_id INT NOT NULL,object_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,verdict VARCHAR(20) NOT NULL,created_at DATETIME NOT NULL,INDEX vault_scan_object (owner_id,object_id,id),CONSTRAINT vault_scan_object_fk FOREIGN KEY(owner_id,object_id) REFERENCES workspace_vault_object(owner_id,id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE workspace_vault_scan_event');$this->addSql('ALTER TABLE workspace_vault_attachment DROP INDEX vault_scan_queue,DROP scanned_at,DROP scan_attempts');}
}
