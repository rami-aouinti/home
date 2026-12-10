<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261210013000 extends AbstractMigration {
 public function getDescription():string{return 'Persist custom light and dark portfolio colors';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{$this->addSql('ALTER TABLE portfolio_appearance ADD primary_color VARCHAR(7) DEFAULT NULL, ADD secondary_color VARCHAR(7) DEFAULT NULL, ADD dark_primary_color VARCHAR(7) DEFAULT NULL, ADD dark_secondary_color VARCHAR(7) DEFAULT NULL');}
 public function down(Schema $schema):void{$this->addSql("UPDATE portfolio_appearance SET theme='emerald' WHERE theme NOT IN ('emerald','ocean','violet','amber','graphite','rose')");$this->addSql('ALTER TABLE portfolio_appearance DROP primary_color, DROP secondary_color, DROP dark_primary_color, DROP dark_secondary_color');}
}
