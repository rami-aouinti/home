<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209165500 extends AbstractMigration {
 public function getDescription():string{return 'Durable document pins for staged isolated vault registration';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{$this->addSql('CREATE TABLE workspace_vault_document_pin (owner_id INT NOT NULL,document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,created_at DATETIME NOT NULL,PRIMARY KEY(owner_id,document_id),CONSTRAINT vault_pin_document_fk FOREIGN KEY(owner_id,document_id) REFERENCES workspace_document_record(owner_id,id) ON DELETE RESTRICT) ENGINE=InnoDB');}
 public function down(Schema $schema):void{$this->abortIf(true,'Automatic removal of durable vault pins is unsafe');}
}
