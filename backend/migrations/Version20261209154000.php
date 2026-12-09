<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209154000 extends AbstractMigration {
 public function getDescription():string{return 'Owner scoped interview preparation and outcomes';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{$this->addSql("CREATE TABLE workspace_interview (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY, owner_id INT NOT NULL, opportunity_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, title VARCHAR(200) NOT NULL, kind VARCHAR(20) NOT NULL, status VARCHAR(20) NOT NULL, interview_date DATE DEFAULT NULL, preparation TEXT NOT NULL, questions TEXT NOT NULL, outcome TEXT NOT NULL, next_steps TEXT NOT NULL, rating SMALLINT DEFAULT NULL, revision INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX interview_owner (owner_id,interview_date,id), CONSTRAINT interview_opportunity_fk FOREIGN KEY(opportunity_id) REFERENCES portfolio_opportunity(id) ON DELETE SET NULL) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");}
 public function down(Schema $schema):void{$this->addSql('DROP TABLE workspace_interview');}
}
