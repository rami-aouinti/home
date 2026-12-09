<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209162000 extends AbstractMigration {
 public function getDescription():string{return 'Vault document associations and quarantine state';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{
  $this->addSql('ALTER TABLE workspace_document_record ADD UNIQUE INDEX vault_document_owner_id (owner_id,id)');
  $this->addSql('ALTER TABLE workspace_vault_object ADD UNIQUE INDEX vault_object_owner_id (owner_id,id)');
  $this->addSql("CREATE TABLE workspace_vault_attachment (object_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY, owner_id INT NOT NULL, document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, mime VARCHAR(64) NOT NULL, scan_state VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, INDEX vault_attachment_document (owner_id,document_id), CONSTRAINT vault_attachment_document_fk FOREIGN KEY(owner_id,document_id) REFERENCES workspace_document_record(owner_id,id) ON DELETE RESTRICT, CONSTRAINT vault_attachment_object_fk FOREIGN KEY(owner_id,object_id) REFERENCES workspace_vault_object(owner_id,id) ON DELETE RESTRICT) DEFAULT CHARACTER SET utf8mb4");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE workspace_vault_attachment');$this->addSql('ALTER TABLE workspace_vault_object DROP INDEX vault_object_owner_id');$this->addSql('ALTER TABLE workspace_document_record DROP INDEX vault_document_owner_id');}
}
