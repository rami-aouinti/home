<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208171400 extends AbstractMigration
{
 public function getDescription(): string { return 'Task checklists, labels and reversible project archive'; }
 public function isTransactional(): bool { return false; }
 public function up(Schema $schema): void
 {
  $this->addSql('ALTER TABLE workspace_project ADD archived_at DATETIME DEFAULT NULL');
  $this->addSql('ALTER TABLE workspace_task ADD checklist JSON DEFAULT NULL, ADD labels JSON DEFAULT NULL');
 }
 public function down(Schema $schema): void { $this->addSql('ALTER TABLE workspace_task DROP checklist, DROP labels');$this->addSql('ALTER TABLE workspace_project DROP archived_at'); }
}
