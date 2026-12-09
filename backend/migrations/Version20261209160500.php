<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209160500 extends AbstractMigration {
 public function getDescription():string{return 'Owner scoped document inventory metadata only';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{$this->addSql("CREATE TABLE workspace_document_record (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,owner_id INT NOT NULL,title VARCHAR(200) NOT NULL,category VARCHAR(24) NOT NULL,status VARCHAR(20) NOT NULL,revision INT NOT NULL,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,INDEX document_owner_category (owner_id,category,updated_at,id)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");}
 public function down(Schema $schema):void{$this->addSql('DROP TABLE workspace_document_record');}
}
