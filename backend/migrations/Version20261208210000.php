<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208210000 extends AbstractMigration
{
 public function getDescription(): string {return 'Owner-scoped SEO audit history';}
 public function isTransactional(): bool {return false;}
 public function up(Schema $schema): void {
  $this->addSql('CREATE TABLE workspace_seo_audit (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY, owner_id INT NOT NULL, created_at DATETIME NOT NULL, payload JSON NOT NULL, INDEX seo_audit_owner_time (owner_id,created_at,id)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema): void {$this->addSql('DROP TABLE workspace_seo_audit');}
}
