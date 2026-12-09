<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209155000 extends AbstractMigration {
 public function getDescription():string{return 'Private weekly career goal';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{$this->addSql('CREATE TABLE workspace_career_goal (owner_id INT NOT NULL PRIMARY KEY,weekly_target SMALLINT NOT NULL,revision INT NOT NULL,updated_at DATETIME NOT NULL) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');}
 public function down(Schema $schema):void{$this->addSql('DROP TABLE workspace_career_goal');}
}
