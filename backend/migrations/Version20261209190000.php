<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209190000 extends AbstractMigration {
 public function getDescription():string{return 'Global portfolio appearance and optimistic revision';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{
  $this->addSql("CREATE TABLE portfolio_appearance (id SMALLINT NOT NULL PRIMARY KEY,theme VARCHAR(24) NOT NULL,revision INT NOT NULL,updated_at DATETIME NOT NULL,updated_by INT DEFAULT NULL) ENGINE=InnoDB");
  $this->addSql("INSERT INTO portfolio_appearance (id,theme,revision,updated_at) VALUES (1,'emerald',1,UTC_TIMESTAMP())");
 }
 public function down(Schema $schema):void{$this->addSql('DROP TABLE portfolio_appearance');}
}
