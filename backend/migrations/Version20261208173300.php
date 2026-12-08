<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208173300 extends AbstractMigration
{
 public function getDescription(): string {return 'Optional interview association to existing recruiter opportunities';}
 public function isTransactional(): bool {return false;}
 public function up(Schema $schema): void {
  $this->addSql('ALTER TABLE workspace_calendar_event ADD opportunity_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL, ADD INDEX calendar_opportunity (opportunity_id)');
  $this->addSql('ALTER TABLE workspace_calendar_event ADD CONSTRAINT calendar_opportunity_fk FOREIGN KEY(opportunity_id) REFERENCES portfolio_opportunity(id) ON DELETE SET NULL');
 }
 public function down(Schema $schema): void {$this->addSql('ALTER TABLE workspace_calendar_event DROP FOREIGN KEY calendar_opportunity_fk, DROP INDEX calendar_opportunity, DROP opportunity_id');}
}
