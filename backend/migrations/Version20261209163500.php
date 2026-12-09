<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209163500 extends AbstractMigration {
 public function getDescription():string{return 'Binary version ordering and active attachment history';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{
  $this->addSql('ALTER TABLE workspace_vault_attachment ADD version_no INT DEFAULT NULL');
  $this->addSql('UPDATE workspace_vault_attachment a JOIN (SELECT object_id,ROW_NUMBER() OVER(PARTITION BY owner_id,document_id ORDER BY created_at,object_id) AS n FROM workspace_vault_attachment) v ON v.object_id=a.object_id SET a.version_no=v.n');
  $this->addSql('ALTER TABLE workspace_vault_attachment MODIFY version_no INT NOT NULL, ADD UNIQUE KEY vault_binary_version (owner_id,document_id,version_no), ADD UNIQUE KEY vault_attachment_identity (owner_id,document_id,object_id)');
  $this->addSql('CREATE TABLE workspace_vault_selection (owner_id INT NOT NULL,document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,revision INT NOT NULL,object_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,PRIMARY KEY(owner_id,document_id),CONSTRAINT vault_selection_document_fk FOREIGN KEY(owner_id,document_id) REFERENCES workspace_document_record(owner_id,id) ON DELETE CASCADE,CONSTRAINT vault_selection_attachment_fk FOREIGN KEY(owner_id,document_id,object_id) REFERENCES workspace_vault_attachment(owner_id,document_id,object_id) ON DELETE RESTRICT) DEFAULT CHARACTER SET utf8mb4');
  $this->addSql('CREATE TABLE workspace_vault_selection_event (owner_id INT NOT NULL,document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,revision INT NOT NULL,object_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,created_at DATETIME NOT NULL,PRIMARY KEY(owner_id,document_id,revision),CONSTRAINT vault_selection_event_fk FOREIGN KEY(owner_id,document_id) REFERENCES workspace_document_record(owner_id,id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4');
 }
 public function down(Schema $schema):void{
  $this->addSql('DROP TABLE workspace_vault_selection_event');$this->addSql('DROP TABLE workspace_vault_selection');
  $this->addSql('ALTER TABLE workspace_vault_attachment DROP INDEX vault_binary_version,DROP INDEX vault_attachment_identity,DROP version_no');
 }
}
