<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209163700 extends AbstractMigration {
 public function getDescription():string{return 'Private document associations to career applications and interviews';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{
  $this->addSql('ALTER TABLE workspace_interview ADD UNIQUE KEY interview_owner_identity (owner_id,id)');
  $this->addSql('CREATE TABLE workspace_document_application (owner_id INT NOT NULL,document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,opportunity_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,created_at DATETIME NOT NULL,PRIMARY KEY(owner_id,document_id,opportunity_id),INDEX document_application_lookup (owner_id,opportunity_id),CONSTRAINT doc_application_document_fk FOREIGN KEY(owner_id,document_id) REFERENCES workspace_document_record(owner_id,id) ON DELETE CASCADE,CONSTRAINT doc_application_opportunity_fk FOREIGN KEY(opportunity_id) REFERENCES portfolio_opportunity(id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4');
  $this->addSql('CREATE TABLE workspace_document_interview (owner_id INT NOT NULL,document_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,interview_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,created_at DATETIME NOT NULL,PRIMARY KEY(owner_id,document_id,interview_id),INDEX document_interview_lookup (owner_id,interview_id),CONSTRAINT doc_interview_document_fk FOREIGN KEY(owner_id,document_id) REFERENCES workspace_document_record(owner_id,id) ON DELETE CASCADE,CONSTRAINT doc_interview_interview_fk FOREIGN KEY(owner_id,interview_id) REFERENCES workspace_interview(owner_id,id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4');
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE workspace_document_interview');$this->addSql('DROP TABLE workspace_document_application');$this->addSql('ALTER TABLE workspace_interview DROP INDEX interview_owner_identity');}
}
