<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261209154400 extends AbstractMigration {
 public function getDescription():string{return 'Interview preparation checklist and calendar association';}
 public function isTransactional():bool{return false;}
 public function up(Schema $schema):void{$this->addSql('ALTER TABLE workspace_interview ADD checklist JSON DEFAULT NULL, ADD calendar_event_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, ADD UNIQUE INDEX interview_calendar_event (calendar_event_id), ADD CONSTRAINT interview_calendar_fk FOREIGN KEY(calendar_event_id) REFERENCES workspace_calendar_event(id) ON DELETE SET NULL');}
 public function down(Schema $schema):void{$this->addSql('ALTER TABLE workspace_interview DROP FOREIGN KEY interview_calendar_fk, DROP INDEX interview_calendar_event, DROP checklist, DROP calendar_event_id');}
}
