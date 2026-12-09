<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209162800 extends AbstractMigration {
 public function getDescription():string{return 'Immutable document inventory revision snapshots';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{
  $this->addSql('CREATE TABLE workspace_document_version (owner_id INT NOT NULL,document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,version INT NOT NULL,title VARCHAR(200) NOT NULL,category VARCHAR(24) NOT NULL,status VARCHAR(20) NOT NULL,restored_from INT DEFAULT NULL,created_at DATETIME NOT NULL,PRIMARY KEY(owner_id,document_id,version),CONSTRAINT document_version_fk FOREIGN KEY(owner_id,document_id) REFERENCES workspace_document_record(owner_id,id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4');
  $this->addSql('INSERT INTO workspace_document_version (owner_id,document_id,version,title,category,status,created_at) SELECT owner_id,id,revision,title,category,status,updated_at FROM workspace_document_record');
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE workspace_document_version');}
}
