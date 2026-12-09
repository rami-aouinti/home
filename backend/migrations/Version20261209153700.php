<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209153700 extends AbstractMigration {
 public function getDescription():string{return 'Deduplicated private career follow-up reminders';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{$this->addSql('CREATE TABLE workspace_career_reminder (owner_id INT NOT NULL, opportunity_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, follow_up_date DATE NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY(owner_id,opportunity_id,follow_up_date)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');}
 public function down(Schema $schema):void{$this->addSql('DROP TABLE workspace_career_reminder');}
}
