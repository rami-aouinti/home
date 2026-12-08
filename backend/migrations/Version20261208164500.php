<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
final class Version20261208164500 extends AbstractMigration
{
 public function getDescription(): string { return 'Private workspace preferences and personal notifications'; }
 public function isTransactional(): bool { return false; }
 public function up(Schema $schema): void
 {
  $this->addSql('CREATE TABLE workspace_preferences (owner_id INT NOT NULL PRIMARY KEY, payload JSON NOT NULL, revision INT NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
  $this->addSql('CREATE TABLE workspace_notification (id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY, owner_id INT NOT NULL, title VARCHAR(180) NOT NULL, message VARCHAR(1000) NOT NULL, created_at DATETIME NOT NULL, read_at DATETIME DEFAULT NULL, INDEX workspace_notification_owner (owner_id,created_at,id)) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
 }
 public function down(Schema $schema): void { $this->addSql('DROP TABLE workspace_notification'); $this->addSql('DROP TABLE workspace_preferences'); }
}
