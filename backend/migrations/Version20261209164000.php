<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209164000 extends AbstractMigration {
 public function getDescription():string{return 'Document tags, expiry dates and deduplicated renewal reminders';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{
  $this->addSql("ALTER TABLE workspace_document_record ADD tags VARCHAR(500) NOT NULL DEFAULT '', ADD expires_on DATE DEFAULT NULL, ADD reminder_days SMALLINT DEFAULT NULL, ADD INDEX document_expiry (owner_id,status,expires_on)");
  $this->addSql("ALTER TABLE workspace_document_version ADD tags VARCHAR(500) NOT NULL DEFAULT '', ADD expires_on DATE DEFAULT NULL, ADD reminder_days SMALLINT DEFAULT NULL");
  $this->addSql('CREATE TABLE workspace_document_reminder (owner_id INT NOT NULL,document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,expires_on DATE NOT NULL,reminder_days SMALLINT NOT NULL,created_at DATETIME NOT NULL,PRIMARY KEY(owner_id,document_id,expires_on,reminder_days),CONSTRAINT document_reminder_fk FOREIGN KEY(owner_id,document_id) REFERENCES workspace_document_record(owner_id,id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4');
 }
 public function down(Schema $schema):void{
  $this->addSql('DROP TABLE workspace_document_reminder');
  $this->addSql('ALTER TABLE workspace_document_version DROP tags,DROP expires_on,DROP reminder_days');
  $this->addSql('ALTER TABLE workspace_document_record DROP INDEX document_expiry,DROP tags,DROP expires_on,DROP reminder_days');
 }
}
