<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209154700 extends AbstractMigration {
 public function getDescription():string{return 'Private professional network directory and communication history';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{
  $this->addSql('CREATE TABLE workspace_company (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,owner_id INT NOT NULL,name VARCHAR(150) NOT NULL,website VARCHAR(1000) DEFAULT NULL,location VARCHAR(200) NOT NULL,notes TEXT NOT NULL,revision INT NOT NULL,updated_at DATETIME NOT NULL,UNIQUE KEY company_owner_id (owner_id,id),INDEX company_owner_name (owner_id,name)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $this->addSql('CREATE TABLE workspace_recruiter (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,owner_id INT NOT NULL,company_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,opportunity_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,name VARCHAR(150) NOT NULL,email VARCHAR(254) DEFAULT NULL,phone VARCHAR(60) NOT NULL,role VARCHAR(150) NOT NULL,notes TEXT NOT NULL,revision INT NOT NULL,updated_at DATETIME NOT NULL,UNIQUE KEY recruiter_owner_id (owner_id,id),CONSTRAINT network_company_fk FOREIGN KEY(owner_id,company_id) REFERENCES workspace_company(owner_id,id) ON DELETE RESTRICT,CONSTRAINT network_opportunity_fk FOREIGN KEY(opportunity_id) REFERENCES portfolio_opportunity(id) ON DELETE SET NULL,INDEX recruiter_owner_name (owner_id,name)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $this->addSql('CREATE TABLE workspace_recruiter_exchange (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,owner_id INT NOT NULL,recruiter_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,channel VARCHAR(20) NOT NULL,exchange_date DATE NOT NULL,summary TEXT NOT NULL,created_at DATETIME NOT NULL,CONSTRAINT network_exchange_fk FOREIGN KEY(owner_id,recruiter_id) REFERENCES workspace_recruiter(owner_id,id) ON DELETE CASCADE,INDEX network_exchange_date (owner_id,recruiter_id,exchange_date)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE workspace_recruiter_exchange');$this->addSql('DROP TABLE workspace_recruiter');$this->addSql('DROP TABLE workspace_company');}
}
